<?php

namespace App\Services\VideoFactory;

use App\Enums\VideoAdType;
use App\Models\VfScenario;

class ScenarioQualityScorer
{
    /**
     * Score a scenario on the 100-point rubric:
     * Hook (20) + Humor/Emotion (20) + Visual (15) + Originality (15)
     * + 15s Clarity (10) + Replay Potential (10) + Ad Relevance (5) + Grok Prompt (5)
     *
     * @param  VfScenario|array<string, mixed>  $scenario
     * @return array{total: int, breakdown: array<string, int>, meets_threshold: bool}
     */
    public function score(VfScenario|array $scenario, ?int $originalityScoreOverride = null): array
    {
        $data = $scenario instanceof VfScenario ? $scenario->toArray() : $scenario;

        $hook = $this->scoreHook($data);
        $humor = $this->scoreHumorEmotion($data);
        $visual = $this->scoreVisual($data);
        $originalityRaw = $originalityScoreOverride ?? (int) ($data['originality_score'] ?? 100);
        $originality = (int) round(max(0, min(100, $originalityRaw)) * 0.15);
        $clarity = $this->scoreClarity15s($data);
        $replay = $this->scoreReplayPotential($data);
        $adRelevance = $this->scoreAdRelevance($data);
        $grokPrompt = $this->scoreGrokPrompt($data);

        $breakdown = [
            'hook' => $hook,
            'humor_emotion' => $humor,
            'visual' => $visual,
            'originality' => $originality,
            'clarity_15s' => $clarity,
            'replay_potential' => $replay,
            'ad_relevance' => $adRelevance,
            'grok_prompt' => $grokPrompt,
        ];

        $total = array_sum($breakdown);
        $threshold = (int) config('video_factory.min_approval_score', 75);

        return [
            'total' => min(100, $total),
            'breakdown' => $breakdown,
            'meets_threshold' => $total >= $threshold,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function scoreHook(array $data): int
    {
        $points = 0;
        $hook = trim((string) ($data['hook_opening'] ?? ''));
        $len = mb_strlen($hook);

        if ($len >= 20) {
            $points += 7;
        }
        if ($len >= 55) {
            $points += 4;
        }

        $beats = is_array($data['timeline_beats'] ?? null) ? $data['timeline_beats'] : [];
        if ($beats !== [] && isset($beats[0]['range'])) {
            $range = (string) $beats[0]['range'];
            if (preg_match('/^0\s*[-–]\s*[123]/', $range) === 1) {
                $points += 5;
            }
        }

        if (preg_match('/(close-up|smash|snap|sudden|freeze|drops|alarm|slams|whispers|stares|explodes|macro|drone|zoom|cut|резк|крупн|внезап|замирает|врывается)/iu', $hook . ' ' . ($data['camera_movement'] ?? '')) === 1) {
            $points += 4;
        }

        return min(20, $points);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function scoreHumorEmotion(array $data): int
    {
        $points = 0;
        if (mb_strlen(trim((string) ($data['humor_style'] ?? ''))) >= 4) {
            $points += 4;
        }
        if (mb_strlen(trim((string) ($data['emotional_effect'] ?? ''))) >= 6) {
            $points += 4;
        }

        $punchlineLen = mb_strlen(trim((string) ($data['punchline'] ?? '')));
        if ($punchlineLen >= 25) {
            $points += 4;
        }
        if ($punchlineLen >= 55) {
            $points += 3;
        }

        $dialogues = is_array($data['dialogues'] ?? null) ? $data['dialogues'] : [];
        $structure = (string) ($data['structure_type'] ?? '');
        if ($dialogues !== [] || $structure === 'visual_silent' || mb_strlen(trim((string) ($data['sound_effects'] ?? ''))) >= 15) {
            $points += 5;
        }

        return min(20, $points);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function scoreVisual(array $data): int
    {
        $points = 0;
        foreach (['visual_style', 'camera_movement', 'lighting', 'color_palette', 'location'] as $field) {
            $len = mb_strlen(trim((string) ($data[$field] ?? '')));
            if ($len >= 20) {
                $points += 3;
            } elseif ($len >= 8) {
                $points += 2;
            }
        }

        return min(15, $points);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function scoreClarity15s(array $data): int
    {
        $points = 0;
        $beats = is_array($data['timeline_beats'] ?? null) ? $data['timeline_beats'] : [];
        if (count($beats) >= 3) {
            $points += 4;
        }

        $lastBeatRange = $beats !== [] ? (string) ($beats[count($beats) - 1]['range'] ?? '') : '';
        if (str_contains($lastBeatRange, '15')) {
            $points += 3;
        }

        $wordCount = $this->countDialogueWords($data['dialogues'] ?? []);
        if ($wordCount <= 42) {
            $points += 3;
        } elseif ($wordCount <= 60) {
            $points += 1;
        }

        return min(10, $points);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function scoreReplayPotential(array $data): int
    {
        $points = 0;
        $finalFrame = trim((string) ($data['final_frame'] ?? ''));
        if (mb_strlen($finalFrame) >= 25) {
            $points += 4;
        }

        $structure = (string) ($data['structure_type'] ?? '');
        if (in_array($structure, ['seamless_loop', 'unexpected_twist', 'genre_shift', 'surreal_ending', 'cold_open', 'visual_silent', 'classic_5_beat'], true)) {
            $points += 3;
        }

        $combined = strtolower($finalFrame . ' ' . ($data['punchline'] ?? '') . ' ' . ($data['music_mood'] ?? ''));
        if (preg_match('/(loop|cut to black|smash cut|freeze|twist|reveal|callback|callback|beat drop|silence|zoom|match cut|again|still|repeat|повтор|цикл|твист|затемнен|финал)/i', $combined) === 1) {
            $points += 3;
        }

        return min(10, $points);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function scoreAdRelevance(array $data): int
    {
        $adType = $data['ad_integration_type'] ?? VideoAdType::ViralEntertainment->value;
        if ($adType instanceof VideoAdType) {
            $adType = $adType->value;
        }

        $details = trim((string) ($data['ad_integration_details'] ?? ''));
        $cta = trim((string) ($data['cta'] ?? ''));
        $productFocus = trim((string) ($data['product_focus'] ?? ''));

        return match ($adType) {
            VideoAdType::ViralEntertainment->value => (mb_strlen($details) >= 15 && ! str_contains(strtolower($data['grok_prompt'] ?? ''), 'buy now at vaultkey')) ? 5 : 3,
            VideoAdType::SoftIntegration->value => (mb_strlen($details) >= 20 && $productFocus !== '') ? 5 : 3,
            VideoAdType::DirectPromotion->value => (mb_strlen($details) >= 20 && $productFocus !== '' && $cta !== '') ? 5 : 2,
            default => 3,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function scoreGrokPrompt(array $data): int
    {
        $prompt = strtolower(trim((string) ($data['grok_prompt'] ?? '')));
        if ($prompt === '') {
            return 0;
        }

        $points = 0;
        if (str_contains($prompt, '9:16')) {
            $points += 1;
        }
        if (preg_match('/\b15[\s-]*(second|sec|s)\b/', $prompt) === 1) {
            $points += 1;
        }
        if (mb_strlen($prompt) >= 500) {
            $points += 1;
        }
        if (preg_match('/(camera|lens|dolly|handheld|pan|tracking|shot|close-up)/', $prompt) === 1
            && preg_match('/(lighting|light|neon|sunlight|daylight|shadow|glow)/', $prompt) === 1) {
            $points += 1;
        }

        $hasDialogues = is_array($data['dialogues'] ?? null) && count($data['dialogues']) > 0;
        $hasAudio = preg_match('/(sound|sfx|music|audio|ambience|beat|silence)/', $prompt) === 1;
        $hasLipSync = ! $hasDialogues || preg_match('/(lip[- ]sync|speaks|says|dialogue|voice)/', $prompt) === 1;
        if ($hasAudio && $hasLipSync) {
            $points += 1;
        }

        return min(5, $points);
    }

    private function countDialogueWords(mixed $dialogues): int
    {
        if (! is_array($dialogues)) {
            return 0;
        }

        $total = 0;
        foreach ($dialogues as $entry) {
            $line = is_array($entry) ? (string) ($entry['line'] ?? $entry['text'] ?? '') : (string) $entry;
            $line = trim($line);
            if ($line !== '') {
                $total += count(preg_split('/\s+/u', $line) ?: []);
            }
        }

        return $total;
    }
}
