<?php

namespace App\Exports;

use App\Models\RecapBatch;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class RecapExport extends DefaultValueBinder implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithCustomStartCell,
    WithCustomValueBinder,
    WithEvents
{
    private const HEADER_ROW = 6;

    private array $columns;
    private int $rowCount;
    private int $no = 0;

    public function __construct(private RecapBatch $batch)
    {
        $this->columns  = $batch->activeColumns();
        $this->rowCount = $batch->rows->count();
    }

    public function collection()
    {
        return $this->batch->rows;
    }

    public function startCell(): string
    {
        return 'A' . self::HEADER_ROW;
    }

    public function headings(): array
    {
        return array_merge(['No'], array_column($this->columns, 'label'));
    }

    public function map($row): array
    {
        $cells = [++$this->no];
        foreach ($this->columns as $col) {
            $cells[] = $row->valueFor($col['key']);
        }

        return $cells;
    }

    /**
     * Semua sel data (kolom setelah "No") ditulis sebagai TEKS. Ini menjaga NIP
     * (18 digit) tidak berubah jadi notasi ilmiah, mempertahankan angka 0 di depan,
     * dan mencegah teks berawalan "=" dibaca sebagai rumus.
     */
    public function bindValue(Cell $cell, $value): bool
    {
        $col = Coordinate::columnIndexFromString($cell->getColumn());
        $row = $cell->getRow();

        if (
            $col >= 2 && $col <= count($this->columns) + 1
            && $row > self::HEADER_ROW && $row <= self::HEADER_ROW + $this->rowCount
        ) {
            $cell->setValueExplicit((string) ($value ?? ''), DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $ws    = $event->sheet->getDelegate();
                $hr    = self::HEADER_ROW;
                $total = count($this->columns) + 1;                       // + kolom No
                $last  = Coordinate::stringFromColumnIndex($total);
                $end   = $hr + $this->rowCount;

                // --- Lebar kolom: proporsional terhadap isi (dibatasi 10..40) ---
                $widths = [1 => 5];
                $ws->getColumnDimension('A')->setWidth(5);
                foreach ($this->columns as $i => $col) {
                    $idx          = $i + 2;
                    $widths[$idx] = $this->widthFor($col['key'], $col['label']);
                    $ws->getColumnDimension(Coordinate::stringFromColumnIndex($idx))->setWidth($widths[$idx]);
                }
                $totalWidth = array_sum($widths);

                // --- Kop & judul (merge selebar tabel) ---
                $instansi = config('recap.instansi');
                $titles   = [
                    1 => $instansi[0] ?? '',
                    2 => $instansi[1] ?? '',
                    3 => mb_strtoupper($this->batch->judul),
                ];
                foreach ($titles as $r => $text) {
                    $ws->setCellValue("A{$r}", $text);
                    $ws->mergeCells("A{$r}:{$last}{$r}");
                    $ws->getStyle("A{$r}")->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER)
                        ->setWrapText(true);
                    $ws->getStyle("A{$r}")->getFont()->setBold(true);
                }
                $ws->getStyle('A1:A2')->getFont()->setSize(13);
                $ws->getStyle('A3')->getFont()->setSize(12);

                $titleLines = max(1, (int) ceil(mb_strlen($titles[3]) / max(10, $totalWidth * 0.8)));
                $ws->getRowDimension(3)->setRowHeight(18 * $titleLines + 4);

                // --- Header tabel ---
                $ws->getStyle("A{$hr}:{$last}{$hr}")->applyFromArray([
                    'font'      => ['bold' => true],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                        'wrapText'   => true,
                    ],
                    'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D9D9D9']],
                ]);

                // --- Border + wrap seluruh tabel ---
                $ws->getStyle("A{$hr}:{$last}{$end}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                if ($end > $hr) {
                    $firstBody = $hr + 1;
                    $ws->getStyle("A{$firstBody}:{$last}{$end}")->getAlignment()
                        ->setVertical(Alignment::VERTICAL_TOP)
                        ->setWrapText(true);
                    $ws->getStyle("A{$firstBody}:A{$end}")->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // --- Blok tanda tangan: 3 kolom terakhir tabel (menyesuaikan jumlah kolom) ---
                $sigStart = max(2, $total - 2);
                $sigFirst = Coordinate::stringFromColumnIndex($sigStart);
                $sigWidth = 0;
                for ($c = $sigStart; $c <= $total; $c++) {
                    $sigWidth += $widths[$c] ?? 10;
                }

                // Data penandatangan milik batch (fallback ke config sudah ditangani signatory())
                $k   = $this->batch->signatory();
                $tgl = ($this->batch->tanggal_ttd ?? now())->locale('id')->translatedFormat('d F Y');
                $r   = $end + 3;

                $tempatTgl = trim(($k['tempat'] !== '' ? $k['tempat'] . ', ' : '') . $tgl);
                $jabatan   = trim($k['jabatan']);

                $lines = [
                    $tempatTgl,
                    $jabatan !== '' ? rtrim($jabatan, ',') . ',' : '',
                    '', '', '', '',                                      // ruang tanda tangan
                    trim($k['nama']),
                    trim($k['pangkat']),
                    trim($k['nip']) !== '' ? 'NIP. ' . trim($k['nip']) : '',
                ];

                foreach ($lines as $i => $text) {
                    $row = $r + $i;
                    $ws->mergeCells("{$sigFirst}{$row}:{$last}{$row}");
                    $ws->setCellValueExplicit("{$sigFirst}{$row}", (string) $text, DataType::TYPE_STRING);
                    $ws->getStyle("{$sigFirst}{$row}")->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_TOP)
                        ->setWrapText(true);
                }

                // Tinggi baris jabatan menyesuaikan panjang teks (mis. "a.n. Kepala Badan ...")
                $jabatanLines = max(1, (int) ceil(mb_strlen($lines[1]) / max(10, $sigWidth * 0.9)));
                $ws->getRowDimension($r + 1)->setRowHeight(16 * $jabatanLines + 2);
                $ws->getStyle("{$sigFirst}" . ($r + 6))->getFont()->setBold(true)->setUnderline(true);

                // --- Pengaturan cetak: A4 landscape, muat 1 halaman lebar ---
                $ws->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setPaperSize(PageSetup::PAPERSIZE_A4)
                    ->setFitToPage(true)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0)
                    ->setHorizontalCentered(true);
                $ws->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($hr, $hr);
                $ws->getPageMargins()->setTop(0.6)->setBottom(0.6)->setLeft(0.5)->setRight(0.5);
            },
        ];
    }

    /** Lebar kolom dari panjang label & isi terpanjang (dipotong 45 karakter). */
    private function widthFor(string $key, string $label): float
    {
        $max = mb_strlen($label);

        foreach ($this->batch->rows as $row) {
            $max = max($max, min(mb_strlen((string) $row->valueFor($key)), 45));
        }

        return (float) max(10, min(40, $max * 1.05 + 2));
    }
}