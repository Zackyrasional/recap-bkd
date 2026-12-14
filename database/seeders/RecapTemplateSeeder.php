<?php

namespace Database\Seeders;

use App\Models\RecapTemplate;
use Illuminate\Database\Seeder;

class RecapTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'nama_template' => 'SK Kenaikan Pangkat',
                'judul_default' => 'DAFTAR REKAPITULASI USULAN KENAIKAN PANGKAT',
                'columns' => [
                    ['key' => 'nama',             'label' => 'Nama'],
                    ['key' => 'nip',              'label' => 'NIP'],
                    ['key' => 'pangkat_golongan', 'label' => 'Pangkat/Golongan'],
                    ['key' => 'jabatan',          'label' => 'Jabatan'],
                    ['key' => 'unit_kerja',       'label' => 'Unit Kerja'],
                    ['key' => 'nomor_sk',         'label' => 'Nomor SK'],
                    ['key' => 'tmt',              'label' => 'TMT'],
                    ['key' => 'keterangan',       'label' => 'Keterangan'],
                ],
            ],
            [
                'nama_template' => 'SK Pensiun',
                'judul_default' => 'DAFTAR REKAPITULASI USULAN PENSIUN PEGAWAI NEGERI SIPIL',
                'columns' => [
                    ['key' => 'nama',             'label' => 'Nama'],
                    ['key' => 'nip',              'label' => 'NIP'],
                    ['key' => 'tanggal_lahir',    'label' => 'Tanggal Lahir'],
                    ['key' => 'pangkat_golongan', 'label' => 'Pangkat/Golongan'],
                    ['key' => 'jabatan',          'label' => 'Jabatan'],
                    ['key' => 'unit_kerja',       'label' => 'Unit Kerja'],
                    ['key' => 'masa_kerja',       'label' => 'Masa Kerja'],
                    ['key' => 'jenis_pensiun',    'label' => 'Jenis Pensiun'],
                    ['key' => 'nomor_sk',         'label' => 'Nomor SK'],
                    ['key' => 'tmt',              'label' => 'TMT Pensiun'],
                    ['key' => 'keterangan',       'label' => 'Keterangan'],
                ],
            ],
            [
                'nama_template' => 'Kenaikan Gaji Berkala',
                'judul_default' => 'DAFTAR REKAPITULASI KENAIKAN GAJI BERKALA',
                'columns' => [
                    ['key' => 'nama',             'label' => 'Nama'],
                    ['key' => 'nip',              'label' => 'NIP'],
                    ['key' => 'pangkat_golongan', 'label' => 'Pangkat/Golongan'],
                    ['key' => 'jabatan',          'label' => 'Jabatan'],
                    ['key' => 'unit_kerja',       'label' => 'Unit Kerja'],
                    ['key' => 'gaji_pokok_lama',  'label' => 'Gaji Pokok Lama'],
                    ['key' => 'gaji_pokok_baru',  'label' => 'Gaji Pokok Baru'],
                    ['key' => 'masa_kerja',       'label' => 'Masa Kerja'],
                    ['key' => 'nomor_sk',         'label' => 'Nomor SK'],
                    ['key' => 'tmt',              'label' => 'TMT'],
                    ['key' => 'keterangan',       'label' => 'Keterangan'],
                ],
            ],
        ];

        foreach ($templates as $t) {
            RecapTemplate::updateOrCreate(
                ['nama_template' => $t['nama_template']],
                ['judul_default' => $t['judul_default'], 'columns' => $t['columns']]
            );
        }
    }
}