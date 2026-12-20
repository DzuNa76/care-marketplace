<?php

namespace App\Filament\Resources\BookingCancellationRequests\Pages;

use App\Filament\Resources\BookingCancellationRequests\BookingCancellationRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBookingCancellationRequests extends ListRecords
{
    protected static string $resource = BookingCancellationRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Admin hanya memeriksa permintaan pembatalan.
        ];
    }
}
