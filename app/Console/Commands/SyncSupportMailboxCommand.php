<?php

namespace App\Console\Commands;

use App\Services\Support\SupportMailboxSyncService;
use Illuminate\Console\Command;

class SyncSupportMailboxCommand extends Command
{
    protected $signature = 'support:sync-inbox {--limit=30 : Max newest emails to inspect} {--dry-run : Inspect without creating tickets}';

    protected $description = 'Sync incoming emails from support@vaultkeydigital.com (IMAP read-only) into Support Tickets and AI triage.';

    public function handle(SupportMailboxSyncService $sync): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $dryRun = (bool) $this->option('dry-run');

        $result = $sync->sync(limit: $limit, dryRun: $dryRun);

        $this->info(sprintf(
            'Checked=%d Imported=%d Appended=%d Skipped=%d Errors=%d%s',
            $result['checked'],
            $result['imported'],
            $result['appended'],
            $result['skipped'],
            count($result['errors']),
            $dryRun ? ' (DRY RUN)' : ''
        ));

        foreach ($result['preview'] as $item) {
            $this->line(sprintf('  UID=%s [%s] %s — %s', $item['uid'], $item['action'], $item['from'], $item['subject']));
        }

        foreach ($result['errors'] as $error) {
            $this->warn('  ERR: ' . $error);
        }

        return $result['errors'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
