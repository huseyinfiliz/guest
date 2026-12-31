<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Listener;

use Flarum\Discussion\Event\Saving as DiscussionSaving;
use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Flarum\Post\Event\Saving as PostSaving;
use Flarum\User\User;
use HuseyinFiliz\Guest\GuestService;

class LimitGuestPosting
{
    public function __construct(
        protected GuestService $guestService,
        protected TranslatorInterface $translator
    ) {
    }

    public function handlePost(PostSaving $event): void
    {
        // Allow guests to edit their existing posts even after reaching the limit.
        if ($event->post->exists) {
            return;
        }

        $this->assertWithinLimit($event->actor);
    }

    public function handleDiscussion(DiscussionSaving $event): void
    {
        if ($event->discussion->exists) {
            return;
        }

        $this->assertWithinLimit($event->actor);
    }

    protected function assertWithinLimit(User $actor): void
    {
        if (! $actor->exists || $actor->isAdmin() || ! $this->guestService->isGuest($actor)) {
            return;
        }

        if ($this->guestService->hasReachedPostLimit($actor)) {
            throw new ValidationException([
                'message' => $this->translator->trans('huseyinfiliz-guest.forum.max_posts_reached', [
                    'max' => $this->guestService->getMaxPosts(),
                ]),
            ]);
        }
    }
}
