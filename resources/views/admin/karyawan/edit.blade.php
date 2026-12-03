@extends('layouts.admin')

@section('content')

<div class="laporanPageWrapper">
    {{-- ── Header Card ── --}}
    <div class="laporanHeader">
        <div class="laporanHeaderCard">
            <div class="laporanHeaderInfo">
                <div class="laporanHeaderLabel">PERBARUI DATA AKUN</div>
                <h1 class="laporanHeaderTitle">Edit Akun Pengguna</h1>
                <div class="laporanHeaderSub">Perbarui profil, hak akses peran, dan informasi kontak akun</div>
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

    {{-- ── Banner Hubungan Modul Khusus (Murid / Magang) ── --}}
    @php
        $linkedMurid = $karyawan->murid ?? $karyawan->siswa;
    @endphp
    @if(in_array($karyawan->role, ['murid', 'siswa']) && $linkedMurid)
        <div class="card p-3 mb-4 rounded-xl border border-blue-200 bg-blue-50 text-blue-900 d-flex align-items-center justify-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <ion-icon name="school-outline" class="text-xl text-primary"></ion-icon>
                <div class="text-sm">
                    <strong>Akun Murid Terhubung:</strong> Terdaftar di modul akademik sebagai <strong>{{ $linkedMurid->nama_murid }}</strong> 
                    (Kelas: {{ $linkedMurid->relKelas?->nama_kelas ?? 'Belum Ada Kelas' }}, No Absen: {{ $linkedMurid->no_absen }}).
                </div>
            </div>
            <a href="{{ route('admin.murid.edit', $linkedMurid->id) }}" class="btnOutline text-xs font-bold py-1 px-3">
                <ion-icon name="create-outline"></ion-icon> Buka Data Akademik Murid &rarr;
            </a>
        </div>
    @elseif($karyawan->role === 'magang' && $karyawan->magang)
        <div class="card p-3 mb-4 rounded-xl border border-teal-200 bg-teal-50 text-teal-900 d-flex align-items-center justify-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <ion-icon name="briefcase-outline" class="text-xl text-teal-600"></ion-icon>
                <div class="text-sm">
                    <strong>Akun Magang Terhubung:</strong> Terdaftar sebagai peserta PKL <strong>{{ $karyawan->magang->nama_lengkap }}</strong> 
                    (Instansi: {{ $karyawan->magang->asal_instansi ?? '-' }}).
                </div>
            </div>
            <a href="{{ route('admin.magang.edit', $karyawan->magang->id) }}" class="btnOutline text-xs font-bold py-1 px-3">
                <ion-icon name="create-outline"></ion-icon> Buka Data Magang &rarr;
            </a>
        </div>
    @endif

    <div class="form-card-container">
        <form method="POST" action="{{ route('admin.karyawan.update', $karyawan->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-grid-responsive">
                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Nama Lengkap <span class="text-danger">*</span></label>
                    <input class="profileInput" type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $karyawan->nama_lengkap) }}" required />
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Username Login</label>
                    <input class="profileInput" type="text" name="username" value="{{ old('username', $karyawan->username) }}" placeholder="Contoh: dara.agstiana atau MRD0001" />
                    <span class="text-xs text-muted d-block mt-1">Username unik untuk autentikasi login pengguna.</span>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">NIK / NIP / NUPTK <span class="text-danger">*</span></label>
                    <input class="profileInput" type="text" name="nik" value="{{ old('nik', $karyawan->nik) }}" placeholder="Nomor Induk Kepegawaian / Kependudukan" required />
                    <span class="text-xs text-muted d-block mt-1">Nomor Induk Kepegawaian / Kependudukan pengguna.</span>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Role &amp; Hak Akses <span class="text-danger">*</span></label>
                    <select class="filterSelect" name="role" required>
                        <option value="">-- Pilih Role --</option>
                        <option value="tutor" {{ old('role', $karyawan->role) == 'tutor' ? 'selected' : '' }}>Tutor / Pengajar</option>
                        <option value="admin" {{ old('role', $karyawan->role) == 'admin' ? 'selected' : '' }}>Administrator</option>
                        <option value="kepala_sekolah" {{ old('role', $karyawan->role) == 'kepala_sekolah' ? 'selected' : '' }}>Kepala Sekolah</option>
                        <option value="magang" {{ old('role', $karyawan->role) == 'magang' ? 'selected' : '' }}>Mahasiswa Magang</option>
                        <option value="murid" {{ in_array(old('role', $karyawan->role), ['murid', 'siswa']) ? 'selected' : '' }}>Murid / Peserta Didik</option>
                    </select>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Honor Kehadiran Harian (Rp.)</label>
                    <input class="profileInput" type="text" inputmode="numeric" data-rupiah-input name="honor_harian" value="{{ old('honor_harian', (int) ($karyawan->honor_harian ?? 25000)) }}" placeholder="Contoh: Rp. 25.000" />
                    <span class="text-xs text-muted d-block mt-1">Tarif kehadiran sah per hari kerja untuk Administrator &amp; Kepala Sekolah.</span>
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">No HP / WhatsApp <span class="text-danger">*</span></label>
                    <input class="profileInput" type="text" name="no_hp" value="{{ old('no_hp', $karyawan->no_hp) }}" required />
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Alamat Email (Opsional)</label>
                    <input class="profileInput" type="email" name="email" value="{{ old('email', $karyawan->email) }}" placeholder="Contoh: nama@pkbmpikat.com" />
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Password Baru (Opsional)</label>
                    <input class="profileInput" type="password" name="password" placeholder="Kosongkan jika tidak diubah" />
                </div>

                <div class="form-field-wrapper">
                    <label class="filterFieldLabel">Konfirmasi Password Baru</label>
                    <input class="profileInput" type="password" name="password_confirmation" placeholder="Ulangi password baru" />
                </div>
            </div>

            <div class="form-field-wrapper mt-4">
                <label class="filterFieldLabel">Foto Profil</label>
                @if ($karyawan->foto)
                    @php
                        $fotoEditUrl = $karyawan->foto_url;
                    @endphp
                    <div class="d-flex items-center gap-3 mb-3">
                        <img src="{{ $fotoEditUrl }}" alt="Foto {{ $karyawan->nama_lengkap }}"
                            class="avatar-thumb-52" />
                        <span class="text-sm text-muted font-semibold">Foto saat ini tersimpan</span>
                    </div>
                @endif
                <div class="fileUploadBox">
                    <input type="file" name="foto" id="fotoKaryawanEditInput" accept="image/png,image/jpeg,image/jpg" onchange="handleFileSelected(this, 'karyawanEditFotoFeedback')">
                    <div class="fileUploadIcon">
                        <ion-icon name="camera-outline"></ion-icon>
                    </div>
                    <div class="fileUploadText">Pilih foto baru untuk mengganti</div>
                    <div class="fileUploadSubtext">
                        <span class="fileUploadInfoPill"><ion-icon name="image-outline"></ion-icon> JPG, PNG, WEBP</span>
                        <span class="fileUploadInfoPill"><ion-icon name="hardware-chip-outline"></ion-icon> Maks. 2 MB</span>
                    </div>
                </div>
                <div id="karyawanEditFotoFeedback" class="fileUploadFeedback"></div>
            </div>

            <div class="form-action-footer">
                <a href="{{ route('admin.karyawan.index') }}" class="btnOutline">
                    <ion-icon name="arrow-back-outline"></ion-icon> Batal
                </a>
                <button type="submit" class="profileBtnPrimary">
                    <ion-icon name="checkmark-circle-outline"></ion-icon> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
