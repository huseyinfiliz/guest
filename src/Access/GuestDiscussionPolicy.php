<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Access;

use Flarum\Discussion\Discussion;
use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;
use HuseyinFiliz\Guest\GuestService;

class GuestDiscussionPolicy extends AbstractPolicy
{
    public function __construct(
        protected GuestService $guestService
    ) {
    }

    public function startWithoutApproval(User $actor, Discussion $discussion): ?string
    {
        if ($this->guestService->isGuest($actor) && $this->guestService->requiresApproval()) {
            return $this->forceDeny();
        }

        return null;
    }

    public function replyWithoutApproval(User $actor, Discussion $discussion): ?string
    {
        if ($this->guestService->isGuest($actor) && $this->guestService->requiresApproval()) {
            return $this->forceDeny();
        }

        return null;
    }
}
