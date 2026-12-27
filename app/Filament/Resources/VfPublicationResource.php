<?php

namespace App\Filament\Resources;

use App\Enums\VideoPublicationStatus;
use App\Filament\Resources\VfPublicationResource\Pages;
use App\Filament\Resources\VfPublicationResource\RelationManagers\MetricsRelationManager;
use App\Models\VfPublication;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class VfPublicationResource extends Resource
{
    protected static ?string $model = VfPublication::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.video_factory');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.vf_publications.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.vf_publications.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.vf_publications.plural');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('admin.sections.vf_schedule_gate'))
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('vf_scenario_id')
                        ->relationship('scenario', 'code')
                        ->required()->searchable()->preload(),
                    Forms\Components\Select::make('vf_campaign_id')
                        ->relationship('campaign', 'name')
                        ->searchable()->preload(),
                    Forms\Components\Select::make('status')
                        ->options(collect(VideoPublicationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                        ->default(VideoPublicationStatus::Planned->value)->required(),
                    Forms\Components\TextInput::make('channel_name')->default('VaultKey Digital Shorts')->required()->maxLength(120),
                    Forms\Components\TextInput::make('channel_language')->default('en')->required()->maxLength(10),
                    Forms\Components\DateTimePicker::make('scheduled_for')->required(),
                    Forms\Components\DateTimePicker::make('published_at'),
                    Forms\Components\TextInput::make('youtube_video_id')->maxLength(64),
                    Forms\Components\TextInput::make('youtube_url')->url()->maxLength(255),
                    Forms\Components\TextInput::make('final_title')->maxLength(160)->columnSpanFull(),
                    Forms\Components\Textarea::make('final_description')->rows(3)->columnSpanFull(),
                    Forms\Components\Textarea::make('notes')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('scenario.code')->label('Scenario')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('scenario.title')->label('Title')->limit(30),
                Tables\Columns\TextColumn::make('channel_name')->toggleable(),
                Tables\Columns\TextColumn::make('channel_language')->label('Lang')->badge(),
                Tables\Columns\TextColumn::make('scheduled_for')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (VideoPublicationStatus $state) => $state->label())
                    ->color(fn (VideoPublicationStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('metrics_count')->counts('metrics')->label('Snapshots'),
            ])
            ->defaultSort('scheduled_for', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(collect(VideoPublicationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Tables\Filters\SelectFilter::make('channel_language')->options([
                    'en' => 'EN', 'ru' => 'RU', 'tr' => 'TR', 'ar' => 'AR', 'fa' => 'FA', 'zh' => 'ZH',
                ]),
            ])
            ->actions([
                Tables\Actions\Action::make('approve_publish')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (VfPublication $r) => in_array($r->status, [VideoPublicationStatus::Planned, VideoPublicationStatus::AwaitingApproval], true))
                    ->action(function (VfPublication $r): void {
                        $r->update([
                            'status' => VideoPublicationStatus::Approved,
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);
                        Notification::make()->title('Publication approved for upload')->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MetricsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVfPublications::route('/'),
            'create' => Pages\CreateVfPublication::route('/create'),
            'edit' => Pages\EditVfPublication::route('/{record}/edit'),
        ];
    }
}
