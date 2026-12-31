<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Api\Controller;

use Flarum\Foundation\DispatchEventsTrait;
use Flarum\Foundation\ValidationException;
use Flarum\Http\RequestUtil;
use Flarum\Http\SessionAccessToken;
use Flarum\Http\SessionAuthenticator;
use Flarum\Locale\TranslatorInterface;
use Flarum\Notification\Notification;
use Flarum\User\Event\Registered;
use Flarum\User\Exception\PermissionDeniedException;
use Flarum\User\User;
use HuseyinFiliz\Guest\GuestService;
use HuseyinFiliz\Guest\Throttler\GuestConvertThrottler;
use HuseyinFiliz\Guest\Validator\ConvertGuestValidator;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Arr;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class ConvertGuestController implements RequestHandlerInterface
{
    use DispatchEventsTrait;

    public function __construct(
        protected GuestService $guestService,
        protected ConvertGuestValidator $validator,
        protected GuestConvertThrottler $throttler,
        protected SessionAuthenticator $authenticator,
        protected TranslatorInterface $translator,
        protected Dispatcher $events
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertRegistered();

        if (
            ! $this->guestService->isGuest($actor)
            || ! $this->guestService->isGuestLoginEnabled()
            || ! $this->guestService->allowsConversion()
        ) {
            throw new PermissionDeniedException();
        }

        $this->throttler->hit($request);

        $body = (array) $request->getParsedBody();
        $rawUsername = Arr::get($body, 'username', '');
        $rawEmail = Arr::get($body, 'email', '');
        $rawPassword = Arr::get($body, 'password', '');

        $data = [
            'username' => is_string($rawUsername) ? trim($rawUsername) : '',
            'email' => is_string($rawEmail) ? trim($rawEmail) : '',
            'password' => is_string($rawPassword) ? $rawPassword : '',
        ];

        $this->validator->setUser($actor);
        $this->validator->assertValid($data);

        $lowerEmail = strtolower($data['email']);

        if (str_ends_with($lowerEmail, '@guest.invalid') || str_ends_with($lowerEmail, '@guest.local')) {
            throw new ValidationException([
                'email' => $this->translator->trans('huseyinfiliz-guest.forum.convert_reserved_email_error'),
            ]);
        }

        $emailKeys = [];

        foreach (array_keys(Notification::getSubjectModels()) as $type) {
            $emailKeys[] = User::getNotificationPreferenceKey($type, 'email');
        }

        $actor->newQuery()->getConnection()->transaction(function () use ($actor, $data, $emailKeys): void {
            $actor->rename($data['username']);
            $actor->changeEmail($data['email']);
            $actor->changePassword($data['password']);
            $actor->setAttribute('is_guest', false);
            $actor->is_email_confirmed = false;

            if ($emailKeys !== []) {
                $actor->forgetPreferences($emailKeys);
            }

            $actor->save();
        });

        $this->dispatchEventsFor($actor);

        // Refresh the current browser session because PasswordChanged clears prior access tokens.
        $session = $request->getAttribute('session');

        if ($session !== null) {
            $token = SessionAccessToken::generate($actor->id);
            $token->touch(request: $request);
            $this->authenticator->logIn($session, $token);
        }

        // Trigger standard registration listeners, including Flarum's email confirmation mailer.
        $this->events->dispatch(new Registered($actor));

        return new JsonResponse([
            'userId' => $actor->id,
            'username' => $actor->username,
            'email' => $actor->email,
            'isGuest' => false,
            'isEmailConfirmed' => false,
        ], 200);
    }
}
