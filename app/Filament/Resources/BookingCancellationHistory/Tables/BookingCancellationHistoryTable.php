<?php

namespace App\Filament\Resources\BookingCancellationHistory\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BookingCancellationHistoryTable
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

                TextColumn::make('status')
                    ->label('Keputusan')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => $state,
                    }),

                TextColumn::make('admin.name')
                    ->label('Diputuskan Oleh')
                    ->placeholder('-'),

                TextColumn::make('admin_decided_at')
                    ->label('Tanggal Keputusan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('admin_notes')
                    ->label('Catatan Admin')
                    ->limit(40)
                    ->placeholder('-'),
            ])
            ->defaultSort('admin_decided_at', 'desc')
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
