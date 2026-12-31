<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Access;

use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;
use HuseyinFiliz\Guest\GuestService;

class GuestUserPolicy extends AbstractPolicy
{
    public function __construct(
        protected GuestService $guestService
    ) {
    }

    public function editAvatar(User $actor, User $user): ?string
    {
        if ($this->guestService->isGuest($actor) && $actor->id === $user->id) {
            return $this->forceDeny();
        }

        return null;
    }

    public function editCredentials(User $actor, User $user): ?string
    {
        if ($this->guestService->isGuest($actor)) {
            return $this->forceDeny();
        }

        return null;
    }
}
