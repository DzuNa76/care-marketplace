<?php

use App\Models\ProviderService;
use Livewire\Component;

new class extends Component
{
    public ProviderService $service;
    public ?int $selectedPriceId = null;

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
            </div>

        </div>
    </div>
</div>
