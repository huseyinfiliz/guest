<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Tests\Unit;

use Flarum\Settings\SettingsRepositoryInterface;
use HuseyinFiliz\Guest\ClientIpResolver;
use HuseyinFiliz\Guest\GuestService;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\TestCase;

class ClientIpResolverTest extends TestCase
{
    /**
     * @param array<string, mixed> $settings
     */
    private function makeResolver(array $settings = []): ClientIpResolver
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

        return new ClientIpResolver($repo);
    }

    public function testDefaultIgnoresSpoofedProxyHeaders(): void
    {
        $resolver = $this->makeResolver();

        $request = (new ServerRequest(['REMOTE_ADDR' => '198.51.100.10']))
            ->withAttribute('ipAddress', '198.51.100.10')
            ->withHeader('CF-Connecting-IP', '203.0.113.5')
            ->withHeader('X-Forwarded-For', '203.0.113.9, 10.0.0.1');

        $this->assertSame('198.51.100.10', $resolver->resolve($request));
    }

    public function testCloudflareHeaderUsedOnlyWhenConfiguredAndValid(): void
    {
        $resolver = $this->makeResolver([
            GuestService::SETTING_IP_HEADER => ClientIpResolver::HEADER_CF_CONNECTING_IP,
        ]);

        $valid = (new ServerRequest(['REMOTE_ADDR' => '198.51.100.10']))
            ->withHeader('CF-Connecting-IP', '203.0.113.42')
            ->withHeader('X-Forwarded-For', '203.0.113.99');

        $invalid = (new ServerRequest(['REMOTE_ADDR' => '198.51.100.10']))
            ->withHeader('CF-Connecting-IP', 'not-an-ip');

        $this->assertSame('203.0.113.42', $resolver->resolve($valid));
        $this->assertSame('198.51.100.10', $resolver->resolve($invalid));
    }

    public function testForwardedForHeaderSelectsFirstValidIp(): void
    {
        $resolver = $this->makeResolver([
            GuestService::SETTING_IP_HEADER => ClientIpResolver::HEADER_X_FORWARDED_FOR,
        ]);

        $valid = (new ServerRequest(['REMOTE_ADDR' => '198.51.100.10']))
            ->withHeader('X-Forwarded-For', ' 203.0.113.7 , 10.0.0.1 ')
            ->withHeader('CF-Connecting-IP', '203.0.113.88');

        $invalid = (new ServerRequest(['REMOTE_ADDR' => '198.51.100.10']))
            ->withHeader('X-Forwarded-For', 'spoofed, 10.0.0.1');

        $this->assertSame('203.0.113.7', $resolver->resolve($valid));
        $this->assertSame('198.51.100.10', $resolver->resolve($invalid));
    }
}
