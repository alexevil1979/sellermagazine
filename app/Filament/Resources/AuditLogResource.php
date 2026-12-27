<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.audit_logs.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.audit_logs.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.audit_logs.plural');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.fields.id'))->sortable(),
                Tables\Columns\TextColumn::make('action')->label(__('admin.fields.action'))->searchable()->badge(),
                Tables\Columns\TextColumn::make('user.email')->label(__('admin.fields.staff_user'))->searchable(),
                Tables\Columns\TextColumn::make('actor_type')->label(__('admin.fields.actor_type')),
                Tables\Columns\TextColumn::make('auditable_type')->label(__('admin.fields.entity'))->formatStateUsing(fn ($state) => $state ? class_basename($state) : ''),
                Tables\Columns\TextColumn::make('auditable_id')->label(__('admin.fields.entity_id')),
                Tables\Columns\TextColumn::make('ip_address')->label(__('admin.fields.ip_address')),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('actor_type')
                    ->label(__('admin.fields.actor_type'))
                    ->options([
                        'user' => __('admin.actions.actor_staff'),
                        'customer' => __('admin.actions.actor_customer'),
                        'system' => __('admin.actions.actor_system'),
                        'webhook' => __('admin.actions.actor_webhook'),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditLogs::route('/'),
        ];
    }
}
