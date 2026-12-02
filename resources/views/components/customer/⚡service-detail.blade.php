<?php

use App\Models\ProviderService;
use Livewire\Component;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

new class extends Component
{
    public ProviderService $service;
    public ?int $selectedPriceId = null;
    public string $scheduledAt = '';
    public string $serviceAddress = '';
    public string $customerNote = '';

    public function mount(ProviderService $service): void
    {
        $service->load([
            'category',
            'providerProfile.user',
            'skills',
            'prices' => fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('price'),
        ]);

        abort_unless($service->is_active, 404);
        abort_unless($service->category?->is_active, 404);
        abort_unless($service->providerProfile?->user, 404);

        abort_unless(
            $service->providerProfile->isVerifiedForCategory(
                $service->category->slug
            ),
            404
        );

        $this->service = $service;
        $this->selectedPriceId = $service->prices->first()?->id;
    }

    public function selectPrice(int $priceId): void
    {
        $exists = $this->service
            ->prices()
            ->where('id', $priceId)
            ->where('is_active', true)
            ->exists();

        abort_unless($exists, 404);

        $this->selectedPriceId = $priceId;
    }

    public function createBooking(): void
    {
        $validated = $this->validate([
            'selectedPriceId' => ['required', 'integer'],
            'scheduledAt' => ['required', 'date', 'after:now'],
            'serviceAddress' => ['required', 'string', 'max:2000'],
            'customerNote' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->service->loadMissing('category', 'providerProfile');

        abort_unless($this->service->is_active, 404);
        abort_unless($this->service->category?->is_active, 404);
        abort_unless(
            $this->service->providerProfile?->isVerifiedForCategory(
                $this->service->category->slug
            ),
            404
        );

        $price = $this->service->prices()
            ->where('id', $validated['selectedPriceId'])
            ->where('is_active', true)
            ->firstOrFail();

        $providerProfileId = $this->service->provider_profile_id;

        $result = DB::transaction(function () use (
            $validated,
            $price,
            $providerProfileId
        ) {
            // Kunci profil provider agar pemeriksaan jadwal
            // berjalan konsisten dengan proses penerimaan booking.
            \App\Models\ProviderProfile::query()
                ->whereKey($providerProfileId)
                ->lockForUpdate()
                ->firstOrFail();

            $newStart = Carbon::parse($validated['scheduledAt'])->startOfDay();

            $newEnd = $this->getBookingEndExclusive(
                $newStart,
                $price->duration_value,
                $price->duration_unit
            );

            // Periksa semua booking yang sudah diterima provider.
            $acceptedBookings = Booking::query()
                ->where('status', Booking::STATUS_ACCEPTED)
                ->whereHas('providerService', function ($query) use ($providerProfileId) {
                    $query->where('provider_profile_id', $providerProfileId);
                })
                ->lockForUpdate()
                ->get();

            foreach ($acceptedBookings as $existingBooking) {
                $existingStart = $existingBooking->scheduled_at
                    ->copy()
                    ->startOfDay();

                $existingEnd = $this->getBookingEndExclusive(
                    $existingStart,
                    $existingBooking->duration_value,
                    $existingBooking->duration_unit
                );

                $hasOverlap = $newStart->lt($existingEnd)
                    && $existingStart->lt($newEnd);

                if ($hasOverlap) {
                    return 'conflict';
                }
            }

            // Jika jadwal tersedia, buat booking baru.
            Booking::create([
                'customer_id' => Auth::id(),
                'provider_service_id' => $this->service->id,
                'provider_service_price_id' => $price->id,
                'package_name' => $price->package_name,
                'duration_value' => $price->duration_value,
                'duration_unit' => $price->duration_unit,
                'price' => $price->price,
                'scheduled_at' => $validated['scheduledAt'],
                'service_address' => $validated['serviceAddress'],
                'customer_note' => $validated['customerNote'] ?: null,
                'status' => Booking::STATUS_PENDING_PROVIDER,
            ]);

            return 'created';
        });

        if ($result === 'conflict') {
            session()->flash(
                'booking_error',
                'Jadwal tidak tersedia. Provider sudah memiliki pesanan pada tanggal tersebut. Silakan pilih tanggal lain.'
            );

            return;
        }

        $this->reset([
            'scheduledAt',
            'serviceAddress',
            'customerNote',
        ]);

        session()->flash(
            'booking_success',
            'Pemesanan berhasil dikirim. Menunggu konfirmasi provider.'
        );
    }

    private function getBookingEndExclusive(
    Carbon $start,
    int $durationValue,
    string $durationUnit
    ): Carbon {
        $date = $start->copy()->startOfDay();

        return match ($durationUnit) {
            'day' => $date->addDays($durationValue),
            'week' => $date->addWeeks($durationValue),
            'month' => $date->addMonthsNoOverflow($durationValue),

            default => throw new \InvalidArgumentException(
                'Satuan durasi booking tidak valid.'
            ),
        };
    }
};
?>

<div class="min-h-screen bg-gray-50 px-4 py-8 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-5xl">

        <a
            href="{{ route('customer.services.index') }}"
            class="text-sm font-medium text-blue-600 hover:text-blue-800"
        >
            ← Kembali ke Daftar Layanan
        </a>

        <div class="mt-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                {{ $service->category->name }}
            </span>

            <h1 class="mt-4 text-2xl font-bold text-gray-900">
                {{ $service->title }}
            </h1>

            <p class="mt-2 text-sm text-gray-600">
                Provider:
                {{ $service->providerProfile->display_name
                    ?: $service->providerProfile->user->name }}
            </p>

            <div class="mt-6 border-t border-gray-100 pt-5">
                <h2 class="font-semibold text-gray-900">
                    Deskripsi Layanan
                </h2>

                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-600">
                    {{ $service->description ?: 'Belum ada deskripsi.' }}
                </p>
            </div>

            <div class="mt-6 border-t border-gray-100 pt-5">
                <h2 class="font-semibold text-gray-900">
                    Pengalaman
                </h2>

                <p class="mt-2 text-sm text-gray-600">
                    {{ $service->experience_years ?? 0 }} tahun
                </p>
            </div>

            <div class="mt-6 border-t border-gray-100 pt-5">
                <h2 class="font-semibold text-gray-900">
                    Keahlian
                </h2>

                <div class="mt-3 flex flex-wrap gap-2">
                    @forelse ($service->skills as $skill)
                        <span class="rounded-full bg-gray-100 px-3 py-2 text-sm text-gray-700">
                            {{ $skill->name }}
                        </span>
                    @empty
                        <p class="text-sm text-gray-500">
                            Belum ada keahlian yang dipilih.
                        </p>
                    @endforelse
                </div>
            </div>

            <div class="mt-6 border-t border-gray-100 pt-5">
                <h2 class="font-semibold text-gray-900">
                    Paket Harga
                </h2>

                <div class="mt-3 space-y-3">
                    @forelse ($service->prices as $price)
                        <button
                            type="button"
                            wire:click="selectPrice({{ $price->id }})"
                            class="flex w-full items-center justify-between gap-4 rounded-lg border p-4 text-left transition
                                {{ $selectedPriceId === $price->id
                                    ? 'border-blue-600 bg-blue-50'
                                    : 'border-gray-200 bg-white hover:border-blue-300' }}"
                        >
                            <div>
                                <p class="font-medium text-gray-800">
                                    {{ $price->package_name }}
                                </p>

                                <p class="mt-1 text-sm text-gray-500">
                                    {{ $price->duration_value }}
                                    {{ $price->duration_unit }}
                                </p>
                            </div>

                            <div class="text-right">
                                <p class="font-bold text-blue-700">
                                    Rp {{ number_format($price->price, 0, ',', '.') }}
                                </p>

                                <p class="mt-1 text-xs text-blue-600">
                                    {{ $selectedPriceId === $price->id ? 'Terpilih' : 'Pilih paket' }}
                                </p>
                            </div>
                        </button>
                    @empty
                        <p class="text-sm text-gray-500">
                            Belum ada paket harga aktif.
                        </p>
                    @endforelse
                </div>

                <div class="mt-8 border-t border-gray-100 pt-6">
                    <h2 class="text-lg font-semibold text-gray-900">
                        Formulir Pemesanan
                    </h2>

                    @if ($selectedPriceId)
                        @php
                            $selectedPrice = $service->prices->firstWhere('id', $selectedPriceId);
                        @endphp

                        @if ($selectedPrice)
                            <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4">
                                <p class="text-sm text-blue-700">Paket yang dipilih</p>

                                <p class="mt-1 font-semibold text-gray-900">
                                    {{ $selectedPrice->package_name }}
                                </p>

                                <p class="mt-1 font-bold text-blue-700">
                                    Rp {{ number_format($selectedPrice->price, 0, ',', '.') }}
                                </p>
                            </div>
                        @endif
                    @endif

                    @if (session()->has('booking_success'))
                        <div class="mt-4 rounded-lg bg-green-50 p-4 text-sm text-green-700">
                            {{ session('booking_success') }}
                        </div>
                    @endif

                    @if (session()->has('booking_error'))
                        <div class="mb-4 rounded-lg bg-red-100 p-4 text-sm text-red-700">
                            {{ session('booking_error') }}
                        </div>
                    @endif

                    @if ($service->prices->isNotEmpty())
                        <form wire:submit="createBooking" class="mt-5 space-y-5">

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Tanggal dan Waktu Layanan
                                </label>

                                <input
                                    type="datetime-local"
                                    wire:model="scheduledAt"
                                    min="{{ now()->format('Y-m-d\TH:i') }}"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-3"
                                >

                                @error('scheduledAt')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Alamat Layanan
                                </label>

                                <textarea
                                    wire:model="serviceAddress"
                                    rows="3"
                                    placeholder="Masukkan alamat lengkap lokasi layanan"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-3"
                                ></textarea>

                                @error('serviceAddress')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">
                                    Catatan Tambahan (Opsional)
                                </label>

                                <textarea
                                    wire:model="customerNote"
                                    rows="3"
                                    placeholder="Tuliskan kebutuhan khusus jika ada"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-3"
                                ></textarea>

                                @error('customerNote')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="w-full rounded-lg bg-blue-600 px-5 py-3 font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                            >
                                <span wire:loading.remove wire:target="createBooking">
                                    Pesan Layanan
                                </span>

                                <span wire:loading wire:target="createBooking">
                                    Memproses Pemesanan...
                                </span>
                            </button>
                        </form>
                    @else
                        <p class="mt-3 text-sm text-gray-500">
                            Belum tersedia paket harga untuk layanan ini.
                        </p>
                    @endif
                </div>

            </div>

        </div>
    </div>
</div>
