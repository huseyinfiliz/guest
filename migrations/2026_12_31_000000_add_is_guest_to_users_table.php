<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema): void {
        if (! $schema->hasColumn('users', 'is_guest')) {
            $schema->table('users', function (Blueprint $table): void {
                $table->boolean('is_guest')->default(false)->index();
            });
        }

        if ($schema->hasColumn('users', 'last_ip_address')) {
            $schema->getConnection()
                ->table('users')
                ->whereNotNull('last_ip_address')
                ->where('email', 'like', '%@guest.local')
                ->update(['is_guest' => true]);

            $schema->table('users', function (Blueprint $table): void {
                $table->dropIndex(['last_ip_address']);
                $table->dropColumn('last_ip_address');
            });
        }
    },
    'down' => function (Builder $schema): void {
        if ($schema->hasColumn('users', 'is_guest')) {
            $schema->table('users', function (Blueprint $table): void {
                $table->dropIndex(['is_guest']);
                $table->dropColumn('is_guest');
            });
        }

        if (! $schema->hasColumn('users', 'last_ip_address')) {
            $schema->table('users', function (Blueprint $table): void {
                $table->string('last_ip_address', 64)->nullable()->index();
            });
        }
    },
];
