
<?php

use App\Models\Booking;
use App\Models\ProviderProfile;
use App\Models\BookingCancellationRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $cancellationResponseReason = '';
    public ?int $cancellationBookingId = null;
    public string $cancellationReason = '';

    public function with(): array
    {
        $providerProfile = Auth::user()->providerProfile;

        abort_unless($providerProfile, 403);

        $bookings = Booking::query()
            ->with([
                'customer',
                'providerService.category',
                'cancellationRequests.requester',
            ])
            ->whereHas('providerService', function ($query) use ($providerProfile) {
                $query->where(
                    'provider_profile_id',
                    $providerProfile->id
                );
            })
            ->latest()
            ->paginate(10);

        return [
            'bookings' => $bookings,
        ];
    }

    public function acceptBooking(int $bookingId): void
    {
        $providerProfile = Auth::user()->providerProfile;

        abort_unless($providerProfile, 403);

        $result = DB::transaction(function () use ($providerProfile, $bookingId) {

            // Kunci profil provider agar proses penerimaan booking
            // untuk provider yang sama berjalan secara bergantian.
            ProviderProfile::query()
                ->whereKey($providerProfile->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Pastikan booking memang milik provider yang sedang login.
            $booking = Booking::query()
                ->whereKey($bookingId)
                ->whereHas('providerService', function ($query) use ($providerProfile) {
                    $query->where('provider_profile_id', $providerProfile->id);
                })
                ->lockForUpdate()
                ->firstOrFail();

            // Hanya booking yang menunggu konfirmasi yang dapat diterima.
            if ($booking->status !== Booking::STATUS_PENDING_PROVIDER) {
                return 'not_pending';
            }

            $newStart = $booking->scheduled_at->copy()->startOfDay();
            $newEnd = $this->getBookingEndExclusive($booking);

            // Ambil semua booking yang sudah diterima provider,
            // termasuk booking dari kategori layanan lainnya.
            $acceptedBookings = Booking::query()
                ->whereIn('status', [
                    Booking::STATUS_ACCEPTED,
                    Booking::STATUS_CANCELLATION_REQUESTED,
                ])
                ->whereHas('providerService', function ($query) use ($providerProfile) {
                    $query->where('provider_profile_id', $providerProfile->id);
                })
                ->lockForUpdate()
                ->get();

            foreach ($acceptedBookings as $existingBooking) {

                $existingStart = $existingBooking->scheduled_at
                    ->copy()
                    ->startOfDay();

                $existingEnd = $this->getBookingEndExclusive($existingBooking);

                // Periksa apakah kedua rentang tanggal bertabrakan.
                $hasOverlap = $newStart->lt($existingEnd)
                    && $existingStart->lt($newEnd);

                if ($hasOverlap) {
                    return 'conflict';
                }
            }

            // Tidak ada jadwal yang bertabrakan.
            $booking->update([
                'status' => Booking::STATUS_ACCEPTED,
            ]);

            return 'accepted';
        });

        if ($result === 'conflict') {
            session()->flash(
                'booking_error',
                'Pesanan tidak dapat diterima karena jadwal bertabrakan dengan booking lain yang sudah diterima.'
            );

            return;
        }

        if ($result === 'not_pending') {
            session()->flash(
                'booking_error',
                'Pesanan ini sudah diproses sebelumnya.'
            );

            return;
        }

        session()->flash(
            'booking_success',
            'Pesanan berhasil diterima.'
        );
    }

    private function getBookingEndExclusive(Booking $booking)
    {
        $start = $booking->scheduled_at->copy()->startOfDay();

        return match ($booking->duration_unit) {
            'day' => $start->addDays($booking->duration_value),

            'week' => $start->addWeeks($booking->duration_value),

            'month' => $start->addMonthsNoOverflow($booking->duration_value),

            default => throw new \InvalidArgumentException(
                'Satuan durasi booking tidak valid.'
            ),
        };
    }

    public function rejectBooking(int $bookingId): void
    {
        $providerProfile = Auth::user()->providerProfile;

        abort_unless($providerProfile, 403);

        $booking = Booking::query()
            ->whereHas('providerService', function ($query) use ($providerProfile) {
                $query->where(
                    'provider_profile_id',
                    $providerProfile->id
                );
            })
            ->whereKey($bookingId)
            ->firstOrFail();

        abort_unless(
            $booking->status === Booking::STATUS_PENDING_PROVIDER,
            403
        );

        $booking->update([
            'status' => Booking::STATUS_REJECTED,
        ]);

        session()->flash(
            'success',
            'Pesanan berhasil ditolak.'
        );
    }

    public function openCancellationForm(int $bookingId): void
    {
        $this->cancellationBookingId = $bookingId;
        $this->cancellationReason = '';
        $this->resetValidation();
    }

    public function closeCancellationForm(): void
    {
        $this->cancellationBookingId = null;
        $this->cancellationReason = '';
        $this->resetValidation();
    }

    public function requestCancellation(): void
    {
        $this->validate([
            'cancellationBookingId' => [
                'required',
                'integer',
            ],
            'cancellationReason' => [
                'required',
                'string',
                'min:10',
                'max:2000',
            ],
        ], [
            'cancellationReason.required' => 'Alasan pembatalan wajib diisi.',
            'cancellationReason.min' => 'Alasan minimal 10 karakter.',
            'cancellationReason.max' => 'Alasan maksimal 2000 karakter.',
        ]);

        $providerProfile = Auth::user()->providerProfile;

        abort_unless($providerProfile, 403);

        $result = DB::transaction(function () use ($providerProfile) {

            ProviderProfile::query()
                ->whereKey($providerProfile->id)
                ->lockForUpdate()
                ->firstOrFail();

            $booking = Booking::query()
                ->whereKey($this->cancellationBookingId)
                ->whereHas('providerService', function ($query) use ($providerProfile) {
                    $query->where('provider_profile_id', $providerProfile->id);
                })
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->status !== Booking::STATUS_ACCEPTED) {
                return 'invalid_status';
            }

            $existingRequest = BookingCancellationRequest::query()
                ->where('booking_id', $booking->id)
                ->whereIn('status', [
                    BookingCancellationRequest::STATUS_PENDING,
                    BookingCancellationRequest::STATUS_ESCALATED,
                ])
                ->exists();

            if ($existingRequest) {
                return 'existing_request';
            }

            BookingCancellationRequest::create([
                'booking_id' => $booking->id,
                'requester_id' => Auth::id(),
                'reason' => $this->cancellationReason,
                'status' => BookingCancellationRequest::STATUS_PENDING,
                'response_deadline' => now()->addHours(24),
            ]);

            $booking->update([
                'status' => Booking::STATUS_CANCELLATION_REQUESTED,
            ]);

            return 'success';
        });

        if ($result === 'invalid_status') {
            session()->flash('booking_error', 'Booking tidak dapat diajukan untuk pembatalan karena statusnya sudah berubah.');
            return;
        }

        if ($result === 'existing_request') {
            session()->flash('booking_error', 'Masih terdapat permintaan pembatalan yang belum diselesaikan.');
            return;
        }

        $this->closeCancellationForm();

        session()->flash(
            'booking_success',
            'Permintaan pembatalan berhasil dikirim kepada customer.'
        );
    }

    public function approveCancellation(int $bookingId): void
    {
        $providerProfile = Auth::user()->providerProfile;

        abort_unless($providerProfile, 403);

        $result = DB::transaction(function () use ($providerProfile, $bookingId) {

            ProviderProfile::query()
                ->whereKey($providerProfile->id)
                ->lockForUpdate()
                ->firstOrFail();

            $booking = Booking::query()
                ->whereKey($bookingId)
                ->where('status', Booking::STATUS_CANCELLATION_REQUESTED)
                ->whereHas('providerService', function ($query) use ($providerProfile) {
                    $query->where('provider_profile_id', $providerProfile->id);
                })
                ->lockForUpdate()
                ->firstOrFail();

            $request = BookingCancellationRequest::query()
                ->where('booking_id', $booking->id)
                ->where('status', BookingCancellationRequest::STATUS_PENDING)
                ->lockForUpdate()
                ->latest()
                ->firstOrFail();

            // Provider hanya boleh menanggapi permintaan customer.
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
                'response_reason' => 'Pembatalan disetujui oleh provider.',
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
                'Batas waktu tanggapan telah berakhir. Permintaan perlu ditangani admin.'
            );

            return;
        }

        session()->flash(
            'booking_success',
            'Pembatalan disetujui. Booking berhasil dibatalkan dan jadwal provider tersedia kembali.'
        );
    }

    public function rejectCancellation(int $bookingId): void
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
        ]);

        $providerProfile = Auth::user()->providerProfile;

        abort_unless($providerProfile, 403);

        $result = DB::transaction(function () use ($providerProfile, $bookingId) {

            ProviderProfile::query()
                ->whereKey($providerProfile->id)
                ->lockForUpdate()
                ->firstOrFail();

            $booking = Booking::query()
                ->whereKey($bookingId)
                ->where('status', Booking::STATUS_CANCELLATION_REQUESTED)
                ->whereHas('providerService', function ($query) use ($providerProfile) {
                    $query->where('provider_profile_id', $providerProfile->id);
                })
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
                'Batas waktu tanggapan telah berakhir. Permintaan perlu ditangani admin.'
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
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
            'cancellation_requested' => 'Menunggu Persetujuan Pembatalan',
            'cancelled' => 'Dibatalkan',
            default => 'Tidak Diketahui',
        };
    }

    public function statusColor(string $status): string
    {
        return match ($status) {
            'pending_provider' => 'bg-yellow-100 text-yellow-800',
            'accepted' => 'bg-green-100 text-green-800',
            'rejected' => 'bg-red-100 text-red-800',
            'cancellation_requested' => 'bg-orange-100 text-orange-800',
            'cancelled' => 'bg-gray-100 text-gray-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }
};
?>

<div class="min-h-screen bg-gray-50 px-4 py-8 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-6xl">

        <div class="mb-6">
            <a href="{{ route('provider.dashboard') }}"
                class="text-sm font-medium text-blue-600 hover:text-blue-800">
                ← Kembali ke Dashboard
            </a>

            <h1 class="mt-4 text-2xl font-bold text-gray-900">
                Pesanan Masuk
            </h1>

            <p class="mt-2 text-sm text-gray-600">
                Kelola permintaan pemesanan dari customer.
            </p>
        </div>

        @if (session()->has('booking_error'))
            <div class="mb-4 rounded-lg bg-red-100 p-4 text-sm text-red-700">
                {{ session('booking_error') }}
            </div>
        @endif

        @if (session()->has('booking_success'))
            <div class="mb-4 rounded-lg bg-green-100 p-4 text-sm text-green-700">
                {{ session('booking_success') }}
            </div>
        @endif

        @forelse ($bookings as $booking)
            <div class="mb-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-gray-500">
                            {{ $booking->created_at->format('d M Y, H:i') }}
                        </p>

                        <h2 class="mt-1 text-lg font-bold text-gray-900">
                            {{ $booking->providerService->title }}
                        </h2>

                        <p class="text-sm text-gray-500">
                            {{ $booking->providerService->category->name }}
                        </p>
                    </div>

                    @php
                        $latestCancellationRequest = $booking->cancellationRequests
                            ->sortByDesc('id')
                            ->first();

                        $isCancellationEscalated =
                            $booking->status === 'cancellation_requested'
                            && $latestCancellationRequest?->status === 'escalated';
                    @endphp

                    <span class="rounded-full px-3 py-1 text-xs font-semibold
                        {{ $isCancellationEscalated
                            ? 'bg-red-100 text-red-800'
                            : $this->statusColor($booking->status) }}">

                        {{ $isCancellationEscalated
                            ? 'Menunggu Penanganan Admin'
                            : $this->statusLabel($booking->status) }}
                    </span>
                </div>

                <div class="mt-5 grid gap-5 border-t border-gray-100 pt-5 sm:grid-cols-2">

                    <div>
                        <p class="text-xs text-gray-500">Customer</p>
                        <p class="mt-1 font-semibold text-gray-800">
                            {{ $booking->customer->name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Paket Harga</p>
                        <p class="mt-1 font-semibold text-gray-800">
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

                    @if ($booking->customer_note)
                        <div class="sm:col-span-2">
                            <p class="text-xs text-gray-500">Catatan Customer</p>
                            <p class="mt-1 text-sm text-gray-700">
                                {{ $booking->customer_note }}
                            </p>
                        </div>
                    @endif

                </div>


                @if ($booking->status === 'cancellation_requested')

                    @php
                        $cancellationRequest = $booking->cancellationRequests
                            ->whereIn('status', ['pending', 'escalated'])
                            ->sortByDesc('id')
                            ->first();
                    @endphp

                    @if ($cancellationRequest)

                        <div class="mt-6 rounded-xl border border-orange-200 bg-orange-50 p-5">

                            <h3 class="font-bold text-orange-900">
                                Permintaan Pembatalan
                            </h3>

                            <p class="mt-3 text-sm text-gray-700">
                                <strong>Pengaju:</strong>
                                {{ $cancellationRequest->requester->name }}
                            </p>

                            <p class="mt-3 text-sm font-semibold text-gray-700">
                                Alasan Pembatalan:
                            </p>

                            <p class="mt-1 text-sm text-gray-700">
                                {{ $cancellationRequest->reason }}
                            </p>

                            <p class="mt-3 text-sm text-gray-600">
                                Batas tanggapan:
                                {{ $cancellationRequest->response_deadline->format('d M Y, H:i') }}
                            </p>

                            {{-- Permintaan sudah diteruskan ke admin --}}
                            @if ($cancellationRequest->status === 'escalated')

                                <div class="mt-4 rounded-lg border border-red-200 bg-red-100 p-4">
                                    <p class="text-sm font-semibold text-red-800">
                                        Permintaan Menunggu Penanganan Admin
                                    </p>

                                    <p class="mt-1 text-sm text-red-700">
                                        Batas waktu tanggapan telah berakhir.
                                        Permintaan pembatalan sedang menunggu keputusan admin.
                                    </p>
                                </div>

                            {{-- Permintaan diajukan oleh provider sendiri --}}
                            @elseif ((int) $cancellationRequest->requester_id === (int) auth()->id())

                                @if ($cancellationRequest->response_deadline->isFuture())

                                    <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4">
                                        <p class="text-sm font-semibold text-blue-800">
                                            Menunggu Tanggapan Customer
                                        </p>

                                        <p class="mt-1 text-sm text-blue-700">
                                            Permintaan pembatalan Anda telah dikirim.
                                            Customer memiliki waktu hingga batas tanggapan
                                            untuk menyetujui atau menolak permintaan tersebut.
                                        </p>
                                    </div>

                                @else

                                    <div class="mt-4 rounded-lg border border-red-200 bg-red-100 p-4">
                                        <p class="text-sm font-semibold text-red-800">
                                            Batas Tanggapan Customer Berakhir
                                        </p>

                                        <p class="mt-1 text-sm text-red-700">
                                            Customer belum memberikan tanggapan dalam waktu
                                            yang ditentukan. Permintaan perlu ditangani admin.
                                        </p>
                                    </div>

                                @endif

                            {{-- Permintaan diajukan oleh customer --}}
                            @else

                                @if ($cancellationRequest->response_deadline->isFuture())

                                    <div class="mt-4 rounded-lg border border-orange-200 bg-white p-4">
                                        <p class="text-sm font-semibold text-orange-800">
                                            Customer Mengajukan Pembatalan
                                        </p>

                                        <p class="mt-1 text-sm text-gray-600">
                                            Silakan setujui atau tolak permintaan pembatalan
                                            sebelum batas waktu tanggapan berakhir.
                                        </p>
                                    </div>

                                    <div class="mt-5 flex flex-wrap gap-3">

                                        <button
                                            type="button"
                                            wire:click="approveCancellation({{ $booking->id }})"
                                            wire:confirm="Apakah Anda yakin menyetujui pembatalan ini?"
                                            wire:loading.attr="disabled"
                                            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
                                            Setujui Pembatalan
                                        </button>

                                    </div>

                                    <div class="mt-4">
                                        <label class="mb-2 block text-sm font-semibold text-gray-700">
                                            Alasan jika menolak pembatalan
                                        </label>

                                        <textarea
                                            wire:model="cancellationResponseReason"
                                            rows="3"
                                            maxlength="2000"
                                            class="w-full rounded-lg border border-gray-300 p-3 text-sm"
                                            placeholder="Jelaskan alasan penolakan..."
                                        ></textarea>

                                        @error('cancellationResponseReason')
                                            <p class="mt-1 text-sm text-red-600">
                                                {{ $message }}
                                            </p>
                                        @enderror

                                        <button
                                            type="button"
                                            wire:click="rejectCancellation({{ $booking->id }})"
                                            wire:confirm="Apakah Anda yakin menolak permintaan pembatalan ini?"
                                            wire:loading.attr="disabled"
                                            class="mt-3 rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50">
                                            Kirim Penolakan
                                        </button>
                                    </div>

                                @else

                                    <div class="mt-4 rounded-lg border border-red-200 bg-red-100 p-4">
                                        <p class="text-sm font-semibold text-red-800">
                                            Batas Waktu Tanggapan Berakhir
                                        </p>

                                        <p class="mt-1 text-sm text-red-700">
                                            Batas waktu untuk menanggapi permintaan customer
                                            telah berakhir. Permintaan perlu ditangani admin.
                                        </p>
                                    </div>

                                @endif

                            @endif

                        </div>

                    @else

                        <div class="mt-6 rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <p class="text-sm text-gray-700">
                                Permintaan pembatalan belum dapat ditampilkan.
                                Silakan hubungi admin untuk pemeriksaan lebih lanjut.
                            </p>
                        </div>

                    @endif

                @endif

                @if ($booking->status === 'pending_provider')
                    <div class="mt-6 flex flex-wrap gap-3 border-t border-gray-100 pt-5">

                        <button
                            type="button"
                            wire:click="acceptBooking({{ $booking->id }})"
                            wire:confirm="Apakah Anda yakin ingin menerima pesanan ini?"
                            wire:loading.attr="disabled"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
                            Terima Pesanan
                        </button>

                        <button
                            type="button"
                            wire:click="rejectBooking({{ $booking->id }})"
                            wire:confirm="Apakah Anda yakin ingin menolak pesanan ini?"
                            wire:loading.attr="disabled"
                            class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50">
                            Tolak Pesanan
                        </button>

                    </div>
                @endif

                @if ($booking->status === 'accepted')
                    <div class="mt-6 border-t border-gray-100 pt-5">
                        <button
                            type="button"
                            wire:click="openCancellationForm({{ $booking->id }})"
                            class="rounded-lg border border-red-300 px-5 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50">
                            Ajukan Pembatalan
                        </button>
                    </div>
                @endif

                @if ($cancellationBookingId === $booking->id)
                    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-5">

                        <h3 class="font-bold text-red-900">
                            Ajukan Pembatalan Booking
                        </h3>

                        <p class="mt-2 text-sm text-gray-600">
                            Customer akan menerima permintaan pembatalan dan memiliki waktu
                            24 jam untuk memberikan tanggapan.
                        </p>

                        <div class="mt-4">
                            <label class="mb-2 block text-sm font-semibold text-gray-700">
                                Alasan Pembatalan
                            </label>

                            <textarea
                                wire:model="cancellationReason"
                                rows="4"
                                maxlength="2000"
                                class="w-full rounded-lg border border-gray-300 bg-white p-3 text-sm"
                                placeholder="Jelaskan alasan Anda mengajukan pembatalan..."
                            ></textarea>

                            @error('cancellationReason')
                                <p class="mt-1 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="mt-4 flex flex-wrap gap-3">
                            <button
                                type="button"
                                wire:click="requestCancellation"
                                wire:confirm="Apakah Anda yakin mengajukan pembatalan booking ini?"
                                wire:loading.attr="disabled"
                                class="rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50">
                                Kirim Permintaan
                            </button>

                            <button
                                type="button"
                                wire:click="closeCancellationForm"
                                class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                Batal
                            </button>
                        </div>

                    </div>
                @endif

            </div>
        @empty
            <div class="rounded-xl border border-gray-200 bg-white p-10 text-center">
                <h2 class="font-semibold text-gray-800">
                    Belum Ada Pesanan
                </h2>

                <p class="mt-2 text-sm text-gray-500">
                    Pesanan dari customer akan muncul di sini.
                </p>
            </div>
        @endforelse

        <div class="mt-6">
            {{ $bookings->links() }}
        </div>

    </div>
</div>
