#!/usr/bin/env python3
"""Convert the coworkers' "Favorites Master List" CSV into Our Favorites block markup.

Output matches content/favorites/favorites_item_template.txt:
favorites-room > favorites-row > favorites-item (one item per tier).

Two-step usage (scraping happens in the WordPress container, see scrape_urls.php):

    # 1. list the URLs that need scraping
    python3 scripts/favorites/csv_to_blocks.py urls CSV --existing content/favorites/favorites_items.txt

    # 2. build markup from the CSV + scraped JSON
    python3 scripts/favorites/csv_to_blocks.py build CSV --scraped scraped.json \
        --existing content/favorites/favorites_items.txt --out content/favorites/favorites_items_new.txt

Rows without a URL are skipped, as are rows whose URL is already in --existing.
"""
from __future__ import annotations

import argparse
import csv
import json
import re
import sys
from collections import defaultdict
from dataclasses import dataclass
from pathlib import Path
from urllib.parse import urlsplit

TIERS = ("save", "spend", "splurge")


@dataclass
class Row:
    room: str
    item_type: str
    brand: str
    tier: str
    url: str


def read_rows(csv_path: Path) -> list[Row]:
    rows = []
    with csv_path.open(newline="", encoding="utf-8") as f:
        for rec in csv.DictReader(f):
            url = (rec.get("URL") or "").strip()
            tier = (rec.get("Save/Spend/Splurge") or "").strip().lower()
            if not url or tier not in TIERS:
                continue
            rows.append(Row(
                room=(rec.get("Category/Room") or "").strip(),
                item_type=(rec.get("Item Description") or "").strip(),
                brand=(rec.get("Brand/Store") or "").strip(),
                tier=tier,
                url=url,
            ))
    return rows


def url_key(url: str) -> str:
    """Identity of a product link, ignoring tracking params.

    Items already on the page were added with cleaned URLs, while the sheet
    has raw ones (?ref=...&crid=...), so compare by ASIN for Amazon and by
    host+path for everything else.
    """
    asin = re.search(r"amazon\.[a-z.]+/(?:.*/)?(?:dp|gp/product)/([A-Z0-9]{10})", url, re.I)
    if asin:
        return "amazon:" + asin.group(1).upper()
    u = urlsplit(url.strip())
    return (u.netloc.lower().removeprefix("www.") + u.path.rstrip("/")).lower()


def existing_keys(path: Path | None) -> set[str]:
    """url_key() of every item already on the page (json.loads undoes the \\u0026 escaping)."""
    if not path or not path.exists():
        return set()
    blobs = re.findall(r"<!-- wp:restart-registry/favorites-item (\{.*?\}) /-->", path.read_text())
    return {url_key(json.loads(b).get("url", "")) for b in blobs}


def escape_block_attributes(json_str: str) -> str:
    """Same replacements, same order, as WP core serialize_block_attributes()."""
    for old, new in (("--", "\\u002d\\u002d"), ("<", "\\u003c"), (">", "\\u003e"),
                     ("&", "\\u0026"), ('\\"', "\\u0022")):
        json_str = json_str.replace(old, new)
    return json_str


def block(name: str, attrs: dict, inner: str | None = None) -> str:
    j = escape_block_attributes(json.dumps(attrs, ensure_ascii=False, separators=(",", ":")))
    if inner is None:
        return f"<!-- wp:restart-registry/{name} {j} /-->"
    return f"<!-- wp:restart-registry/{name} {j} -->\n{inner}\n<!-- /wp:restart-registry/{name} -->"


def format_price(price) -> str:
    """Scraper returns a float (or ''); blocks store "55" / "89.99"."""
    if price in ("", None):
        return ""
    try:
        return f"{float(price):.2f}".rstrip("0").rstrip(".")
    except (TypeError, ValueError):
        return str(price)


def choose_title(scraped: dict, row: Row) -> str:
    """Title shown on the product card.

    `scraped["name"]` is the page title from the scraper; it can be empty (blocked
    retailer) or very long (Amazon SEO titles like "Bedsure Queen Pillows for
    Sleeping 2 Pack, Hypoallergenic ... Standard Size").
    `row.brand` may be blank (all Bathroom rows) and `row.item_type` is the row
    heading ("Accent Chair").

    TODO(Andrew): decide the title rule.
    """
    name = (scraped.get("name") or "").strip()
    if name:
        name = re.sub(r"^Amazon\.com\s*[-:]\s*", "", name)        # "Amazon.com - BELLEZE ..."
        name = re.split(r",| \| ", name)[0]                         # SEO tails after , or |
        return re.sub(r"\s*&\s*Reviews$", "", name).strip()        # Wayfair "... & Reviews | Wayfair"
    elif row.brand:
        return f"{row.item_type} - {row.brand}"
    else:
        return row.item_type


BLOCKED_TITLES = re.compile(r"^(amazon\.com|access to this page has been denied.*|robot check|just a moment.*)$", re.I)
HOST_RETAILERS = {"ikea.com": "IKEA", "wayfair.com": "Wayfair", "amazon.com": "Amazon", "a.co": "Amazon"}


def clean_scraped(scraped: dict, url: str) -> dict:
    """Drop scraper output that is known junk rather than product data."""
    s = dict(scraped)
    if BLOCKED_TITLES.match((s.get("name") or "").strip()):
        s.update(name="", description="", image_url="" if not s.get("image_url") else s["image_url"])
    try:
        if float(s.get("price") or 0) <= 0:  # Amazon hides price from crawler UAs -> 0
            s["price"] = ""
    except (TypeError, ValueError):
        pass
    # Affiliate_Converter labels unknown hosts (e.g. IKEA applinks) as Amazon; trust the host instead.
    host = urlsplit(url).netloc.lower().removeprefix("www.").removeprefix("applink.")
    s["retailer"] = HOST_RETAILERS.get(host, s.get("retailer") or "")
    return s


def make_item(row: Row, scraped: dict) -> dict:
    scraped = clean_scraped(scraped, row.url)
    return {
        "tier": row.tier,
        "title": choose_title(scraped, row),
        "price": format_price(scraped.get("price")),
        "images": [scraped["image_url"]] if scraped.get("image_url") else [],
        "retailer": scraped.get("retailer") or row.brand,
        "description": (scraped.get("description") or "").strip(),
        "url": row.url,
    }


def build(rows: list[Row], scraped: dict[str, dict]) -> str:
    # dicts keep insertion order, so rooms/rows/tiers come out in spreadsheet order
    tree: dict[str, dict[str, list[Row]]] = defaultdict(lambda: defaultdict(list))
    for r in rows:
        tree[r.room][r.item_type].append(r)

    rooms = []
    for room, item_rows in tree.items():
        row_blocks = []
        for item_type, items in item_rows.items():
            inner = "\n\n".join(block("favorites-item", make_item(r, scraped.get(r.url, {}))) for r in items)
            row_blocks.append(block("favorites-row", {"title": item_type}, inner))
        rooms.append(block("favorites-room", {"title": room}, "\n\n".join(row_blocks)))
    return "\n\n".join(rooms) + "\n"


def report(rows: list[Row], scraped: dict[str, dict]) -> str:
    lines = []
    by_url = defaultdict(list)
    for r in rows:
        by_url[r.url].append(r)
    dupes = {u: rs for u, rs in by_url.items() if len(rs) > 1}
    if dupes:
        lines.append("Duplicate URLs (likely copy-paste in the sheet):")
        for u, rs in dupes.items():
            lines.append("  " + " = ".join(f"{r.room}/{r.item_type}/{r.tier}" for r in rs) + f"  ({u})")
    scraped = {u: clean_scraped(v, u) for u, v in scraped.items()}
    misses = [r for r in rows if not scraped.get(r.url, {}).get("name")]
    if misses:
        lines.append("Scrape found no title (fill in by hand):")
        lines += [f"  {r.room}/{r.item_type}/{r.tier}  {r.url}" for r in misses]
    no_img = [r for r in rows if r not in misses and not scraped.get(r.url, {}).get("image_url")]
    if no_img:
        lines.append("No image:")
        lines += [f"  {r.room}/{r.item_type}/{r.tier}  {r.url}" for r in no_img]
    no_price = [r for r in rows if r not in misses and not scraped.get(r.url, {}).get("price")]
    if no_price:
        lines.append(f"No price ({len(no_price)} items, mostly Amazon): fill in by hand")
    odd = [r for r in rows if "ikea" in r.url]
    if odd:
        lines.append("IKEA prices from the scraper are unreliable, check by hand:")
        lines += [f"  {r.room}/{r.item_type}/{r.tier}" for r in odd]
    return "\n".join(lines) or "No issues."


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("command", choices=("urls", "build"))
    p.add_argument("csv", type=Path)
    p.add_argument("--existing", type=Path, help="current favorites_items.txt; its URLs are skipped")
    p.add_argument("--scraped", type=Path, help="JSON from scrape_urls.php")
    p.add_argument("--out", type=Path)
    a = p.parse_args()

    skip = existing_keys(a.existing)
    rows = [r for r in read_rows(a.csv) if url_key(r.url) not in skip]

    if a.command == "urls":
        print("\n".join(dict.fromkeys(r.url for r in rows)))
        return 0

    scraped = json.loads(a.scraped.read_text()) if a.scraped else {}
    markup = build(rows, scraped)
    if a.out:
        a.out.write_text(markup)
    else:
        sys.stdout.write(markup)
    print(f"{len(rows)} items\n{report(rows, scraped)}", file=sys.stderr)
    return 0


if __name__ == "__main__":
    sys.exit(main())
