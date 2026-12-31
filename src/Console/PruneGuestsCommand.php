<?php

/*
 * This file is part of huseyinfiliz/guest.
 *
 * For detailed copyright and license information, please view the
 * LICENSE file that was distributed with this source code.
 */

namespace HuseyinFiliz\Guest\Console;

use Carbon\Carbon;
use Flarum\Console\AbstractCommand;
use Flarum\Group\Group;
use Flarum\User\User;
use HuseyinFiliz\Guest\GuestService;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputOption;

class PruneGuestsCommand extends AbstractCommand
{
    public function __construct(
        protected GuestService $guestService
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('guest:prune')
            ->setDescription('Prune inactive temporary guest accounts.')
            ->addOption('days', 'd', InputOption::VALUE_OPTIONAL, 'Delete guest accounts inactive for at least this many days.')
            ->addOption('all', 'a', InputOption::VALUE_NONE, 'Include guest accounts that have made posts (their posts are preserved).')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Report how many guest accounts would be deleted without deleting them.')
            ->addOption('automatic', null, InputOption::VALUE_NONE, 'Run only when scheduled pruning is enabled in admin settings.');
    }

    protected function fire(): int
    {
        if ($this->input->getOption('automatic') && ! $this->guestService->isPruneEnabled()) {
            $this->info('Automatic guest pruning is disabled.');

            return Command::SUCCESS;
        }

        $daysOption = $this->input->getOption('days');
        $days = is_numeric($daysOption) ? max(1, (int) $daysOption) : $this->guestService->getPruneDays();
        $includeWithPosts = (bool) $this->input->getOption('all')
            || $this->guestService->getPruneMode() === GuestService::PRUNE_MODE_ALL;
        $dryRun = (bool) $this->input->getOption('dry-run');

        $cutoff = Carbon::now()->subDays($days);

        $query = User::query()
            ->where('is_guest', true)
            ->where('id', '!=', 1)
            ->whereDoesntHave('groups', function (Builder $groupQuery): void {
                $groupQuery->where('groups.id', Group::ADMINISTRATOR_ID);
            })
            ->where(function (Builder $activityQuery) use ($cutoff): void {
                $activityQuery
                    ->where('last_seen_at', '<', $cutoff)
                    ->orWhere(function (Builder $neverSeenQuery) use ($cutoff): void {
                        $neverSeenQuery
                            ->whereNull('last_seen_at')
                            ->where('joined_at', '<', $cutoff);
                    });
            });

        if (! $includeWithPosts) {
            $query->whereDoesntHave('posts');
        }

        $total = $query->count();

        if ($dryRun) {
            $this->info("Dry run: {$total} guest account(s) would be deleted (inactive for {$days}+ days).");

            return Command::SUCCESS;
        }

        $deleted = 0;

        $query->chunkById(100, function ($users) use (&$deleted): void {
            /** @var User $user */
            foreach ($users as $user) {
                $user->delete();
                $deleted++;
            }
        });

        $this->info("Deleted {$deleted} inactive guest account(s).");

        return Command::SUCCESS;
    }
}
