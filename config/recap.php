<?php

return [

    // Data penandatangan (bisa diubah lewat .env)
    'kepala' => [
        'jabatan' => 'Kepala Badan Kepegawaian Daerah Provinsi Jambi',
        'nama'    => env('KEPALA_NAMA', 'Nama Kepala Badan'),
        'pangkat' => env('KEPALA_PANGKAT', ''),
        'nip'     => env('KEPALA_NIP', ''),
        'tempat'  => env('KEPALA_TEMPAT', 'Jambi'),
    ],

    'instansi' => [
        'PEMERINTAH PROVINSI JAMBI',
        'BADAN KEPEGAWAIAN DAERAH',
    ],

    // Teks kurang dari ini dianggap tidak punya layer teks (kemungkinan scan)
    'min_text_length' => 50,

    // {stop} = penanda akhir nilai (label berikutnya atau akhir baris)
    'stop' => '(?=\s*(?:Nama|NIP|Tempat|Pangkat|Golongan|Jabatan|Unit|Satuan|Nomor|Tanggal|TMT|Masa|Keterangan)\b|\R|$)',

    // Pola utama per field. WAJIB tepat 1 capture group. SESUAIKAN dengan teks PDF asli.
    'patterns' => [
        'nama' => [
            '/Nama(?:\s+Lengkap)?\s*[:\-]\s*(.+?){stop}/iu',
        ],
        'nip' => [
            '/NIP\s*[:\-]?\s*((?:\d[\s.]?){17}\d)/u',
            '/\b(\d{8}\s?\d{6}\s?\d\s?\d{3})\b/u',
        ],
        'pangkat_golongan' => [
            '/Pangkat(?:\s*\/\s*Golongan(?:\s*Ruang)?)?\s*[:\-]\s*(.+?){stop}/iu',
            '/\b((?:Juru|Pengatur|Penata|Pembina)[^\n]{0,40}?\(?[IV]{1,3}\/[a-e]\)?)/u',
        ],
        'jabatan' => [
            '/Jabatan\s*[:\-]\s*(.+?){stop}/iu',
        ],
        'unit_kerja' => [
            '/(?:Unit\s+Kerja|Satuan\s+Organisasi|Instansi)\s*[:\-]\s*(.+?){stop}/iu',
        ],
        'nomor_sk' => [
            '/Nomor(?:\s+SK)?\s*[:\-]\s*(.+?){stop}/iu',
        ],
        'tmt' => [
            '/TMT\s*[:\-]?\s*(\d{1,2}\s+\p{L}+\s+\d{4}|\d{1,2}[\-\/]\d{1,2}[\-\/]\d{4})/iu',
        ],
    ],

    // Field wajib: jika kosong, baris diberi peringatan "cek manual"
    'required' => ['nama', 'nip'],

    // ---- Dynamic Table Builder ----

    // Kolom dasar dan labelnya (selalu tersedia untuk dipilih)
    'base_columns' => [
        'nama'             => 'Nama',
        'nip'              => 'NIP',
        'pangkat_golongan' => 'Pangkat/Golongan',
        'jabatan'          => 'Jabatan',
        'unit_kerja'       => 'Unit Kerja',
        'nomor_sk'         => 'Nomor SK',
        'tmt'              => 'TMT',
        'keterangan'       => 'Keterangan',
    ],

    // Kolom aktif bila tidak ada template / batch lama
    'default_columns' => [
        'nama', 'nip', 'pangkat_golongan', 'jabatan',
        'unit_kerja', 'nomor_sk', 'tmt', 'keterangan',
    ],

    // Label hasil scan dinamis yang disamakan dengan kolom dasar (kunci => kunci tujuan)
    'aliases' => [
        'nama_lengkap'           => 'nama',
        'nama_pegawai'           => 'nama',
        'pangkat'                => 'pangkat_golongan',
        'pangkat_gol'            => 'pangkat_golongan',
        'pangkat_golongan_ruang' => 'pangkat_golongan',
        'satuan_organisasi'      => 'unit_kerja',
        'instansi'               => 'unit_kerja',
        'nomor'                  => 'nomor_sk',
    ],

    'max_columns'      => 30,
    'max_value_length' => 255,
];