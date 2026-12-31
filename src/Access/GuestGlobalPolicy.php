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

class GuestGlobalPolicy extends AbstractPolicy
{
    public function __construct(
        protected GuestService $guestService
    ) {
    }

    public function startDiscussion(User $actor): ?string
    {
        if ($this->guestService->isGuest($actor) && ! $this->guestService->allowsDiscussions()) {
            return $this->forceDeny();
        }

        return null;
    }
}
