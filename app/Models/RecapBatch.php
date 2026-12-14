<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RecapBatch extends Model
{
    protected $fillable = [
        'judul', 'tanggal_ttd', 'columns', 'detected_columns',
        'ttd_tempat', 'ttd_jabatan', 'ttd_nama', 'ttd_pangkat', 'ttd_nip',
    ];

    protected $casts = [
        'tanggal_ttd'      => 'date',
        'columns'          => 'array',
        'detected_columns' => 'array',
    ];

    /** Baris data, selalu terurut: urutan tersimpan dulu, lalu id sebagai cadangan. */
    public function rows(): HasMany
    {
        return $this->hasMany(RecapRow::class)->orderBy('urutan')->orderBy('id');
    }

    /**
     * Data penandatangan milik batch ini.
     * Nilai null otomatis memakai default dari config('recap.kepala').
     */
    public function signatory(): array
    {
        $d = config('recap.kepala', []);

        return [
            'tempat'  => $this->ttd_tempat  ?? $d['tempat']  ?? '',
            'jabatan' => $this->ttd_jabatan ?? $d['jabatan'] ?? '',
            'nama'    => $this->ttd_nama    ?? $d['nama']    ?? '',
            'pangkat' => $this->ttd_pangkat ?? $d['pangkat'] ?? '',
            'nip'     => $this->ttd_nip     ?? $d['nip']     ?? '',
        ];
    }

    /** Kolom aktif (urut). Batch lama tanpa konfigurasi memakai kolom bawaan. */
    public function activeColumns(): array
    {
        if (! empty($this->columns)) {
            return $this->columns;
        }

        $out = [];
        foreach (config('recap.default_columns') as $key) {
            $out[] = [
                'key'   => $key,
                'label' => config("recap.base_columns.{$key}", Str::headline($key)),
            ];
        }

        return $out;
    }

    /** Semua kolom yang bisa dipilih: kolom dasar + hasil scan + kolom aktif. */
    public function poolColumns(): array
    {
        $map = [];

        foreach (config('recap.base_columns') as $key => $label) {
            $map[$key] = ['key' => $key, 'label' => $label];
        }
        foreach ($this->detected_columns ?? [] as $c) {
            if (isset($c['key'])) {
                $map[$c['key']] = ['key' => $c['key'], 'label' => $c['label'] ?? Str::headline($c['key'])];
            }
        }
        foreach ($this->activeColumns() as $c) {
            $map[$c['key']] = $c; // label aktif (bisa sudah diubah) menang
        }

        return array_values($map);
    }

    /** Gabungkan beberapa daftar kolom, kunci pertama yang muncul menang. */
    public static function mergeColumns(array ...$sets): array
    {
        $map = [];
        foreach ($sets as $set) {
            foreach ($set as $c) {
                if (! isset($c['key'])) {
                    continue;
                }
                $map[$c['key']] ??= [
                    'key'   => $c['key'],
                    'label' => $c['label'] ?? Str::headline($c['key']),
                ];
            }
        }

        return array_values($map);
    }

    /**
     * Bersihkan susunan kolom dari input pengguna (array atau string JSON).
     * Kunci hanya a-z, 0-9, _ ; label tanpa HTML; tanpa duplikat; dibatasi max_columns.
     */
    public static function cleanColumns(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (! is_array($raw)) {
            return [];
        }

        $out  = [];
        $seen = [];

        foreach ($raw as $c) {
            if (! is_array($c)) {
                continue;
            }

            $label = trim(strip_tags((string) ($c['label'] ?? '')));
            $key   = strtolower((string) ($c['key'] ?? ''));
            $key   = trim(preg_replace('/[^a-z0-9_]+/', '_', $key), '_');

            if ($key === '' && $label !== '') {
                $key = trim(Str::slug($label, '_'), '_');
            }
            $key = substr($key, 0, 40);

            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            if ($label === '') {
                $label = Str::headline($key);
            }

            $seen[$key] = true;
            $out[] = ['key' => $key, 'label' => mb_substr($label, 0, 60)];

            if (count($out) >= config('recap.max_columns', 30)) {
                break;
            }
        }

        return $out;
    }
}