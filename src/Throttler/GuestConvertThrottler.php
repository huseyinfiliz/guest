<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Throttler;

use HuseyinFiliz\Guest\ClientIpResolver;
use Illuminate\Cache\RateLimiter;
use Psr\Http\Message\ServerRequestInterface;

class GuestConvertThrottler
{
    public const ROUTE_NAME = 'huseyinfiliz-guest.convert';
    public const MAX_ATTEMPTS = 10;
    public const DECAY_SECONDS = 600;

    public function __construct(
        protected RateLimiter $limiter,
        protected ClientIpResolver $ipResolver
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ?bool
    {
        if ($request->getAttribute('routeName') !== self::ROUTE_NAME) {
            return null;
        }

        if ($this->limiter->tooManyAttempts($this->key($request), self::MAX_ATTEMPTS)) {
            return true;
        }

        return null;
    }

    public function hit(ServerRequestInterface $request): void
    {
        $this->limiter->hit($this->key($request), self::DECAY_SECONDS);
    }

    protected function key(ServerRequestInterface $request): string
    {
        return 'huseyinfiliz-guest:convert:'.sha1($this->ipResolver->resolve($request));
    }
}
