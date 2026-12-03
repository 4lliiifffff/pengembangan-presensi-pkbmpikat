@extends('layouts.admin')

@section('content')

<div class="laporanPageWrapper">
    {{-- ── Header Card ── --}}
    <div class="laporanHeader">
        <div class="laporanHeaderCard">
            <div class="laporanHeaderInfo">
                <div class="laporanHeaderLabel">FORMULIR PENDAFTARAN AKUN</div>
                <h1 class="laporanHeaderTitle">Tambah Akun Pengguna</h1>
                <div class="laporanHeaderSub">Daftarkan akun pengguna baru ke dalam sistem</div>
            </div>
            <div class="laporanHeaderActions">
                <a href="{{ route('admin.karyawan.index') }}" class="btnOutline">
                    <ion-icon name="arrow-back-outline"></ion-icon> Kembali
                </a>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="error-list-container">
            <div class="error-title">Periksa input berikut:</div>
            <ul >
                @foreach ($errors->all() as $error)
                    <li >{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="form-card-container">
        <form method="POST" action="{{ route('admin.karyawan.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="form-grid-responsive">
                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Nama Lengkap <span class="text-danger">*</span></label>
                    <input class="profileInput" type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" placeholder="Masukkan nama lengkap" required />
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Username Login <span class="text-xs text-muted font-normal">(Opsional)</span></label>
                    <input class="profileInput" type="text" name="username" value="{{ old('username') }}" placeholder="Contoh: dara.agstiana atau MRD0001" />
                    <span class="text-xs text-muted d-block mt-1">Username unik untuk autentikasi login. Kosongkan untuk disamakan dengan NIK.</span>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">NIK / NIP / NUPTK <span class="text-danger">*</span></label>
                    <input class="profileInput" type="text" name="nik" value="{{ old('nik') }}" placeholder="Contoh: KRY001 atau TTR001 atau NIK KTP" required />
                    <span class="text-xs text-muted d-block mt-1">Nomor Induk Kepegawaian / Kependudukan unik.</span>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Role &amp; Hak Akses <span class="text-danger">*</span></label>
                    <select class="filterSelect" name="role" required>
                        <option value="">-- Pilih Role --</option>
                        <option value="tutor" {{ old('role') === 'tutor' ? 'selected' : '' }}>Tutor / Pengajar</option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Administrator</option>
                        <option value="kepala_sekolah" {{ old('role') === 'kepala_sekolah' ? 'selected' : '' }}>Kepala Sekolah</option>
                        <option value="magang" {{ old('role') === 'magang' ? 'selected' : '' }}>Mahasiswa Magang</option>
                        <option value="murid" {{ old('role') === 'murid' || old('role') === 'siswa' ? 'selected' : '' }}>Murid / Peserta Didik</option>
                    </select>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Honor Kehadiran Harian (Rp.)</label>
                    <input class="profileInput" type="text" inputmode="numeric" data-rupiah-input name="honor_harian" value="{{ old('honor_harian', 25000) }}" placeholder="Contoh: Rp. 25.000" />
                    <span class="text-xs text-muted d-block mt-1">Berlaku untuk peran Administrator &amp; Kepala Sekolah (default Rp. 25.000/hari).</span>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">No HP / WhatsApp <span class="text-danger">*</span></label>
                    <input class="profileInput" type="text" name="no_hp" value="{{ old('no_hp') }}" placeholder="Contoh: 081234567890" required />
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Alamat Email (Opsional)</label>
                    <input class="profileInput" type="email" name="email" value="{{ old('email') }}" placeholder="Contoh: nama@pkbmpikat.com (opsional)" />
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Password Akun <span class="text-danger">*</span></label>
                    <input class="profileInput" type="password" name="password" placeholder="Minimal 6 karakter" required />
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Konfirmasi Password <span class="text-danger">*</span></label>
                    <input class="profileInput" type="password" name="password_confirmation" placeholder="Ulangi password" required />
                </div>
            </div>

            <div class="form-field-wrapper mt-4">
                <label class="filterFieldLabel">Foto Profil (Opsional)</label>
                <div class="fileUploadBox">
                    <input type="file" name="foto" id="fotoKaryawanCreateInput" accept="image/png,image/jpeg,image/jpg" onchange="handleFileSelected(this, 'karyawanCreateFotoFeedback')">
                    <div class="fileUploadIcon">
                        <ion-icon name="camera-outline"></ion-icon>
                    </div>
                    <div class="fileUploadText">Pilih atau seret foto profil</div>
                    <div class="fileUploadSubtext">
                        <span class="fileUploadInfoPill"><ion-icon name="image-outline"></ion-icon> JPG, PNG, WEBP</span>
                        <span class="fileUploadInfoPill"><ion-icon name="hardware-chip-outline"></ion-icon> Maks. 2 MB</span>
                    </div>
                </div>
                <div id="karyawanCreateFotoFeedback" class="fileUploadFeedback"></div>
            </div>

            <div class="form-action-footer">
                <a href="{{ route('admin.karyawan.index') }}" class="btnOutline">
                    <ion-icon name="arrow-back-outline"></ion-icon> Batal
                </a>
                <button type="submit" class="profileBtnPrimary">
                    <ion-icon name="save-outline"></ion-icon> Simpan Data Karyawan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
