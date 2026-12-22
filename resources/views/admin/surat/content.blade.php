{{-- Partial tab "Surat Keterangan" pada halaman Penilaian & Sertifikat.
     Dua sub-tab ($jenisSurat): LoA dan Surat Selesai Magang. Keduanya opsional,
     jadi daftar hanya berisi mahasiswa yang mengajukan.
     Memakai komponen .ps-* dari admin/penilaian/index agar tampilan seragam. --}}
@php
    $jenisSurat = $jenisSurat ?? 'loa';
    $modeLoa = $jenisSurat === 'loa';
    $labelPelaksanaan = ['belum_mulai' => 'Belum Mulai', 'berlangsung' => 'Berlangsung', 'selesai' => 'Selesai'];

    // Tautan apa pun selama URL http/https yang aman (lihat App\Support\Tautan).
    $linkAman = fn (?string $url): bool => \App\Support\Tautan::valid($url);

    $opsiStatus = $modeLoa
        ? ['menunggu' => 'Menunggu Diterbitkan', 'terbit' => 'Sudah Terbit']
        : ['siap' => 'Siap Diterbitkan (magang selesai)', 'belum_selesai' => 'Menunggu Magang Selesai', 'terbit' => 'Sudah Terbit'];
@endphp

<div class="ps-panel">
    <div class="ps-panel-head">
        <div>
            @if($modeLoa)
                <h2>Permintaan Surat Diterima Magang (LoA)</h2>
                <p>Mahasiswa yang kampusnya memerlukan LoA. Terbitkan lewat editor surat, PDF otomatis tersedia di akun mahasiswa.</p>
            @else
                <h2>Permintaan Surat Selesai Magang</h2>
                <p>Mahasiswa yang kampusnya memerlukan surat selesai magang. Terbitkan lewat editor surat setelah magang ditandai selesai, PDF otomatis tersedia di akun mahasiswa.</p>
            @endif
        </div>
        <a class="ps-btn" href="{{ route('admin.penilaian.index', ['tab' => 'surat', 'jenis' => $jenisSurat, 'surat_status' => $modeLoa ? 'menunggu' : 'siap']) }}"><i class="bi bi-funnel"></i> {{ $modeLoa ? 'Lihat yang Menunggu' : 'Lihat yang Siap Diterbitkan' }}</a>
    </div>

    <form class="ps-filter" method="GET" action="{{ route('admin.penilaian.index') }}">
        <input type="hidden" name="tab" value="surat">
        <input type="hidden" name="jenis" value="{{ $jenisSurat }}">
        <div class="ps-field">
            <label for="su-q">Cari Mahasiswa</label>
            <input id="su-q" type="search" name="surat_q" class="ps-input" placeholder="Nama, NIM, kampus, atau nomor surat..." value="{{ request('surat_q') }}">
        </div>
        <div class="ps-field">
            <label for="su-status">Status Surat</label>
            <select id="su-status" name="surat_status" class="ps-select">
                <option value="">Semua Status</option>
                @foreach($opsiStatus as $value => $label)
                    <option value="{{ $value }}" @selected(request('surat_status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="ps-buttons">
            <button type="submit" class="ps-btn">Cari / Filter</button>
            <a class="ps-btn ps-btn-light" href="{{ route('admin.penilaian.index', ['tab' => 'surat', 'jenis' => $jenisSurat]) }}">Reset</a>
        </div>
    </form>

    <div class="ps-table-wrap">
        <table class="ps-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Mahasiswa</th>
                    <th>Tim Kerja</th>
                    @if($modeLoa)
                        <th>Tujuan &amp; Surat Kampus</th>
                    @else
                        <th>Status Magang</th>
                    @endif
                    <th>{{ $modeLoa ? 'Status LoA' : 'Status Surat' }}</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($suratRows as $pengajuan)
                @php
                    $akun = $pengajuan->user;
                    $mhs = $akun?->mahasiswa;
                    $nama = $mhs?->nama ?: ($akun?->name ?? 'Mahasiswa tidak ditemukan');
                    $surat = $pengajuan->suratKeterangans->firstWhere('jenis_surat', $modeLoa ? 'loa' : 'selesai_magang');
                    $magangSelesai = $pengajuan->status_pelaksanaan === 'selesai';
                    $terbit = $surat?->status === 'terbit';
                    $isian = null;
                    if ($surat) {
                        $pb = $pengajuan->pembimbingRef;
                        [$nomorUrut, $kodeKlasifikasi] = \App\Support\SuratDinas::pecahNomor($surat->nomor_surat);
                        // Isian bersama kedua editor.
                        $isian = [
                            'nomor_urut' => $nomorUrut,
                            'kode_klasifikasi' => $kodeKlasifikasi,
                            'tanggal_surat' => ($surat->tanggal_surat ?? today())->format('Y-m-d'),
                            'nama_kampus' => $surat->nama_kampus ?: $mhs?->perguruan_tinggi,
                            'nama_mahasiswa' => $surat->nama_mahasiswa ?: $nama,
                            'nim' => $surat->nim ?: $mhs?->nim,
                            'nama_pembimbing' => $surat->nama_pembimbing ?: $pb?->nama,
                            'jabatan_pembimbing' => $surat->jabatan_pembimbing ?: $pb?->jabatan,
                            'nip_pembimbing' => $surat->nip_pembimbing ?: $pb?->nip,
                            'catatan_admin' => $surat->catatan_admin,
                        ];
                    }
                    if ($modeLoa && $surat) {
                        $isian += [
                            'tujuan_surat' => $surat->tujuan_surat,
                            'fakultas' => $surat->fakultas,
                            'nomor_surat_kampus' => $surat->nomor_surat_kampus,
                            'tanggal_surat_kampus' => $surat->tanggal_surat_kampus?->format('Y-m-d'),
                            'tanggal_mulai' => ($surat->tanggal_mulai ?? $pengajuan->periode_mulai)?->format('Y-m-d'),
                            'tanggal_selesai' => ($surat->tanggal_selesai ?? $pengajuan->periode_selesai)?->format('Y-m-d'),
                        ];
                    } elseif ($surat) {
                        // Surat Selesai: tanggal pelaksanaan nyata bila ada, dan tanggal surat setelah magang selesai.
                        $mulaiNyata = $pengajuan->tanggal_mulai_aktual ?? $pengajuan->periode_mulai;
                        $selesaiNyata = $pengajuan->tanggal_selesai_aktual ?? $pengajuan->periode_selesai;
                        $tanggalSurat = $surat->tanggal_surat ?? today();
                        if ($selesaiNyata && $tanggalSurat->lt($selesaiNyata)) {
                            $tanggalSurat = $selesaiNyata;
                        }
                        $isian = array_merge($isian, [
                            'tanggal_surat' => $tanggalSurat->format('Y-m-d'),
                            'program_studi' => $surat->program_studi ?: $mhs?->program_studi,
                            'tanggal_mulai' => ($surat->status === 'terbit' ? $surat->tanggal_mulai : $mulaiNyata)?->format('Y-m-d'),
                            'tanggal_selesai' => ($surat->status === 'terbit' ? $surat->tanggal_selesai : $selesaiNyata)?->format('Y-m-d'),
                            'nama_tim_kerja' => $surat->nama_tim_kerja ?: $pengajuan->nama_penempatan,
                        ]);
                    }
                @endphp
                <tr>
                    <td>{{ ($suratRows->firstItem() ?? 1) + $loop->index }}</td>
                    <td>
                        <div class="ps-student">
                            <x-avatar class="ps-avatar" :mahasiswa="$mhs" :nama="$nama" />
                            <div>
                                <div class="ps-name">{{ $nama }}</div>
                                <div class="ps-sub">{{ $mhs?->nim ?: ($akun?->email ?? '-') }}</div>
                                @if($mhs?->perguruan_tinggi)
                                    <div class="ps-sub">{{ $mhs->perguruan_tinggi }}</div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>{{ $pengajuan->nama_penempatan ?? 'Belum ditentukan' }}</td>

                    @if($modeLoa)
                        <td>
                            @if($surat?->tujuan_surat)<div class="ps-description" style="margin-top:0"><strong>Kepada:</strong> {{ $surat->tujuan_surat }}{{ $surat->fakultas ? ' ' . $surat->fakultas : '' }}</div>@endif
                            @if($surat?->nomor_surat_kampus)<div class="ps-sub" style="margin-top:4px">No. {{ $surat->nomor_surat_kampus }}@if($surat->tanggal_surat_kampus) · {{ $surat->tanggal_surat_kampus->format('d/m/Y') }}@endif</div>@endif
                            @if($surat?->deskripsi)<div class="ps-description"><strong>Keterangan:</strong> {{ $surat->deskripsi }}</div>@endif
                            @if(!$surat?->tujuan_surat && !$surat?->nomor_surat_kampus && !$surat?->deskripsi)<span class="ps-sub">—</span>@endif
                        </td>
                    @else
                        <td>
                            <span class="ps-badge {{ $magangSelesai ? 'ps-done' : 'ps-wait' }}">{{ $labelPelaksanaan[$pengajuan->status_pelaksanaan] ?? '-' }}</span>
                            @if(!$magangSelesai && $pengajuan->periode_selesai)<div class="ps-date">Sampai {{ $pengajuan->periode_selesai->format('d/m/Y') }}</div>@endif
                        </td>
                    @endif

                    <td>
                        @if($terbit)
                            <span class="ps-badge ps-done">Terbit</span>
                            @if($surat->nomor_surat)<div class="ps-sub" style="margin-top:6px">{{ $surat->nomor_surat }}</div>@endif
                            @if($surat->punyaPdf())
                                <div style="margin-top:5px"><a class="ps-link" href="{{ route($modeLoa ? 'admin.surat.loa.pdf' : 'admin.surat.selesai.pdf', $pengajuan->id) }}" target="_blank" rel="noopener">Buka PDF</a></div>
                            @elseif($linkAman($surat->file_url))
                                <div style="margin-top:5px"><a class="ps-link" href="{{ $surat->file_url }}" target="_blank" rel="noopener noreferrer">Buka Dokumen</a></div>
                            @endif
                            @if($surat->diterbitkan_at)<div class="ps-date">{{ $surat->diterbitkan_at->format('d/m/Y H:i') }}</div>@endif
                        @elseif(!$modeLoa && !$magangSelesai)
                            <span class="ps-badge ps-empty-status">Menunggu Magang Selesai</span>
                            <div class="ps-date">Diminta {{ $surat?->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                        @else
                            <span class="ps-badge ps-wait">{{ $modeLoa ? 'Menunggu Admin' : 'Siap Diterbitkan' }}</span>
                            <div class="ps-date">Diminta {{ $surat?->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                        @endif
                        @if(!$modeLoa && $surat?->deskripsi)<div class="ps-description"><strong>Keterangan:</strong> {{ $surat->deskripsi }}</div>@endif
                    </td>

                    <td>
                        <div class="ps-buttons">
                            @if($modeLoa && $surat && $surat->status !== 'ditolak')
                                <button type="button" class="ps-btn {{ $terbit ? 'ps-btn-outline' : '' }} ps-open-loa"
                                    data-action="{{ route('admin.surat.loa.simpan', $pengajuan->id) }}"
                                    data-nama="{{ $nama }}"
                                    data-terbit="{{ $terbit ? '1' : '0' }}"
                                    data-permintaan="{{ $surat->deskripsi ?? '' }}"
                                    data-isian='@json($isian)'>{{ $terbit ? 'Edit LoA' : 'Terbitkan LoA' }}</button>
                            @elseif(!$modeLoa && $surat && $magangSelesai)
                                <button type="button" class="ps-btn {{ $terbit ? 'ps-btn-outline' : '' }} ps-open-selesai"
                                    data-action="{{ route('admin.surat.selesai.simpan', $pengajuan->id) }}"
                                    data-nama="{{ $nama }}"
                                    data-terbit="{{ $terbit ? '1' : '0' }}"
                                    data-permintaan="{{ $surat->deskripsi ?? '' }}"
                                    data-isian='@json($isian)'>{{ $terbit ? 'Edit Surat' : 'Terbitkan Surat Selesai' }}</button>
                            @elseif(!$modeLoa && !$magangSelesai)
                                <span class="ps-sub"><i class="bi bi-lock"></i> Tunggu magang selesai</span>
                            @else
                                <span class="ps-sub">Tidak ada tindakan</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="ps-empty"><strong>Belum Ada Permintaan</strong>{{ $modeLoa ? 'Belum ada mahasiswa yang mengajukan LoA' : 'Belum ada mahasiswa yang mengajukan Surat Selesai Magang' }}{{ request('surat_q') || request('surat_status') ? ' yang sesuai dengan pencarian atau filter' : '' }}. Surat ini opsional, hanya untuk mahasiswa yang kampusnya memerlukan.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($suratRows->total() > 0)
        <div class="ps-footer">
            <span>Menampilkan {{ $suratRows->firstItem() }}–{{ $suratRows->lastItem() }} dari {{ $suratRows->total() }} data</span>
            @if($suratRows->hasPages())<div>{{ $suratRows->links() }}</div>@endif
        </div>
    @endif
</div>

@if($modeLoa)
    @include('admin.surat.editor-loa')
@else
    @include('admin.surat.editor-selesai')
@endif
