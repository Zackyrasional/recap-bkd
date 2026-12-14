<?php

namespace App\Http\Controllers;

use App\Exports\RecapExport;
use App\Models\RecapBatch;
use App\Models\RecapRow;
use App\Models\RecapTemplate;
use App\Services\PdfParserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class RecapController extends Controller
{
    public function index()
    {
        $batches   = RecapBatch::withCount('rows')->latest()->paginate(10);
        $templates = RecapTemplate::orderBy('nama_template')->get();

        return view('recap.index', compact('batches', 'templates'));
    }

    /** Buat rekapitulasi baru + proses semua PDF yang diunggah. */
    public function store(Request $request, PdfParserService $parser)
    {
        $request->validate(
            [
                'judul'       => 'required|string|max:255',
                'template_id' => 'nullable|integer|exists:recap_templates,id',
            ] + $this->fileRules(),
            $this->fileMessages()
        );

        set_time_limit(300);

        $template = $request->filled('template_id')
            ? RecapTemplate::find($request->template_id)
            : null;

        // Nilai awal penandatangan diambil dari config('recap.kepala')
        $kepala = config('recap.kepala', []);

        $batch = RecapBatch::create([
            'judul'       => $request->judul,
            'tanggal_ttd' => now(),
            'ttd_tempat'  => $kepala['tempat']  ?? null,
            'ttd_jabatan' => $kepala['jabatan'] ?? null,
            'ttd_nama'    => $kepala['nama']    ?? null,
            'ttd_pangkat' => $kepala['pangkat'] ?? null,
            'ttd_nip'     => $kepala['nip']     ?? null,
        ]);

        // Batch baru: nomor urut baris mulai dari 1
        [$rowCount, $problems, $detected] = $this->processFiles($batch, $request->file('files'), $parser);

        // Template -> pakai kolom template. Otomatis -> semua kolom hasil scan.
        $columns = $template ? $template->columns : $this->autoColumns($detected);

        $batch->update([
            'columns'          => RecapBatch::cleanColumns($columns) ?: null,
            'detected_columns' => $detected,
        ]);

        return redirect()
            ->route('recaps.show', $batch)
            ->with('problems', $problems)
            ->with('success', $this->summary($rowCount, count($request->file('files'))));
    }

    /** Tambah PDF susulan ke rekapitulasi yang sedang dibuka (baris baru dilanjutkan di urutan paling bawah). */
    public function append(Request $request, RecapBatch $recap, PdfParserService $parser)
    {
        $request->validate($this->fileRules(), $this->fileMessages());

        set_time_limit(300);

        $before = array_column($recap->poolColumns(), 'key');

        [$rowCount, $problems, $detected] = $this->processFiles($recap, $request->file('files'), $parser);

        $recap->update([
            'detected_columns' => RecapBatch::mergeColumns($recap->detected_columns ?? [], $detected),
        ]);

        $message = $this->summary($rowCount, count($request->file('files')));

        $new = array_filter($detected, fn ($c) => ! in_array($c['key'], $before, true));
        if ($new) {
            $message .= ' Kolom baru terdeteksi: ' . implode(', ', array_column($new, 'label'))
                . ' (tersedia di bagian Susunan Kolom).';
        }

        return redirect()
            ->route('recaps.show', $recap)
            ->with('problems', $problems)
            ->with('success', $message);
    }

    public function show(RecapBatch $recap)
    {
        $recap->load('rows');

        return view('recap.show', ['batch' => $recap]);
    }

    /** Simpan edit tabel + kolom + penandatangan + urutan baris; jika action=export langsung unduh Excel. */
    public function update(Request $request, RecapBatch $recap)
    {
        $request->validate([
            'judul'          => 'required|string|max:255',
            'tanggal_ttd'    => 'nullable|date',
            'ttd_tempat'     => 'nullable|string|max:100',
            'ttd_jabatan'    => 'nullable|string|max:255',
            'ttd_nama'       => 'nullable|string|max:255',
            'ttd_pangkat'    => 'nullable|string|max:100',
            'ttd_nip'        => 'nullable|string|max:30',
            'columns_json'   => 'nullable|string',
            'row_order_json' => 'nullable|string|max:50000',
            'rows'           => 'nullable|array',
            'rows.*'         => 'nullable|array',
            'rows.*.*'       => 'nullable|string|max:2000',
        ], [
            'ttd_nip.max' => 'NIP pejabat penandatangan maksimal 30 karakter.',
        ]);

        $columns = $recap->activeColumns();

        if ($request->filled('columns_json')) {
            $clean = RecapBatch::cleanColumns($request->input('columns_json'));

            if (! $clean) {
                return back()
                    ->withErrors(['columns_json' => 'Susunan kolom tidak valid, minimal harus ada 1 kolom.'])
                    ->withInput();
            }
            $columns = $clean;
        }

        $recap->update([
            'judul'            => $request->judul,
            'tanggal_ttd'      => $request->tanggal_ttd,
            'ttd_tempat'       => $request->ttd_tempat,
            'ttd_jabatan'      => $request->ttd_jabatan,
            'ttd_nama'         => $request->ttd_nama,
            'ttd_pangkat'      => $request->ttd_pangkat,
            'ttd_nip'          => $request->ttd_nip,
            'columns'          => $columns,
            'detected_columns' => RecapBatch::mergeColumns($recap->detected_columns ?? [], $columns),
        ]);

        foreach ($request->input('rows', []) as $id => $values) {
            $row = RecapRow::where('recap_batch_id', $recap->id)->find($id);
            if (! $row || ! is_array($values)) {
                continue;
            }

            $data   = $row->data ?? [];
            $legacy = [];

            foreach ($values as $key => $val) {
                $key = (string) $key;
                if (! preg_match('/^[a-z0-9_]{1,40}$/', $key)) {
                    continue;
                }

                $val = is_string($val) ? trim($val) : null;
                if ($val === '') {
                    $val = null;
                }
                if ($key === 'nip' && $val !== null) {
                    $val = preg_replace('/\D/', '', $val) ?: null;
                }

                // Nilai lengkap hingga 2000 karakter disimpan utuh di JSON `data`
                $data[$key] = $val;

                // Kolom fisik lama di MySQL bertipe VARCHAR(255), dipotong aman agar tidak error "Data too long"
                if (in_array($key, RecapRow::LEGACY_FIELDS, true)) {
                    $legacy[$key] = $val !== null ? mb_substr($val, 0, 255) : null;
                }
            }

            // Setelah dikoreksi manual, tandai baris sudah diperiksa
            $row->update(['data' => $data, 'status' => 'manual', 'warning' => null] + $legacy);
        }

        // Simpan urutan baris (hanya ID milik batch ini yang diproses)
        if ($request->filled('row_order_json')) {
            $this->saveRowOrder($recap, $request->input('row_order_json'));
        }

        if ($request->input('action') === 'export') {
            return $this->export($recap->fresh());
        }

        return redirect()->route('recaps.show', $recap)->with('success', 'Perubahan berhasil disimpan.');
    }

    public function addRow(RecapBatch $recap)
    {
        $recap->rows()->create([
            'status'      => 'manual',
            'source_file' => 'Ditambah manual',
            'data'        => [],
            'urutan'      => $this->lastOrder($recap) + 1,
        ]);

        return redirect()->route('recaps.show', $recap);
    }

    public function destroyRow(RecapBatch $recap, RecapRow $row)
    {
        abort_unless($row->recap_batch_id === $recap->id, 404);
        $row->delete();

        return redirect()->route('recaps.show', $recap)->with('success', 'Baris dihapus.');
    }

    public function destroy(RecapBatch $recap)
    {
        $recap->delete();

        return redirect()->route('recaps.index')->with('success', 'Rekapitulasi dihapus.');
    }

    public function export(RecapBatch $recap)
    {
        // Relasi rows() sudah terurut (urutan, id), sehingga Excel sama dengan tabel preview
        $recap->load('rows');
        $filename = Str::slug($recap->judul ?: 'rekapitulasi') . '.xlsx';

        return Excel::download(new RecapExport($recap), $filename);
    }

    /** Halaman bantu: lihat teks mentah 1 PDF untuk menyusun Regex. */
    public function debug(Request $request, PdfParserService $parser)
    {
        $text = $error = null;
        $parsed = null;

        if ($request->isMethod('post')) {
            $request->validate(['file' => 'required|file|mimes:pdf|max:20480']);
            $file = $request->file('file');

            try {
                $text   = $parser->extractText($file->getRealPath());
                $parsed = $parser->parse($file->getRealPath(), $file->getClientOriginalName());
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }

        return view('recap.debug', compact('text', 'parsed', 'error'));
    }

    // ------------------------------------------------------------------
    // Helper privat
    // ------------------------------------------------------------------

    /** Nomor urut terbesar di batch (0 jika belum ada baris). */
    private function lastOrder(RecapBatch $batch): int
    {
        return (int) RecapRow::where('recap_batch_id', $batch->id)->max('urutan');
    }

    /**
     * Simpan urutan baris dari array ID (JSON) menjadi urutan 1..N.
     * ID yang bukan milik batch ini diabaikan.
     * Baris milik batch yang tidak ada di daftar (mis. baru ditambah dari tab lain)
     * ditempatkan di belakang dengan urutan lama.
     */
    private function saveRowOrder(RecapBatch $batch, mixed $raw): void
    {
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($decoded)) {
            return;
        }

        $current = $batch->rows()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $valid   = array_flip($current);

        $ordered = [];
        foreach ($decoded as $id) {
            $id = (int) $id;
            if ($id > 0 && isset($valid[$id]) && ! isset($ordered[$id])) {
                $ordered[$id] = true;
            }
        }
        foreach ($current as $id) {
            $ordered[$id] ??= true;
        }

        DB::transaction(function () use ($batch, $ordered) {
            $n = 0;
            foreach (array_keys($ordered) as $id) {
                RecapRow::where('recap_batch_id', $batch->id)
                    ->where('id', $id)
                    ->update(['urutan' => ++$n]);
            }
        });
    }

    /**
     * Proses semua file, simpan tiap baris hasil parsing ke batch.
     * Nomor urut baris melanjutkan nomor terakhir di batch tersebut.
     *
     * @return array{0:int,1:array,2:array} [jumlah baris, masalah [[file,pesan],...], kolom terdeteksi]
     */
    private function processFiles(RecapBatch $batch, array $files, PdfParserService $parser): array
    {
        $rowCount = 0;
        $problems = [];
        $order    = $this->lastOrder($batch);

        foreach ($files as $file) {
            $name = $file->getClientOriginalName();

            try {
                $rows = $parser->parseMany($file->getRealPath(), $name);
            } catch (Throwable $e) {
                $rows = [[
                    'source_file' => $name,
                    'status'      => 'error',
                    'warning'     => 'Kesalahan tak terduga: ' . $e->getMessage(),
                    'data'        => [],
                ]];
            }

            foreach ($rows as $data) {
                $batch->rows()->create($data + ['urutan' => ++$order]);
                $rowCount++;

                if (($data['status'] ?? 'ok') !== 'ok') {
                    $problems[] = [$data['source_file'] ?? $name, $data['warning'] ?? ''];
                }
            }
        }

        return [$rowCount, $problems, $parser->detectedColumns()];
    }

    /** Mode "Otomatis": kolom dasar terbaca dulu, lalu kolom dinamis, Keterangan paling akhir. */
    private function autoColumns(array $detected): array
    {
        if (! $detected) {
            return [];
        }

        $labels = array_column($detected, 'label', 'key');
        $keys   = array_keys($labels);
        $base   = config('recap.base_columns');

        $ordered = [];
        foreach (array_keys($base) as $k) {
            if ($k !== 'keterangan' && isset($labels[$k])) {
                $ordered[] = $k;
            }
        }
        foreach ($keys as $k) {
            if (! isset($base[$k])) {
                $ordered[] = $k;
            }
        }
        $ordered[] = 'keterangan';

        return array_map(fn ($k) => [
            'key'   => $k,
            'label' => $base[$k] ?? $labels[$k] ?? Str::headline($k),
        ], array_values(array_unique($ordered)));
    }

    private function summary(int $rowCount, int $fileCount): string
    {
        return "{$rowCount} baris data ditambahkan dari {$fileCount} file PDF.";
    }

    private function fileRules(): array
    {
        return [
            'files'   => 'required|array|min:1|max:100',
            'files.*' => 'file|mimes:pdf|max:20480',
        ];
    }

    private function fileMessages(): array
    {
        return [
            'files.required' => 'Pilih minimal satu file PDF.',
            'files.max'      => 'Maksimal 100 file per unggahan.',
            'files.*.mimes'  => 'Semua file harus berformat PDF.',
            'files.*.max'    => 'Ukuran tiap file maksimal 20 MB.',
        ];
    }
}