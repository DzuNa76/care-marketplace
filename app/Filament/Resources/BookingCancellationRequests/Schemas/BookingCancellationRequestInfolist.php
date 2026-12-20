<?php

namespace App\Filament\Resources\BookingCancellationRequests\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookingCancellationRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns([
                'default' => 1,
                'xl' => 2,
            ])
            ->components([
                Section::make('Informasi Customer dan Provider')
                    ->schema([
                        TextEntry::make('booking.customer.name')
                            ->label('Nama Customer'),

                        TextEntry::make('booking.providerService.providerProfile.user.name')
                            ->label('Nama Provider'),

                        TextEntry::make('booking.providerService.title')
                            ->label('Layanan'),

                        TextEntry::make('requester.name')
                            ->label('Pemohon Pembatalan'),
                    ])
                    ->columns([
                        'default' => 1,
                        'md' => 2,
                    ]),

                Section::make('Informasi Booking')
                    ->schema([
                        TextEntry::make('booking.package_name')
                            ->label('Paket Layanan'),

                        TextEntry::make('booking.scheduled_at')
                            ->label('Tanggal Booking')
                            ->dateTime('d M Y H:i'),

                        TextEntry::make('booking.duration_value')
                            ->label('Durasi')
                            ->formatStateUsing(fn ($state, $record) =>
                                $state . ' ' . $record->booking->duration_unit
                            ),

                        TextEntry::make('booking.price')
                            ->label('Harga')
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('booking.service_address')
                            ->label('Alamat Layanan')
                            ->columnSpanFull(),
                    ])
                    ->columns([
                        'default' => 1,
                        'md' => 2,
                    ]),

                Section::make('Informasi Permintaan Pembatalan')
                    ->schema([
                        TextEntry::make('reason')
                            ->label('Alasan Pembatalan')
                            ->columnSpanFull(),

                        TextEntry::make('status')
                            ->label('Status Permintaan')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'pending' => 'warning',
                                'approved' => 'success',
                                'rejected' => 'danger',
                                'escalated' => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('response_deadline')
                            ->label('Batas Tanggapan')
                            ->dateTime('d M Y H:i'),

                        TextEntry::make('created_at')
                            ->label('Tanggal Pengajuan')
                            ->dateTime('d M Y H:i'),
                    ])
                    ->columns([
                        'default' => 1,
                        'md' => 2,
                    ]),

                Section::make('Keputusan Admin')
                    ->schema([
                        TextEntry::make('admin.name')
                            ->label('Diputuskan Oleh')
                            ->placeholder('-'),

                        TextEntry::make('admin_decided_at')
                            ->label('Tanggal Keputusan')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-'),

                        TextEntry::make('admin_notes')
                            ->label('Catatan Admin')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns([
                        'default' => 1,
                        'md' => 2,
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
