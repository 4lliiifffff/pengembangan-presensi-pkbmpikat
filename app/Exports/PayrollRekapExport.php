<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;

class PayrollRekapExport implements FromCollection, WithCustomStartCell, WithEvents, WithHeadings, WithMapping
{
    public function __construct(protected array $summary) {}

    public function collection()
    {
        $rows = collect();

        foreach ($this->summary['payrolls'] ?? [] as $p) {
            $rows->push([
                'nama' => $p['tutor']->nama_lengkap ?? '-',
                'nik' => $p['tutor']->nik ?? '-',
                'peran' => 'Tutor (KBM + Lembur)',
                'sesi_atau_hari' => ($p['total_sesi_hadir'] ?? 0).' sesi',
                'izin_sakit' => ($p['total_izin_sakit'] ?? 0).' hari',
                'jam_atau_lembur' => ($p['total_jam'] ?? 0).' Jam'.(count($p['lembur_items'] ?? []) > 0 ? ' + '.count($p['lembur_items']).' Lembur' : ''),
                'total_honor' => (float) ($p['total_honor'] ?? 0),
                'status' => 'Terverifikasi',
            ]);
        }

        foreach ($this->summary['pegawai_payrolls'] ?? [] as $peg) {
            $rows->push([
                'nama' => $peg['user']->nama_lengkap ?? ($peg['user']->name ?? '-'),
                'nik' => $peg['user']->nik ?? '-',
                'peran' => $peg['role_label'] ?? 'Pegawai',
                'sesi_atau_hari' => ($peg['total_hari_hadir'] ?? 0).' hari hadir',
                'izin_sakit' => '-',
                'jam_atau_lembur' => ($peg['total_sesi_lembur'] ?? 0).' sesi lembur',
                'total_honor' => (float) ($peg['total_honor_bersih'] ?? 0),
                'status' => 'Terverifikasi',
            ]);
        }

        return $rows;
    }

    public function map($row): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            $row['nama'],
            $row['nik'],
            $row['peran'],
            $row['sesi_atau_hari'],
            $row['izin_sakit'],
            $row['jam_atau_lembur'],
            $row['total_honor'],
            $row['status'],
        ];
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Lengkap',
            'NIK',
            'Peran / Jabatan',
            'Sesi KBM / Hari Hadir',
            'Izin / Sakit',
            'Jam KBM / Lembur',
            'Total Honorarium (Rp)',
            'Status',
        ];
    }

    public function startCell(): string
    {
        return 'A6';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $periode = $this->summary['periode_label'] ?? '-';
                $totalAnggaran = $this->summary['formatted_total_anggaran'] ?? 'Rp. 0';
                $totalJam = $this->summary['total_jam_global'] ?? 0;
                $totalSesi = $this->summary['total_sesi_global'] ?? 0;
                $totalTutor = $this->summary['total_tutor'] ?? 0;
                $totalPegawai = $this->summary['total_pegawai'] ?? 0;

                $sheet->setCellValue('A1', 'REKAPITULASI ANGGARAN PENGGAJIAN TUTOR & PEGAWAI PKBM PIKAT');
                $sheet->setCellValue('A2', 'Periode: '.$periode);
                $sheet->setCellValue('A3', 'Total Anggaran: '.$totalAnggaran);
                $sheet->setCellValue('D3', 'Total Jam KBM: '.$totalJam.' Jam');
                $sheet->setCellValue('F3', 'Total Sesi: '.$totalSesi.' Sesi');
                $sheet->setCellValue('H3', 'Penerima: '.$totalTutor.' Tutor, '.$totalPegawai.' Pegawai');

                $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A3:I3')->getFont()->setBold(true);
                $sheet->getStyle('A6:I6')->getFont()->setBold(true);

                // Format kolom nominal uang
                $highestRow = $sheet->getHighestRow();
                if ($highestRow >= 7) {
                    $sheet->getStyle('H7:H'.$highestRow)->getNumberFormat()->setFormatCode('#,##0');
                }

                foreach (range('A', 'I') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }
            },
        ];
    }
}
