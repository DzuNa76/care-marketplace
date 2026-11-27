@php
    $pdfUrl = route('provider.verification-documents.file', $document);
@endphp

<div class="w-full overflow-hidden rounded-xl border border-gray-300 dark:border-gray-700">

    <div class="border-b border-gray-200 bg-gray-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-800">
        <p class="truncate text-sm font-semibold text-gray-800 dark:text-gray-100">
            {{ $document->original_filename }}
        </p>
    </div>

    <iframe
        src="{{ $pdfUrl }}#toolbar=1&navpanes=0&scrollbar=1&view=FitH"
        width="100%"
        height="850"
        style="display:block; width:100%; height:85vh; min-height:650px; border:0;"
        title="Preview Dokumen PDF"
    ></iframe>

</div>
