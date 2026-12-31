<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Api;

use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\User\User;
use HuseyinFiliz\Guest\GuestService;

use Tobyz\JsonApiServer\Schema\Field\Field;

class UserFields
{
    public function __construct(
        protected GuestService $guestService
    ) {
    }

    /**
     * @return Field[]
     */
    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('isGuest')
                ->get(fn (User $user): bool => $this->guestService->isGuest($user)),
            Schema\Integer::make('guestPostCount')
                ->visible(fn (User $user, Context $context): bool => $this->guestService->isGuest($user)
                    && ($context->getActor()->id === $user->id || $context->getActor()->isAdmin()))
                ->get(fn (User $user): int => $this->guestService->countCommentPosts($user)),
        ];
    }
}
