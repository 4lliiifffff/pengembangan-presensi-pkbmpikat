@extends(auth()->user()->role === 'kepala_sekolah' ? 'layouts.kepsek' : 'layouts.admin')

@php
    $rolePrefix = auth()->user()->role === 'kepala_sekolah' ? 'kepsek' : 'admin';
@endphp

@section('title', 'Master Kategori Lembur & Tarif Sesi - ' . ($rolePrefix === 'kepsek' ? 'Kepala Sekolah' : 'Admin'))

@section('content')
<div class="laporanPageWrapper">
    {{-- ── Header Card ── --}}
    <div class="laporanHeader">
        <div class="laporanHeaderCard">
            <div class="laporanHeaderInfo">
                <div class="laporanHeaderLabel">MASTER TARIF &amp; STANDAR KEGIATAN</div>
                <h1 class="laporanHeaderTitle">Master Kategori Lembur &amp; Tarif Sesi</h1>
                <div class="laporanHeaderSub">Konfigurasi jenis kegiatan lembur/rapat dan standar kompensasi flat per sesi</div>
                <p class="laporanHeaderDesc">Standar tarif acuan yang digunakan dalam penghitungan honor sesi lembur, kepanitiaan, dan rapat kedinasan lembaga.</p>
            </div>
            <div class="laporanHeaderActions">
                <a href="{{ route($rolePrefix . '.lembur.index') }}" class="btnOutline btn-header-action" title="Kembali ke Manajemen Lembur">
                    <ion-icon name="arrow-back-outline"></ion-icon>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success d-flex items-center gap-2 mb-4">
            <ion-icon name="checkmark-circle-outline" class="text-lg"></ion-icon>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start mb-4">
        {{-- Form Tambah Kategori --}}
        <div class="content-box">
            <div class="content-box-header">
                <div class="d-flex items-center gap-2">
                    <ion-icon name="add-circle-outline" class="text-primary text-lg"></ion-icon>
                    <span>Tambah Kategori Baru</span>
                </div>
            </div>
            <div class="p-4">
                <form method="POST" action="{{ route($rolePrefix . '.lembur.kategori.store') }}">
                    @csrf
                    <div class="form-field-wrapper">
                        <label class="filterFieldLabel">Kode Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="kode_kategori" required placeholder="misal: rapat_dewan_guru" class="profileInput text-md">
                        <span class="text-xs text-muted mt-1">Kode unik identifikasi sistem (huruf kecil &amp; underscore).</span>
                    </div>

                    <div class="form-field-wrapper">
                        <label class="filterFieldLabel">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="nama_kategori" required placeholder="misal: Rapat Dewan Guru &amp; Pengurus" class="profileInput text-md">
                    </div>

                    <div class="form-field-wrapper">
                        <label class="filterFieldLabel">Nominal Standar per Sesi (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="nominal_default" required value="50000" min="0" class="profileInput text-md">
                        <span class="text-xs text-muted mt-1">Nominal kompensasi flat default per sesi kehadiran.</span>
                    </div>

                    <div class="form-field-wrapper">
                        <label class="filterFieldLabel">Keterangan / Aturan</label>
                        <textarea name="keterangan" rows="2" placeholder="Catatan aturan honor..." class="profileInput text-md"></textarea>
                    </div>

                    <button type="submit" class="profileBtnPrimary w-full justify-center">
                        <ion-icon name="save-outline"></ion-icon> Simpan Kategori
                    </button>
                </form>
            </div>
        </div>

        {{-- Tabel Daftar Kategori --}}
        <div class="content-box lg:col-span-2">
            <div class="content-box-header">
                <div class="d-flex items-center gap-2">
                    <ion-icon name="list-outline" class="text-primary text-lg"></ion-icon>
                    <span>Daftar Kategori Terdaftar</span>
                    <span class="badgeCount text-xs">{{ $kategoris->count() }}</span>
                </div>
            </div>

            <div class="table-responsive-desktop overflow-x-auto">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th class="w-10 text-center">No</th>
                            <th>Kode Identifikasi</th>
                            <th>Nama Kategori &amp; Keterangan</th>
                            <th class="text-right">Tarif Sesi</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kategoris as $idx => $k)
                            <tr>
                                <td class="text-center font-bold text-muted">{{ $idx + 1 }}</td>
                                <td>
                                    <code class="text-xs text-primary font-bold bg-blue-50 px-2 py-1 rounded">{{ $k->kode_kategori }}</code>
                                </td>
                                <td>
                                    <strong class="text-dark d-block text-md">{{ $k->nama_kategori }}</strong>
                                    @if($k->keterangan)
                                        <span class="text-xs text-muted">{{ $k->keterangan }}</span>
                                    @endif
                                </td>
                                <td class="text-right font-extrabold text-success text-md">
                                    Rp {{ number_format($k->nominal_default, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <form method="POST" action="{{ route($rolePrefix . '.lembur.kategori.toggle', $k->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="badge-chip {{ $k->is_aktif ? 'hadir' : 'izin' }} cursor-pointer border-0" title="Klik untuk ubah status aktif/nonaktif">
                                            {{ $k->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="table-empty-cell">
                                    <div class="tableEmptyState py-4">
                                        <div class="tableEmptyTitle">Belum Ada Kategori Kegiatan</div>
                                        <div class="tableEmptyDesc">Silakan tambahkan kategori lembur/rapat baru menggunakan formulir di samping.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards for Kategori --}}
            <div class="mobile-card-list p-3">
                @forelse($kategoris as $idx => $k)
                    <div class="payroll-mobile-card">
                        <div class="pmc-header">
                            <div>
                                <h4 class="pmc-name">{{ $k->nama_kategori }}</h4>
                                <code class="text-xs text-primary font-bold mt-1 d-inline-block">{{ $k->kode_kategori }}</code>
                            </div>
                            <span class="badge-chip {{ $k->is_aktif ? 'hadir' : 'izin' }}">
                                {{ $k->is_aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        @if($k->keterangan)
                            <div class="text-xs text-muted mb-2">{{ $k->keterangan }}</div>
                        @endif

                        <div class="pmc-footer">
                            <span class="pmc-honor-label">Tarif Standar</span>
                            <span class="pmc-honor-val">Rp {{ number_format($k->nominal_default, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="tableEmptyState py-4">
                        <div class="tableEmptyTitle">Belum Ada Kategori Kegiatan</div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
