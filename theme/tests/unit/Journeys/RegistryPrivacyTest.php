<?php

declare(strict_types=1);

namespace TheRestart\Tests\Unit\Journeys;

use Brain\Monkey\Functions;
use TheRestart\Tests\ThemeTestCase;

/** A registry must never become public unless its owner asked for that. */
final class RegistryPrivacyTest extends ThemeTestCase
{
    public function test_registry_is_private_unless_explicitly_made_public(): void
    {
        $this->assertSame('private', restart_new_registry_status([]));
        $this->assertSame('private', restart_new_registry_status(['is_private' => true]));
        $this->assertSame('private', restart_new_registry_status(['is_private' => null]));
        $this->assertSame('publish', restart_new_registry_status(['is_private' => false]));
    }

    public function test_form_offers_an_unchecked_opt_in_and_shows_invitations(): void
    {
        Functions\when('is_user_logged_in')->justReturn(true);

        $output = $this->invokeShortcode('restart_start_registry');

        $this->assertStringContainsString('<input type="checkbox" id="is-public" name="is_public">', $output);
        $this->assertStringContainsString('id="invitees-group">', $output);
    }
}
