<?php

namespace App\Services\VideoFactory;

use App\Models\VfScenario;
use Illuminate\Support\Collection;

class ScenarioExportService
{
    /**
     * Export pure standalone Grok Imagine Prompt with zero extra commentary.
     */
    public function toStandaloneGrokPrompt(VfScenario $scenario): string
    {
        return trim($scenario->grok_prompt);
    }

    /**
     * @param  Collection<int, VfScenario>  $scenarios
     */
    public function toCombinedGrokPromptsTxt(Collection $scenarios): string
    {
        $chunks = [];
        foreach ($scenarios as $scenario) {
            $chunks[] = "=== {$scenario->code} | {$scenario->title} ===\n"
                . trim($scenario->grok_prompt)
                . ($scenario->negative_prompt ? "\n\nNEGATIVE: " . trim($scenario->negative_prompt) : '');
        }

        return implode("\n\n" . str_repeat('-', 72) . "\n\n", $chunks) . "\n";
    }

    public function toTxt(VfScenario $scenario): string
    {
        $scenario->loadMissing(['category', 'genre', 'audience', 'characters']);
        $beats = collect($scenario->timeline_beats ?? [])
            ->map(fn ($b) => "  [{$b['range']}s] {$b['beat']}: {$b['action']}" . (! empty($b['audio']) ? " | Audio: {$b['audio']}" : ''))
            ->implode("\n");
        $dialogues = collect($scenario->dialogues ?? [])
            ->map(fn ($d) => "  {$d['speaker']} ({$d['delivery']}): \"{$d['line']}\"")
            ->implode("\n");
        $hashtags = implode(' ', $scenario->yt_hashtags ?? []);

        return trim(<<<TXT
VAULTKEY DIGITAL — AI VIDEO FACTORY SCENARIO
========================================================================
ID: {$scenario->code}
TITLE: {$scenario->title}
CATEGORY: {$scenario->category?->name} ({$scenario->category?->code})
GENRE: {$scenario->genre?->name}
AUDIENCE: {$scenario->audience?->name} | AGE: {$scenario->age_segment}
GEOGRAPHY: {$scenario->geography} | LANGUAGE: {$scenario->language_code} (Dialogue: {$scenario->dialogue_language})
AD INTEGRATION: {$scenario->ad_integration_type->label()} | PRODUCT: {$scenario->product_focus}
STATUS: {$scenario->status->label()} | QUALITY: {$scenario->quality_score}/100 | ORIGINALITY: {$scenario->originality_score}/100
HUMOR: {$scenario->humor_style} | EMOTION: {$scenario->emotional_effect}
STRUCTURE: {$scenario->structure_type} | FORMAT: {$scenario->publish_format}

CORE IDEA:
{$scenario->core_idea}

PLOT SUMMARY:
{$scenario->plot_summary}

SECOND-BY-SECOND TIMELINE:
{$beats}

CHARACTERS: {$scenario->characters_summary}
APPEARANCE: {$scenario->character_appearance}
WARDROBE: {$scenario->wardrobe}
LOCATION: {$scenario->location}
VISUAL STYLE: {$scenario->visual_style}
CAMERA: {$scenario->camera_movement}
LIGHTING: {$scenario->lighting}
COLOR PALETTE: {$scenario->color_palette}

DIALOGUES:
{$dialogues}

SFX: {$scenario->sound_effects}
MUSIC MOOD: {$scenario->music_mood}

HOOK (0-2s): {$scenario->hook_opening}
PUNCHLINE: {$scenario->punchline}
FINAL FRAME: {$scenario->final_frame}
CTA: {$scenario->cta}

GROK IMAGINE PROMPT:
{$scenario->grok_prompt}

NEGATIVE PROMPT:
{$scenario->negative_prompt}

YOUTUBE SHORTS PACK:
Title: {$scenario->yt_title}
Description: {$scenario->yt_description}
Hashtags: {$hashtags}
Pinned Comment: {$scenario->yt_pinned_comment}
Channel Language: {$scenario->yt_channel_language} | Category: {$scenario->yt_category}
Series: {$scenario->series_name}
TXT);
    }

    public function toMarkdown(VfScenario $scenario): string
    {
        $scenario->loadMissing(['category', 'genre', 'audience', 'characters']);
        $beats = collect($scenario->timeline_beats ?? [])
            ->map(fn ($b) => "| `{$b['range']}s` | {$b['beat']} | {$b['action']} | " . ($b['audio'] ?? '—') . ' |')
            ->implode("\n");
        $dialogues = collect($scenario->dialogues ?? [])
            ->map(fn ($d) => "- **{$d['speaker']}** *({$d['delivery']})*: \"{$d['line']}\"")
            ->implode("\n");
        $hashtags = implode(' ', $scenario->yt_hashtags ?? []);

        return trim(<<<MD
# {$scenario->code} — {$scenario->title}

| Field | Value |
| :--- | :--- |
| **Category** | {$scenario->category?->name} (`{$scenario->category?->code}`) |
| **Genre** | {$scenario->genre?->name} |
| **Audience** | {$scenario->audience?->name} (`{$scenario->age_segment}`) |
| **Language / Geo** | `{$scenario->language_code}` / {$scenario->geography} |
| **Ad Integration** | {$scenario->ad_integration_type->label()} ({$scenario->product_focus}) |
| **Quality / Originality** | **{$scenario->quality_score}/100** · **{$scenario->originality_score}/100** |
| **Status** | `{$scenario->status->value}` |

## Core Idea & Plot
**Core Idea:** {$scenario->core_idea}

**Plot:** {$scenario->plot_summary}

## Second-by-Second Direction ({$scenario->structure_type})
| Time | Beat | Action | Audio |
| :--- | :--- | :--- | :--- |
{$beats}

## Production Specs
- **Characters:** {$scenario->characters_summary}
- **Appearance:** {$scenario->character_appearance}
- **Wardrobe:** {$scenario->wardrobe}
- **Location:** {$scenario->location}
- **Visual Style:** {$scenario->visual_style}
- **Camera:** {$scenario->camera_movement}
- **Lighting:** {$scenario->lighting}
- **Color Palette:** {$scenario->color_palette}
- **SFX:** {$scenario->sound_effects}
- **Music Mood:** {$scenario->music_mood}

## Dialogue
{$dialogues}

## Grok Imagine Prompt
```text
{$scenario->grok_prompt}
```

## Negative Prompt
```text
{$scenario->negative_prompt}
```

## YouTube Shorts Pack
- **Title:** {$scenario->yt_title}
- **Description:** {$scenario->yt_description}
- **Hashtags:** {$hashtags}
- **Pinned Comment:** {$scenario->yt_pinned_comment}
- **CTA:** {$scenario->cta}
MD);
    }

    /**
     * @param  VfScenario|Collection<int, VfScenario>  $input
     */
    public function toJson(VfScenario|Collection $input): string
    {
        if ($input instanceof VfScenario) {
            $input->loadMissing(['category', 'genre', 'audience', 'characters']);
            $payload = $this->serializeScenario($input);
        } else {
            $input->loadMissing(['category', 'genre', 'audience', 'characters']);
            $payload = $input->map(fn (VfScenario $s) => $this->serializeScenario($s))->values()->all();
        }

        return (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  Collection<int, VfScenario>  $scenarios
     */
    public function toCsv(Collection $scenarios): string
    {
        $scenarios->loadMissing(['category', 'genre', 'audience']);
        $handle = fopen('php://temp', 'r+');
        // UTF-8 BOM for Excel compatibility across RU/AR/FA/ZH/TR
        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, [
            'Code', 'Title', 'Category', 'Genre', 'Audience', 'Age Segment', 'Geography',
            'Language', 'Humor Style', 'Emotional Effect', 'Structure', 'Ad Type',
            'Product Focus', 'Status', 'Quality Score', 'Originality Score', 'Similarity Max',
            'Safety Flags', 'Synthetic Disclosure', 'Batch', 'Series', 'Hook', 'Punchline',
            'CTA', 'YT Title', 'YT Hashtags', 'Grok Prompt', 'Negative Prompt',
        ]);

        foreach ($scenarios as $s) {
            fputcsv($handle, [
                $s->code,
                $s->title,
                $s->category?->name,
                $s->genre?->name,
                $s->audience?->name,
                $s->age_segment,
                $s->geography,
                $s->language_code,
                $s->humor_style,
                $s->emotional_effect,
                $s->structure_type,
                $s->ad_integration_type->value,
                $s->product_focus,
                $s->status->value,
                $s->quality_score,
                $s->originality_score,
                $s->similarity_max_score,
                implode('; ', $s->rights_safety_flags ?? []),
                $s->synthetic_disclosure_required ? 'yes' : 'no',
                $s->batch_number,
                $s->series_name,
                $s->hook_opening,
                $s->punchline,
                $s->cta,
                $s->yt_title,
                implode(' ', $s->yt_hashtags ?? []),
                $s->grok_prompt,
                $s->negative_prompt,
            ]);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeScenario(VfScenario $s): array
    {
        return [
            'code' => $s->code,
            'title' => $s->title,
            'category' => $s->category?->slug,
            'category_code' => $s->category?->code,
            'genre' => $s->genre?->slug,
            'audience' => $s->audience?->slug,
            'age_segment' => $s->age_segment,
            'geography' => $s->geography,
            'language_code' => $s->language_code,
            'dialogue_language' => $s->dialogue_language,
            'adaptable_languages' => $s->adaptable_languages,
            'humor_style' => $s->humor_style,
            'emotional_effect' => $s->emotional_effect,
            'core_idea' => $s->core_idea,
            'plot_summary' => $s->plot_summary,
            'structure_type' => $s->structure_type,
            'timeline_beats' => $s->timeline_beats,
            'characters' => $s->characters->pluck('code')->values()->all(),
            'characters_summary' => $s->characters_summary,
            'character_appearance' => $s->character_appearance,
            'wardrobe' => $s->wardrobe,
            'location' => $s->location,
            'visual_style' => $s->visual_style,
            'camera_movement' => $s->camera_movement,
            'lighting' => $s->lighting,
            'color_palette' => $s->color_palette,
            'dialogues' => $s->dialogues,
            'sound_effects' => $s->sound_effects,
            'music_mood' => $s->music_mood,
            'hook_opening' => $s->hook_opening,
            'punchline' => $s->punchline,
            'final_frame' => $s->final_frame,
            'cta' => $s->cta,
            'grok_prompt' => $s->grok_prompt,
            'negative_prompt' => $s->negative_prompt,
            'publish_format' => $s->publish_format,
            'yt_title' => $s->yt_title,
            'yt_alt_titles' => $s->yt_alt_titles,
            'yt_description' => $s->yt_description,
            'yt_hashtags' => $s->yt_hashtags,
            'yt_keywords' => $s->yt_keywords,
            'yt_pinned_comment' => $s->yt_pinned_comment,
            'yt_channel_language' => $s->yt_channel_language,
            'yt_category' => $s->yt_category,
            'series_name' => $s->series_name,
            'ad_integration_type' => $s->ad_integration_type->value,
            'ad_integration_details' => $s->ad_integration_details,
            'product_focus' => $s->product_focus,
            'status' => $s->status->value,
            'quality_score' => $s->quality_score,
            'originality_score' => $s->originality_score,
            'similarity_max_score' => $s->similarity_max_score,
            'quality_breakdown' => $s->quality_breakdown,
            'rights_safety_flags' => $s->rights_safety_flags,
            'synthetic_disclosure_required' => $s->synthetic_disclosure_required,
            'batch_number' => $s->batch_number,
        ];
    }
}
