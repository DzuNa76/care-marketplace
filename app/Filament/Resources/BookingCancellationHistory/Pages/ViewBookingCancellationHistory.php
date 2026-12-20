<?php

namespace App\Filament\Resources\BookingCancellationHistory\Pages;

use App\Filament\Resources\BookingCancellationHistory\BookingCancellationHistoryResource;
use Filament\Resources\Pages\ViewRecord;

class ViewBookingCancellationHistory extends ViewRecord
{
    protected static string $resource = BookingCancellationHistoryResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
