<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Api\Controller;

use Flarum\Http\RequestUtil;
use Flarum\Http\SessionAccessToken;
use Flarum\Http\SessionAuthenticator;
use Flarum\User\Event\LoggedIn;
use Flarum\User\Exception\PermissionDeniedException;
use HuseyinFiliz\Guest\GuestService;
use HuseyinFiliz\Guest\Throttler\GuestLoginThrottler;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Arr;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class GuestLoginController implements RequestHandlerInterface
{
    public function __construct(
        protected GuestService $guestService,
        protected SessionAuthenticator $authenticator,
        protected GuestLoginThrottler $throttler,
        protected Dispatcher $events
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);

        if (! $actor->isGuest() || ! $this->guestService->isGuestLoginEnabled()) {
            throw new PermissionDeniedException();
        }

        $locale = Arr::get($request->getCookieParams(), 'locale');
        $guest = $this->guestService->createGuestUser(is_string($locale) ? $locale : null);

        $this->throttler->hit($request);

        $token = SessionAccessToken::generate($guest->id);
        $token->touch(request: $request);

        $session = $request->getAttribute('session');

        if ($session !== null) {
            $this->authenticator->logIn($session, $token);
        }

        $this->events->dispatch(new LoggedIn($guest, $token));

        $maxPosts = $this->guestService->getMaxPosts();

        return new JsonResponse([
            'userId' => $guest->id,
            'username' => $guest->username,
            'maxPosts' => $maxPosts,
            'remainingPosts' => $maxPosts,
        ], 201);
    }
}
