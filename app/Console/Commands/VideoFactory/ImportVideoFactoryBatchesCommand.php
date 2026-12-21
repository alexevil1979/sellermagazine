<?php

namespace App\Console\Commands\VideoFactory;

use App\Services\VideoFactory\ScenarioImportService;
use Illuminate\Console\Command;

class ImportVideoFactoryBatchesCommand extends Command
{
    protected $signature = 'video-factory:import {path? : Optional path to a specific batch JSON file}';
    protected $description = 'Import AI Video Factory scenario batch JSON file(s) with automatic compliance, similarity, and quality checks.';

    public function handle(ScenarioImportService $importService): int
    {
        $path = $this->argument('path');

        if (is_string($path) && $path !== '') {
            $files = [$path];
        } else {
            $batchDir = rtrim((string) config('video_factory.data_path', database_path('data/video_factory')), '/\\') . '/batches';
            $files = glob($batchDir . '/*.json') ?: [];
            sort($files);
        }

        if ($files === []) {
            $this->warn('No batch JSON files found.');
            return self::SUCCESS;
        }

        foreach ($files as $file) {
            $this->line('Importing: ' . basename($file));
            $stats = $importService->importBatchFile($file);
            $this->table(
                ['Metric', 'Count'],
                [
                    ['Imported', $stats['imported']],
                    ['Updated', $stats['updated']],
                    ['Skipped', $stats['skipped']],
                    ['Safety Flagged', $stats['safety_flagged']],
                    ['Duplicates (>= threshold)', $stats['duplicates']],
                    ['Below Quality Threshold', $stats['below_threshold']],
                ]
            );
        }

        return self::SUCCESS;
    }
}
