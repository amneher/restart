<?php

declare(strict_types=1);

namespace TheRestart\Tests\Unit\Journeys;

use Brain\Monkey\Functions;
use RuntimeException;
use TheRestart\Tests\ThemeTestCase;
use WP_Block;

/** A friend must be able to find a public registry by its title or its owner's name. */
final class FindRegistryJourneyTest extends ThemeTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('is_search')->justReturn(false);
        Functions\when('is_category')->justReturn(false);
        Functions\when('is_tag')->justReturn(false);
        Functions\when('is_tax')->justReturn(false);
        Functions\when('wp_unslash')->returnArg(1);
        Functions\when('sanitize_text_field')->alias(fn($v) => trim((string) $v));
        Functions\when('home_url')->alias(fn($p = '') => 'https://site.test' . $p);
    }

    protected function tearDown(): void
    {
        unset($_GET['rr_q']);
        parent::tearDown();
    }

    private function filteredQuery(string $postType = 'restart-registry'): array
    {
        return $this->invokeFilter('query_loop_block_query_vars', ['post_type' => $postType], new WP_Block(), 1);
    }

    public function test_matches_registry_title_and_owner_name(): void
    {
        $_GET['rr_q'] = 'alex';
        Functions\expect('get_users')->once()->andReturnUsing(function (array $args): array {
            $this->assertSame('*alex*', $args['search']);
            $this->assertSame(['display_name'], $args['search_columns']);
            return [7];
        });
        Functions\when('get_posts')->alias(function (array $args): array {
            $this->assertSame('publish', $args['post_status']);
            return isset($args['author__in']) ? [12, 11] : [11];
        });

        $this->assertSame([11, 12], $this->filteredQuery()['post__in']);
    }

    public function test_no_match_shows_nothing_rather_than_everything(): void
    {
        $_GET['rr_q'] = 'nobody';
        Functions\when('get_users')->justReturn([]);
        Functions\when('get_posts')->justReturn([]);

        $this->assertSame([0], $this->filteredQuery()['post__in']);
    }

    public function test_blank_search_and_other_loops_are_untouched(): void
    {
        $_GET['rr_q'] = '   ';
        $this->assertArrayNotHasKey('post__in', $this->filteredQuery());

        $_GET['rr_q'] = 'alex';
        $this->assertArrayNotHasKey('post__in', $this->filteredQuery('post'));
    }

    public function test_search_form_submits_to_the_listing_and_keeps_the_term(): void
    {
        $_GET['rr_q'] = 'alex';

        $output = $this->invokeShortcode('restart_registry_search');

        $this->assertStringContainsString('action="https://site.test/registry/"', $output);
        $this->assertStringContainsString('name="rr_q"', $output);
        $this->assertStringContainsString('value="alex"', $output);
    }

    public function test_old_find_a_registry_page_redirects_to_the_listing(): void
    {
        Functions\when('is_page')->alias(fn($p = '') => $p === 'find-a-registry');
        Functions\expect('wp_safe_redirect')
            ->once()
            ->with('https://site.test/registry/', 301)
            ->andThrow(new RuntimeException('redirected'));

        $this->expectExceptionMessage('redirected');
        foreach (self::$actions['template_redirect'] ?? [] as $callback) {
            $callback();
        }
    }
}
