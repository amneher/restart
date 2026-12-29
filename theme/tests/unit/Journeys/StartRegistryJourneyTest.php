<?php

declare(strict_types=1);

namespace TheRestart\Tests\Unit\Journeys;

use Brain\Monkey\Functions;
use TheRestart\Tests\ThemeTestCase;

/** A visitor who wants a registry must be able to sign up and land back on the form. */
final class StartRegistryJourneyTest extends ThemeTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('wp_unslash')->returnArg(1);
        Functions\when('is_user_logged_in')->justReturn(false);
        Functions\when('get_permalink')->justReturn('https://site.test/start-a-registry/');
        Functions\when('home_url')->alias(fn($p = '') => 'https://site.test' . $p);
        Functions\when('site_url')->alias(fn($p = '') => 'https://site.test/' . $p);
        Functions\when('wp_registration_url')->justReturn('https://site.test/register/');
        Functions\when('wp_login_url')->alias(
            fn($r = '') => 'https://site.test/login/' . ($r ? '?redirect_to=' . rawurlencode($r) : '')
        );
        Functions\when('add_query_arg')->alias(
            fn($k, $v, $url) => $url . (str_contains($url, '?') ? '&' : '?') . $k . '=' . $v
        );
        // Same contract as WordPress: off-site targets fall back.
        Functions\when('wp_validate_redirect')->alias(
            fn($url, $fallback = '') => str_starts_with($url, 'https://site.test/') ? $url : $fallback
        );
    }

    protected function tearDown(): void
    {
        unset($_GET['redirect_to']);
        parent::tearDown();
    }

    public function test_start_prompt_offers_signup_that_returns_to_the_form(): void
    {
        Functions\when('get_option')->justReturn(true);

        $output = $this->invokeShortcode('restart_start_registry');

        $back = rawurlencode('https://site.test/start-a-registry/');
        $this->assertStringContainsString('https://site.test/register/?redirect_to=' . $back, $output);
        $this->assertStringContainsString('Create a free account', $output);
        $this->assertStringContainsString('https://site.test/login/?redirect_to=' . $back, $output);
    }

    public function test_start_prompt_omits_signup_when_registration_is_closed(): void
    {
        Functions\when('get_option')->justReturn(false);

        $output = $this->invokeShortcode('restart_start_registry');

        $this->assertStringNotContainsString('Create a free account', $output);
        $this->assertStringContainsString('Log In', $output);
    }

    public function test_register_form_keeps_the_return_address(): void
    {
        Functions\when('get_option')->justReturn(true);
        $_GET['redirect_to'] = 'https://site.test/start-a-registry/';

        $output = $this->invokeShortcode('restart_register_form');

        $this->assertStringContainsString('name="redirect_to" value="https://site.test/start-a-registry/"', $output);
        $this->assertStringContainsString('login/?redirect_to=', $output);
    }

    public function test_register_form_drops_an_offsite_return_address(): void
    {
        Functions\when('get_option')->justReturn(true);
        $_GET['redirect_to'] = 'https://evil.test/';

        $output = $this->invokeShortcode('restart_register_form');

        $this->assertStringNotContainsString('evil.test', $output);
    }

    public function test_login_form_signup_link_keeps_the_return_address(): void
    {
        $_GET['redirect_to'] = 'https://site.test/start-a-registry/';

        $output = $this->invokeShortcode('restart_login_form');

        $this->assertStringContainsString(
            'register/?redirect_to=' . rawurlencode('https://site.test/start-a-registry/'),
            $output
        );
    }
}
