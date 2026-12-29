<?php

declare(strict_types=1);

namespace TheRestart\Tests\Unit\Journeys;

use Brain\Monkey\Functions;
use RuntimeException;
use TheRestart\Tests\ThemeTestCase;

/** A logged-out invitee is asked to sign in, then returned to the registry. */
final class InviteSignInTest extends ThemeTestCase
{
    private const LINK = 'https://site.test/registry/abc123/';

    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('is_user_logged_in')->justReturn(false);
        Functions\when('is_404')->justReturn(true);
        Functions\when('is_page')->justReturn(false);
        Functions\when('get_query_var')->alias(fn($v) => $v === 'restart-registry' ? 'abc123' : '');
        Functions\when('get_page_by_path')->justReturn((object) ['ID' => 5, 'post_status' => 'private']);
        Functions\when('get_permalink')->justReturn(self::LINK);
        Functions\when('nocache_headers')->justReturn(null);
        Functions\when('home_url')->alias(fn($p = '') => 'https://site.test' . $p);
        Functions\when('wp_login_url')->alias(fn($r = '') => 'https://site.test/login/?redirect_to=' . rawurlencode($r));
        Functions\when('wp_unslash')->returnArg(1);
        Functions\when('wp_validate_redirect')->alias(
            fn($url, $fallback = '') => str_starts_with($url, 'https://site.test/') ? $url : $fallback
        );
        Functions\when('add_query_arg')->alias(
            // Like WordPress, this does not encode values itself.
            fn(array $args, $url) => $url . '?' . implode('&', array_map(fn($k, $v) => "$k=$v", array_keys($args), $args))
        );
        Functions\when('wp_safe_redirect')->alias(function ($url, $status = 302) {
            throw new RuntimeException($status . ' ' . $url);
        });
    }

    protected function tearDown(): void
    {
        $_POST = [];
        parent::tearDown();
    }

    private function redirectFrom(string $hook): string
    {
        try {
            foreach (self::$actions[$hook] ?? [] as $callback) {
                $callback();
            }
        } catch (RuntimeException $e) {
            return $e->getMessage();
        }
        return '';
    }

    public function test_logged_out_visitor_to_a_private_registry_is_sent_to_sign_in(): void
    {
        $this->assertSame(
            '302 https://site.test/login/?redirect_to=' . rawurlencode(self::LINK),
            $this->redirectFrom('template_redirect')
        );
    }

    public function test_signed_in_visitor_without_an_invitation_is_left_alone(): void
    {
        Functions\when('is_user_logged_in')->justReturn(true);

        $this->assertSame('', $this->redirectFrom('template_redirect'));
    }

    public function test_missing_or_archived_registries_stay_not_found(): void
    {
        Functions\when('get_page_by_path')->justReturn(null);
        $this->assertSame('', $this->redirectFrom('template_redirect'));

        Functions\when('get_page_by_path')->justReturn((object) ['ID' => 5, 'post_status' => 'restart-archived']);
        $this->assertSame('', $this->redirectFrom('template_redirect'));
    }

    public function test_numeric_registry_links_ask_for_sign_in_too(): void
    {
        Functions\when('get_query_var')->alias(fn($v) => $v === 'p' ? 5 : '');
        Functions\when('get_post')->justReturn(
            (object) ['ID' => 5, 'post_status' => 'private', 'post_type' => 'restart-registry']
        );

        $this->assertStringStartsWith('302 https://site.test/login/', $this->redirectFrom('template_redirect'));
    }

    public function test_other_private_content_is_not_affected(): void
    {
        Functions\when('get_query_var')->alias(fn($v) => $v === 'p' ? 5 : '');
        Functions\when('get_post')->justReturn((object) ['ID' => 5, 'post_status' => 'private', 'post_type' => 'post']);

        $this->assertSame('', $this->redirectFrom('template_redirect'));
    }

    public function test_wrong_password_keeps_the_destination(): void
    {
        $_POST = ['redirect_to' => self::LINK];

        $this->assertSame(
            '302 https://site.test/login/?login=failed&redirect_to=' . rawurlencode(self::LINK),
            $this->redirectFrom('wp_login_failed')
        );
    }

    public function test_wrong_password_without_a_destination_is_left_to_the_default(): void
    {
        foreach (['', 'https://site.test/', 'https://evil.test/x'] as $target) {
            $_POST = ['redirect_to' => $target];
            $this->assertSame('', $this->redirectFrom('wp_login_failed'), $target);
        }
    }
}
