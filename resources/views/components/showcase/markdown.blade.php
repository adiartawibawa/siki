@props(['file'])

@php
    // Hanya berkas di root proyek; namanya berasal dari kode, bukan dari masukan pengguna.
    $path = base_path(basename($file));

    $html = is_file($path)
        ? \Illuminate\Support\Str::markdown(file_get_contents($path), ['html_input' => 'strip', 'allow_unsafe_links' => false])
        : null;
@endphp

@if ($html)
    <div
        class="[&_a]:text-brand-700 [&_a]:underline [&_code]:rounded [&_code]:bg-slate-100 [&_code]:px-1 [&_code]:text-xs [&_h1]:hidden [&_h2]:mt-8 [&_h2]:text-lg [&_h2]:font-semibold [&_h2]:text-slate-900 [&_h3]:mt-6 [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-slate-900 [&_hr]:my-6 [&_hr]:border-slate-200 [&_li>p]:mt-0 [&_ol]:mt-3 [&_ol]:list-decimal [&_ol]:space-y-1.5 [&_ol]:pl-5 [&_ol]:text-sm [&_ol]:text-slate-700 [&_p]:mt-3 [&_p]:text-sm [&_p]:leading-relaxed [&_p]:text-slate-700 [&_pre]:mt-3 [&_pre]:overflow-x-auto [&_pre]:rounded-2xl [&_pre]:bg-slate-900 [&_pre]:p-4 [&_pre]:text-xs [&_pre]:leading-relaxed [&_pre]:text-slate-100 [&_pre_code]:bg-transparent [&_pre_code]:p-0 [&_pre_code]:text-slate-100 [&_strong]:font-semibold [&_strong]:text-slate-900 [&_table]:mt-3 [&_table]:block [&_table]:overflow-x-auto [&_table]:text-left [&_table]:text-sm [&_td]:border-t [&_td]:border-slate-100 [&_td]:py-2 [&_td]:pr-6 [&_td]:align-top [&_th]:py-2 [&_th]:pr-6 [&_th]:font-medium [&_th]:text-slate-500 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-5 [&_ul]:text-sm [&_ul]:text-slate-700">
        {!! $html !!}
    </div>
@else
    <x-ui.alert tone="warning" title="Berkas tidak ditemukan">
        <code class="rounded bg-white px-1 text-xs">{{ basename($file) }}</code> tidak ada di root proyek.
    </x-ui.alert>
@endif
