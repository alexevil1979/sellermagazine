<?php

namespace App\Filament\Resources;

use App\Enums\VideoAdType;
use App\Enums\VideoScenarioStatus;
use App\Filament\Resources\VfScenarioResource\Pages;
use App\Models\VfLanguage;
use App\Models\VfScenario;
use App\Services\VideoFactory\ScenarioExportService;
use App\Services\VideoFactory\ScenarioVariantService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VfScenarioResource extends Resource
{
    protected static ?string $model = VfScenario::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.video_factory');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.vf_scenarios.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.vf_scenarios.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.vf_scenarios.plural');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Scenario Details')
                ->columnSpanFull()
                ->tabs([
                    Forms\Components\Tabs\Tab::make('Core & Targeting')
                        ->columns(3)
                        ->schema([
                            Forms\Components\TextInput::make('code')->required()->unique(ignoreRecord: true)->maxLength(40),
                            Forms\Components\TextInput::make('title')->required()->maxLength(200)->columnSpan(2),
                            Forms\Components\Select::make('vf_category_id')
                                ->relationship('category', 'name')
                                ->required()->searchable()->preload(),
                            Forms\Components\Select::make('vf_genre_id')
                                ->relationship('genre', 'name')
                                ->required()->searchable()->preload(),
                            Forms\Components\Select::make('vf_audience_id')
                                ->relationship('audience', 'name')
                                ->required()->searchable()->preload(),
                            Forms\Components\Select::make('vf_campaign_id')
                                ->relationship('campaign', 'name')
                                ->searchable()->preload(),
                            Forms\Components\TextInput::make('age_segment')->maxLength(40)->placeholder('18-24 / 25-34 / 35-44 / 45+'),
                            Forms\Components\TextInput::make('geography')->maxLength(120)->placeholder('Global / CIS / Turkey / MENA'),
                            Forms\Components\Select::make('language_code')
                                ->options(fn () => VfLanguage::pluck('name', 'code')->all() ?: ['en' => 'English'])
                                ->default('en')->required(),
                            Forms\Components\TextInput::make('dialogue_language')->default('en')->maxLength(10),
                            Forms\Components\TagsInput::make('adaptable_languages')->placeholder('en, ru, tr, ar, fa, zh'),
                            Forms\Components\TextInput::make('humor_style')->maxLength(100),
                            Forms\Components\TextInput::make('emotional_effect')->maxLength(120),
                            Forms\Components\Select::make('structure_type')
                                ->options([
                                    'classic_5_beat' => 'Classic 5-Beat',
                                    'cold_open' => 'Cold Open',
                                    'visual_silent' => 'Visual / Silent',
                                    'unexpected_twist' => 'Unexpected Twist',
                                    'genre_shift' => 'Genre Shift',
                                    'surreal_ending' => 'Surreal Ending',
                                    'seamless_loop' => 'Seamless Loop',
                                ])->default('classic_5_beat')->required(),
                            Forms\Components\Select::make('characters')
                                ->relationship('characters', 'name')
                                ->multiple()->preload()->searchable()->columnSpan(2),
                            Forms\Components\TextInput::make('series_name')->maxLength(120),
                        ]),

                    Forms\Components\Tabs\Tab::make('Story & Timeline')
                        ->columns(2)
                        ->schema([
                            Forms\Components\Textarea::make('core_idea')->required()->rows(3)->columnSpanFull(),
                            Forms\Components\Textarea::make('plot_summary')->required()->rows(4)->columnSpanFull(),
                            Forms\Components\Textarea::make('hook_opening')->label('Hook (0–2s)')->required()->rows(2),
                            Forms\Components\Textarea::make('punchline')->required()->rows(2),
                            Forms\Components\Textarea::make('final_frame')->required()->rows(2),
                            Forms\Components\TextInput::make('cta')->maxLength(255),
                            Forms\Components\Repeater::make('timeline_beats')
                                ->label('Second-by-Second Direction (0–15s)')
                                ->columnSpanFull()
                                ->columns(4)
                                ->schema([
                                    Forms\Components\TextInput::make('range')->placeholder('0-2')->required(),
                                    Forms\Components\TextInput::make('beat')->placeholder('Hook')->required(),
                                    Forms\Components\TextInput::make('action')->required()->columnSpan(2),
                                    Forms\Components\TextInput::make('audio')->columnSpanFull(),
                                ]),
                            Forms\Components\Repeater::make('dialogues')
                                ->columnSpanFull()
                                ->columns(3)
                                ->schema([
                                    Forms\Components\TextInput::make('speaker')->required(),
                                    Forms\Components\TextInput::make('delivery')->required(),
                                    Forms\Components\TextInput::make('line')->required(),
                                ]),
                        ]),

                    Forms\Components\Tabs\Tab::make('Visuals & Audio')
                        ->columns(2)
                        ->schema([
                            Forms\Components\Textarea::make('characters_summary')->rows(2),
                            Forms\Components\Textarea::make('character_appearance')->rows(2),
                            Forms\Components\Textarea::make('wardrobe')->rows(2),
                            Forms\Components\Textarea::make('location')->required()->rows(2),
                            Forms\Components\Textarea::make('visual_style')->required()->rows(2),
                            Forms\Components\Textarea::make('camera_movement')->required()->rows(2),
                            Forms\Components\Textarea::make('lighting')->required()->rows(2),
                            Forms\Components\Textarea::make('color_palette')->required()->rows(2),
                            Forms\Components\Textarea::make('sound_effects')->rows(2),
                            Forms\Components\Textarea::make('music_mood')->rows(2),
                        ]),

                    Forms\Components\Tabs\Tab::make('Grok Imagine Prompt')
                        ->schema([
                            Forms\Components\Textarea::make('grok_prompt')
                                ->label('Standalone Grok Imagine Prompt (9:16, 15s)')
                                ->required()
                                ->rows(12),
                            Forms\Components\Textarea::make('negative_prompt')
                                ->label('Negative Prompt / Generation Constraints')
                                ->rows(3),
                            Forms\Components\TextInput::make('publish_format')->default('YouTube Shorts 9:16 (15s)'),
                        ]),

                    Forms\Components\Tabs\Tab::make('YouTube Shorts Pack')
                        ->columns(2)
                        ->schema([
                            Forms\Components\TextInput::make('yt_title')->required()->maxLength(160)->columnSpanFull(),
                            Forms\Components\TagsInput::make('yt_alt_titles')->label('Alternative Titles')->columnSpanFull(),
                            Forms\Components\Textarea::make('yt_description')->rows(3)->columnSpanFull(),
                            Forms\Components\TagsInput::make('yt_hashtags')->label('Hashtags (3–8 max)'),
                            Forms\Components\TagsInput::make('yt_keywords')->label('SEO Keywords'),
                            Forms\Components\TextInput::make('yt_pinned_comment')->maxLength(500)->columnSpanFull(),
                            Forms\Components\TextInput::make('yt_channel_language')->default('en')->maxLength(10),
                            Forms\Components\TextInput::make('yt_category')->default('Entertainment')->maxLength(80),
                        ]),

                    Forms\Components\Tabs\Tab::make('Ad Integration & QA')
                        ->columns(3)
                        ->schema([
                            Forms\Components\Select::make('ad_integration_type')
                                ->options(collect(VideoAdType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()]))
                                ->required()->default(VideoAdType::ViralEntertainment->value),
                            Forms\Components\TextInput::make('product_focus')->maxLength(80)->placeholder('playstation / steam / esim / gift-cards'),
                            Forms\Components\Select::make('product_id')
                                ->relationship('product', 'sku')
                                ->searchable()->preload(),
                            Forms\Components\Textarea::make('ad_integration_details')->rows(3)->columnSpanFull(),
                            Forms\Components\Select::make('status')
                                ->options(collect(VideoScenarioStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                                ->default(VideoScenarioStatus::Draft->value)->required(),
                            Forms\Components\TextInput::make('quality_score')->numeric()->disabled(),
                            Forms\Components\TextInput::make('originality_score')->numeric()->disabled(),
                            Forms\Components\TextInput::make('similarity_max_score')->numeric()->disabled(),
                            Forms\Components\TextInput::make('batch_number')->numeric()->default(1),
                            Forms\Components\Toggle::make('synthetic_disclosure_required')->label('Parody / Synthetic Disclosure'),
                            Forms\Components\Placeholder::make('safety_flags_display')
                                ->label('Compliance Flags')
                                ->columnSpanFull()
                                ->content(fn (?VfScenario $record) => empty($record?->rights_safety_flags)
                                    ? 'Clean — zero safety or rights flags.'
                                    : implode(' | ', $record->rights_safety_flags)),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->searchable()->sortable()->copyable(),
                Tables\Columns\TextColumn::make('title')->searchable()->limit(36)->wrap(),
                Tables\Columns\TextColumn::make('category.code')->label('Cat')->badge()->sortable(),
                Tables\Columns\TextColumn::make('genre.name')->label('Genre')->limit(20)->toggleable(),
                Tables\Columns\TextColumn::make('language_code')->label('Lang')->badge()->sortable(),
                Tables\Columns\TextColumn::make('audience.name')->label('Audience')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('ad_integration_type')
                    ->label('Ad Type')
                    ->badge()
                    ->formatStateUsing(fn (VideoAdType $state) => $state->shortLabel())
                    ->color(fn (VideoAdType $state) => $state->color()),
                Tables\Columns\TextColumn::make('product_focus')->label('Product')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('quality_score')
                    ->label('Q')
                    ->sortable()
                    ->badge()
                    ->color(fn (int $state) => $state >= 90 ? 'success' : ($state >= 75 ? 'info' : 'danger')),
                Tables\Columns\TextColumn::make('originality_score')
                    ->label('Orig')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (VideoScenarioStatus $state) => $state->label())
                    ->color(fn (VideoScenarioStatus $state) => $state->color()),
            ])
            ->searchable()
            ->defaultSort('code')
            ->filters([
                Tables\Filters\SelectFilter::make('vf_category_id')->label('Category')->relationship('category', 'name'),
                Tables\Filters\SelectFilter::make('vf_genre_id')->label('Genre')->relationship('genre', 'name'),
                Tables\Filters\SelectFilter::make('language_code')->label('Language')
                    ->options(fn () => VfLanguage::pluck('name', 'code')->all()),
                Tables\Filters\SelectFilter::make('vf_audience_id')->label('Audience')->relationship('audience', 'name'),
                Tables\Filters\SelectFilter::make('age_segment')->options([
                    '18-24' => '18–24', '18-34' => '18–34', '18-44' => '18–44',
                    '25-34' => '25–34', '25-44' => '25–44', '35-44' => '35–44', '45+' => '45+',
                ]),
                Tables\Filters\SelectFilter::make('structure_type')->label('Format / Structure')->options([
                    'classic_5_beat' => 'Classic 5-Beat', 'cold_open' => 'Cold Open',
                    'visual_silent' => 'Visual / Silent', 'unexpected_twist' => 'Unexpected Twist',
                    'genre_shift' => 'Genre Shift', 'surreal_ending' => 'Surreal Ending', 'seamless_loop' => 'Seamless Loop',
                ]),
                Tables\Filters\SelectFilter::make('characters')->relationship('characters', 'name')->multiple(),
                Tables\Filters\Filter::make('quality_tier')
                    ->label('Quality Score')
                    ->form([
                        Forms\Components\Select::make('tier')->options([
                            '90' => 'Top Tier (90+)',
                            '75' => 'Approved Eligible (75+)',
                            'below_75' => 'Needs Revision (<75)',
                        ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['tier'] ?? null) {
                            '90' => $query->where('quality_score', '>=', 90),
                            '75' => $query->where('quality_score', '>=', 75),
                            'below_75' => $query->where('quality_score', '<', 75),
                            default => $query,
                        };
                    }),
                Tables\Filters\SelectFilter::make('status')->options(collect(VideoScenarioStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Tables\Filters\SelectFilter::make('ad_integration_type')->label('Ad Integration')->options(collect(VideoAdType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])),
                Tables\Filters\SelectFilter::make('product_focus')->options([
                    'playstation' => 'PlayStation', 'steam' => 'Steam', 'xbox' => 'Xbox',
                    'roblox' => 'Roblox', 'apple' => 'Apple', 'telegram-stars' => 'Telegram Stars',
                    'esim' => 'eSIM', 'gift-cards' => 'Gift Cards', 'chatgpt' => 'ChatGPT', 'netflix' => 'Netflix',
                ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('copy_grok')
                    ->label('Grok Prompt')
                    ->icon('heroicon-o-clipboard-document')
                    ->modalHeading(fn (VfScenario $r) => "Grok Imagine Prompt — {$r->code}")
                    ->modalSubmitAction(false)
                    ->form([
                        Forms\Components\Textarea::make('prompt')
                            ->default(fn (VfScenario $r) => $r->grok_prompt)
                            ->rows(10)
                            ->readOnly(),
                        Forms\Components\Textarea::make('negative')
                            ->label('Negative Prompt')
                            ->default(fn (VfScenario $r) => $r->negative_prompt)
                            ->rows(3)
                            ->readOnly(),
                    ]),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('copy_youtube')
                        ->label('Copy YouTube Pack')
                        ->icon('heroicon-o-play-circle')
                        ->modalHeading(fn (VfScenario $r) => "YouTube Shorts Pack — {$r->code}")
                        ->modalSubmitAction(false)
                        ->form([
                            Forms\Components\Textarea::make('pack')
                                ->default(fn (VfScenario $r) => $r->youtubePackText())
                                ->rows(12)
                                ->readOnly(),
                        ]),
                    Tables\Actions\Action::make('download_grok_txt')
                        ->label('Download Grok TXT')
                        ->icon('heroicon-o-sparkles')
                        ->action(fn (VfScenario $r): StreamedResponse => response()->streamDownload(
                            fn () => print app(ScenarioExportService::class)->toStandaloneGrokPrompt($r),
                            "{$r->code}-grok-prompt.txt",
                            ['Content-Type' => 'text/plain; charset=UTF-8']
                        )),
                    Tables\Actions\Action::make('download_json')
                        ->label('Download JSON')
                        ->icon('heroicon-o-code-bracket')
                        ->action(fn (VfScenario $r): StreamedResponse => response()->streamDownload(
                            fn () => print app(ScenarioExportService::class)->toJson($r),
                            "{$r->code}.json",
                            ['Content-Type' => 'application/json; charset=UTF-8']
                        )),
                    Tables\Actions\Action::make('download_txt')
                        ->label('Download Full TXT')
                        ->icon('heroicon-o-document-arrow-down')
                        ->action(fn (VfScenario $r): StreamedResponse => response()->streamDownload(
                            fn () => print app(ScenarioExportService::class)->toTxt($r),
                            "{$r->code}.txt",
                            ['Content-Type' => 'text/plain; charset=UTF-8']
                        )),
                    Tables\Actions\Action::make('download_md')
                        ->label('Download Markdown')
                        ->icon('heroicon-o-document')
                        ->action(fn (VfScenario $r): StreamedResponse => response()->streamDownload(
                            fn () => print app(ScenarioExportService::class)->toMarkdown($r),
                            "{$r->code}.md",
                            ['Content-Type' => 'text/markdown; charset=UTF-8']
                        )),
                    Tables\Actions\Action::make('duplicate_idea')
                        ->label('Duplicate as New Idea')
                        ->icon('heroicon-o-document-duplicate')
                        ->action(function (VfScenario $r): void {
                            $copy = app(ScenarioVariantService::class)->duplicateAsNewIdea($r, auth()->id());
                            Notification::make()->title("Created draft {$copy->code}")->success()->send();
                        }),
                    Tables\Actions\Action::make('localize_draft')
                        ->label('Create Localized Draft')
                        ->icon('heroicon-o-language')
                        ->form([
                            Forms\Components\Select::make('target_lang')
                                ->label('Target Language')
                                ->options(fn () => VfLanguage::pluck('name', 'code')->all())
                                ->required(),
                        ])
                        ->action(function (VfScenario $r, array $data): void {
                            $copy = app(ScenarioVariantService::class)->createLocalizedDraft($r, $data['target_lang'], auth()->id());
                            Notification::make()->title("Created {$data['target_lang']} adaptation draft {$copy->code}")->success()->send();
                        }),
                    Tables\Actions\Action::make('regenerate_prompt')
                        ->label('Regenerate Grok Prompt & Re-score')
                        ->icon('heroicon-o-arrow-path')
                        ->action(function (VfScenario $r): void {
                            app(ScenarioVariantService::class)->regeneratePromptFromFields($r);
                            Notification::make()->title("Prompt rebuilt & re-scored ({$r->fresh()->quality_score}/100)")->success()->send();
                        }),
                    Tables\Actions\Action::make('submit_review')
                        ->label('Submit for Approval')
                        ->icon('heroicon-o-paper-airplane')
                        ->visible(fn (VfScenario $r) => in_array($r->status, [VideoScenarioStatus::Draft, VideoScenarioStatus::NeedsRevision], true))
                        ->action(function (VfScenario $r): void {
                            app(ScenarioVariantService::class)->rescore($r);
                            $r->update(['status' => VideoScenarioStatus::InReview]);
                            Notification::make()->title("{$r->code} submitted for review")->info()->send();
                        }),
                    Tables\Actions\Action::make('approve')
                        ->label('Approve')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (VfScenario $r) => $r->status !== VideoScenarioStatus::Approved)
                        ->action(function (VfScenario $r): void {
                            app(ScenarioVariantService::class)->rescore($r);
                            $r->refresh();
                            if (! $r->canBeApproved()) {
                                Notification::make()
                                    ->title("Cannot approve {$r->code}")
                                    ->body("Score: {$r->quality_score}/100 | Similarity: {$r->similarity_max_score} | Flags: " . count($r->rights_safety_flags ?? []))
                                    ->danger()->send();
                                return;
                            }
                            $r->update([
                                'status' => VideoScenarioStatus::Approved,
                                'approved_by' => auth()->id(),
                                'approved_at' => now(),
                            ]);
                            Notification::make()->title("{$r->code} approved")->success()->send();
                        }),
                    Tables\Actions\Action::make('mark_used')
                        ->label('Mark as Used')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->action(function (VfScenario $r): void {
                            $r->update([
                                'status' => VideoScenarioStatus::Used,
                                'used_at' => now(),
                            ]);
                            Notification::make()->title("{$r->code} marked as used")->success()->send();
                        }),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('bulk_export_json')
                    ->label('Export Selected JSON')
                    ->icon('heroicon-o-code-bracket')
                    ->action(fn (Collection $records): StreamedResponse => response()->streamDownload(
                        fn () => print app(ScenarioExportService::class)->toJson($records),
                        'vf-selected-' . now()->format('Ymd-His') . '.json',
                        ['Content-Type' => 'application/json; charset=UTF-8']
                    )),
                Tables\Actions\BulkAction::make('bulk_export_csv')
                    ->label('Export Selected CSV')
                    ->icon('heroicon-o-table-cells')
                    ->action(fn (Collection $records): StreamedResponse => response()->streamDownload(
                        fn () => print app(ScenarioExportService::class)->toCsv($records),
                        'vf-selected-' . now()->format('Ymd-His') . '.csv',
                        ['Content-Type' => 'text/csv; charset=UTF-8']
                    )),
                Tables\Actions\BulkAction::make('bulk_export_grok')
                    ->label('Export Selected Grok Prompts')
                    ->icon('heroicon-o-sparkles')
                    ->action(fn (Collection $records): StreamedResponse => response()->streamDownload(
                        fn () => print app(ScenarioExportService::class)->toCombinedGrokPromptsTxt($records),
                        'vf-grok-selected-' . now()->format('Ymd-His') . '.txt',
                        ['Content-Type' => 'text/plain; charset=UTF-8']
                    )),
                Tables\Actions\BulkAction::make('bulk_approve')
                    ->label('Approve Valid Selected')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->action(function (Collection $records): void {
                        $approved = 0;
                        $skipped = 0;
                        foreach ($records as $r) {
                            app(ScenarioVariantService::class)->rescore($r);
                            $r->refresh();
                            if ($r->canBeApproved()) {
                                $r->update([
                                    'status' => VideoScenarioStatus::Approved,
                                    'approved_by' => auth()->id(),
                                    'approved_at' => now(),
                                ]);
                                $approved++;
                            } else {
                                $skipped++;
                            }
                        }
                        Notification::make()->title("Approved {$approved}, skipped {$skipped} (failed gate)")->success()->send();
                    }),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['category', 'genre', 'audience', 'characters']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVfScenarios::route('/'),
            'create' => Pages\CreateVfScenario::route('/create'),
            'view' => Pages\ViewVfScenario::route('/{record}'),
            'edit' => Pages\EditVfScenario::route('/{record}/edit'),
        ];
    }
}
