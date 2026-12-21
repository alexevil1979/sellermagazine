<?php

namespace App\Services\VideoFactory;

use App\Enums\VideoScenarioStatus;
use App\Models\VfScenario;
use Illuminate\Support\Collection;

class ScenarioSimilarityService
{
    /**
     * @var list<string>
     */
    private const STOPWORDS = [
        'the', 'and', 'for', 'with', 'that', 'this', 'from', 'into', 'your', 'you', 'are', 'was',
        'were', 'has', 'have', 'had', 'not', 'but', 'all', 'can', 'her', 'his', 'him', 'she',
        'they', 'them', 'their', 'its', 'who', 'what', 'when', 'where', 'why', 'how', 'one',
        'two', 'out', 'off', 'over', 'then', 'than', 'just', 'like', 'about', 'after', 'before',
        'while', 'gets', 'back', 'only', 'also', 'very', 'more', 'some', 'such', 'each', 'make',
        'makes', 'made', 'man', 'woman', 'guy', 'girl', 'seconds', 'second', 'video', 'vertical',
        'что', 'как', 'это', 'для', 'или', 'при', 'его', 'она', 'они', 'ему', 'нет', 'уже',
        'все', 'так', 'без', 'под', 'над', 'ещё', 'еще', 'очень', 'просто', 'потом', 'пока',
        'через', 'после', 'когда', 'где', 'кто', 'тут', 'там', 'был', 'была', 'были', 'есть',
    ];

    /**
     * @var array<string, float>
     */
    private const FIELD_WEIGHTS = [
        'core_idea' => 0.30,
        'plot_summary' => 0.20,
        'hook_opening' => 0.15,
        'punchline' => 0.20,
        'dialogues' => 0.10,
        'setting' => 0.05,
    ];

    /**
     * @param  VfScenario|array<string, mixed>  $candidate
     */
    public function fingerprint(VfScenario|array $candidate): string
    {
        $data = $candidate instanceof VfScenario ? $candidate->toArray() : $candidate;
        $tokens = $this->tokenize(
            (string) ($data['core_idea'] ?? '') . ' ' . (string) ($data['punchline'] ?? '')
        );
        sort($tokens);

        return hash('sha256', implode('|', array_slice(array_unique($tokens), 0, 40)));
    }

    /**
     * Compare two scenarios and return weighted similarity score in [0, 1].
     *
     * @param  VfScenario|array<string, mixed>  $a
     * @param  VfScenario|array<string, mixed>  $b
     */
    public function compare(VfScenario|array $a, VfScenario|array $b): float
    {
        $dataA = $a instanceof VfScenario ? $a->toArray() : $a;
        $dataB = $b instanceof VfScenario ? $b->toArray() : $b;

        $vecA = $this->extractFieldVectors($dataA);
        $vecB = $this->extractFieldVectors($dataB);

        $weightedSum = 0.0;
        $weightTotal = 0.0;

        foreach (self::FIELD_WEIGHTS as $field => $weight) {
            $aSet = $vecA[$field];
            $bSet = $vecB[$field];
            if ($aSet === [] && $bSet === []) {
                continue;
            }

            $sim = $this->blendSimilarity($aSet, $bSet);
            $weightedSum += $sim * $weight;
            $weightTotal += $weight;
        }

        if ($weightTotal === 0.0) {
            return 0.0;
        }

        return round($weightedSum / $weightTotal, 4);
    }

    /**
     * Check a candidate scenario against the existing database library.
     *
     * @param  VfScenario|array<string, mixed>  $candidate
     * @param  Collection<int, VfScenario>|null  $library
     * @return array{max_similarity: float, most_similar_scenario_id: ?int, originality_score: int, is_duplicate: bool, fingerprint: string}
     */
    public function checkAgainstLibrary(VfScenario|array $candidate, ?int $excludeId = null, ?Collection $library = null): array
    {
        $threshold = (float) config('video_factory.max_similarity_threshold', 0.45);
        $fingerprint = $this->fingerprint($candidate);

        $rows = $library ?? VfScenario::query()
            ->select(['id', 'core_idea', 'plot_summary', 'hook_opening', 'punchline', 'dialogues', 'location', 'visual_style', 'content_fingerprint'])
            ->get();

        $maxSim = 0.0;
        $mostSimilarId = null;

        foreach ($rows as $row) {
            if ($excludeId !== null && (int) $row->id === $excludeId) {
                continue;
            }

            if ($row->content_fingerprint === $fingerprint && $fingerprint !== '') {
                $sim = 1.0;
            } else {
                $sim = $this->compare($candidate, $row);
            }

            if ($sim > $maxSim) {
                $maxSim = $sim;
                $mostSimilarId = (int) $row->id;
            }
        }

        $originalityScore = (int) max(0, min(100, round((1.0 - $maxSim) * 100)));

        return [
            'max_similarity' => round($maxSim, 4),
            'most_similar_scenario_id' => $mostSimilarId,
            'originality_score' => $originalityScore,
            'is_duplicate' => $maxSim >= $threshold,
            'fingerprint' => $fingerprint,
        ];
    }

    /**
     * Audit every scenario in the database for compliance, similarity, and quality.
     *
     * @return array{
     *     total: int,
     *     duplicates: int,
     *     low_quality: int,
     *     safety_flagged: int,
     *     approval_eligible: int,
     *     avg_quality: float,
     *     avg_originality: float
     * }
     */
    public function auditAll(ScenarioComplianceValidator $complianceValidator, ScenarioQualityScorer $scorer): array
    {
        $scenarios = VfScenario::with('characters')->orderBy('id')->get();
        $threshold = (float) config('video_factory.max_similarity_threshold', 0.45);
        $minQuality = (int) config('video_factory.min_approval_score', 75);

        $duplicates = 0;
        $lowQuality = 0;
        $safetyFlagged = 0;
        $eligible = 0;
        $sumQuality = 0;
        $sumOriginality = 0;

        foreach ($scenarios as $scenario) {
            $simResult = $this->checkAgainstLibrary($scenario, (int) $scenario->id, $scenarios);
            $usesParody = $scenario->characters->contains(fn ($c) => (bool) $c->is_parody_archetype);
            $compliance = $complianceValidator->validate($scenario, $usesParody);
            $scoreResult = $scorer->score($scenario, $simResult['originality_score']);

            $updates = [
                'similarity_max_score' => $simResult['max_similarity'],
                'most_similar_scenario_id' => $simResult['most_similar_scenario_id'],
                'originality_score' => $simResult['originality_score'],
                'content_fingerprint' => $simResult['fingerprint'],
                'quality_score' => $scoreResult['total'],
                'quality_breakdown' => $scoreResult['breakdown'],
                'rights_safety_checked' => true,
                'rights_safety_flags' => $compliance['flags'],
                'synthetic_disclosure_required' => $compliance['synthetic_disclosure_required'],
            ];

            $isDup = $simResult['max_similarity'] >= $threshold;
            $isLow = $scoreResult['total'] < $minQuality;
            $isUnsafe = ! $compliance['passed'];

            if ($isDup) {
                $duplicates++;
            }
            if ($isLow) {
                $lowQuality++;
            }
            if ($isUnsafe) {
                $safetyFlagged++;
            }

            if ($isDup || $isLow || $isUnsafe) {
                if (in_array($scenario->status, [VideoScenarioStatus::Approved, VideoScenarioStatus::InReview, VideoScenarioStatus::Draft], true)) {
                    $updates['status'] = VideoScenarioStatus::NeedsRevision;
                }
            } else {
                $eligible++;
            }

            $scenario->updateQuietly($updates);
            $sumQuality += $scoreResult['total'];
            $sumOriginality += $simResult['originality_score'];
        }

        $total = $scenarios->count();

        return [
            'total' => $total,
            'duplicates' => $duplicates,
            'low_quality' => $lowQuality,
            'safety_flagged' => $safetyFlagged,
            'approval_eligible' => $eligible,
            'avg_quality' => $total > 0 ? round($sumQuality / $total, 1) : 0.0,
            'avg_originality' => $total > 0 ? round($sumOriginality / $total, 1) : 0.0,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, list<string>>
     */
    private function extractFieldVectors(array $data): array
    {
        $dialogues = $data['dialogues'] ?? [];
        $dialogueText = '';
        if (is_array($dialogues)) {
            $parts = [];
            foreach ($dialogues as $d) {
                $parts[] = is_array($d) ? (string) ($d['line'] ?? $d['text'] ?? '') : (string) $d;
            }
            $dialogueText = implode(' ', $parts);
        }

        return [
            'core_idea' => $this->tokenize((string) ($data['core_idea'] ?? '')),
            'plot_summary' => $this->tokenize((string) ($data['plot_summary'] ?? '')),
            'hook_opening' => $this->tokenize((string) ($data['hook_opening'] ?? '')),
            'punchline' => $this->tokenize((string) ($data['punchline'] ?? '')),
            'dialogues' => $this->tokenize($dialogueText),
            'setting' => $this->tokenize((string) ($data['location'] ?? '') . ' ' . (string) ($data['visual_style'] ?? '')),
        ];
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $text): array
    {
        $normalized = mb_strtolower($text, 'UTF-8');
        $cleaned = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $normalized) ?? $normalized;
        $rawTokens = preg_split('/\s+/u', trim($cleaned)) ?: [];

        $stopLookup = array_flip(self::STOPWORDS);
        $tokens = [];
        foreach ($rawTokens as $tok) {
            if (mb_strlen($tok, 'UTF-8') < 3 || isset($stopLookup[$tok])) {
                continue;
            }
            $tokens[] = $tok;
        }

        return $tokens;
    }

    /**
     * @param  list<string>  $tokensA
     * @param  list<string>  $tokensB
     */
    private function blendSimilarity(array $tokensA, array $tokensB): float
    {
        if ($tokensA === [] || $tokensB === []) {
            return 0.0;
        }

        $jaccard = $this->jaccard(array_unique($tokensA), array_unique($tokensB));
        $cosine = $this->cosine($tokensA, $tokensB);
        $shingleSim = $this->jaccard(
            $this->charTrigrams(implode(' ', $tokensA)),
            $this->charTrigrams(implode(' ', $tokensB))
        );

        return ($jaccard * 0.35) + ($cosine * 0.45) + ($shingleSim * 0.20);
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private function jaccard(array $a, array $b): float
    {
        if ($a === [] && $b === []) {
            return 0.0;
        }
        $setA = array_flip($a);
        $setB = array_flip($b);
        $inter = count(array_intersect_key($setA, $setB));
        $union = count($setA) + count($setB) - $inter;

        return $union > 0 ? $inter / $union : 0.0;
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private function cosine(array $a, array $b): float
    {
        $freqA = array_count_values($a);
        $freqB = array_count_values($b);
        $dot = 0.0;
        foreach ($freqA as $tok => $count) {
            if (isset($freqB[$tok])) {
                $dot += $count * $freqB[$tok];
            }
        }
        $magA = sqrt(array_sum(array_map(static fn ($c) => $c * $c, $freqA)));
        $magB = sqrt(array_sum(array_map(static fn ($c) => $c * $c, $freqB)));

        return ($magA > 0 && $magB > 0) ? ($dot / ($magA * $magB)) : 0.0;
    }

    /**
     * @return list<string>
     */
    private function charTrigrams(string $text): array
    {
        $compact = preg_replace('/\s+/u', ' ', trim($text)) ?? $text;
        $len = mb_strlen($compact, 'UTF-8');
        if ($len <= 3) {
            return $len > 0 ? [$compact] : [];
        }

        $grams = [];
        for ($i = 0; $i <= $len - 3 && $i < 160; $i++) {
            $grams[] = mb_substr($compact, $i, 3, 'UTF-8');
        }

        return array_values(array_unique($grams));
    }
}
