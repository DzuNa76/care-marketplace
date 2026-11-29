
<?php

use App\Models\ProviderService;
use App\Models\ServiceCategory;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    public string $category = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $categories = ServiceCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();


        $requiredDocumentsByCategory = [
            'caregiver' => ['identity_card', 'selfie'],
            'babysitter' => ['identity_card', 'selfie'],
            'perawat' => [
                'identity_card',
                'selfie',
                'nurse_str',
                'nurse_certificate',
            ],
            'cleaning-service' => ['identity_card', 'selfie'],
        ];

        $services = ProviderService::query()
            ->with([
                'category',
                'providerProfile.user',
                'prices' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('price'),
            ])
            ->where('is_active', true)
            ->whereHas('category', function ($query) {
                $query->where('is_active', true);
            })
            ->whereHas('providerProfile', function ($query) {
                $query->whereHas('user');
            })
            ->where(function ($query) use ($requiredDocumentsByCategory) {
                foreach ($requiredDocumentsByCategory as $slug => $requiredDocuments) {
                    $query->orWhere(function ($categoryQuery) use ($slug, $requiredDocuments) {
                        $categoryQuery
                            ->whereHas('category', function ($query) use ($slug) {
                                $query->where('slug', $slug);
                            })
                            ->whereHas('providerProfile', function ($profileQuery) use ($requiredDocuments) {
                                $profileQuery->whereHas(
                                    'verificationDocuments',
                                    function ($documentQuery) use ($requiredDocuments) {
                                        $documentQuery
                                            ->whereIn('document_type', $requiredDocuments)
                                            ->where('status', 'approved')
                                            ->where(function ($expiryQuery) {
                                                $expiryQuery
                                                    ->whereNull('expires_at')
                                                    ->orWhereDate('expires_at', '>=', today());
                                            });
                                    },
                                    '=',
                                    count($requiredDocuments)
                                );
                            });
                    });
                }
            })
            ->when($this->category !== '', function ($query) {
                $query->whereHas('category', function ($categoryQuery) {
                    $categoryQuery->where('slug', $this->category);
                });
            })
            ->when(trim($this->search) !== '', function ($query) {
                $search = trim($this->search);

                $query->where(function ($serviceQuery) use ($search) {
                    $serviceQuery
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('providerProfile', function ($profileQuery) use ($search) {
                            $profileQuery
                                ->where('display_name', 'like', "%{$search}%")
                                ->orWhereHas('user', function ($userQuery) use ($search) {
                                    $userQuery->where('name', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->latest()
            ->paginate(9);

        return [
            'categories' => $categories,
            'services' => $services,
        ];
    }
};
?>


<div class="min-h-screen bg-gray-50 px-4 py-8 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl space-y-8">

        {{-- Header --}}
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Temukan Layanan
            </h1>
            <p class="mt-2 text-sm text-gray-600">
                Temukan tenaga profesional sesuai kebutuhan Anda.
            </p>
        </div>

        {{-- Pencarian dan Filter --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="md:col-span-2">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari layanan atau nama provider..."
                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                >
            </div>

            <div>
                <select
                    wire:model.live="category"
                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                >
                    <option value="">Semua Kategori</option>

                    @foreach ($categories as $item)
                        <option value="{{ $item->slug }}">
                            {{ $item->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Hasil Pencarian --}}
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">
                Layanan Tersedia
            </h2>

            <span class="text-sm text-gray-500">
                {{ $services->total() }} layanan ditemukan
            </span>
        </div>

        {{-- Daftar Layanan --}}
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">

            @forelse ($services as $service)
                <a
                    href="{{ route('customer.services.show', $service->id) }}"
                    class="block flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-md"
                >
                    <div class="flex-1 space-y-4 p-5">

                        {{-- Kategori --}}
                        <span class="inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                            {{ $service->category->name }}
                        </span>

                        {{-- Nama Layanan --}}
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">
                                {{ $service->title }}
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                Provider:
                                {{ $service->providerProfile->display_name
                                    ?: $service->providerProfile->user->name }}
                            </p>
                        </div>

                        {{-- Deskripsi --}}
                        <p class="text-sm leading-relaxed text-gray-600">
                            {{ \Illuminate\Support\Str::limit($service->description, 130) }}
                        </p>

                        <p class="text-sm text-gray-500">
                            Pengalaman:
                            {{ $service->experience_years }} tahun
                        </p>

                        {{-- Harga --}}
                        <div class="border-t border-gray-100 pt-4">
                            <h4 class="text-sm font-semibold text-gray-800">
                                Paket Harga
                            </h4>

                            @forelse ($service->prices as $price)
                                <div class="mt-3 flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-medium text-gray-700">
                                            {{ $price->package_name }}
                                        </p>

                                        <p class="text-xs text-gray-500">
                                            {{ $price->duration_value }}
                                            {{ $price->duration_unit }}
                                        </p>
                                    </div>

                                    <p class="text-sm font-bold text-blue-700">
                                        Rp {{ number_format($price->price, 0, ',', '.') }}
                                    </p>
                                </div>
                            @empty
                                <p class="mt-2 text-sm text-gray-400">
                                    Belum ada paket harga.
                                </p>
                            @endforelse
                        </div>

                    </div>
                </a>

            @empty
                <div class="col-span-full rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center">
                    <p class="font-medium text-gray-700">
                        Belum ada layanan tersedia.
                    </p>

                    <p class="mt-2 text-sm text-gray-500">
                        Silakan coba kata kunci atau kategori lainnya.
                    </p>
                </div>
            @endforelse

        </div>

        {{-- Pagination --}}
        <div>
            {{ $services->links() }}
        </div>

    </div>
</div>

