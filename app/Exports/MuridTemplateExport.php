<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class MuridTemplateExport implements FromArray, WithEvents, WithHeadings
{
    public function array(): array
    {
        return [
            [
                '1',
                '26010101',
                '3191000001',
                '3204011234560001',
                'MRD0001',
                'Ari Tri Agusta',
                'Bambang Subagyo',
                '081234567891',
                'Paket A - Kelas 1',
                'TTR001',
                'Reguler',
                'aktif',
            ],
            [
                '2',
                '25070090',
                '3174248579',
                '3204011234560002',
                'MRD0002',
                'Rafardhan Izzatul Ibad Barliant',
                'Hartono',
                '081298765432',
                'Paket A - Kelas 2',
                'TTR002',
                'ABK',
                'aktif',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'Nomor Absen *Wajib',
            'NIS (8 Digit - Kosongkan jika Otomatis)',
            'NISN (Dapodik, Opsional)',
            'NIK KTP / KK / SIMPIKAT (Opsional)',
            'Username Akun Login (Opsional)',
            'Nama Murid *Wajib',
            'Nama Wali Murid *Wajib',
            'No WhatsApp Wali *Wajib',
            'Nama Kelas / Rombel *Wajib',
            'NIK Tutor Pembimbing (Opsional)',
            'Status ABK (Opsional: ABK / Reguler)',
            'Status Siklus Belajar (aktif / alumni / cuti / nonaktif)',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->getStyle('A1:L1')->getFont()->setBold(true);

                // Format kolom numerik identitas sebagai teks
                $sheet->getStyle('B2:E100')->getNumberFormat()->setFormatCode('@');
                $sheet->getStyle('H2:H100')->getNumberFormat()->setFormatCode('@');
                $sheet->getStyle('J2:J100')->getNumberFormat()->setFormatCode('@');

                foreach (range('A', 'L') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }
            },
        ];
    }
}
