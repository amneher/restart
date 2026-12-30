<?php

declare(strict_types=1);

namespace TheRestart\Tests\Unit\Journeys;

use Brain\Monkey\Functions;
use TheRestart\Tests\ThemeTestCase;

/** Friends search by the name they know, so sign-up can collect it. */
final class DisplayNameTest extends ThemeTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('wp_unslash')->returnArg(1);
        Functions\when('sanitize_text_field')->alias(fn($v) => trim(strip_tags((string) $v)));
    }

    protected function tearDown(): void
    {
        $_POST = [];
        parent::tearDown();
    }

    private function registerUser(int $id): void
    {
        foreach (self::$actions['user_register'] ?? [] as $callback) {
            $callback($id);
        }
    }

    public function test_sign_up_form_asks_for_an_optional_display_name(): void
    {
        Functions\when('is_user_logged_in')->justReturn(false);
        Functions\when('get_option')->justReturn(true);
        Functions\when('wp_login_url')->justReturn('#');

        $output = $this->invokeShortcode('restart_register_form');

        $this->assertStringContainsString('name="display_name"', $output);
        $this->assertDoesNotMatchRegularExpression('/name="display_name"[^>]*required/', $output);
    }

    public function test_saves_the_name_given_at_sign_up(): void
    {
        Functions\when('wp_doing_ajax')->justReturn(true);
        $_POST = ['action' => 'restart_register', 'display_name' => '  Pat <b>Smith</b> '];
        Functions\expect('wp_update_user')->once()->with(['ID' => 9, 'display_name' => 'Pat Smith']);

        $this->registerUser(9);
    }

    public function test_leaves_the_username_when_blank_or_not_from_our_form(): void
    {
        Functions\when('wp_doing_ajax')->justReturn(true);
        Functions\expect('wp_update_user')->never();

        $_POST = ['action' => 'restart_register', 'display_name' => '   '];
        $this->registerUser(9);

        $_POST = ['action' => 'something_else', 'display_name' => 'Mallory'];
        $this->registerUser(9);
    }
}
