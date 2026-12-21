<?php

namespace App\Services\VideoFactory;

use App\Models\VfScenario;

class ScenarioComplianceValidator
{
    /**
     * @var list<string>
     */
    private const BLOCKED_CELEBRITY_NAMES = [
        'tom cruise', 'keanu reeves', 'ryan reynolds', 'dwayne johnson', 'the rock',
        'leonardo dicaprio', 'brad pitt', 'will smith', 'jackie chan', 'robert downey',
        'scarlett johansson', 'margot robbie', 'jason statham', 'arnold schwarzenegger',
        'jim carrey', 'eddie murphy', 'kevin hart', 'morgan freeman', 'samuel l. jackson',
        'samuel jackson', 'al pacino', 'robert de niro', 'johnny depp', 'chris hemsworth',
        'benedict cumberbatch', 'christopher nolan', 'quentin tarantino', 'vin diesel',
    ];

    /**
     * @var list<string>
     */
    private const FABRICATED_CLAIM_PATTERNS = [
        '/\b\d{1,2}\s*%\s*off\b/i',
        '/\bскидк[аи]\s+\d{1,2}\s*%/iu',
        '/\bfree\s+gift\s*card\b/i',
        '/\bбесплатн[а-я]+\s+(карт|код|ключ)/iu',
        '/\bguaranteed\s+cheapest\b/i',
        '/\bcheapest\s+price\s+guaranteed\b/i',
        '/\bсамая\s+низкая\s+цена\s+гарант/iu',
        '/\b100%\s+free\b/i',
        '/\blifetime\s+free\b/i',
        '/\bdouble\s+your\s+money\b/i',
    ];

    /**
     * @var list<string>
     */
    private const ENDORSEMENT_KEYWORDS = [
        'recommends', 'endorses', 'uses vaultkey', 'loves vaultkey', 'sponsored by',
        'officially partners', 'рекомендует vaultkey', 'пользуется vaultkey', 'официально советует',
    ];

    /**
     * @param  VfScenario|array<string, mixed>  $scenario
     * @param  bool  $usesParodyArchetype
     * @return array{passed: bool, flags: list<string>, synthetic_disclosure_required: bool}
     */
    public function validate(VfScenario|array $scenario, bool $usesParodyArchetype = false): array
    {
        $data = $scenario instanceof VfScenario ? $scenario->toArray() : $scenario;

        $flags = [];
        $fullText = strtolower(implode(' ', array_filter([
            (string) ($data['title'] ?? ''),
            (string) ($data['core_idea'] ?? ''),
            (string) ($data['plot_summary'] ?? ''),
            (string) ($data['characters_summary'] ?? ''),
            (string) ($data['grok_prompt'] ?? ''),
            (string) ($data['yt_title'] ?? ''),
            (string) ($data['yt_description'] ?? ''),
            (string) ($data['ad_integration_details'] ?? ''),
            (string) ($data['cta'] ?? ''),
            $this->flattenDialogues($data['dialogues'] ?? []),
        ])));

        $mentionsBrand = str_contains($fullText, 'vaultkey');
        $hasEndorsementWord = false;
        foreach (self::ENDORSEMENT_KEYWORDS as $kw) {
            if (str_contains($fullText, $kw)) {
                $hasEndorsementWord = true;
                break;
            }
        }

        foreach (self::BLOCKED_CELEBRITY_NAMES as $celeb) {
            if (str_contains($fullText, $celeb)) {
                if ($mentionsBrand || $hasEndorsementWord) {
                    $flags[] = "Possible unauthorized real celebrity endorsement involving '{$celeb}'. Use an original parody archetype instead.";
                } else {
                    $flags[] = "References real celebrity name '{$celeb}'. Replace with an original fictional character or genre archetype.";
                }
            }
        }

        foreach (self::FABRICATED_CLAIM_PATTERNS as $pattern) {
            if (preg_match($pattern, $fullText) === 1) {
                $flags[] = 'Contains potential fabricated discount, price, or guarantee claim matching: ' . $pattern;
            }
        }

        $hashtags = is_array($data['yt_hashtags'] ?? null) ? $data['yt_hashtags'] : [];
        if (count($hashtags) > 8) {
            $flags[] = 'Too many YouTube hashtags (' . count($hashtags) . '). Keep hashtags focused (3–8 max).';
        }

        $grokPrompt = (string) ($data['grok_prompt'] ?? '');
        if (preg_match('/(overlay|render|display)\s+(long\s+)?(paragraph|sentence|text\s+wall|full\s+url)/i', $grokPrompt) === 1) {
            $flags[] = 'Grok prompt asks to render long in-frame text; move titles/URLs/logos to post-production.';
        }

        $isParodyCategory = str_contains(strtolower((string) ($data['category_code'] ?? '')), 'd')
            || str_contains(strtolower((string) ($data['characters_summary'] ?? '')), 'parody archetype')
            || str_contains(strtolower((string) ($data['humor_style'] ?? '')), 'parody');

        $syntheticDisclosureRequired = $usesParodyArchetype
            || $isParodyCategory
            || (bool) ($data['synthetic_disclosure_required'] ?? false);

        return [
            'passed' => $flags === [],
            'flags' => array_values(array_unique($flags)),
            'synthetic_disclosure_required' => $syntheticDisclosureRequired,
        ];
    }

    /**
     * @param  mixed  $dialogues
     */
    private function flattenDialogues(mixed $dialogues): string
    {
        if (! is_array($dialogues)) {
            return is_string($dialogues) ? $dialogues : '';
        }

        $parts = [];
        foreach ($dialogues as $entry) {
            if (is_array($entry)) {
                $parts[] = (string) ($entry['line'] ?? $entry['text'] ?? '');
            } elseif (is_string($entry)) {
                $parts[] = $entry;
            }
        }

        return implode(' ', $parts);
    }
}
