<?php

namespace App\Filament\Resources\BookingCancellationHistory;

use App\Filament\Resources\BookingCancellationHistory\Pages\ListBookingCancellationHistory;
use App\Filament\Resources\BookingCancellationHistory\Pages\ViewBookingCancellationHistory;
use App\Filament\Resources\BookingCancellationHistory\Tables\BookingCancellationHistoryTable;
use App\Filament\Resources\BookingCancellationRequests\Schemas\BookingCancellationRequestInfolist;
use App\Models\BookingCancellationRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BookingCancellationHistoryResource extends Resource
{
    protected static ?string $model = BookingCancellationRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Riwayat Pembatalan';

    protected static ?string $modelLabel = 'Riwayat Pembatalan';

    protected static ?string $pluralModelLabel = 'Riwayat Pembatalan';

    protected static ?string $recordTitleAttribute = 'reason';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BookingCancellationRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BookingCancellationHistoryTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereIn('status', [
                BookingCancellationRequest::STATUS_APPROVED,
                BookingCancellationRequest::STATUS_REJECTED,
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookingCancellationHistory::route('/'),
            'view' => ViewBookingCancellationHistory::route('/{record}'),
        ];
    }
}
