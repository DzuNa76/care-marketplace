<?php

use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public function with(): array
    {
        $bookings = Booking::query()
            ->with([
                'providerService.category',
                'providerService.providerProfile.user',
            ])
            ->where('customer_id', Auth::id())
            ->latest()
            ->paginate(10);

        return [
            'bookings' => $bookings,
        ];
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            'pending_provider' => 'Menunggu Konfirmasi',
            'accepted' => 'Diterima Provider',
            'rejected' => 'Ditolak Provider',
            'cancelled' => 'Dibatalkan',
            default => 'Status Tidak Diketahui',
        };
    }

    public function statusColor(string $status): string
    {
        return match ($status) {
            'pending_provider' => 'bg-yellow-100 text-yellow-800',
            'accepted' => 'bg-green-100 text-green-800',
            'rejected' => 'bg-red-100 text-red-800',
            'cancelled' => 'bg-gray-100 text-gray-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }
};
?>

<div class="min-h-screen bg-gray-50 px-4 py-8 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-5xl">

        <div class="mb-6">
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

        <div class="mt-6">
            {{ $bookings->links() }}
        </div>

    </div>
</div>
