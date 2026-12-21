<?php

namespace App\Console\Commands\VideoFactory;

use App\Models\VfScenario;
use App\Services\VideoFactory\ScenarioExportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ExportVideoFactoryCommand extends Command
{
    protected $signature = 'video-factory:export
        {--format=json : Export format: json|csv|txt|md|grok-prompts}
        {--only-approved : Export only approved scenarios}
        {--batch= : Export only a specific batch number}
        {--output= : Optional explicit filename inside export folder}';

    protected $description = 'Export AI Video Factory scenarios to JSON, CSV, TXT, Markdown, or standalone Grok Imagine Prompts.';

    public function handle(ScenarioExportService $exportService): int
    {
        $format = strtolower((string) $this->option('format'));
        $query = VfScenario::with(['category', 'genre', 'audience', 'characters'])->orderBy('code');

        if ($this->option('only-approved')) {
            $query->approved();
        }
        if ($this->option('batch') !== null && $this->option('batch') !== '') {
            $query->where('batch_number', (int) $this->option('batch'));
        }

        $scenarios = $query->get();
        if ($scenarios->isEmpty()) {
            $this->warn('No matching scenarios found to export.');
            return self::SUCCESS;
        }

        [$content, $ext] = match ($format) {
            'json' => [$exportService->toJson($scenarios), 'json'],
            'csv' => [$exportService->toCsv($scenarios), 'csv'],
            'grok-prompts', 'grok' => [$exportService->toCombinedGrokPromptsTxt($scenarios), 'txt'],
            'txt' => [$scenarios->map(fn ($s) => $exportService->toTxt($s))->implode("\n\n" . str_repeat('=', 72) . "\n\n"), 'txt'],
            'md', 'markdown' => [$scenarios->map(fn ($s) => $exportService->toMarkdown($s))->implode("\n\n---\n\n"), 'md'],
            default => throw new \InvalidArgumentException("Unsupported format: {$format}"),
        };

        $disk = (string) config('video_factory.export.disk', 'local');
        $baseDir = trim((string) config('video_factory.export.path', 'video_factory/exports'), '/');
        $filename = $this->option('output') ?: ('scenarios-' . $format . '-' . now()->format('Ymd-His') . '.' . $ext);
        $relativePath = $baseDir . '/' . ltrim((string) $filename, '/');

        Storage::disk($disk)->put($relativePath, $content);
        $fullPath = Storage::disk($disk)->path($relativePath);

        $this->info("Exported {$scenarios->count()} scenarios ({$format}) to: {$fullPath}");

        return self::SUCCESS;
    }
}
