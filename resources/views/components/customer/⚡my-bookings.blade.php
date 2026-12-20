<?php

use App\Models\Booking;
use App\Models\BookingCancellationRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public ?int $cancellationBookingId = null;
    public string $cancellationReason = '';
    public string $cancellationResponseReason = '';

    public function with(): array
    {
        $bookings = Booking::query()
            ->with([
                'providerService.category',
                'providerService.providerProfile.user',
                'cancellationRequests.requester',
            ])
            ->where('customer_id', Auth::id())
            ->latest()
            ->paginate(10);

        return [
            'bookings' => $bookings,
        ];
    }

    public function cancelPendingBooking(int $bookingId): void
    {
        DB::transaction(function () use ($bookingId) {
            $booking = Booking::query()
                ->whereKey($bookingId)
                ->where('customer_id', Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $booking->status === Booking::STATUS_PENDING_PROVIDER,
                403
            );

            $booking->update([
                'status' => Booking::STATUS_CANCELLED,
            ]);
        });

        session()->flash(
            'booking_success',
            'Pesanan berhasil dibatalkan.'
        );
    }

    public function openCancellationForm(int $bookingId): void
    {
        $booking = Booking::query()
            ->whereKey($bookingId)
            ->where('customer_id', Auth::id())
            ->firstOrFail();

        abort_unless(
            $booking->status === Booking::STATUS_ACCEPTED,
            403
        );

        $this->cancellationBookingId = $booking->id;
        $this->cancellationReason = '';
    }

    public function closeCancellationForm(): void
    {
        $this->reset([
            'cancellationBookingId',
            'cancellationReason',
        ]);
    }

    public function submitCancellationRequest(): void
    {
        $validated = $this->validate([
            'cancellationBookingId' => ['required', 'integer'],
            'cancellationReason' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'cancellationReason.required' => 'Alasan pembatalan wajib diisi.',
            'cancellationReason.min' => 'Alasan pembatalan minimal 10 karakter.',
            'cancellationReason.max' => 'Alasan pembatalan maksimal 2000 karakter.',
        ]);

        DB::transaction(function () use ($validated) {
            $booking = Booking::query()
                ->whereKey($validated['cancellationBookingId'])
                ->where('customer_id', Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $booking->status === Booking::STATUS_ACCEPTED,
                403
            );

            $hasActiveRequest = BookingCancellationRequest::query()
                ->where('booking_id', $booking->id)
                ->whereIn('status', [
                    BookingCancellationRequest::STATUS_PENDING,
                    BookingCancellationRequest::STATUS_ESCALATED,
                ])
                ->exists();

            if ($hasActiveRequest) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cancellationReason' => 'Permintaan pembatalan untuk pesanan ini sudah ada.',
                ]);
            }

            BookingCancellationRequest::create([
                'booking_id' => $booking->id,
                'requester_id' => Auth::id(),
                'reason' => $validated['cancellationReason'],
                'status' => BookingCancellationRequest::STATUS_PENDING,
                'response_deadline' => now()->addHours(24),
            ]);

            $booking->update([
                'status' => Booking::STATUS_CANCELLATION_REQUESTED,
            ]);
        });

        $this->closeCancellationForm();

        session()->flash(
            'booking_success',
            'Permintaan pembatalan berhasil dikirim. Provider memiliki waktu 24 jam untuk merespons.'
        );
    }

    public function approveProviderCancellation(int $bookingId): void
    {
        $result = DB::transaction(function () use ($bookingId) {
            $booking = Booking::query()
                ->whereKey($bookingId)
                ->where('customer_id', Auth::id())
                ->where('status', Booking::STATUS_CANCELLATION_REQUESTED)
                ->lockForUpdate()
                ->firstOrFail();

            $request = BookingCancellationRequest::query()
                ->where('booking_id', $booking->id)
                ->where('status', BookingCancellationRequest::STATUS_PENDING)
                ->lockForUpdate()
                ->latest()
                ->firstOrFail();

            // Customer hanya boleh merespons permintaan dari provider.
            abort_unless($request->requester_id !== Auth::id(), 403);

            if ($request->response_deadline->isPast()) {
                $request->update([
                    'status' => BookingCancellationRequest::STATUS_ESCALATED,
                ]);

                return 'expired';
            }

            $request->update([
                'status' => BookingCancellationRequest::STATUS_APPROVED,
                'responded_by' => Auth::id(),
                'response_reason' => 'Pembatalan disetujui oleh customer.',
                'responded_at' => now(),
            ]);

            $booking->update([
                'status' => Booking::STATUS_CANCELLED,
            ]);

            return 'approved';
        });

        if ($result === 'expired') {
            session()->flash(
                'booking_error',
                'Batas waktu respons telah berakhir. Permintaan perlu ditangani admin.'
            );

            return;
        }

        session()->flash(
            'booking_success',
            'Permintaan pembatalan provider disetujui. Pesanan berhasil dibatalkan.'
        );
    }

    public function rejectProviderCancellation(int $bookingId): void
    {
        $this->validate([
            'cancellationResponseReason' => [
                'required',
                'string',
                'min:10',
                'max:2000',
            ],
        ], [
            'cancellationResponseReason.required' => 'Alasan penolakan wajib diisi.',
            'cancellationResponseReason.min' => 'Alasan minimal 10 karakter.',
            'cancellationResponseReason.max' => 'Alasan maksimal 2000 karakter.',
        ]);

        $result = DB::transaction(function () use ($bookingId) {
            $booking = Booking::query()
                ->whereKey($bookingId)
                ->where('customer_id', Auth::id())
                ->where('status', Booking::STATUS_CANCELLATION_REQUESTED)
                ->lockForUpdate()
                ->firstOrFail();

            $request = BookingCancellationRequest::query()
                ->where('booking_id', $booking->id)
                ->where('status', BookingCancellationRequest::STATUS_PENDING)
                ->lockForUpdate()
                ->latest()
                ->firstOrFail();

            abort_unless($request->requester_id !== Auth::id(), 403);

            if ($request->response_deadline->isPast()) {
                $request->update([
                    'status' => BookingCancellationRequest::STATUS_ESCALATED,
                ]);

                return 'expired';
            }

            $request->update([
                'status' => BookingCancellationRequest::STATUS_REJECTED,
                'responded_by' => Auth::id(),
                'response_reason' => $this->cancellationResponseReason,
                'responded_at' => now(),
            ]);

            $booking->update([
                'status' => Booking::STATUS_ACCEPTED,
            ]);

            return 'rejected';
        });

        if ($result === 'expired') {
            session()->flash(
                'booking_error',
                'Batas waktu respons telah berakhir. Permintaan perlu ditangani admin.'
            );

            return;
        }

        $this->cancellationResponseReason = '';

        session()->flash(
            'booking_success',
            'Permintaan pembatalan ditolak. Booking kembali berstatus diterima.'
        );
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            'pending_provider' => 'Menunggu Konfirmasi',
            'accepted' => 'Diterima Provider',
            'rejected' => 'Ditolak Provider',
            'cancellation_requested' => 'Menunggu Persetujuan Pembatalan',
            'cancelled' => 'Dibatalkan',
            'completed' => 'Selesai',
            default => 'Status Tidak Diketahui',
        };
    }

    public function statusColor(string $status): string
    {
        return match ($status) {
            'pending_provider' => 'bg-yellow-100 text-yellow-800',
            'accepted' => 'bg-green-100 text-green-800',
            'rejected' => 'bg-red-100 text-red-800',
            'cancellation_requested' => 'bg-purple-100 text-purple-800',
            'cancelled' => 'bg-gray-100 text-gray-700',
            'completed' => 'bg-blue-100 text-blue-800',
            default => 'bg-gray-100 text-gray-700',
        };
    }
};
?>

<div class="min-h-screen bg-gray-50 px-4 py-8 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-5xl">

        <div class="mb-6">
            @if (session()->has('booking_success'))
                <div class="mb-4 rounded-lg bg-green-100 p-4 text-sm text-green-800">
                    {{ session('booking_success') }}
                </div>
            @endif
            @if (session()->has('booking_error'))
                <div class="mb-4 rounded-lg bg-red-100 p-4 text-sm text-red-700">
                    {{ session('booking_error') }}
                </div>
            @endif
            <h1 class="text-2xl font-bold text-gray-900">
                Riwayat Pemesanan
            </h1>

            <p class="mt-2 text-sm text-gray-600">
                Daftar layanan yang pernah Anda pesan.
            </p>
        </div>

        @forelse ($bookings as $booking)
            <div class="mb-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-gray-500">
                            {{ $booking->created_at->format('d M Y, H:i') }}
                        </p>

                        <h2 class="mt-1 text-lg font-bold text-gray-900">
                            {{ $booking->providerService->title }}
                        </h2>

                        <p class="mt-1 text-sm text-gray-600">
                            {{ $booking->providerService->category->name }}
                        </p>
                    </div>

                    <span class="rounded-full px-3 py-1 text-xs font-semibold
                        {{ $this->statusColor($booking->status) }}">
                        {{ $this->statusLabel($booking->status) }}
                    </span>
                </div>

                <div class="mt-5 grid gap-4 border-t border-gray-100 pt-4 sm:grid-cols-2">

                    <div>
                        <p class="text-xs text-gray-500">Provider</p>

                        <p class="mt-1 font-medium text-gray-800">
                            {{ $booking->providerService->providerProfile->display_name
                                ?: $booking->providerService->providerProfile->user->name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Paket Harga</p>

                        <p class="mt-1 font-medium text-gray-800">
                            {{ $booking->package_name }}
                        </p>

                        <p class="text-sm text-gray-500">
                            {{ $booking->duration_value }}
                            {{ $booking->duration_unit }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Jadwal Layanan</p>

                        <p class="mt-1 font-medium text-gray-800">
                            {{ $booking->scheduled_at->format('d M Y, H:i') }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Total Biaya</p>

                        <p class="mt-1 font-bold text-blue-700">
                            Rp {{ number_format($booking->price, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-xs text-gray-500">Alamat Layanan</p>

                        <p class="mt-1 text-sm text-gray-700">
                            {{ $booking->service_address }}
                        </p>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                        @if ($booking->status === 'pending_provider')
                            <button
                                type="button"
                                wire:click="cancelPendingBooking({{ $booking->id }})"
                                wire:confirm="Apakah Anda yakin ingin membatalkan pesanan ini?"
                                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
                            >
                                Batalkan Pesanan
                            </button>

                        @elseif ($booking->status === 'accepted')
                            <button
                                type="button"
                                wire:click="openCancellationForm({{ $booking->id }})"
                                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
                            >
                                Ajukan Pembatalan
                            </button>

                        @elseif ($booking->status === 'cancellation_requested')
                            @php
                                $cancellationRequest = $booking->cancellationRequests
                                    ->sortByDesc('id')
                                    ->first();
                            @endphp

                            @if ($cancellationRequest)
                                @if ($cancellationRequest->status === 'escalated')
                                    <div class="w-full rounded-lg bg-orange-50 p-4 text-sm text-orange-800">
                                        Permintaan pembatalan telah melewati batas waktu respons
                                        dan sedang menunggu penanganan admin.
                                    </div>

                                @elseif ($cancellationRequest->requester_id === auth()->id())
                                    <div class="w-full rounded-lg bg-purple-50 p-4 text-sm text-purple-700">
                                        Permintaan pembatalan Anda sedang menunggu tanggapan provider.
                                    </div>

                                @else
                                    <div class="w-full rounded-lg border border-orange-200 bg-orange-50 p-4">
                                        <h3 class="font-semibold text-orange-900">
                                            Provider Mengajukan Pembatalan
                                        </h3>

                                        <p class="mt-2 text-sm text-gray-700">
                                            Alasan:
                                            {{ $cancellationRequest->reason }}
                                        </p>

                                        <p class="mt-2 text-xs text-gray-600">
                                            Batas respons:
                                            {{ $cancellationRequest->response_deadline->format('d M Y, H:i') }}
                                        </p>

                                        <div class="mt-4">
                                            <button
                                                type="button"
                                                wire:click="approveProviderCancellation({{ $booking->id }})"
                                                wire:confirm="Apakah Anda yakin menyetujui pembatalan ini?"
                                                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700"
                                            >
                                                Setujui Pembatalan
                                            </button>
                                        </div>

                                        <div class="mt-4">
                                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                                Alasan Menolak Pembatalan
                                            </label>

                                            <textarea
                                                wire:model="cancellationResponseReason"
                                                rows="3"
                                                class="w-full rounded-lg border border-gray-300 p-3 text-sm"
                                                placeholder="Jelaskan alasan Anda menolak pembatalan..."
                                            ></textarea>

                                            @error('cancellationResponseReason')
                                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                            @enderror

                                            <button
                                                type="button"
                                                wire:click="rejectProviderCancellation({{ $booking->id }})"
                                                class="mt-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-100"
                                            >
                                                Tolak Pembatalan
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            @endif
                        @endif

                    </div>

                </div>
            </div>
        @empty
            <div class="rounded-xl border border-gray-200 bg-white p-10 text-center">
                <h2 class="font-semibold text-gray-800">
                    Belum Ada Pemesanan
                </h2>

                <p class="mt-2 text-sm text-gray-500">
                    Pesanan layanan Anda akan muncul di halaman ini.
                </p>

                <a
                    href="{{ route('customer.services.index') }}"
                    class="mt-5 inline-block rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                >
                    Cari Layanan
                </a>
            </div>
        @endforelse

        @if ($cancellationBookingId)
            <div class="mb-6 rounded-xl border border-orange-200 bg-white p-5 shadow-sm">
                <h3 class="text-lg font-bold text-gray-900">
                    Ajukan Pembatalan Pesanan
                </h3>

                <p class="mt-2 text-sm text-gray-600">
                    Jelaskan alasan pembatalan. Provider memiliki waktu 24 jam
                    untuk menyetujui atau menolak permintaan Anda.
                </p>

                <form wire:submit="submitCancellationRequest" class="mt-4">
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Alasan Pembatalan
                    </label>

                    <textarea
                        wire:model="cancellationReason"
                        rows="4"
                        class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Tuliskan alasan pembatalan secara jelas..."
                    ></textarea>

                    @error('cancellationReason')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="mt-4 flex gap-2">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            Kirim Permintaan
                        </button>

                        <button
                            type="button"
                            wire:click="closeCancellationForm"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                        >
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <div class="mt-6">
            {{ $bookings->links() }}
        </div>

    </div>
</div>
