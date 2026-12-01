<?php

namespace App\Features\Auth\Console\Commands;

use App\Features\Auth\Services\AnonymousSessionService;
use Illuminate\Console\Command;

class PruneAnonymousSessionsCommand extends Command
{
    protected $signature = 'koel:prune-anonymous-sessions';

    protected $description = 'Delete expired anonymous sessions and their consent drafts';

    public function handle(AnonymousSessionService $anonymousSessions): int
    {
        $count = $anonymousSessions->pruneExpired();

        $this->components->info(sprintf('Pruned %d anonymous session(s).', $count));

        return self::SUCCESS;
    }
}
