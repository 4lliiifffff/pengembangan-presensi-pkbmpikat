<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class TutorTemplateExport implements FromArray, WithEvents, WithHeadings
{
    public function array(): array
    {
        return [
            [
                'sendi.lestari',
                'TTR001',
                'Sendi Lestari, S.Pd.',
                'sendi.lestari@pkbmpikat.com',
                '081234567890',
                'tutor',
                'password123',
            ],
            [
                'natasya.putri',
                'KRY002',
                'Natasya Dwi Putri',
                'natasya.putri@pkbmpikat.com',
                '085678901234',
                'admin',
                '',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'Username Login (Opsional, Default = NIK)',
            'NIK / NIP / NUPTK *Wajib',
            'Nama Lengkap Beserta Gelar *Wajib',
            'Email Aktif (Opsional)',
            'Nomor WhatsApp / HP *Wajib',
            'Peran / Role (tutor / admin / kepala_sekolah) *Wajib',
            'Password Akun (Kosongkan jika default = password123)',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->getStyle('A1:G1')->getFont()->setBold(true);

                // Format kolom identitas sebagai teks agar angka tidak terpotong ilmiah
                $sheet->getStyle('A2:B100')->getNumberFormat()->setFormatCode('@');
                $sheet->getStyle('E2:E100')->getNumberFormat()->setFormatCode('@');

                foreach (range('A', 'G') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }
            },
        ];
    }
}
