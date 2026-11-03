<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class KaryawanExport implements FromCollection, WithEvents, WithHeadings, WithMapping
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $query = User::with(['murid.relKelas', 'magang', 'tutor'])->orderBy('role')->orderBy('nama_lengkap');

        // Filter Role
        $role = $this->filters['role'] ?? 'semua';
        if ($role !== 'semua' && ! empty($role)) {
            if ($role === 'murid') {
                $query->whereIn('role', ['murid', 'siswa']);
            } else {
                $query->where('role', $role);
            }
        }

        // Filter Status Aktif
        $status = $this->filters['status'] ?? 'semua';
        if ($status === 'aktif') {
            $query->where('is_active', true);
        } elseif ($status === 'nonaktif') {
            $query->where('is_active', false);
        }

        // Filter Pencarian
        $search = $this->filters['search'] ?? ($this->filters['q'] ?? null);
        if (! empty($search)) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%")
                    ->orWhereHas('murid', function ($mq) use ($search) {
                        $mq->where('nis', 'like', "%{$search}%")
                            ->orWhere('nisn', 'like', "%{$search}%")
                            ->orWhere('nama_murid', 'like', "%{$search}%");
                    });
            });
        }

        return $query->get();
    }

    public function map($user): array
    {
        static $no = 0;
        $no++;

        $roleLabel = match ($user->role) {
            'admin' => 'Administrator',
            'tutor' => 'Tutor / Pengajar',
            'kepala_sekolah' => 'Kepala Sekolah',
            'magang' => 'Mahasiswa Magang',
            'murid', 'siswa' => 'Murid / Peserta Didik',
            default => ucfirst(str_replace('_', ' ', (string) $user->role)),
        };

        $murid = $user->murid ?? $user->siswa;
        $magang = $user->magang;

        $infoModul = match ($user->role) {
            'murid', 'siswa' => $murid ? ($murid->relKelas?->nama_kelas ?? 'Tanpa Rombel') : 'Data Murid',
            'magang' => $magang ? ($magang->asal_instansi ?? 'Magang') : 'Mahasiswa Magang',
            'tutor' => 'Tenaga Pendidik',
            'kepala_sekolah' => 'Pimpinan Lembaga',
            'admin' => 'Pengelola Sistem',
            default => '-',
        };

        return [
            $no,
            (string) ($user->username ?? $user->nik ?? '-'),
            (string) ($user->nik ?? '-'),
            (string) ($murid?->nis ?? '-'),
            (string) ($murid?->nisn ?? '-'),
            $user->nama_lengkap ?? $user->name ?? '-',
            $roleLabel,
            $user->email ?? '-',
            $user->no_hp ?? '-',
            $infoModul,
            $user->is_active ? 'Aktif' : 'Non-Aktif',
            $user->updated_at ? $user->updated_at->format('d/m/Y H:i') : '-',
        ];
    }

    public function headings(): array
    {
        return [
            'No',
            'Username Login',
            'NIK / NIP / NUPTK',
            'NIS (Murid)',
            'NISN (Dapodik)',
            'Nama Lengkap Beserta Gelar',
            'Peran / Role Akun',
            'Alamat Email Resmi',
            'Nomor WhatsApp / HP',
            'Informasi Rombel / Instansi',
            'Status Akun',
            'Terakhir Diperbarui',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Header Styling
                $sheet->getStyle('A1:L1')->getFont()->setBold(true)->setColor(new Color('FFFFFFFF'));
                $sheet->getStyle('A1:L1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1E3A8A'); // Navy Blue
                $sheet->getStyle('A1:L1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Format kolom nomor dan identitas sebagai teks agar angka panjang tidak terpotong ilmiah
                $highestRow = $sheet->getHighestRow();
                $sheet->getStyle("A1:L{$highestRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("B2:E{$highestRow}")->getNumberFormat()->setFormatCode('@');
                $sheet->getStyle("I2:I{$highestRow}")->getNumberFormat()->setFormatCode('@');

                // Alignments
                $sheet->getStyle("A2:A{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B2:E{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("K2:L{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                foreach (range('A', 'L') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }
            },
        ];
    }
}
