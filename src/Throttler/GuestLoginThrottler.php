<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Throttler;

use HuseyinFiliz\Guest\ClientIpResolver;
use HuseyinFiliz\Guest\GuestService;
use Illuminate\Cache\RateLimiter;
use Psr\Http\Message\ServerRequestInterface;

class GuestLoginThrottler
{
    public const ROUTE_NAME = 'huseyinfiliz-guest.login';

    public function __construct(
        protected RateLimiter $limiter,
        protected ClientIpResolver $ipResolver,
        protected GuestService $guestService
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ?bool
    {
        if ($request->getAttribute('routeName') !== self::ROUTE_NAME) {
            return null;
        }

        if ($this->limiter->tooManyAttempts($this->key($request), $this->guestService->getRateLimitMax())) {
            return true;
        }

        return null;
    }

    public function hit(ServerRequestInterface $request): void
    {
        $this->limiter->hit($this->key($request), $this->guestService->getRateLimitWindowMinutes() * 60);
    }

    protected function key(ServerRequestInterface $request): string
    {
        return 'huseyinfiliz-guest:login:'.sha1($this->ipResolver->resolve($request));
    }
}
