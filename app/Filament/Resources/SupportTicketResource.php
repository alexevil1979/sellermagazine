<?php

namespace App\Filament\Resources;

use App\Enums\TicketStatus;
use App\Filament\Resources\SupportTicketResource\Pages;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Services\Audit\AuditLogService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SupportTicketResource extends Resource
{
    protected static ?string $model = SupportTicket::class;
    protected static ?string $navigationIcon = 'heroicon-o-lifebuoy';
    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.sales_crm');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.support_tickets.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.support_tickets.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.support_tickets.plural');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('status')
                ->label(__('admin.fields.status'))
                ->options(collect(TicketStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                ->required(),
            Forms\Components\Select::make('priority')
                ->label(__('admin.fields.priority'))
                ->options([
                    'low' => __('admin.fields.priority_low'),
                    'normal' => __('admin.fields.priority_normal'),
                    'high' => __('admin.fields.priority_high'),
                    'urgent' => __('admin.fields.priority_urgent'),
                ])
                ->required(),
            Forms\Components\Select::make('assigned_to')
                ->label(__('admin.fields.assigned_to'))
                ->relationship('assignedUser', 'name')
                ->searchable()
                ->preload(),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make(__('admin.sections.ticket'))
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('ticket_number')->label(__('admin.fields.ticket_number')),
                    Infolists\Components\TextEntry::make('email')->label(__('admin.fields.email')),
                    Infolists\Components\TextEntry::make('telegram')->label(__('admin.fields.telegram')),
                    Infolists\Components\TextEntry::make('order.order_number')->label(__('admin.fields.order')),
                    Infolists\Components\TextEntry::make('status')->label(__('admin.fields.status'))->badge()
                        ->formatStateUsing(fn (TicketStatus $state) => $state->label())
                        ->color(fn (TicketStatus $state) => $state->color()),
                    Infolists\Components\TextEntry::make('priority')->label(__('admin.fields.priority'))->badge(),
                    Infolists\Components\TextEntry::make('subject')->label(__('admin.fields.subject'))->columnSpanFull(),
                    Infolists\Components\TextEntry::make('message')->label(__('admin.fields.message'))->columnSpanFull(),
                ]),
            Infolists\Components\Section::make(__('admin.sections.ai_triage'))
                ->columns(3)
                ->visible(fn (SupportTicket $record): bool => is_array($record->ai_analysis))
                ->schema([
                    Infolists\Components\TextEntry::make('ai_analysis.category')->label(__('admin.fields.category'))->badge(),
                    Infolists\Components\TextEntry::make('ai_analysis.spam_score')->label(__('admin.fields.spam_score'))->suffix('%'),
                    Infolists\Components\TextEntry::make('ai_analysis.detected_language')->label(__('admin.fields.language'))->badge(),
                    Infolists\Components\TextEntry::make('ai_analysis.summary_ru')->label(__('admin.fields.summary_ru'))->columnSpanFull(),
                    Infolists\Components\TextEntry::make('ai_analysis.translation_ru')->label(__('admin.fields.translation_ru'))->columnSpanFull(),
                ]),
            Infolists\Components\Section::make(__('admin.sections.messages'))
                ->schema([
                    Infolists\Components\RepeatableEntry::make('messages')
                        ->schema([
                            Infolists\Components\TextEntry::make('sender_type')->label(__('admin.fields.sender_type'))->badge(),
                            Infolists\Components\TextEntry::make('body')->label(__('admin.fields.body')),
                            Infolists\Components\TextEntry::make('created_at')->label(__('admin.fields.created_at'))->dateTime(),
                        ])
                        ->columns(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('ticket_number')->label(__('admin.fields.ticket_number'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('source')->label(__('admin.fields.source'))->badge()->sortable(),
                Tables\Columns\TextColumn::make('ai_analysis.category')->label(__('admin.fields.ai_category'))->badge()->toggleable(),
                Tables\Columns\TextColumn::make('email')->label(__('admin.fields.email'))->searchable(),
                Tables\Columns\TextColumn::make('order.order_number')->label(__('admin.fields.order'))->searchable(),
                Tables\Columns\TextColumn::make('subject')->label(__('admin.fields.subject'))->limit(40)->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (TicketStatus $state) => $state->label())
                    ->color(fn (TicketStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('priority')->label(__('admin.fields.priority'))->badge(),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('admin.fields.status'))
                    ->options(collect(TicketStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('reply')
                    ->label(__('admin.actions.reply'))
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('info')
                    ->visible(fn (SupportTicket $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->form([
                        Forms\Components\Textarea::make('body')->label(__('admin.fields.staff_reply'))->rows(4)->required(),
                        Forms\Components\Select::make('status')
                            ->label(__('admin.fields.status'))
                            ->options(collect(TicketStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                            ->default(TicketStatus::WaitingCustomer->value)
                            ->required(),
                    ])
                    ->action(function (SupportTicket $record, array $data) {
                        SupportTicketMessage::create([
                            'support_ticket_id' => $record->id,
                            'sender_type' => 'staff',
                            'sender_id' => auth()->id(),
                            'body' => trim($data['body']),
                            'created_at' => now(),
                        ]);

                        $record->update([
                            'status' => TicketStatus::from($data['status']),
                            'assigned_to' => $record->assigned_to ?: auth()->id(),
                        ]);

                        app(AuditLogService::class)->log(
                            action: 'support_ticket.replied',
                            auditable: $record,
                            newValues: ['status' => $data['status']],
                            actor: auth()->user(),
                        );

                        app(\App\Services\Notifications\NotificationService::class)
                            ->notifySupportTicketReplied($record->fresh(), trim($data['body']));

                        Notification::make()->title(__('admin.actions.reply_saved'))->success()->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSupportTickets::route('/'),
            'view' => Pages\ViewSupportTicket::route('/{record}'),
            'edit' => Pages\EditSupportTicket::route('/{record}/edit'),
        ];
    }
}
