<?php

namespace App\Filament\Resources\BookingCancellationRequests\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BookingCancellationRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking.customer.name')
                    ->label('Nama Customer')
                    ->searchable(),

                TextColumn::make('booking.providerService.providerProfile.user.name')
                    ->label('Nama Provider')
                    ->searchable(),

                TextColumn::make('booking.providerService.title')
                    ->label('Layanan')
                    ->searchable(),

                TextColumn::make('requester.name')
                    ->label('Pemohon Pembatalan'),

                TextColumn::make('reason')
                    ->label('Alasan Pembatalan')
                    ->limit(50)
                    ->searchable(),

                TextColumn::make('response_deadline')
                    ->label('Batas Tanggapan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'escalated' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('Tanggal Pengajuan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
