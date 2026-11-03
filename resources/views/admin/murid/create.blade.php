@extends('layouts.admin')

@section('content')
<div class="laporanPageWrapper">
    {{-- ── Header Card ── --}}
    <div class="laporanHeader">
        <div class="laporanHeaderCard">
            <div class="laporanHeaderInfo">
                <div class="laporanHeaderLabel">MODUL MURID</div>
                <h1 class="laporanHeaderTitle">Tambah Murid Baru</h1>
                <div class="laporanHeaderSub">Daftarkan murid baru ke dalam rombel dan paket belajar</div>
            </div>
            <div class="laporanHeaderActions">
                <a href="{{ route('admin.murid.index') }}" class="btnOutline">
                    <ion-icon name="arrow-back-outline"></ion-icon> Kembali
                </a>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="error-list-container">
            <div class="error-title">Periksa input berikut:</div>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="form-card-container">
        <form method="POST" action="{{ route('admin.murid.store') }}">
            @csrf

            <div class="form-grid-responsive">
                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">NOMOR ABSEN <span class="text-danger">*</span></label>
                    <input class="profileInput" type="text" name="no_absen" value="{{ old('no_absen') }}" placeholder="Contoh: 1, 2, dll." required />
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">NOMOR INDUK SISWA (NIS)</label>
                    <input class="profileInput" type="text" name="nis" value="{{ old('nis') }}" placeholder="Contoh: 26100109" />
                    <span class="text-xs text-muted d-block mt-1">Format resmi 8 digit: 2 digit tahun + 2 digit bulan + 4 digit nomor urut (contoh: 26100109). Kosongkan untuk generate otomatis.</span>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">NISN (DAPODIK)</label>
                    <input class="profileInput" type="text" name="nisn" value="{{ old('nisn') }}" placeholder="Contoh: 3174248579" />
                    <span class="text-xs text-muted d-block mt-1">Nomor Induk Siswa Nasional terdaftar Dapodik Kemendikbudristek.</span>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">NIK MURID (KTP / KK / SIMPIKAT)</label>
                    <input class="profileInput" type="text" name="nik" value="{{ old('nik') }}" placeholder="Contoh: 320401... atau MRD0001" />
                    <span class="text-xs text-muted d-block mt-1">Nomor Induk Kependudukan murid atau kode identitas NIK SIMPIKAT.</span>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">USERNAME AKUN LOGIN</label>
                    <input class="profileInput" type="text" name="username" value="{{ old('username') }}" placeholder="Contoh: MRD0001" />
                    <span class="text-xs text-muted d-block mt-1">Username login presensi mandiri. Kosongkan untuk disesuaikan otomatis (MRDxxxx).</span>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">NAMA LENGKAP MURID <span class="text-danger">*</span></label>
                    <input class="profileInput" type="text" name="nama_murid" value="{{ old('nama_murid', old('nama_siswa')) }}" placeholder="Contoh: Zeldi" required />
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">STATUS SIKLUS MURID <span class="text-danger">*</span></label>
                    <select class="filterSelect" name="status_murid" required>
                        <option value="aktif" {{ old('status_murid', old('status_siswa', 'aktif')) === 'aktif' ? 'selected' : '' }}>Aktif Belajar</option>
                        <option value="alumni" {{ old('status_murid', old('status_siswa')) === 'alumni' ? 'selected' : '' }}>Lulus / Alumni</option>
                        <option value="cuti" {{ old('status_murid', old('status_siswa')) === 'cuti' ? 'selected' : '' }}>Cuti Belajar</option>
                        <option value="nonaktif" {{ old('status_murid', old('status_siswa')) === 'nonaktif' ? 'selected' : '' }}>Nonaktif / Keluar</option>
                    </select>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">NO HP / WHATSAPP MURID <span class="text-danger">*</span></label>
                    <input class="profileInput" type="text" name="no_hp" value="{{ old('no_hp') }}" placeholder="Contoh: 081234567890" required />
                </div>

                <div class="form-field-wrapper form-grid-full">
                    <label class="filterFieldLabel">NAMA ORANG TUA / WALI <span class="text-danger">*</span></label>
                    <input class="profileInput" type="text" name="nama_wali" value="{{ old('nama_wali') }}" placeholder="Contoh: Bapak / Ibu Santoso" required />
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">KELAS / ROMBONGAN BELAJAR <span class="text-danger">*</span></label>
                    @if ($kelas->isEmpty())
                        <div class="profileInput text-sm text-muted bg-card-alt">
                            Belum ada data kelas.
                            <a href="{{ route('admin.kelas.create') }}" class="link-primary font-bold">Tambah kelas</a>.
                        </div>
                    @endif
                    <select class="filterSelect" name="kelas_id" required onchange="if(this.value === 'tambah_kelas') { window.location.href = '{{ route('admin.kelas.create') }}'; }">
                        <option value="">-- Pilih Kelas / Rombel --</option>
                        <option value="tambah_kelas" class="link-primary">+ Tambah Kelas Baru</option>
                        @php
                            $groupedKelas = $kelas->groupBy(fn($k) => $k->jenjang_paket_label);
                        @endphp
                        @foreach ($groupedKelas as $jenjangLabel => $kelasList)
                            <optgroup label="{{ $jenjangLabel }}">
                                @foreach ($kelasList as $k)
                                    <option value="{{ $k->id }}" {{ old('kelas_id') == $k->id ? 'selected' : '' }}>
                                        {{ $k->nama_kelas }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">TUTOR PEMBIMBING (OPSIONAL)</label>
                    <select class="filterSelect" name="tutor_id">
                        <option value="">-- Tidak Ada / Belum Ditentukan --</option>
                        @if (isset($tutors))
                            @foreach ($tutors as $tutor)
                                <option value="{{ $tutor->id }}" {{ old('tutor_id') == $tutor->id ? 'selected' : '' }}>
                                    {{ $tutor->nama_lengkap }}@if(!empty($tutor->jabatan) && stripos($tutor->jabatan, 'kepala') !== false) (Kepala Sekolah)@endif
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <label class="checkbox-toggle-card">
                    <input type="checkbox" name="is_abk" value="1" {{ old('is_abk') ? 'checked' : '' }}>
                    <span>Murid Berkebutuhan Khusus (ABK)</span>
                </label>
                <div class="field-help-text">Centang jika murid ini merupakan Anak Berkebutuhan Khusus (tarif honor tutor otomatis disesuaikan SK ABK).</div>
            </div>

            <div class="info-callout-box">
                <div class="info-callout-title">
                    <span>Skema Tarif Honor Tutor</span>
                    <a href="{{ route('admin.kategori-tutorial.index') }}" target="_blank" class="info-callout-link">
                        Kelola Master SK &rarr;
                    </a>
                </div>
                <div class="info-callout-desc">
                    Tarif honor sesi mengajar tutor dihitung secara otomatis dari Master Tarif SK berdasarkan status ABK / Reguler dan durasi tutorial.
                </div>
            </div>

            <div class="form-action-footer">
                <a href="{{ route('admin.murid.index') }}" class="btnOutline">
                    <ion-icon name="arrow-back-outline"></ion-icon> Batal
                </a>
                <button type="submit" class="profileBtnPrimary">
                    <ion-icon name="save-outline"></ion-icon> Simpan Data Murid
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
