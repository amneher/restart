<?php

declare(strict_types=1);

namespace TheRestart\Tests\Unit\Filters;

use Brain\Monkey\Functions;
use TheRestart\Tests\ThemeTestCase;

final class RegistryIndexingTest extends ThemeTestCase
{
    private function onRequest(bool $single, bool $archive): void
    {
        Functions\when('is_singular')->alias(fn($t = '') => $single && $t === 'restart-registry');
        Functions\when('is_post_type_archive')->alias(fn($t = '') => $archive && $t === 'restart-registry');
    }

    public static function registryRequests(): array
    {
        return ['single registry' => [true, false], 'registry listing' => [false, true]];
    }

    /** @dataProvider registryRequests */
    #[\PHPUnit\Framework\Attributes\DataProvider('registryRequests')]
    public function test_registry_pages_are_noindex(bool $single, bool $archive): void
    {
        $this->onRequest($single, $archive);

        $yoast = $this->invokeFilter('wpseo_robots_array', ['index' => 'index', 'follow' => 'follow']);
        $core  = $this->invokeFilter('wp_robots', []);

        $this->assertSame(['index' => 'noindex', 'follow' => 'follow'], $yoast);
        $this->assertSame(['noindex' => true], $core);
    }

    public function test_other_pages_stay_indexable(): void
    {
        $this->onRequest(false, false);
        $robots = ['index' => 'index', 'follow' => 'follow'];

        $this->assertSame($robots, $this->invokeFilter('wpseo_robots_array', $robots));
        $this->assertSame([], $this->invokeFilter('wp_robots', []));
    }

    public function test_registries_are_left_out_of_sitemaps(): void
    {
        $this->assertTrue($this->invokeFilter('wpseo_sitemap_exclude_post_type', false, 'restart-registry'));
        $this->assertFalse($this->invokeFilter('wpseo_sitemap_exclude_post_type', false, 'post'));
        $this->assertSame(
            ['post' => 'p'],
            $this->invokeFilter('wp_sitemaps_post_types', ['post' => 'p', 'restart-registry' => 'r'])
        );
    }
}
