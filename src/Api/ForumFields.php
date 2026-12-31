<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Api;

use Flarum\Api\Schema;
use Flarum\Extension\ExtensionManager;
use HuseyinFiliz\Guest\GuestService;

use Tobyz\JsonApiServer\Schema\Field\Field;

class ForumFields
{
    public function __construct(
        protected GuestService $guestService,
        protected ExtensionManager $extensions
    ) {
    }

    /**
     * @return Field[]
     */
    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('canGuestLogin')
                ->get(fn (): bool => $this->guestService->isGuestLoginEnabled()),
            Schema\Boolean::make('guestApprovalAvailable')
                ->get(fn (): bool => $this->extensions->isEnabled('flarum-approval')),
        ];
    }
}
