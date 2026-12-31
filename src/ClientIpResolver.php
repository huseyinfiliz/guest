<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest;

use Flarum\Settings\SettingsRepositoryInterface;
use Psr\Http\Message\ServerRequestInterface;

class ClientIpResolver
{
    public const HEADER_REMOTE_ADDR = 'remote_addr';
    public const HEADER_CF_CONNECTING_IP = 'cf_connecting_ip';
    public const HEADER_X_FORWARDED_FOR = 'x_forwarded_for';

    public function __construct(
        protected SettingsRepositoryInterface $settings
    ) {
    }

    public function resolve(ServerRequestInterface $request): string
    {
        $fallback = $this->resolveRemoteAddr($request);
        $configured = (string) $this->settings->get(GuestService::SETTING_IP_HEADER, self::HEADER_REMOTE_ADDR);

        $candidate = match ($configured) {
            self::HEADER_CF_CONNECTING_IP => trim($request->getHeaderLine('CF-Connecting-IP')),
            self::HEADER_X_FORWARDED_FOR => $this->extractFirstForwardedIp($request->getHeaderLine('X-Forwarded-For')),
            default => '',
        };

        if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
            return $candidate;
        }

        return $fallback;
    }

    protected function resolveRemoteAddr(ServerRequestInterface $request): string
    {
        $attribute = $request->getAttribute('ipAddress');

        if (is_string($attribute) && filter_var($attribute, FILTER_VALIDATE_IP) !== false) {
            return $attribute;
        }

        $remoteAddr = $request->getServerParams()['REMOTE_ADDR'] ?? null;

        if (is_string($remoteAddr) && filter_var($remoteAddr, FILTER_VALIDATE_IP) !== false) {
            return $remoteAddr;
        }

        return '127.0.0.1';
    }

    protected function extractFirstForwardedIp(string $header): string
    {
        if (trim($header) === '') {
            return '';
        }

        $parts = explode(',', $header);

        return trim($parts[0]);
    }
}
