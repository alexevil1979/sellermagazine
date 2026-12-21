<?php

namespace App\Console\Commands\VideoFactory;

use App\Services\VideoFactory\ScenarioImportService;
use Illuminate\Console\Command;

class SeedVideoFactoryTaxonomyCommand extends Command
{
    protected $signature = 'video-factory:seed-taxonomy';
    protected $description = 'Seed AI Video Factory categories, genres, audiences, languages, campaigns, and persistent character bible.';

    public function handle(ScenarioImportService $importService): int
    {
        $counts = $importService->seedTaxonomyAndCharacters();

        $this->info('AI Video Factory taxonomy & character bible seeded:');
        $this->table(
            ['Entity', 'Seeded / Synced'],
            collect($counts)->map(fn ($count, $key) => [ucfirst($key), $count])->values()->all()
        );

        return self::SUCCESS;
    }
}
