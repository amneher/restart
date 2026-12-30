<?php

declare(strict_types=1);

namespace TheRestart\Tests\Unit\Filters;

use Brain\Monkey\Functions;
use TheRestart\Tests\ThemeTestCase;

final class FavoritesBylineTest extends ThemeTestCase
{
    public function test_hides_author_and_date_on_our_favorites(): void
    {
        Functions\when('is_page')->alias(fn($p = '') => $p === 'our-favorites');

        foreach (['core/post-author', 'core/post-date'] as $block) {
            $this->assertSame('', $this->invokeFilter('render_block', '<div>x</div>', ['blockName' => $block]));
        }
        $this->assertSame('<p>y</p>', $this->invokeFilter('render_block', '<p>y</p>', ['blockName' => 'core/paragraph']));
    }

    public function test_keeps_byline_elsewhere(): void
    {
        Functions\when('is_page')->justReturn(false);

        $this->assertSame('<div>x</div>', $this->invokeFilter('render_block', '<div>x</div>', ['blockName' => 'core/post-date']));
    }
}
