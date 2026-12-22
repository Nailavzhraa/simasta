{{-- Blok tanda tangan pejabat yang dikunci (config/sertifikat.php). $tempat: baris "Batu, tanggal" opsional di atas jabatan. --}}
@php
    $ttd = \App\Support\Penandatangan::gambar('ttd');
    $stempel = \App\Support\Penandatangan::gambar('stempel');
@endphp
<div class="s-ttd">
    @isset($tempat){!! $tempat !!}@endisset
    <div>{{ config('sertifikat.jabatan') }},</div>
    <div class="s-ttd-ruang">
        @if($stempel)<img class="s-img-stempel" src="{{ $stempel }}" alt="">@endif
        @if($ttd)<img class="s-img-ttd" src="{{ $ttd }}" alt="">@endif
    </div>
    {{-- Di surat dinas nama pejabat ditulis tanpa gelar. --}}
    <div>{{ \App\Support\SuratDinas::namaPejabat() }}</div>
</div>
