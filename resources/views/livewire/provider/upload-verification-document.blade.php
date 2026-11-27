<div class="mx-auto w-full max-w-4xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
    {{-- Header --}}
    <div>
        <h2 class="text-xl font-semibold text-gray-900">
            Unggah Dokumen Verifikasi
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            Kelola dokumen verifikasi dan pantau status pemeriksaan oleh admin.
        </p>
    </div>

    {{-- Notifikasi --}}
    @if (session()->has('success'))
        <div class="rounded-lg bg-green-50 border border-green-200 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Daftar Dokumen --}}
    <div class="space-y-4">
        <h3 class="text-lg font-semibold text-gray-900">
            Dokumen Saya
        </h3>

        @forelse ($documents as $document)
            @php
                $status = $document->status;

                $statusClass = match ($status) {
                    'approved' => 'bg-green-100 text-green-700',
                    'rejected' => 'bg-red-100 text-red-700',
                    default => 'bg-yellow-100 text-yellow-700',
                };

                $statusLabel = match ($status) {
                    'approved' => 'Disetujui',
                    'rejected' => 'Ditolak',
                    default => 'Menunggu Pemeriksaan',
                };

                $documentLabel = \App\Enums\ProviderDocumentType::tryFrom(
                    $document->document_type->value ?? $document->document_type
                )?->label() ?? $document->document_type;

                $canReplace = $status === 'rejected'
                    || (
                        $status === 'approved'
                        && $document->expires_at !== null
                        && $document->expires_at->lt(today())
                    );
            @endphp

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">

                    <div class="min-w-0 w-full flex-1">
                        <h4 class="font-semibold text-gray-900">
                            {{ $documentLabel }}
                        </h4>

                        <p class="mt-1 break-all text-sm text-gray-600">
                            {{ $document->original_filename }}
                        </p>

                        <details class="group mt-4 w-full min-w-0">
                            <summary class="inline-flex cursor-pointer list-none items-center gap-2 rounded-lg bg-blue-50 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-100">
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="h-4 w-4 transition-transform group-open:rotate-90"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                                </svg>
                                Preview Dokumen
                            </summary>

                            <div class="mt-4 w-full min-w-0">
                                @php
                                    $extension = strtolower(
                                        pathinfo($document->original_filename, PATHINFO_EXTENSION)
                                    );
                                @endphp

                                @if (in_array($extension, ['jpg', 'jpeg', 'png']))
                                    @include('livewire.provider.partials.image-preview', [
                                        'document' => $document
                                    ])
                                @elseif ($extension === 'pdf')
                                    @include('livewire.provider.partials.pdf-preview', [
                                        'document' => $document
                                    ])
                                @endif
                            </div>
                        </details>

                        <p class="mt-1 text-xs text-gray-500">
                            Diunggah:
                            {{ $document->submitted_at?->format('d M Y H:i') ?? '-' }}
                        </p>

                        @if ($document->expires_at)
                            <p class="mt-1 text-xs text-gray-500">
                                Berlaku sampai:
                                {{ $document->expires_at->format('d M Y') }}
                            </p>
                        @endif
                    </div>

                    <div class="shrink-0">
                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                            {{ $statusLabel }}
                        </span>
                    </div>

                </div>

                @if ($status === 'rejected' && $document->rejection_reason)
                    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3">
                        <p class="text-sm font-semibold text-red-700">
                            Alasan Penolakan
                        </p>

                        <p class="mt-1 text-sm text-red-600">
                            {{ $document->rejection_reason }}
                        </p>
                    </div>
                @endif

                @if ($canReplace)
                    <p class="mt-4 text-sm text-blue-700">
                        Anda dapat mengunggah dokumen pengganti melalui formulir di bawah.
                    </p>
                @elseif ($status === 'pending')
                    <p class="mt-4 text-sm text-yellow-700">
                        Dokumen sedang diperiksa. Tunggu keputusan admin sebelum mengunggah ulang.
                    </p>
                @elseif ($status === 'approved')
                    <p class="mt-4 text-sm text-green-700">
                        Dokumen telah disetujui dan tidak dapat diganti selama masih berlaku.
                    </p>
                @endif
            </div>

        @empty
            <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center">
                <p class="text-sm text-gray-600">
                    Belum ada dokumen yang diunggah.
                </p>
            </div>
        @endforelse
    </div>

    {{-- Form Upload --}}
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-5">

        <div>
            <h3 class="text-lg font-semibold text-gray-900">
                Unggah Dokumen Baru atau Revisi
            </h3>

            <p class="mt-1 text-sm text-gray-600">
                Dokumen yang ditolak atau sudah kedaluwarsa dapat diganti.
            </p>
        </div>

        <form wire:submit="saveDocument" class="space-y-5">

            <div>
                <label for="documentType" class="mb-2 block text-sm font-medium text-gray-700">
                    Jenis Dokumen
                </label>

                <select
                    id="documentType"
                    wire:model="documentType"
                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                >
                    <option value="">Pilih jenis dokumen</option>

                    @foreach ($documentTypes as $type)
                        <option value="{{ $type['value'] }}">
                            {{ $type['label'] }}
                        </option>
                    @endforeach
                </select>

                @error('documentType')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="documentNumber" class="mb-2 block text-sm font-medium text-gray-700">
                    Nomor Dokumen (Opsional)
                </label>

                <input
                    id="documentNumber"
                    type="text"
                    wire:model="documentNumber"
                    maxlength="100"
                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    placeholder="Masukkan nomor dokumen jika tersedia"
                >

                @error('documentNumber')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="documentFile" class="mb-2 block text-sm font-medium text-gray-700">
                    File Dokumen
                </label>

                <input
                    id="documentFile"
                    type="file"
                    wire:model="documentFile"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="w-full rounded-lg border border-gray-300 p-2"
                >

                <p class="mt-1 text-xs text-gray-500">
                    Format PDF, JPG, JPEG, atau PNG. Maksimal 5 MB.
                </p>

                @error('documentFile')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <div wire:loading wire:target="documentFile" class="mt-2 text-sm text-blue-600">
                    Sedang mengunggah file sementara...
                </div>
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="saveDocument">
                    Kirim Dokumen
                </span>

                <span wire:loading wire:target="saveDocument">
                    Memproses...
                </span>
            </button>

        </form>
    </div>

</div>
