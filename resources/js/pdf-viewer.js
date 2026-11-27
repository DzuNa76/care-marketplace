
import * as pdfjsLib from 'pdfjs-dist';

pdfjsLib.GlobalWorkerOptions.workerSrc = new URL(
    'pdfjs-dist/build/pdf.worker.mjs',
    import.meta.url
).toString();

document.querySelectorAll('[id^="pdf-viewer-"]').forEach(async (viewer) => {
    if (viewer.dataset.initialized === 'true') return;

    viewer.dataset.initialized = 'true';

    const configElement = viewer.nextElementSibling;
    const config = JSON.parse(configElement?.textContent || '{}');

    const canvas = viewer.querySelector('[data-pdf-canvas]');
    const context = canvas.getContext('2d');

    const pageLabel = viewer.querySelector('[data-page]');
    const totalLabel = viewer.querySelector('[data-total]');
    const zoomLabel = viewer.querySelector('[data-zoom]');
    const errorLabel = viewer.querySelector('[data-error]');
    const container = viewer.querySelector('[data-pdf-container]');

    let pdf = null;
    let currentPage = 1;
    let scale = 1;
    let rotation = 0;
    let renderTask = null;

    async function renderPage() {
        if (!pdf) return;

        if (renderTask) {
            renderTask.cancel();
            renderTask = null;
        }

        const page = await pdf.getPage(currentPage);

        const viewport = page.getViewport({
            scale,
            rotation,
        });

        const pixelRatio = window.devicePixelRatio || 1;

        canvas.width = Math.floor(viewport.width * pixelRatio);
        canvas.height = Math.floor(viewport.height * pixelRatio);

        canvas.style.width = `${viewport.width}px`;
        canvas.style.height = `${viewport.height}px`;

        const renderContext = {
            canvasContext: context,
            viewport,
            transform: pixelRatio !== 1
                ? [pixelRatio, 0, 0, pixelRatio, 0, 0]
                : null,
        };

        renderTask = page.render(renderContext);

        try {
            await renderTask.promise;
        } catch (error) {
            if (error.name !== 'RenderingCancelledException') {
                throw error;
            }
        }

        pageLabel.textContent = currentPage;
        totalLabel.textContent = pdf.numPages;
        zoomLabel.textContent = `${Math.round(scale * 100)}%`;
    }

    try {
        pdf = await pdfjsLib.getDocument({
            url: config.url,
        }).promise;

        totalLabel.textContent = pdf.numPages;

        await renderPage();
    } catch (error) {
        console.error('PDF loading error:', error);

        errorLabel.textContent =
            'Dokumen PDF gagal dimuat. Silakan periksa file atau koneksi Anda.';

        errorLabel.classList.remove('hidden');
        return;
    }

    viewer.querySelectorAll('[data-action]').forEach((button) => {
        button.addEventListener('click', async () => {
            const action = button.dataset.action;

            try {
                switch (action) {
                    case 'prev':
                        if (currentPage > 1) {
                            currentPage--;
                            await renderPage();
                        }
                        break;

                    case 'next':
                        if (currentPage < pdf.numPages) {
                            currentPage++;
                            await renderPage();
                        }
                        break;

                    case 'zoom-in':
                        scale = Math.min(scale + 0.2, 3);
                        await renderPage();
                        break;

                    case 'zoom-out':
                        scale = Math.max(scale - 0.2, 0.4);
                        await renderPage();
                        break;

                    case 'rotate':
                        rotation = (rotation + 90) % 360;
                        await renderPage();
                        break;

                    case 'print':
                        printCurrentPage();
                        break;
                }
            } catch (error) {
                console.error('PDF rendering error:', error);
            }
        });
    });

    function printCurrentPage() {
        const printFrame = document.createElement('iframe');

        printFrame.style.position = 'fixed';
        printFrame.style.width = '0';
        printFrame.style.height = '0';
        printFrame.style.border = '0';

        document.body.appendChild(printFrame);

        const image = canvas.toDataURL('image/png');
        const printDocument = printFrame.contentWindow.document;

        printDocument.open();
        printDocument.write(`
            <!DOCTYPE html>
            <html>
                <head>
                    <title>Print Dokumen</title>
                    <style>
                        body {
                            margin: 0;
                            display: flex;
                            justify-content: center;
                        }
                        img {
                            max-width: 100%;
                            height: auto;
                        }
                        @media print {
                            img { width: 100%; }
                        }
                    </style>
                </head>
                <body>
                    <img src="${image}" />
                </body>
            </html>
        `);
        printDocument.close();

        printFrame.onload = () => {
            printFrame.contentWindow.focus();
            printFrame.contentWindow.print();

            setTimeout(() => printFrame.remove(), 1000);
        };
    }
});
