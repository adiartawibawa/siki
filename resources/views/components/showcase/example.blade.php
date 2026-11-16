@props(['title' => null])

@php
    $source = (string) $slot;

    // JANGAN membungkus Blade::render dengan try/catch. Saat render bersarang gagal, Laravel mengosongkan
    // seluruh status komponen halaman induk (flushState) sebelum melempar ulang. Jika galatnya ditangkap
    // dan render induk dilanjutkan, sisa halaman rusak dengan "Undefined array key 0" dan pesan asli hilang.
    // Karena itu penyebab yang paling mungkin, komponen yang tidak ada, diperiksa lebih dulu di sini;
    // galat lain dibiarkan naik sebagai halaman galat biasa dengan pesan aslinya.
    preg_match_all('/<x-([A-Za-z0-9_.-]+)(?![:A-Za-z0-9_.-])/', $source, $found);

    $missing = collect($found[1])
        ->unique()
        ->reject(fn($tag) => view()->exists("components.{$tag}") || view()->exists("components.{$tag}.index"))
        ->values();

    $html = $missing->isEmpty() ? \Illuminate\Support\Facades\Blade::render($source, [], true) : null;
@endphp

<div class="space-y-3">
    @if ($title)
        <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
    @endif

    <div {{ $attributes->class('rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 p-5') }}>
        @if ($missing->isNotEmpty())
            <x-ui.alert tone="warning" title="Contoh tidak dirender">
                Komponen belum ada di proyek ini:
                @foreach ($missing as $tag)
                    <code class="rounded bg-white px-1 text-xs">x-{{ $tag }}</code>{{ $loop->last ? '' : ', ' }}
                @endforeach
                Buat komponennya, atau hapus contoh ini dari halaman Docs.
            </x-ui.alert>
        @else
            {!! $html !!}
        @endif
    </div>

    <x-showcase.code lang="blade">{!! $source !!}</x-showcase.code>
</div>
