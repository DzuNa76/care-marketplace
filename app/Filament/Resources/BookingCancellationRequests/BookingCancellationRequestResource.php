<?php

namespace App\Filament\Resources\BookingCancellationRequests;

use App\Filament\Resources\BookingCancellationRequests\Pages\ListBookingCancellationRequests;
use App\Filament\Resources\BookingCancellationRequests\Pages\ViewBookingCancellationRequest;
use App\Filament\Resources\BookingCancellationRequests\Schemas\BookingCancellationRequestInfolist;
use App\Filament\Resources\BookingCancellationRequests\Tables\BookingCancellationRequestsTable;
use App\Models\BookingCancellationRequest;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use BackedEnum;

class BookingCancellationRequestResource extends Resource
{
    protected static ?string $model = BookingCancellationRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $navigationLabel = 'Permintaan Pembatalan';

    protected static ?string $modelLabel = 'Permintaan Pembatalan';

    protected static ?string $pluralModelLabel = 'Permintaan Pembatalan';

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
        return BookingCancellationRequestsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('status', BookingCancellationRequest::STATUS_ESCALATED);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookingCancellationRequests::route('/'),
            'view' => ViewBookingCancellationRequest::route('/{record}'),
        ];
    }
}
