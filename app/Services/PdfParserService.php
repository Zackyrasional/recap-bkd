<?php

namespace App\Services;

use Illuminate\Support\Str;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfParserService
{
    private const FIELDS = [
        'nama', 'nip', 'pangkat_golongan', 'jabatan',
        'unit_kerja', 'nomor_sk', 'tmt', 'keterangan',
    ];

    private Parser $parser;

    /**
     * Daftar kolom unik (key => label) yang terdeteksi berisi nilai,
     * dikumpulkan dari SEMUA file yang diproses oleh instance ini.
     */
    private array $registry = [];

    public function __construct()
    {
        $this->parser = new Parser();
    }

    /** Daftar kolom unik terdeteksi: [['key'=>..., 'label'=>...], ...] */
    public function detectedColumns(): array
    {
        $out = [];
        foreach ($this->registry as $key => $label) {
            $out[] = ['key' => $key, 'label' => $label];
        }

        return $out;
    }

    /** Ekstrak teks mentah seluruh dokumen. Melempar exception jika gagal. */
    public function extractText(string $path): string
    {
        $pdf = $this->parser->parseFile($path);

        return $this->normalize($pdf->getText());
    }

    /**
     * Mode klasik 1 file = 1 baris (dipakai halaman Debug Teks PDF).
     * Hasil diratakan agar mudah ditampilkan; data dinamis berupa string JSON.
     */
    public function parse(string $path, string $originalName): array
    {
        try {
            $text = $this->extractText($path);
        } catch (Throwable $e) {
            return $this->flat($this->errorRow($originalName, 'PDF gagal dibaca (rusak/terenkripsi): ' . $e->getMessage()));
        }

        return $this->flat($this->buildRow($text, $originalName));
    }

    /**
     * Mode otomatis: kembalikan ARRAY baris.
     * - 1 halaman, atau multi-halaman dengan <= 1 NIP unik -> 1 baris.
     * - Multi-halaman dengan >= 2 NIP unik -> dipecah per pegawai; halaman
     *   tanpa NIP dianggap lanjutan halaman sebelumnya.
     * Tidak pernah melempar exception.
     */
    public function parseMany(string $path, string $originalName): array
    {
        try {
            $pdf   = $this->parser->parseFile($path);
            $pages = array_values($pdf->getPages());
        } catch (Throwable $e) {
            return [$this->errorRow($originalName, 'PDF gagal dibaca (rusak/terenkripsi): ' . $e->getMessage())];
        }

        $pageTexts = [];
        foreach ($pages as $i => $page) {
            try {
                $pageTexts[$i + 1] = $this->normalize($page->getText());
            } catch (Throwable $e) {
                $pageTexts[$i + 1] = '';
            }
        }

        if (count($pageTexts) === 0) {
            try {
                return [$this->buildRow($this->normalize($pdf->getText()), $originalName)];
            } catch (Throwable $e) {
                return [$this->errorRow($originalName, 'PDF gagal dibaca: ' . $e->getMessage())];
            }
        }

        $nips = [];
        foreach ($pageTexts as $n => $text) {
            $nips[$n] = $this->detectNip($text);
        }

        $distinct = array_unique(array_filter($nips));

        // 1 file = 1 pegawai
        if (count($pageTexts) === 1 || count($distinct) < 2) {
            return [$this->buildRow(implode("\n", $pageTexts), $originalName)];
        }

        // Multi-pegawai: kelompokkan halaman berurutan per NIP
        $groups = [];
        $cur    = null;

        foreach ($pageTexts as $n => $text) {
            $nip     = $nips[$n];
            $isBlank = mb_strlen($text) < config('recap.min_text_length');

            $startNew = $cur === null
                || ($nip !== null && $cur['nip'] !== null && $nip !== $cur['nip']);

            if ($startNew) {
                if ($cur !== null) {
                    $groups[] = $cur;
                }
                $cur = ['nip' => null, 'pages' => [], 'texts' => [], 'blank' => []];
            }

            if ($nip !== null && $cur['nip'] === null) {
                $cur['nip'] = $nip;
            }

            $cur['pages'][] = $n;
            $cur['texts'][] = $text;
            if ($isBlank) {
                $cur['blank'][] = $n;
            }
        }
        if ($cur !== null) {
            $groups[] = $cur;
        }

        $rows = [];
        foreach ($groups as $g) {
            $extra = [];
            if ($g['blank'] && count($g['blank']) < count($g['pages'])) {
                $extra[] = 'Halaman ' . implode(', ', $g['blank']) . ' tanpa layer teks (kemungkinan scan), cek manual';
            }

            $rows[] = $this->buildRow(
                implode("\n", $g['texts']),
                $originalName . ' (' . $this->pageLabel($g['pages']) . ')',
                $extra
            );
        }

        return $rows;
    }

    /**
     * Pindai semua baris berformat "Label : Nilai".
     * Hasil: [key => ['label' => ..., 'value' => ...]]; kemunculan pertama menang.
     */
    public function scanLabels(string $text): array
    {
        $aliases = config('recap.aliases', []);
        $maxLen  = config('recap.max_value_length', 255);
        $out     = [];

        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line === '' || mb_strlen($line) > 400) {
                continue;
            }

            if (! preg_match('/^(\p{L}[\p{L}\p{N} \/\.\(\)\-,&]{1,59}?)\s*:\s*(\S.*)$/u', $line, $m)) {
                continue;
            }

            $label = trim($m[1], " .,-");
            $value = trim(preg_replace('/\s+/u', ' ', $m[2]));

            if ($label === '' || $value === '') {
                continue;
            }
            if (! preg_match('/[\p{L})]$/u', $label)) {          // label tidak boleh berakhir angka ("Pukul 10:30")
                continue;
            }
            if (count(preg_split('/\s+/u', $label)) > 8 || stripos($label, 'http') !== false) {
                continue;
            }
            if (preg_match('/^[\p{P}\s]+$/u', $value)) {
                continue;
            }

            $key = trim(substr(Str::slug($label, '_'), 0, 40), '_');
            if ($key === '') {
                continue;
            }
            $key = $aliases[$key] ?? $key;

            if (! isset($out[$key])) {
                $out[$key] = ['label' => $label, 'value' => mb_substr($value, 0, $maxLen)];
            }
        }

        return $out;
    }

    // ------------------------------------------------------------------

    private function buildRow(string $text, string $source, array $extraNotes = []): array
    {
        $row                = array_fill_keys(self::FIELDS, null);
        $row['source_file'] = $source;
        $row['status']      = 'ok';
        $row['warning']     = null;
        $row['data']        = [];

        if (mb_strlen($text) < config('recap.min_text_length')) {
            $row['status']  = 'error';
            $row['warning'] = 'PDF tidak memiliki layer teks (kemungkinan hasil scan gambar). Isi data secara manual.';

            return $row;
        }

        // 1) Pola utama dari config/recap.php
        $data = [];
        foreach (config('recap.patterns') as $field => $patterns) {
            $value = $this->matchFirst($text, $patterns);
            if ($field === 'nip' && $value) {
                $value = preg_replace('/\D/', '', $value) ?: null;
            }
            if ($value !== null && $value !== '') {
                $data[$field] = $value;
            }
        }

        // 2) Pemindaian dinamis "Label : Nilai" (tidak menimpa hasil pola utama)
        $labels = [];
        foreach ($this->scanLabels($text) as $key => $item) {
            $labels[$key] = $item['label'];

            if (array_key_exists($key, $data)) {
                continue;
            }

            $value = $item['value'];
            if ($key === 'nip') {
                $value = preg_replace('/\D/', '', $value);
                if ($value === '') {
                    continue;
                }
            }
            $data[$key] = $value;
        }

        // Sinkronkan kolom lama
        foreach (self::FIELDS as $f) {
            $row[$f] = $data[$f] ?? null;
        }
        $row['data'] = $data;

        $this->register($data, $labels);

        // Peringatan
        $notes   = [];
        $missing = [];
        foreach (config('recap.required') as $field) {
            if (empty($data[$field])) {
                $missing[] = $field;
            }
        }
        if ($missing) {
            $notes[] = 'Tidak terbaca: ' . implode(', ', $missing);
        }
        if (! empty($data['nip']) && strlen($data['nip']) !== 18) {
            $notes[] = 'NIP bukan 18 digit, periksa kembali';
        }
        $notes = array_merge($notes, $extraNotes);

        if ($notes) {
            $row['status']  = 'warning';
            $row['warning'] = implode('. ', $notes) . '.';
        }

        return $row;
    }

    private function errorRow(string $source, string $message): array
    {
        $row                = array_fill_keys(self::FIELDS, null);
        $row['source_file'] = $source;
        $row['status']      = 'error';
        $row['warning']     = $message;
        $row['data']        = [];

        return $row;
    }

    /** Ratakan baris untuk halaman Debug (tanpa array bersarang). */
    private function flat(array $row): array
    {
        $data = $row['data'] ?? [];
        unset($row['data']);
        $row['data_dinamis'] = json_encode($data, JSON_UNESCAPED_UNICODE);

        return $row;
    }

    private function register(array $data, array $labels): void
    {
        foreach ($data as $key => $value) {
            if ($value === null || $value === '' || isset($this->registry[$key])) {
                continue;
            }

            $this->registry[$key] = config("recap.base_columns.{$key}")
                ?? $labels[$key]
                ?? Str::headline($key);
        }
    }

    private function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t\x{00A0}]+/u', ' ', $text);
        $text = preg_replace('/\n{2,}/', "\n", $text);

        return trim($text);
    }

    private function detectNip(string $text): ?string
    {
        $value = $this->matchFirst($text, config('recap.patterns.nip', []));
        if (! $value) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);

        return $digits !== '' ? $digits : null;
    }

    private function pageLabel(array $pages): string
    {
        $first = $pages[0];
        $last  = $pages[count($pages) - 1];

        return $first === $last ? "hal. {$first}" : "hal. {$first}-{$last}";
    }

    private function matchFirst(string $text, array $patterns): ?string
    {
        $stop = config('recap.stop');

        foreach ($patterns as $pattern) {
            $regex = str_replace('{stop}', $stop, $pattern);
            if (@preg_match($regex, $text, $m) === 1 && isset($m[1])) {
                $value = trim(preg_replace('/\s+/u', ' ', $m[1]), " \t:-.");
                if ($value !== '') {
                    return mb_substr($value, 0, config('recap.max_value_length', 255));
                }
            }
        }

        return null;
    }
}