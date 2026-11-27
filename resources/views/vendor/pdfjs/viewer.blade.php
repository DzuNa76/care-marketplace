
<div
    id="pdf-viewer-{{ $document->id }}"
    class="w-full overflow-hidden rounded-xl border border-gray-300 bg-gray-100"
>
    @php
        $pdfUrl = route('provider.verification-documents.file', $document);
    @endphp

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-300 bg-gray-800 p-3 text-white">

        <div class="flex items-center gap-2">
            <button type="button" data-action="prev" class="rounded px-3 py-1 hover:bg-gray-600">‹</button>
            <span class="text-sm">
                Halaman <span data-page>1</span> /
                <span data-total>...</span>
            </span>
            <button type="button" data-action="next" class="rounded px-3 py-1 hover:bg-gray-600">›</button>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" data-action="zoom-out" class="rounded px-3 py-1 hover:bg-gray-600">−</button>
            <span data-zoom class="text-sm">100%</span>
            <button type="button" data-action="zoom-in" class="rounded px-3 py-1 hover:bg-gray-600">+</button>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" data-action="rotate" class="rounded px-3 py-1 hover:bg-gray-600">↻</button>
            <button type="button" data-action="print" class="rounded px-3 py-1 hover:bg-gray-600">Print</button>
            <a href="{{ $pdfUrl }}" download class="rounded bg-blue-600 px-3 py-1 text-sm hover:bg-blue-700">
                Download
            </a>
        </div>
    </div>

    {{-- PDF Canvas --}}
    <div data-pdf-container class="flex justify-center overflow-auto p-4" style="height: 75vh;">
        <canvas data-pdf-canvas class="max-w-full shadow-lg"></canvas>
    </div>

    <p data-error class="hidden p-4 text-center text-sm text-red-600"></p>
</div>

<script type="application/json" data-pdf-config>
    {!! json_encode(['url' => $pdfUrl]) !!}
</script>
