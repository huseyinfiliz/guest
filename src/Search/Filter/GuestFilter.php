<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Search\Filter;

use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\Filter\FilterInterface;
use Flarum\Search\SearchState;

/**
 * Filters users by whether they are temporary guest accounts (`is:guest` / `-is:guest`).
 *
 * @implements FilterInterface<DatabaseSearchState>
 */
class GuestFilter implements FilterInterface
{
    public function getFilterKey(): string
    {
        return 'guest';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        if (! $state->getActor()->hasPermission('user.editCredentials')) {
            return;
        }

        $state->getQuery()->where('users.is_guest', ! $negate);
    }
}
