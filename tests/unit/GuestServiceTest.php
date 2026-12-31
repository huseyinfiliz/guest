<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Tests\Unit;

use Flarum\Settings\SettingsRepositoryInterface;
use HuseyinFiliz\Guest\GuestService;
use PHPUnit\Framework\TestCase;

class GuestServiceTest extends TestCase
{
    /**
     * @param array<string, mixed> $settings
     */
    private function makeService(array $settings = []): GuestService
    {
        $repo = new class ($settings) implements SettingsRepositoryInterface {
            /**
             * @param array<string, mixed> $values
             */
            public function __construct(private array $values)
            {
            }

            public function all(): array
            {
                return $this->values;
            }

            public function get($key, $default = null): mixed
            {
                return array_key_exists($key, $this->values) ? $this->values[$key] : $default;
            }

            public function set($key, $value): void
            {
                $this->values[$key] = $value;
            }

            public function delete($key): void
            {
                unset($this->values[$key]);
            }
        };

        return new GuestService($repo);
    }

    public function testSanitizePrefix(): void
    {
        $this->assertSame('Guest', GuestService::sanitizePrefix(''));
        $this->assertSame('Guest', GuestService::sanitizePrefix('12345'));
        $this->assertSame('Guest', GuestService::sanitizePrefix('!@#$%'));
        $this->assertSame('Visitor_1', GuestService::sanitizePrefix('Visitor_1!@#'));
        $this->assertSame('abcdefghijklmnopqrst', GuestService::sanitizePrefix('abcdefghijklmnopqrstuvwxyz'));
    }

    public function testSettingDefaultsAndClamping(): void
    {
        $defaults = $this->makeService(['allow_sign_up' => '1']);

        $this->assertTrue($defaults->isGuestLoginEnabled());
        $this->assertSame(3, $defaults->getMaxPosts());
        $this->assertTrue($defaults->allowsDiscussions());
        $this->assertTrue($defaults->allowsConversion());
        $this->assertTrue($defaults->showsBadge());
        $this->assertFalse($defaults->requiresApproval());
        $this->assertSame(3, $defaults->getRateLimitMax());
        $this->assertSame(60, $defaults->getRateLimitWindowMinutes());
        $this->assertFalse($defaults->isPruneEnabled());
        $this->assertSame(30, $defaults->getPruneDays());
        $this->assertSame(GuestService::PRUNE_MODE_WITHOUT_POSTS, $defaults->getPruneMode());

        $clamped = $this->makeService([
            'allow_sign_up' => '0',
            GuestService::SETTING_MAX_POSTS => 0,
            GuestService::SETTING_RATE_LIMIT_MAX => -5,
            GuestService::SETTING_RATE_LIMIT_WINDOW => 0,
            GuestService::SETTING_PRUNE_DAYS => -2,
            GuestService::SETTING_PRUNE_MODE => 'invalid',
        ]);

        $this->assertFalse($clamped->isGuestLoginEnabled());
        $this->assertSame(1, $clamped->getMaxPosts());
        $this->assertSame(1, $clamped->getRateLimitMax());
        $this->assertSame(1, $clamped->getRateLimitWindowMinutes());
        $this->assertSame(1, $clamped->getPruneDays());
        $this->assertSame(GuestService::PRUNE_MODE_WITHOUT_POSTS, $clamped->getPruneMode());
    }
}
