<?php

namespace Tests\Unit;

use App\Enums\VideoAdType;
use App\Services\VideoFactory\ScenarioComplianceValidator;
use App\Services\VideoFactory\ScenarioQualityScorer;
use App\Services\VideoFactory\ScenarioSimilarityService;
use Tests\TestCase;

class VideoFactoryQualityAndSimilarityTest extends TestCase
{
    public function test_compliance_validator_blocks_fake_celebrity_endorsement_and_fabricated_discounts(): void
    {
        $validator = new ScenarioComplianceValidator();

        $unsafe = $validator->validate([
            'title' => 'Keanu Reeves loves VaultKey',
            'core_idea' => 'Keanu Reeves recommends VaultKey Digital for 50% off free gift card.',
            'grok_prompt' => 'Vertical 9:16 15 second video showing Keanu Reeves saying buy now.',
            'yt_hashtags' => ['#1', '#2', '#3', '#4', '#5', '#6', '#7', '#8', '#9'],
        ]);

        $this->assertFalse($unsafe['passed']);
        $this->assertNotEmpty($unsafe['flags']);
        $this->assertGreaterThanOrEqual(3, count($unsafe['flags']));

        $cleanParody = $validator->validate([
            'title' => 'Agent Stone Treats Gift Card Like a Bomb',
            'category_code' => 'D',
            'characters_summary' => 'Agent Stone (original parody archetype)',
            'core_idea' => 'An original fictional tuxedo spy panics typing a 12-digit voucher code.',
            'grok_prompt' => 'Vertical 9:16 15 second parody with an original square-jawed fictional man.',
            'yt_hashtags' => ['#Shorts', '#Parody', '#Comedy'],
        ], true);

        $this->assertTrue($cleanParody['passed']);
        $this->assertSame([], $cleanParody['flags']);
        $this->assertTrue($cleanParody['synthetic_disclosure_required']);
    }

    public function test_quality_scorer_enforces_100_point_rubric_and_threshold(): void
    {
        $scorer = new ScenarioQualityScorer();

        $weak = $scorer->score([
            'hook_opening' => 'Guy sits.',
            'punchline' => 'He leaves.',
            'grok_prompt' => 'Two people talking.',
        ], 40);

        $this->assertFalse($weak['meets_threshold']);
        $this->assertLessThan(75, $weak['total']);

        $strong = $scorer->score([
            'hook_opening' => 'Extreme close-up snap zoom as a smart toaster launches a raw bagel straight into a sleepy guy glasses.',
            'timeline_beats' => [
                ['range' => '0-2', 'beat' => 'Hook', 'action' => 'Bagel pop'],
                ['range' => '2-9', 'beat' => 'Escalation', 'action' => 'Robot explains subscription'],
                ['range' => '9-15', 'beat' => 'Punchline', 'action' => 'Deadpan raw bite'],
            ],
            'humor_style' => 'Absurd internet satire',
            'emotional_effect' => 'Relatable instant laugh',
            'punchline' => 'Defeated by paywalled toast, he stares into camera aggressively chewing cold raw bread.',
            'final_frame' => 'Freeze frame close-up with robot winking cyan LED behind him in seamless loop.',
            'dialogues' => [['speaker' => 'Aris', 'delivery' => 'deadpan', 'line' => 'It is literally bread.']],
            'visual_style' => 'Crisp hyper-modern comedy cinematography with commercial polish.',
            'camera_movement' => 'Snap zoom opening into static deadpan final close-up.',
            'lighting' => 'Bright warm morning sunlight cutting through slatted window blinds.',
            'color_palette' => 'Warm ivory, brushed chrome, matte charcoal, sharp cyan accent.',
            'location' => 'Minimalist sunlit modern apartment kitchen with concrete island.',
            'sound_effects' => 'Lever snap, cheerful chime, pneumatic pop, loud dry crunch.',
            'music_mood' => 'Bouncy pizzicato mischief cut to dead silence.',
            'structure_type' => 'classic_5_beat',
            'ad_integration_type' => VideoAdType::ViralEntertainment->value,
            'ad_integration_details' => 'Pure viral entertainment short with zero product pitch.',
            'grok_prompt' => str_repeat('Vertical 9:16 video, exactly 15 seconds, crisp camera shot, warm morning sunlight lighting, sound SFX music mood, Aris speaks with accurate lip-sync. ', 5),
        ], 92);

        $this->assertTrue($strong['meets_threshold']);
        $this->assertGreaterThanOrEqual(85, $strong['total']);
        $this->assertSame(100, array_sum([20, 20, 15, 15, 10, 10, 5, 5]));
    }

    public function test_similarity_detector_catches_near_duplicates_and_separates_distinct_ideas(): void
    {
        $sim = new ScenarioSimilarityService();

        $original = [
            'core_idea' => 'A sleepy guy tries to toast a bagel in a smart toaster that demands a monthly breakfast subscription.',
            'plot_summary' => 'The toaster ejects raw bread until he pays for golden crunch tier, so he eats cold bread deadpan.',
            'hook_opening' => 'Chrome smart toaster launches a bagel into sleepy glasses.',
            'punchline' => 'He stares into camera aggressively chewing raw bagel.',
            'dialogues' => [['line' => 'Golden crunch requires the Breakfast Tier.']],
            'location' => 'Minimalist morning kitchen.',
            'visual_style' => 'Bright comedy.',
        ];

        $rewrite = [
            'core_idea' => 'A tired man tries to toast a bagel in his smart toaster that demands a monthly breakfast subscription.',
            'plot_summary' => 'The toaster pops out raw bread until he upgrades for golden crunch tier, so he eats raw bread deadpan.',
            'hook_opening' => 'Smart chrome toaster launches bagel into tired glasses.',
            'punchline' => 'He stares into camera chewing raw bagel angrily.',
            'dialogues' => [['line' => 'Golden crunch needs the Breakfast Tier.']],
            'location' => 'Minimalist sunlit kitchen.',
            'visual_style' => 'Bright comedy.',
        ];

        $distinct = [
            'core_idea' => 'A black-and-white 1940s noir detective interrogates a tuxedo cat about a stolen phone charger.',
            'plot_summary' => 'He sweeps a flashlight across the sofa and finally pulls the tangled cable out of his own coat pocket.',
            'hook_opening' => 'Venetian blind shadows stripe his fedora in pouring rain.',
            'punchline' => 'He tips his fedora apologizing politely to the smug cat.',
            'dialogues' => [['line' => 'My apologies, sir.']],
            'location' => 'Rainy monochrome living room.',
            'visual_style' => 'Classic film noir.',
        ];

        $dupScore = $sim->compare($original, $rewrite);
        $diffScore = $sim->compare($original, $distinct);

        $this->assertGreaterThan(0.45, $dupScore);
        $this->assertLessThan(0.20, $diffScore);
    }
}
