# Guest Mode

![License](https://img.shields.io/badge/license-MIT-blue.svg) [![Latest Stable Version](https://img.shields.io/packagist/v/huseyinfiliz/guest.svg)](https://packagist.org/packages/huseyinfiliz/guest) [![Total Downloads](https://img.shields.io/packagist/dt/huseyinfiliz/guest.svg)](https://packagist.org/packages/huseyinfiliz/guest)

A [Flarum](https://flarum.org) 2.1 extension that lets visitors try your community right away using temporary guest accounts, without completing full registration first.

## Features

- **One-click guest login:** Adds a **Guest Login** button inside the Log In dialog whenever forum registrations are open.
- **Session-safe guest accounts:** Every guest gets a dedicated temporary account tracked by a database flag rather than username matching, so regular members are never affected and shared IPs never hijack another visitor's session.
- **Configurable post limits & restrictions:** Set how many posts each guest can publish (editing existing posts stays allowed), optionally limit guests to replies only, and display a clear **Guest** badge.
- **Convert to a permanent account:** Guests can choose a username, real email address, and password at any time to keep all of their existing posts under a confirmed member account.
- **Rate limiting & trusted proxy IP options:** Limit how many guest accounts can be created per IP within a configurable window. Choose `REMOTE_ADDR` (default) or explicitly opt into `CF-Connecting-IP` or `X-Forwarded-For` when running behind a trusted proxy.
- **Email & bounce protection:** Temporary accounts use a non-routable `@guest.invalid` address with email notifications disabled until converted, preventing unnecessary SMTP errors and bounces.
- **Approval integration:** Optionally require moderator approval for all guest discussions and replies when **Flarum Approval** is enabled.
- **Scheduled cleanup & admin search:** Filter guests in the admin Users list with `is:guest` and automatically prune inactive guest accounts with the built-in daily cleanup task.

## Configuration

Open **Admin → Extensions → Guest Mode** to manage settings across three tabs:

- **General:** Guest username prefix, maximum posts per guest, allow starting discussions, allow converting to permanent accounts, and guest badge visibility.
- **Security:** Client IP source header, per-IP rate limit count and window (minutes), and optional moderator approval for guest posts.
- **Maintenance:** Enable daily automatic cleanup, inactivity threshold (days), and cleanup scope (*only guests without posts* or *all inactive guests while preserving posts*).

> **Tip:** Guest login automatically turns off when **Allow Sign Up** is disabled in Flarum's Basics settings.

### Manual Cleanup Command

You can preview or run cleanup manually from your Flarum root directory:

```sh
php flarum guest:prune --dry-run
php flarum guest:prune --days=30
php flarum guest:prune --days=30 --all
```

When `--all` is used, deleted guests' posts remain on the forum attributed as deleted users.

## Installation

Install with Composer:

```sh
composer require huseyinfiliz/guest:"*"
php flarum migrate
php flarum cache:clear
```

## Updating

```sh
composer update huseyinfiliz/guest
php flarum migrate
php flarum cache:clear
```

## Links

- [Packagist](https://packagist.org/packages/huseyinfiliz/guest)
- [GitHub](https://github.com/huseyinfiliz/guest)
- [Issues](https://github.com/huseyinfiliz/guest/issues)
- [Discuss](https://discuss.flarum.org/d/37996-guest-mode-extension)
