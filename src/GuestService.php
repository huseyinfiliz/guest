<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest;

use Flarum\Locale\LocaleManager;
use Flarum\Notification\Notification;
use Flarum\Post\Post;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;

class GuestService
{
    public const SETTING_USERNAME = 'huseyinfiliz-guest.username';
    public const SETTING_MAX_POSTS = 'huseyinfiliz-guest.max_posts';
    public const SETTING_ALLOW_DISCUSSIONS = 'huseyinfiliz-guest.allow_discussions';
    public const SETTING_ALLOW_CONVERSION = 'huseyinfiliz-guest.allow_conversion';
    public const SETTING_SHOW_BADGE = 'huseyinfiliz-guest.show_badge';
    public const SETTING_IP_HEADER = 'huseyinfiliz-guest.ip_header';
    public const SETTING_RATE_LIMIT_MAX = 'huseyinfiliz-guest.rate_limit_max';
    public const SETTING_RATE_LIMIT_WINDOW = 'huseyinfiliz-guest.rate_limit_window';
    public const SETTING_REQUIRE_APPROVAL = 'huseyinfiliz-guest.require_approval';
    public const SETTING_PRUNE_ENABLED = 'huseyinfiliz-guest.prune_enabled';
    public const SETTING_PRUNE_DAYS = 'huseyinfiliz-guest.prune_days';
    public const SETTING_PRUNE_MODE = 'huseyinfiliz-guest.prune_mode';

    public const DEFAULT_USERNAME = 'Guest';
    public const DEFAULT_MAX_POSTS = 3;
    public const DEFAULT_RATE_LIMIT_MAX = 3;
    public const DEFAULT_RATE_LIMIT_WINDOW = 60;
    public const DEFAULT_PRUNE_DAYS = 30;
    public const PRUNE_MODE_WITHOUT_POSTS = 'without_posts';
    public const PRUNE_MODE_ALL = 'all';

    public function __construct(
        protected SettingsRepositoryInterface $settings,
        protected ?LocaleManager $locales = null
    ) {
    }

    public function isGuest(User $user): bool
    {
        return (bool) $user->getAttribute('is_guest');
    }

    public function isGuestLoginEnabled(): bool
    {
        return (bool) $this->settings->get('allow_sign_up');
    }

    public function getMaxPosts(): int
    {
        return max(1, (int) $this->settings->get(self::SETTING_MAX_POSTS, self::DEFAULT_MAX_POSTS));
    }

    public function allowsDiscussions(): bool
    {
        return (bool) $this->settings->get(self::SETTING_ALLOW_DISCUSSIONS, true);
    }

    public function allowsConversion(): bool
    {
        return (bool) $this->settings->get(self::SETTING_ALLOW_CONVERSION, true);
    }

    public function showsBadge(): bool
    {
        return (bool) $this->settings->get(self::SETTING_SHOW_BADGE, true);
    }

    public function requiresApproval(): bool
    {
        return (bool) $this->settings->get(self::SETTING_REQUIRE_APPROVAL, false);
    }

    public function getRateLimitMax(): int
    {
        return max(1, (int) $this->settings->get(self::SETTING_RATE_LIMIT_MAX, self::DEFAULT_RATE_LIMIT_MAX));
    }

    public function getRateLimitWindowMinutes(): int
    {
        return max(1, (int) $this->settings->get(self::SETTING_RATE_LIMIT_WINDOW, self::DEFAULT_RATE_LIMIT_WINDOW));
    }

    public function isPruneEnabled(): bool
    {
        return (bool) $this->settings->get(self::SETTING_PRUNE_ENABLED, false);
    }

    public function getPruneDays(): int
    {
        return max(1, (int) $this->settings->get(self::SETTING_PRUNE_DAYS, self::DEFAULT_PRUNE_DAYS));
    }

    public function getPruneMode(): string
    {
        $mode = (string) $this->settings->get(self::SETTING_PRUNE_MODE, self::PRUNE_MODE_WITHOUT_POSTS);

        return $mode === self::PRUNE_MODE_ALL ? self::PRUNE_MODE_ALL : self::PRUNE_MODE_WITHOUT_POSTS;
    }

    public static function sanitizePrefix(string $raw): string
    {
        $cleaned = preg_replace('/[^a-zA-Z0-9_-]/', '', $raw) ?? '';
        $cleaned = substr($cleaned, 0, 20);

        if ($cleaned === '' || ctype_digit($cleaned)) {
            return self::DEFAULT_USERNAME;
        }

        return $cleaned;
    }

    public function generateUniqueUsername(string $prefix): string
    {
        $prefix = self::sanitizePrefix($prefix);

        for ($i = 0; $i < 20; $i++) {
            $candidate = $prefix.random_int(1000, 9999);

            if (! User::query()->where('username', $candidate)->exists()) {
                return $candidate;
            }
        }

        for ($i = 0; $i < 20; $i++) {
            $candidate = $prefix.random_int(100000, 999999);

            if (! User::query()->where('username', $candidate)->exists()) {
                return $candidate;
            }
        }

        do {
            $candidate = $prefix.bin2hex(random_bytes(4));
        } while (User::query()->where('username', $candidate)->exists());

        return $candidate;
    }

    public function createGuestUser(?string $locale = null): User
    {
        $prefix = (string) $this->settings->get(self::SETTING_USERNAME, self::DEFAULT_USERNAME);
        $username = $this->generateUniqueUsername($prefix);

        $guest = new User();
        $guest->username = $username;
        $guest->email = strtolower($username).'.'.bin2hex(random_bytes(4)).'@guest.invalid';
        $guest->password = bin2hex(random_bytes(32));
        $guest->setAttribute('is_guest', true);
        $guest->activate();

        foreach (array_keys(Notification::getSubjectModels()) as $type) {
            $guest->setNotificationPreference($type, 'email', false);
        }

        if ($locale !== null && $locale !== '' && $this->locales !== null && $this->locales->hasLocale($locale)) {
            $guest->setPreference('locale', $locale);
        }

        $guest->save();

        // Discard internal Registered/Activated events so temporary guest accounts
        // do not trigger member-registration listeners, mailers, or webhooks.
        $guest->releaseEvents();

        return $guest;
    }

    public function countCommentPosts(User $user): int
    {
        return Post::query()
            ->where('user_id', $user->id)
            ->where('type', 'comment')
            ->count();
    }

    public function hasReachedPostLimit(User $user): bool
    {
        return $this->isGuest($user) && $this->countCommentPosts($user) >= $this->getMaxPosts();
    }
}
