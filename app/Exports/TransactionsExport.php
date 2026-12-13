<?php

namespace App\Exports;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TransactionsExport implements FromQuery, ShouldAutoSize, WithColumnWidths, WithCustomStartCell, WithEvents, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(
        private ?Carbon $start = null,
        private ?Carbon $end = null,
        private ?string $search = null,
    ) {}

    public function query(): Builder
    {
        return Transaction::query()
            ->with(['project', 'responsible'])
            ->where('status', 'Sukses')
            ->when($this->start && $this->end, fn (Builder $query) => $query->whereBetween('tanggal', [$this->start, $this->end]))
            ->orderByDesc('tanggal')
            ->orderByDesc('id');
    }

    public function headings(): array
    {
        $isEnglish = app()->getLocale() === 'en';

        return [
            'ID',
            $isEnglish ? 'Date' : 'Tanggal',
            $isEnglish ? 'Type' : 'Tipe',
            $isEnglish ? 'Responsible' : 'Penanggung Jawab',
            $isEnglish ? 'Category' : 'Kategori',
            $isEnglish ? 'Project' : 'Proyek',
            $isEnglish ? 'Account' : 'Rekening',
            'Status',
            $isEnglish ? 'Amount' : 'Nominal',
            $isEnglish ? 'Description' : 'Deskripsi',
        ];
    }

    public function startCell(): string
    {
        return 'A6';
    }

    public function title(): string
    {
        return app()->getLocale() === 'en' ? 'Cash Report' : 'Laporan Kas';
    }

    /**
     * @param  Transaction  $transaction
     */
    public function map($transaction): array
    {
        return [
            $transaction->id,
            $transaction->tanggal->format('Y-m-d'),
            ucfirst($transaction->tipe),
            $this->sanitizeCell($transaction->responsible ? $transaction->responsible->name : '-'),
            ucfirst($transaction->kategori),
            $this->sanitizeCell($transaction->project ? $transaction->project->nama_proyek : 'Non-Proyek'),
            $this->sanitizeCell($transaction->rekening_id ?? '-'),
            $transaction->status,
            $transaction->nominal,
            $this->sanitizeCell($transaction->deskripsi ?? ''),
        ];
    }

    private function sanitizeCell(?string $value): string
    {
        $text = (string) $value;

        if ($text !== '' && preg_match('/^[=+\-@\t\r]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            6 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0F172A'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 10,
            'B' => 14,
            'C' => 14,
            'D' => 24,
            'E' => 18,
            'F' => 22,
            'G' => 18,
            'H' => 14,
            'I' => 18,
            'J' => 42,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $isEnglish = app()->getLocale() === 'en';
                $period = $this->start && $this->end
                    ? $this->start->translatedFormat('d F Y').' - '.$this->end->translatedFormat('d F Y')
                    : '-';
                $transactions = $this->applySearch(
                    Transaction::query()
                        ->where('status', 'Sukses')
                        ->when($this->start && $this->end, fn (Builder $query) => $query->whereBetween('tanggal', [$this->start, $this->end])),
                )->get();
                $totalIncome = $transactions->where('tipe', 'masuk')->sum('nominal');
                $totalExpense = $transactions->where('tipe', 'keluar')->sum('nominal');

                $sheet->mergeCells('A1:J1');
                $sheet->setCellValue('A1', $isEnglish ? 'COMPANY CASH REPORT' : 'LAPORAN KAS PERUSAHAAN');
                $sheet->mergeCells('A2:J2');
                $sheet->setCellValue('A2', ($isEnglish ? 'Period' : 'Periode').': '.$period);

                $summary = [
                    'A3' => $isEnglish ? 'TOTAL INCOME' : 'TOTAL PEMASUKAN',
                    'D3' => $isEnglish ? 'TOTAL EXPENSES' : 'TOTAL PENGELUARAN',
                    'G3' => $isEnglish ? 'NET BALANCE' : 'SALDO BERSIH',
                    'A4' => $totalIncome,
                    'D4' => $totalExpense,
                    'G4' => $totalIncome - $totalExpense,
                ];
                foreach ($summary as $cell => $value) {
                    $sheet->setCellValue($cell, $value);
                }

                $sheet->mergeCells('A3:C3');
                $sheet->mergeCells('A4:C4');
                $sheet->mergeCells('D3:F3');
                $sheet->mergeCells('D4:F4');
                $sheet->mergeCells('G3:J3');
                $sheet->mergeCells('G4:J4');

                $sheet->getStyle('A1:J1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '0F172A']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getStyle('A2:J2')->applyFromArray([
                    'font' => ['size' => 11, 'color' => ['rgb' => '64748B']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getStyle('A3:J4')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '0F172A']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A4:C4')->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('D4:F4')->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle('G4:J4')->getNumberFormat()->setFormatCode('#,##0');

                $highestRow = $sheet->getHighestRow();
                $sheet->getStyle("A7:J{$highestRow}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_TOP],
                ]);
                $sheet->getStyle("I7:I{$highestRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->setAutoFilter("A6:J{$highestRow}");
                $sheet->freezePane('A7');
                $sheet->getPageSetup()->setOrientation('landscape');
                $sheet->getPageSetup()->setFitToWidth(1);
            },
        ];
    }

    private function applySearch(Builder $query): Builder
    {
        $search = trim((string) $this->search);
        if ($search === '') {
            return $query;
        }

        $term = '%'.addcslashes($search, '%_\\').'%';

        return $query->where(function (Builder $builder) use ($term): void {
            $builder->where('deskripsi', 'like', $term)
                ->orWhere('kategori', 'like', $term)
                ->orWhere('rekening_id', 'like', $term)
                ->orWhere('tipe', 'like', $term)
                ->orWhereHas('project', fn (Builder $projectQuery) => $projectQuery->where('nama_proyek', 'like', $term));
        });
    }
}
