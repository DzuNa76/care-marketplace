<?php

namespace App\Filament\Resources\BookingCancellationRequests\Pages;

use App\Filament\Resources\BookingCancellationRequests\BookingCancellationRequestResource;
use App\Models\Booking;
use App\Models\BookingCancellationRequest;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ViewBookingCancellationRequest extends ViewRecord
{
    protected static string $resource = BookingCancellationRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approveCancellation')
                ->label('Setujui Pembatalan')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Setujui Pembatalan')
                ->modalDescription(
                    'Apakah Anda yakin ingin menyetujui pembatalan booking ini?'
                )
                ->visible(fn (BookingCancellationRequest $record): bool =>
                    $record->status === BookingCancellationRequest::STATUS_ESCALATED
                    && $record->booking?->status === Booking::STATUS_CANCELLATION_REQUESTED
                )
                ->action(function (BookingCancellationRequest $record): void {
                    DB::transaction(function () use ($record): void {
                        $request = BookingCancellationRequest::query()
                            ->lockForUpdate()
                            ->findOrFail($record->id);

                        $booking = Booking::query()
                            ->lockForUpdate()
                            ->findOrFail($request->booking_id);

                        if (
                            $request->status !== BookingCancellationRequest::STATUS_ESCALATED
                            || $booking->status !== Booking::STATUS_CANCELLATION_REQUESTED
                        ) {
                            throw ValidationException::withMessages([
                                'record' => 'Permintaan pembatalan sudah tidak dapat diproses.',
                            ]);
                        }

                        $request->update([
                            'status' => BookingCancellationRequest::STATUS_APPROVED,
                            'admin_id' => Auth::id(),
                            'admin_decided_at' => now(),
                            'admin_notes' => null,
                        ]);

                        $booking->update([
                            'status' => Booking::STATUS_CANCELLED,
                        ]);
                    });

                    Notification::make()
                        ->title('Pembatalan berhasil disetujui')
                        ->success()
                        ->send();

                    $this->redirect(
                        BookingCancellationRequestResource::getUrl('index')
                    );
                }),

            Action::make('rejectCancellation')
                ->label('Tolak Pembatalan')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->schema([
                    Textarea::make('admin_notes')
                        ->label('Alasan Penolakan')
                        ->required()
                        ->minLength(10)
                        ->maxLength(2000),
                ])
                ->modalHeading('Tolak Pembatalan')
                ->modalDescription(
                    'Berikan alasan mengapa permintaan pembatalan ditolak.'
                )
                ->modalSubmitActionLabel('Tolak Permintaan')
                ->visible(fn (BookingCancellationRequest $record): bool =>
                    $record->status === BookingCancellationRequest::STATUS_ESCALATED
                    && $record->booking?->status === Booking::STATUS_CANCELLATION_REQUESTED
                )
                ->action(function (BookingCancellationRequest $record, array $data): void {
                    DB::transaction(function () use ($record, $data): void {
                        $request = BookingCancellationRequest::query()
                            ->lockForUpdate()
                            ->findOrFail($record->id);

                        $booking = Booking::query()
                            ->lockForUpdate()
                            ->findOrFail($request->booking_id);

                        if (
                            $request->status !== BookingCancellationRequest::STATUS_ESCALATED
                            || $booking->status !== Booking::STATUS_CANCELLATION_REQUESTED
                        ) {
                            throw ValidationException::withMessages([
                                'record' => 'Permintaan pembatalan sudah tidak dapat diproses.',
                            ]);
                        }

                        $request->update([
                            'status' => BookingCancellationRequest::STATUS_REJECTED,
                            'admin_id' => Auth::id(),
                            'admin_notes' => $data['admin_notes'],
                            'admin_decided_at' => now(),
                        ]);

                        $booking->update([
                            'status' => Booking::STATUS_ACCEPTED,
                        ]);
                    });

                    Notification::make()
                        ->title('Permintaan pembatalan berhasil ditolak')
                        ->success()
                        ->send();

                    $this->redirect(
                        BookingCancellationRequestResource::getUrl('index')
                    );
                }),
        ];
    }
}
