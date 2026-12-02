<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#f4f7f5] font-sans text-[#20372c] antialiased">
        <main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6">
            <div class="w-full max-w-[440px]">
                <section class="overflow-hidden rounded-[18px] bg-white px-6 py-8 shadow-sm sm:px-9 sm:py-9">
                    <header class="mb-8 flex flex-col items-center text-center">
                        <a href="/" class="mb-3 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-[#2e7d5b] text-xl font-bold text-white shadow-sm" aria-label="Keuangan Kelas">
                            K
                        </a>
                        <span class="rounded-full bg-[#e6f4ed] px-3 py-1.5 text-xs font-semibold text-[#236146]">
                            Sistem Kas &amp; Tabungan Kelas
                        </span>
                    </header>

                    {{ $slot }}
                </section>
                <p class="mt-5 text-center text-xs text-[#718078]">Keuangan Kelas · Transparan dan mudah dipantau</p>
            </div>
        </main>

        <script>
            document.addEventListener('click', function (event) {
                const toggle = event.target.closest('[data-password-toggle]');
                if (!toggle) {
                    return;
                }

                const input = toggle.parentElement.querySelector('[data-password-input]');
                const showing = input.type === 'password';
                input.type = showing ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', showing ? 'true' : 'false');
                toggle.setAttribute('aria-label', showing ? toggle.dataset.hideLabel : toggle.dataset.showLabel);
                toggle.querySelector('[data-eye-open]').classList.toggle('hidden', showing);
                toggle.querySelector('[data-eye-closed]').classList.toggle('hidden', !showing);
            });
        </script>
    </body>
</html>
