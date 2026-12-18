<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-fw-bg text-fw-teks antialiased">
        <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="flex w-full max-w-md flex-col gap-6">
                <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 font-medium" wire:navigate>
                    <span class="flex size-16 items-center justify-center rounded-2xl bg-fw-aksen text-2xl font-extrabold text-fw-aksen-gelap">FW</span>
                    <span class="text-3xl font-bold text-fw-aksen">FiberWatch</span>
                    {{-- <span class="text-center text-sm text-fw-redup">
                        Sistem Monitoring dan Analisis Gangguan Jaringan FTTH Berbasis Web<br>
                        <em>“Gangguan terdeteksi, penanganan lebih cepat”</em>
                    </span> --}}
                </a>

                <div class="rounded-2xl border border-fw-garis bg-fw-panel p-6 shadow-sm">
                    {{ $slot }}
                </div>
            </div>
        </div>
        @fluxScripts
    </body>
</html>
