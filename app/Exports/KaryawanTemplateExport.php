<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class KaryawanTemplateExport implements FromArray, WithEvents, WithHeadings
{
    public function array(): array
    {
        return [
            // Contoh 1: Tutor Pengajar
            [
                'sendi.lestari',
                'TTR001',
                'Sendi Lestari, S.Pd.',
                'sendi.lestari@pkbmpikat.com',
                '081234567891',
                'tutor',
                'password123',
                'aktif',
                '',
            ],
            // Contoh 2: Administrator / Staf TU
            [
                'natasya.putri',
                'KRY002',
                'Natasya Dwi Putri',
                'natasya.putri@pkbmpikat.com',
                '081234567892',
                'admin',
                'password123',
                'aktif',
                '',
            ],
            // Contoh 3: Kepala Sekolah
            [
                'dara.agstiana',
                'KRY001',
                'Dara Agstiana, M.Pd.',
                'dara.agstiana@pkbmpikat.com',
                '081234567893',
                'kepala_sekolah',
                'password123',
                'aktif',
                '',
            ],
            // Contoh 4: Mahasiswa Magang
            [
                'MGG001',
                'MGG001',
                'Muhamad Alif Nur Rohman',
                'alif.magang@pkbmpikat.com',
                '085721001001',
                'magang',
                'password123',
                'aktif',
                'Politeknik Negeri Subang',
            ],
            // Contoh 5: Murid / Peserta Didik
            [
                'MRD0001',
                'MRD0001',
                'Ari Tri Agusta',
                'ari.26010101@pkbmpikat.com',
                '081320000001',
                'murid',
                'password123',
                'aktif',
                '26010101',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'Username Login (Opsional, Default = NIK)',
            'NIK / NIP / NUPTK *Wajib',
            'Nama Lengkap Beserta Gelar *Wajib',
            'Alamat Email Resmi (Opsional)',
            'Nomor WhatsApp / HP *Wajib',
            'Peran / Role (admin / tutor / kepala_sekolah / magang / murid) *Wajib',
            'Password Akun (Kosongkan jika default = password123)',
            'Status Akun (aktif / nonaktif - Default: aktif)',
            'Keterangan Tambahan (Asal Instansi Magang / NIS Murid)',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Header Styling
                $sheet->getStyle('A1:I1')->getFont()->setBold(true)->setColor(new Color('FFFFFFFF'));
                $sheet->getStyle('A1:I1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF047857'); // Emerald Green
                $sheet->getStyle('A1:I1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Format kolom nomor dan identitas sebagai teks agar angka panjang tidak terpotong ilmiah
                $highestRow = $sheet->getHighestRow();
                $sheet->getStyle("A1:I{$highestRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                $sheet->getStyle("A2:B{$highestRow}")->getNumberFormat()->setFormatCode('@');
                $sheet->getStyle("E2:E{$highestRow}")->getNumberFormat()->setFormatCode('@');
                $sheet->getStyle("I2:I{$highestRow}")->getNumberFormat()->setFormatCode('@');

                foreach (range('A', 'I') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }
            },
        ];
    }
}
