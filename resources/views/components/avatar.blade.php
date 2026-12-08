{{--
    Avatar mahasiswa yang seragam di semua halaman.
    Menampilkan foto profil (Mahasiswa::foto_url); jika foto kosong atau gagal dimuat,
    kembali ke inisial nama. Kelas tampilan (sa-avatar, ps-avatar, dst.) dikirim lewat atribut class.

    Contoh: <x-avatar class="sa-avatar" :mahasiswa="$mhs" :nama="$nama" />
--}}
@props(['mahasiswa' => null, 'nama' => null])

@php
    $namaTampil = trim((string) ($nama ?: ($mahasiswa?->nama ?? '')));
    $inisial = collect(preg_split('/\s+/', $namaTampil))->filter()->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('') ?: 'M';
    $fotoUrl = $mahasiswa?->foto_url;
@endphp

<div {{ $attributes->merge(['style' => 'overflow:hidden']) }}>
    @if($fotoUrl)
        <img src="{{ $fotoUrl }}" alt="Foto {{ $namaTampil ?: 'mahasiswa' }}" loading="lazy"
             style="width:100%;height:100%;object-fit:cover;display:block;border-radius:inherit"
             onerror="this.nextElementSibling.hidden=false;this.remove()">
        <span hidden>{{ $inisial }}</span>
    @else
        {{ $inisial }}
    @endif
</div>
