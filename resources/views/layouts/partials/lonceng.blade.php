
{{-- 
    SIMASTA - Lonceng Notifikasi Mahasiswa
    resources/views/layouts/partials/lonceng.blade.php

    Menggunakan notifikasi database Laravel.
    Desain mengikuti komponen bell SIMASTA lama.
--}}

@php
    $penggunaNotif = auth()->user();

    $jumlahBelumDibaca = $penggunaNotif
        ? $penggunaNotif->unreadNotifications()->count()
        : 0;

    $daftarNotif = $penggunaNotif
        ? $penggunaNotif->notifications()
            ->latest('created_at')
            ->limit(8)
            ->get()
        : collect();
@endphp

<style>
    .bell {
        position: relative;
        margin-right: 6px;
    }

    .bell-btn {
        position: relative;
        display: grid;
        place-items: center;
        width: 42px;
        height: 42px;
        border: 0;
        border-radius: 50%;
        background: #eef2f7;
        color: #1d5fa8;
        font-size: 19px;
        cursor: pointer;
        transition: .2s;
    }

    .bell-btn:hover,
    .bell-btn[aria-expanded="true"] {
        background: #f5a65b;
        color: #fff;
    }

    .bell-badge {
        position: absolute;
        top: -3px;
        right: -3px;
        min-width: 19px;
        height: 19px;
        padding: 0 5px;
        border-radius: 20px;
        background: #dc2626;
        color: #fff;
        font-size: 10.5px;
        font-weight: 700;
        line-height: 19px;
        text-align: center;
        border: 2px solid #fff;
    }

    .bell [hidden] {
        display: none !important;
    }

    /* DROPDOWN */

    .bell-menu {
        position: absolute;
        top: 52px;
        right: -70px;
        width: min(380px, 92vw);
        z-index: 1500;
        background: #fff;
        border: 1px solid #e5eaf1;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 18px 40px rgba(15,23,42,.16);
    }

    .bell-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px 18px;
        border-bottom: 1px solid #edf2f7;
        background: linear-gradient(
            120deg,
            #d9f7eb,
            #e8f1ff
        );
    }

    .bell-head strong {
        font-size: 15px;
        color: #183153;
    }

    .bell-head span {
        font-size: 11px;
        color: #64748b;
        white-space: nowrap;
    }

    /* DAFTAR NOTIFIKASI */

    .bell-list {
        max-height: 360px;
        overflow-y: auto;
    }

    .bell-form {
        margin: 0;
        padding: 0;
    }

    .bell-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        width: 100%;
        padding: 14px 18px;
        border: 0;
        border-bottom: 1px solid #f1f5f9;
        background: #fff;
        color: inherit;
        text-align: left;
        font-family: inherit;
        cursor: pointer;
        transition: background .15s;
    }

    .bell-item:hover {
        background: #f8fafc;
    }

    .bell-item.baru {
        background: #fff8f0;
    }

    .bell-item.baru:hover {
        background: #fff1df;
    }

    .bell-dot {
        flex: 0 0 9px;
        height: 9px;
        margin-top: 6px;
        border-radius: 50%;
        background: #e2e8f0;
    }

    .bell-item.baru .bell-dot {
        background: #f5a65b;
    }

    .bell-content {
        flex: 1;
        min-width: 0;
    }

    .bell-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 5px;
        font-size: 11px;
        color: #94a3b8;
    }

    .bell-tag {
        padding: 3px 8px;
        border-radius: 20px;
        background: #eef2f7;
        color: #475569;
        font-size: 10px;
        font-weight: 700;
    }

    .bell-tag.success {
        background: #dcfce7;
        color: #15803d;
    }

    .bell-tag.danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .bell-tag.warning {
        background: #ffedd5;
        color: #c2410c;
    }

    .bell-tag.info {
        background: #dbeafe;
        color: #1d5fa8;
    }

    .bell-item b {
        display: block;
        margin-bottom: 4px;
        font-size: 13px;
        color: #1e293b;
        line-height: 1.5;
    }

    .bell-item p {
        margin: 0;
        font-size: 12px;
        color: #64748b;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .bell-empty {
        padding: 32px 20px;
        text-align: center;
        color: #94a3b8;
    }

    .bell-empty i {
        display: block;
        margin-bottom: 10px;
        font-size: 27px;
        color: #1d5fa8;
    }

    .bell-empty strong {
        display: block;
        margin-bottom: 7px;
        font-size: 13px;
        color: #334155;
    }

    .bell-empty p {
        font-size: 12px;
        line-height: 1.6;
    }

    /* FOOTER */

    .bell-footer {
        display: flex;
        flex-direction: column;
        border-top: 1px solid #edf2f7;
        background: #f8fafc;
    }

    .bell-all,
    .bell-readall {
        display: block;
        width: 100%;
        padding: 12px;
        border: 0;
        background: transparent;
        color: #1d5fa8;
        text-decoration: none;
        text-align: center;
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }

    .bell-all:hover,
    .bell-readall:hover {
        color: #ee8a3a;
        background: #fff;
    }

    .bell-readall {
        border-bottom: 1px solid #edf2f7;
    }

    @media (max-width: 600px) {
        .bell-menu {
            position: fixed;
            top: 70px;
            left: 12px;
            right: 12px;
            width: auto;
            max-height: calc(100vh - 90px);
        }

        .bell-list {
            max-height: calc(100vh - 260px);
        }
    }
</style>

<div class="bell" id="bell">

    {{-- TOMBOL LONCENG --}}

    <button
        type="button"
        class="bell-btn"
        id="bellBtn"
        aria-label="Notifikasi SIMASTA"
        aria-expanded="false"
        aria-controls="bellMenu"
        title="Notifikasi SIMASTA"
    >
        <i class="bi bi-bell"></i>

        @if($jumlahBelumDibaca > 0)
            <span class="bell-badge" id="bellBadge">
                {{ $jumlahBelumDibaca > 99
                    ? '99+'
                    : $jumlahBelumDibaca }}
            </span>
        @endif
    </button>

    {{-- DROPDOWN NOTIFIKASI --}}

    <div class="bell-menu" id="bellMenu" hidden>

        <div class="bell-head">
            <strong>Notifikasi SIMASTA</strong>

            <span>
                {{ $jumlahBelumDibaca }} belum dibaca
            </span>
        </div>

        <div class="bell-list">

            @forelse($daftarNotif as $notif)

                @php
                    $isiNotif = $notif->data ?? [];

                    $judulNotif = $isiNotif['title']
                        ?? $isiNotif['judul']
                        ?? 'Informasi SIMASTA';

                    $pesanNotif = $isiNotif['message']
                        ?? $isiNotif['pesan']
                        ?? 'Ada pembaruan informasi magang.';

                    $statusNotif = strtolower(
                        (string) (
                            $isiNotif['status']
                            ?? ''
                        )
                    );

                    $jenisNotif = strtolower(
                        (string) (
                            $isiNotif['type']
                            ?? 'info'
                        )
                    );

                    $kategoriNotif = match (true) {
                        $statusNotif === 'diterima',
                        $jenisNotif === 'success' => 'success',

                        $statusNotif === 'ditolak',
                        $jenisNotif === 'danger' => 'danger',

                        $jenisNotif === 'warning' => 'warning',

                        default => 'info',
                    };

                    $labelNotif = match ($kategoriNotif) {
                        'success' => 'Diterima',
                        'danger' => 'Ditolak',
                        'warning' => 'Perhatian',
                        default => 'Informasi',
                    };

                    if ($statusNotif === 'diverifikasi') {
                        $labelNotif = 'Diverifikasi';
                    }

                    $sudahDibaca = $notif->read_at !== null;
                @endphp

                <form
                    method="POST"
                    action="{{ route(
                        'mahasiswa.notifikasi.buka',
                        $notif->id
                    ) }}"
                    class="bell-form"
                >
                    @csrf

                    <button
                        type="submit"
                        class="bell-item {{ $sudahDibaca ? '' : 'baru' }}"
                        title="Buka notifikasi"
                    >

                        <span class="bell-dot"></span>

                        <span class="bell-content">

                            <span class="bell-meta">

                                <span
                                    class="bell-tag {{ $kategoriNotif }}"
                                >
                                    {{ $labelNotif }}
                                </span>

                                <span>
                                    {{ $notif->created_at?->diffForHumans() }}
                                </span>

                            </span>

                            <b>{{ $judulNotif }}</b>

                            <p>{{ $pesanNotif }}</p>

                        </span>

                    </button>
                </form>

            @empty

                <div class="bell-empty">
                    <i class="bi bi-bell-slash"></i>

                    <strong>
                        Belum ada notifikasi
                    </strong>

                    <p>
                        Informasi pengajuan magang
                        dari Admin BPS Kota Batu
                        akan muncul di sini.
                    </p>
                </div>

            @endforelse

        </div>

        <div class="bell-footer">

            @if($jumlahBelumDibaca > 0)

                <form
                    method="POST"
                    action="{{ route(
                        'mahasiswa.notifikasi.baca-semua'
                    ) }}"
                    style="margin:0"
                >
                    @csrf

                    <button
                        type="submit"
                        class="bell-readall"
                    >
                        <i class="bi bi-check2-all"></i>
                        Tandai semua dibaca
                    </button>

                </form>

            @endif

            <a
                href="{{ route('mahasiswa.dokumen') }}"
                class="bell-all"
            >
                Lihat Status Pengajuan Magang
                <i class="bi bi-arrow-right"></i>
            </a>

        </div>

    </div>

</div>

<script>
(function () {
    const bell = document.getElementById('bell');
    const btn = document.getElementById('bellBtn');
    const menu = document.getElementById('bellMenu');

    if (!bell || !btn || !menu) {
        return;
    }

    function tutup() {
        menu.hidden = true;
        btn.setAttribute('aria-expanded', 'false');
    }

    btn.addEventListener('click', function (event) {
        event.stopPropagation();

        const buka = menu.hidden;

        menu.hidden = !buka;

        btn.setAttribute(
            'aria-expanded',
            buka ? 'true' : 'false'
        );
    });

    document.addEventListener('click', function (event) {
        if (!bell.contains(event.target)) {
            tutup();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            tutup();
            btn.focus();
        }
    });
})();
</script>
