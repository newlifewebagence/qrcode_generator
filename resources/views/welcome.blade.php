<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Générateur de QR code</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Figtree', 'sans-serif'] } } } };</script>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:py-14">
        <header class="mb-10">
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Générateur de QR code</h1>
            <p class="mt-2 text-slate-600">Collez un lien, personnalisez les couleurs, puis téléchargez votre QR code en PNG ou SVG.</p>
        </header>

        <livewire:qr-code-generator />
    </main>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('qrDownloader', () => ({
                svgMarkup() {
                    const svg = this.$root.querySelector('[x-ref="qr"] svg');
                    return svg ? new XMLSerializer().serializeToString(svg) : null;
                },
                save(href, filename) {
                    const a = document.createElement('a');
                    a.href = href;
                    a.download = filename;
                    a.click();
                },
                downloadSvg() {
                    const markup = this.svgMarkup();
                    if (!markup) return;
                    const url = URL.createObjectURL(new Blob([markup], { type: 'image/svg+xml' }));
                    this.save(url, 'qrcode.svg');
                    setTimeout(() => URL.revokeObjectURL(url), 1000);
                },
                downloadPng() {
                    const markup = this.svgMarkup();
                    if (!markup) return;
                    const size = Number(this.$wire.size) || 300;
                    const img = new Image();
                    img.onload = () => {
                        const canvas = document.createElement('canvas');
                        canvas.width = canvas.height = size;
                        canvas.getContext('2d').drawImage(img, 0, 0, size, size);
                        this.save(canvas.toDataURL('image/png'), 'qrcode.png');
                    };
                    img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(markup);
                },
            }));
        });
    </script>
</body>
</html>
