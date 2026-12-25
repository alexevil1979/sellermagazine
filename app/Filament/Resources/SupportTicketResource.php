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
    protected static ?string $navigationGroup = 'Sales & CRM';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('status')
                ->options(collect(TicketStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                ->required(),
            Forms\Components\Select::make('priority')
                ->options(['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'])
                ->required(),
            Forms\Components\Select::make('assigned_to')
                ->relationship('assignedUser', 'name')
                ->searchable()
                ->preload(),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Ticket')
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('ticket_number'),
                    Infolists\Components\TextEntry::make('email'),
                    Infolists\Components\TextEntry::make('telegram'),
                    Infolists\Components\TextEntry::make('order.order_number')->label('Order'),
                    Infolists\Components\TextEntry::make('status')->badge()
                        ->formatStateUsing(fn (TicketStatus $state) => $state->label())
                        ->color(fn (TicketStatus $state) => $state->color()),
                    Infolists\Components\TextEntry::make('priority')->badge(),
                    Infolists\Components\TextEntry::make('subject')->columnSpanFull(),
                    Infolists\Components\TextEntry::make('message')->columnSpanFull(),
                ]),
            Infolists\Components\Section::make('AI Triage')
                ->columns(3)
                ->visible(fn (SupportTicket $record): bool => is_array($record->ai_analysis))
                ->schema([
                    Infolists\Components\TextEntry::make('ai_analysis.category')->label('Category')->badge(),
                    Infolists\Components\TextEntry::make('ai_analysis.spam_score')->label('Spam Score')->suffix('%'),
                    Infolists\Components\TextEntry::make('ai_analysis.detected_language')->label('Language')->badge(),
                    Infolists\Components\TextEntry::make('ai_analysis.summary_ru')->label('Summary (RU)')->columnSpanFull(),
                    Infolists\Components\TextEntry::make('ai_analysis.translation_ru')->label('Translation (RU)')->columnSpanFull(),
                ]),
            Infolists\Components\Section::make('Messages')
                ->schema([
                    Infolists\Components\RepeatableEntry::make('messages')
                        ->schema([
                            Infolists\Components\TextEntry::make('sender_type')->badge(),
                            Infolists\Components\TextEntry::make('body'),
                            Infolists\Components\TextEntry::make('created_at')->dateTime(),
                        ])
                        ->columns(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('ticket_number')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('source')->badge()->sortable(),
                Tables\Columns\TextColumn::make('ai_analysis.category')->label('AI Category')->badge()->toggleable(),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('order.order_number')->label('Order')->searchable(),
                Tables\Columns\TextColumn::make('subject')->limit(40)->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (TicketStatus $state) => $state->label())
                    ->color(fn (TicketStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('priority')->badge(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(TicketStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('reply')
                    ->label('Reply')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('info')
                    ->visible(fn (SupportTicket $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->form([
                        Forms\Components\Textarea::make('body')->label('Staff Reply')->rows(4)->required(),
                        Forms\Components\Select::make('status')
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

                        Notification::make()->title('Reply saved')->success()->send();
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
