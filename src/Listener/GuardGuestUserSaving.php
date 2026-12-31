<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Listener;

use Flarum\User\Event\Saving;
use Flarum\User\Exception\PermissionDeniedException;
use HuseyinFiliz\Guest\GuestService;
use Illuminate\Support\Arr;

class GuardGuestUserSaving
{
    public function __construct(
        protected GuestService $guestService
    ) {
    }

    public function handle(Saving $event): void
    {
        if (! $this->guestService->isGuest($event->actor) || $event->actor->id !== $event->user->id) {
            return;
        }

        $attributes = Arr::get($event->data, 'attributes', []);

        if (! is_array($attributes)) {
            return;
        }

        if (
            array_key_exists('username', $attributes)
            || array_key_exists('email', $attributes)
            || array_key_exists('password', $attributes)
        ) {
            throw new PermissionDeniedException();
        }

        $preferences = $attributes['preferences'] ?? null;

        if (is_array($preferences)) {
            foreach (array_keys($preferences) as $key) {
                if (is_string($key) && preg_match('/^notify_.*_email$/', $key) === 1) {
                    $event->user->setPreference($key, false);
                }
            }
        }
    }
}
