<?php

namespace App\Console\Commands\VideoFactory;

use App\Services\VideoFactory\ScenarioComplianceValidator;
use App\Services\VideoFactory\ScenarioQualityScorer;
use App\Services\VideoFactory\ScenarioSimilarityService;
use Illuminate\Console\Command;

class AuditVideoFactoryCommand extends Command
{
    protected $signature = 'video-factory:audit';
    protected $description = 'Re-run compliance, semantic similarity, and 100-point quality audit across all AI Video Factory scenarios.';

    public function handle(
        ScenarioSimilarityService $similarityService,
        ScenarioComplianceValidator $complianceValidator,
        ScenarioQualityScorer $qualityScorer,
    ): int {
        $summary = $similarityService->auditAll($complianceValidator, $qualityScorer);

        $this->info('AI Video Factory Library Audit Complete:');
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Scenarios', $summary['total']],
                ['Approval Eligible (>=75, safe, unique)', $summary['approval_eligible']],
                ['Duplicates', $summary['duplicates']],
                ['Low Quality (<75)', $summary['low_quality']],
                ['Safety Flagged', $summary['safety_flagged']],
                ['Average Quality Score', $summary['avg_quality'] . '/100'],
                ['Average Originality Score', $summary['avg_originality'] . '/100'],
            ]
        );

        return ($summary['safety_flagged'] === 0 && $summary['duplicates'] === 0 && $summary['low_quality'] === 0)
            ? self::SUCCESS
            : self::FAILURE;
    }
}
