<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecapRow extends Model
{
    /** Kolom lama di tabel yang masih disinkronkan dengan `data`. */
    public const LEGACY_FIELDS = [
        'nama', 'nip', 'pangkat_golongan', 'jabatan',
        'unit_kerja', 'nomor_sk', 'tmt', 'keterangan',
    ];

    protected $fillable = [
        'recap_batch_id', 'urutan', 'nama', 'nip', 'pangkat_golongan', 'jabatan',
        'unit_kerja', 'nomor_sk', 'tmt', 'keterangan', 'data',
        'source_file', 'status', 'warning',
    ];

    protected $casts = [
        'data'   => 'array',
        'urutan' => 'integer',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(RecapBatch::class, 'recap_batch_id');
    }

    /** Nilai sel untuk sebuah kunci kolom (data JSON dulu, lalu kolom lama). */
    public function valueFor(string $key): ?string
    {
        $data = $this->data ?? [];

        if (array_key_exists($key, $data) && $data[$key] !== null) {
            return (string) $data[$key];
        }

        if (in_array($key, self::LEGACY_FIELDS, true) || $key === 'source_file') {
            $v = $this->getAttribute($key);

            return $v === null ? null : (string) $v;
        }

        return null;
    }
}