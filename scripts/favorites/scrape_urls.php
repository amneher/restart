<?php
/**
 * Scrape product metadata for a list of URLs using the plugin's own
 * scraper pipeline (retailer API -> LLM extractor -> regex scraper), the
 * same flow as the "add item by URL" AJAX handler.
 *
 * Run inside the wordpress container, URLs as positional args:
 *   docker exec -i restart-wordpress-1 wp --allow-root eval-file - URL [URL...] < scripts/favorites/scrape_urls.php
 *
 * Prints one JSON object keyed by URL:
 *   { "<url>": {name, price, image_url, description, retailer, error} }
 */

set_time_limit(0);

$plugin_dir = WP_PLUGIN_DIR . '/restart-registry/includes/';
require_once $plugin_dir . 'class-retailer-api.php';
require_once $plugin_dir . 'class-llm-extractor.php';
require_once $plugin_dir . 'class-product-scraper.php';

$scraper   = new Restart_Registry_Product_Scraper();
$retailers = new Restart_Registry_Retailer_API();
$affiliate = Restart_Registry_Affiliate_Converter::instance();

$out = [];
foreach ($args as $url) {
    $row = ['name' => '', 'price' => '', 'image_url' => '', 'description' => '', 'retailer' => '', 'error' => ''];
    try {
        $data = $retailers->fetch_if_configured($url) ?? $scraper->scrape($url);
        $row  = array_merge($row, array_intersect_key((array) $data, $row));
    } catch (Throwable $e) {
        $row['error'] = $e->getMessage();
    }
    $row['retailer'] = $affiliate->convert_url($url)['retailer'] ?? '';
    $out[$url] = $row;
    fwrite(STDERR, sprintf("[%s] %s\n", $row['name'] !== '' ? 'ok  ' : 'MISS', $url));
}

echo wp_json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
