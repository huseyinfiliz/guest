<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest;

use Flarum\Api\Resource\ForumResource;
use Flarum\Api\Resource\UserResource;
use Flarum\Discussion\Discussion;
use Flarum\Discussion\Event\Saving as DiscussionSaving;
use Flarum\Extend;
use Flarum\Post\Event\Saving as PostSaving;
use Flarum\Search\Database\DatabaseSearchDriver;
use Flarum\User\Event\Saving as UserSaving;
use Flarum\User\Search\UserSearcher;
use Flarum\User\User;
use Illuminate\Console\Scheduling\Event;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\Model(User::class))
        ->default('is_guest', false)
        ->cast('is_guest', 'bool'),

    (new Extend\Routes('api'))
        ->post('/guest/login', Throttler\GuestLoginThrottler::ROUTE_NAME, Api\Controller\GuestLoginController::class)
        ->post('/guest/convert', Throttler\GuestConvertThrottler::ROUTE_NAME, Api\Controller\ConvertGuestController::class),

    (new Extend\ThrottleApi())
        ->set(Throttler\GuestLoginThrottler::ROUTE_NAME, Throttler\GuestLoginThrottler::class)
        ->set(Throttler\GuestConvertThrottler::ROUTE_NAME, Throttler\GuestConvertThrottler::class),

    (new Extend\Auth())
        ->addPasswordChecker('huseyinfiliz-guest', static function (User $user): ?bool {
            return (bool) $user->getAttribute('is_guest') ? false : null;
        }),

    (new Extend\Policy())
        ->globalPolicy(Access\GuestGlobalPolicy::class)
        ->modelPolicy(Discussion::class, Access\GuestDiscussionPolicy::class)
        ->modelPolicy(User::class, Access\GuestUserPolicy::class),

    (new Extend\Event())
        ->listen(PostSaving::class, [Listener\LimitGuestPosting::class, 'handlePost'])
        ->listen(DiscussionSaving::class, [Listener\LimitGuestPosting::class, 'handleDiscussion'])
        ->listen(UserSaving::class, Listener\GuardGuestUserSaving::class),

    (new Extend\SearchDriver(DatabaseSearchDriver::class))
        ->addFilter(UserSearcher::class, Search\Filter\GuestFilter::class),

    (new Extend\Console())
        ->command(Console\PruneGuestsCommand::class)
        ->schedule(Console\PruneGuestsCommand::class, static function (Event $event): void {
            $event->daily();
        }, ['--automatic']),

    (new Extend\Settings())
        ->default(GuestService::SETTING_USERNAME, GuestService::DEFAULT_USERNAME)
        ->default(GuestService::SETTING_MAX_POSTS, GuestService::DEFAULT_MAX_POSTS)
        ->default(GuestService::SETTING_ALLOW_DISCUSSIONS, true)
        ->default(GuestService::SETTING_ALLOW_CONVERSION, true)
        ->default(GuestService::SETTING_SHOW_BADGE, true)
        ->default(GuestService::SETTING_IP_HEADER, ClientIpResolver::HEADER_REMOTE_ADDR)
        ->default(GuestService::SETTING_RATE_LIMIT_MAX, GuestService::DEFAULT_RATE_LIMIT_MAX)
        ->default(GuestService::SETTING_RATE_LIMIT_WINDOW, GuestService::DEFAULT_RATE_LIMIT_WINDOW)
        ->default(GuestService::SETTING_REQUIRE_APPROVAL, false)
        ->default(GuestService::SETTING_PRUNE_ENABLED, false)
        ->default(GuestService::SETTING_PRUNE_DAYS, GuestService::DEFAULT_PRUNE_DAYS)
        ->default(GuestService::SETTING_PRUNE_MODE, GuestService::PRUNE_MODE_WITHOUT_POSTS)
        ->serializeToForum('guestMaxPosts', GuestService::SETTING_MAX_POSTS, static fn ($value): int => max(1, (int) $value))
        ->serializeToForum('guestAllowDiscussions', GuestService::SETTING_ALLOW_DISCUSSIONS, 'boolval')
        ->serializeToForum('guestAllowConversion', GuestService::SETTING_ALLOW_CONVERSION, 'boolval')
        ->serializeToForum('guestShowBadge', GuestService::SETTING_SHOW_BADGE, 'boolval'),

    (new Extend\ApiResource(ForumResource::class))
        ->fields(Api\ForumFields::class),

    (new Extend\ApiResource(UserResource::class))
        ->fields(Api\UserFields::class),
];
