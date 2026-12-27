<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VfCharacterResource\Pages;
use App\Models\VfCharacter;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class VfCharacterResource extends Resource
{
    protected static ?string $model = VfCharacter::class;
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.video_factory');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.vf_characters.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.vf_characters.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.vf_characters.plural');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('admin.sections.vf_character_identity'))
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('code')->required()->unique(ignoreRecord: true)->maxLength(40),
                    Forms\Components\TextInput::make('name')->required()->maxLength(120),
                    Forms\Components\Select::make('universe')
                        ->options([
                            'Tech Comedy Universe' => 'Tech Comedy Universe',
                            'Gaming Universe' => 'Gaming Universe',
                            'Office Comedy Universe' => 'Office Comedy Universe',
                            'Future World Universe' => 'Future World Universe',
                            'Digital Life Universe' => 'Digital Life Universe',
                            'Movie Parody Universe' => 'Movie Parody Universe',
                        ])->required(),
                    Forms\Components\TextInput::make('archetype')->required()->maxLength(120),
                    Forms\Components\TextInput::make('age_range')->maxLength(40),
                    Forms\Components\TextInput::make('voice_type')->maxLength(120),
                    Forms\Components\Toggle::make('is_parody_archetype')->label('Parody Archetype (triggers disclosure)'),
                    Forms\Components\Toggle::make('is_active')->default(true),
                    Forms\Components\FileUpload::make('reference_image_path')
                        ->label('Reference Image')
                        ->image()->disk('public')->directory('vf-characters'),
                ]),
            Forms\Components\Section::make(__('admin.sections.vf_visual_lock'))
                ->columns(2)
                ->schema([
                    Forms\Components\Textarea::make('appearance')->required()->rows(3),
                    Forms\Components\Textarea::make('wardrobe')->required()->rows(3),
                    Forms\Components\Textarea::make('hairstyle')->rows(2),
                    Forms\Components\Textarea::make('mannerisms')->rows(2),
                    Forms\Components\Textarea::make('personality')->rows(2),
                    Forms\Components\TagsInput::make('typical_emotions'),
                    Forms\Components\Textarea::make('visual_reference_prompt')->rows(3)->columnSpanFull(),
                    Forms\Components\Textarea::make('rights_clearance_note')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('universe')->badge()->sortable(),
                Tables\Columns\TextColumn::make('archetype')->limit(28),
                Tables\Columns\IconColumn::make('is_parody_archetype')->label('Parody')->boolean(),
                Tables\Columns\TextColumn::make('scenarios_count')->counts('scenarios')->label('Scenarios'),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('universe')->options([
                    'Tech Comedy Universe' => 'Tech Comedy Universe',
                    'Gaming Universe' => 'Gaming Universe',
                    'Office Comedy Universe' => 'Office Comedy Universe',
                    'Future World Universe' => 'Future World Universe',
                    'Digital Life Universe' => 'Digital Life Universe',
                    'Movie Parody Universe' => 'Movie Parody Universe',
                ]),
                Tables\Filters\TernaryFilter::make('is_parody_archetype')->label('Parody Archetype'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVfCharacters::route('/'),
            'create' => Pages\CreateVfCharacter::route('/create'),
            'edit' => Pages\EditVfCharacter::route('/{record}/edit'),
        ];
    }
}
