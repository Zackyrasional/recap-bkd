@extends('layouts.app')
@section('title', 'Preview & Koreksi')

@section('content')
@php
    $problems   = session('problems', []);
    $active     = $batch->activeColumns();
    $pool       = $batch->poolColumns();
    $activeKeys = array_column($active, 'key');
    $activeMap  = array_flip($activeKeys);
    $rest       = array_values(array_filter($pool, fn ($c) => ! isset($activeMap[$c['key']])));
    $ordered    = array_merge($active, $rest);   // aktif (berurutan) dulu, sisanya tersembunyi
    $taClass    = 'w-full min-w-[110px] bg-transparent px-2 py-1 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600';
    $sig        = $batch->signatory();
    $inClass    = 'w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600';
    $rowCount   = $batch->rows->count();

    $recapState = [
        'columns' => $active,
        'pool'    => $pool,
        'kepala'  => config('recap.kepala'),
    ];
@endphp

@if (count($problems))
    <div class="mb-4 rounded border border-amber-300 bg-amber-50 px-4 py-3">
        <div class="font-semibold text-amber-900 mb-1">
            {{ count($problems) }} data perlu dicek manual:
        </div>
        <ul class="list-disc pl-5 text-sm text-amber-900">
            @foreach ($problems as [$file, $msg])
                <li><span class="font-medium">{{ $file }}</span> &mdash; {{ $msg }}</li>
            @endforeach
        </ul>
        <p class="text-xs text-amber-800 mt-2">
            File lain tetap diproses. Baris bermasalah ditandai warna di tabel; lengkapi atau hapus sebelum export.
        </p>
    </div>
@endif

{{-- Form kecil di luar tabel (menghindari nested form) --}}
<form id="form-add" action="{{ route('recaps.rows.store', $batch) }}" method="POST">@csrf</form>
@foreach ($batch->rows as $r)
    <form id="del-{{ $r->id }}" action="{{ route('recaps.rows.destroy', [$batch, $r]) }}" method="POST"
          onsubmit="return confirm('Hapus baris ini?')">@csrf @method('DELETE')</form>
@endforeach

{{-- Upload PDF tambahan --}}
<details class="mb-4 bg-white rounded-lg shadow" @if ($errors->has('files') || $errors->has('files.*')) open @endif>
    <summary class="cursor-pointer select-none px-5 py-3 font-medium text-blue-800 hover:bg-slate-50 rounded-lg">
        + Upload PDF Tambahan
    </summary>
    <div class="px-5 pb-5 pt-2">
        <p class="text-xs text-slate-500 mb-3">
            Baris data dari PDF baru akan ditambahkan di bagian bawah tabel ini.
            Perubahan di tabel yang belum disimpan akan hilang saat halaman dimuat ulang.
        </p>

        <form id="form-extra" action="{{ route('recaps.files.store', $batch) }}" method="POST"
              enctype="multipart/form-data" class="space-y-3">
            @csrf
            @include('recap._dropzone', [
                'uid'      => 'extra',
                'formId'   => 'form-extra',
                'submitId' => 'btn-extra',
            ])
            <button type="submit" id="btn-extra" disabled
                class="px-4 py-2 rounded bg-blue-800 hover:bg-blue-900 text-white text-sm opacity-50 cursor-not-allowed">
                Upload &amp; Tambahkan ke Tabel
            </button>
        </form>
    </div>
</details>

{{-- Manajemen kolom --}}
<details class="mb-4 bg-white rounded-lg shadow" open>
    <summary class="cursor-pointer select-none px-5 py-3 font-medium text-blue-800 hover:bg-slate-50 rounded-lg">
        Susunan Kolom Tabel
    </summary>
    <div class="px-5 pb-5 pt-2 space-y-4">
        <p class="text-xs text-slate-500">
            Ubah label, geser urutan dengan &larr; / &rarr;, atau hapus kolom dengan &times;.
            Perubahan kolom tersimpan saat Anda menekan "Simpan Perubahan" atau "Simpan &amp; Download Excel".
            Kolom yang dihapus hanya disembunyikan dan bisa ditambahkan lagi dari daftar di bawah.
        </p>

        <div>
            <div class="text-sm font-medium mb-2">Kolom aktif (urutan = urutan di tabel &amp; Excel)</div>
            <div id="col-list" class="flex flex-wrap gap-2"></div>
        </div>

        <div>
            <div class="text-sm font-medium mb-2">Kolom tersedia (dari hasil scan PDF)</div>
            <div id="col-pool" class="flex flex-wrap gap-2"></div>
            <p id="col-pool-empty" class="hidden text-xs text-slate-400">Semua kolom yang tersedia sudah aktif.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <input type="text" id="new-col-label" maxlength="60" placeholder="Nama kolom custom baru"
                   class="border rounded px-3 py-1.5 text-sm w-60 focus:outline-none focus:ring-2 focus:ring-blue-600">
            <button type="button" id="btn-add-col" class="px-3 py-1.5 rounded border bg-white hover:bg-slate-50 text-sm">
                + Tambah Kolom
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-4 border-t pt-3">
            <button type="button" id="btn-open-tpl" class="px-4 py-2 rounded bg-slate-800 hover:bg-slate-900 text-white text-sm">
                Simpan Susunan Tabel sebagai Template Baru
            </button>
            <a href="{{ route('recaps.templates.index') }}" class="text-sm text-blue-700 hover:underline">Kelola / hapus template</a>
        </div>
    </div>
</details>

<form id="form-main" action="{{ route('recaps.update', $batch) }}" method="POST">
    @csrf @method('PUT')
    <input type="hidden" name="columns_json" id="columns_json" value="{{ json_encode($active) }}">

    {{-- Kartu informasi: judul + pejabat penandatangan --}}
    <div class="bg-white rounded-lg shadow p-5 mb-4 space-y-5">
        <div>
            <label class="block text-sm font-medium mb-1">Judul Rekapitulasi</label>
            <textarea name="judul" rows="2" class="{{ $inClass }}">{{ old('judul', $batch->judul) }}</textarea>
        </div>

        <div class="border-t pt-4">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h3 class="font-semibold text-slate-800">Pejabat Penandatangan</h3>
                <button type="button" id="btn-reset-ttd" class="text-xs text-blue-700 hover:underline">
                    Kembalikan ke nilai default (.env)
                </button>
            </div>

            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Tempat</label>
                    <input type="text" name="ttd_tempat" maxlength="100" data-ttd="tempat"
                           value="{{ old('ttd_tempat', $sig['tempat']) }}" placeholder="Jambi"
                           class="{{ $inClass }}">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Tanggal Tanda Tangan</label>
                    <input type="date" name="tanggal_ttd"
                           value="{{ old('tanggal_ttd', optional($batch->tanggal_ttd)->format('Y-m-d')) }}"
                           class="{{ $inClass }}">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-1">Jabatan Penandatangan</label>
                    <input type="text" name="ttd_jabatan" maxlength="255" data-ttd="jabatan"
                           value="{{ old('ttd_jabatan', $sig['jabatan']) }}"
                           placeholder="Kepala Badan Kepegawaian Daerah Provinsi Jambi"
                           class="{{ $inClass }}">
                    <p class="text-xs text-slate-500 mt-1">
                        Bisa diubah sesuai keadaan, misalnya "Plt. Kepala Badan ..." atau "a.n. Kepala Badan ...".
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Nama Pejabat (lengkap dengan gelar)</label>
                    <input type="text" name="ttd_nama" maxlength="255" data-ttd="nama"
                           value="{{ old('ttd_nama', $sig['nama']) }}" class="{{ $inClass }}">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Pangkat / Golongan</label>
                    <input type="text" name="ttd_pangkat" maxlength="100" data-ttd="pangkat"
                           value="{{ old('ttd_pangkat', $sig['pangkat']) }}"
                           placeholder="Pembina Utama Madya (IV/d)" class="{{ $inClass }}">
                </div>

                <div class="md:col-span-2 md:w-1/2">
                    <label class="block text-sm font-medium mb-1">NIP Pejabat</label>
                    <input type="text" name="ttd_nip" maxlength="30" data-ttd="nip"
                           value="{{ old('ttd_nip', $sig['nip']) }}" inputmode="numeric"
                           class="{{ $inClass }}">
                </div>
            </div>

            <p class="text-xs text-slate-500 mt-3">
                Data ini berlaku untuk rekapitulasi ini saja. Kolom yang dikosongkan akan memakai nilai default dari
                <code>.env</code> saat disimpan.
            </p>
        </div>
    </div>

    {{-- Toolbar pengurutan baris --}}
    <input type="hidden" name="row_order_json" id="row_order_json" value="">
    <div class="mb-3 flex flex-wrap items-center gap-2 rounded-lg bg-white px-4 py-3 shadow">
        <label for="sort-select" class="text-sm font-medium text-slate-700">Urutkan baris:</label>
        <select id="sort-select"
                class="rounded border bg-white px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
            <option value="default">Urutan Asli (Sesuai Upload)</option>
            <option value="nama_asc">Nama Pegawai (A &rarr; Z)</option>
            <option value="nama_desc">Nama Pegawai (Z &rarr; A)</option>
            <option value="pangkat_desc">Pangkat / Golongan (Tertinggi &rarr; Terendah)</option>
            <option value="pangkat_asc">Pangkat / Golongan (Terendah &rarr; Tertinggi)</option>
            <option value="nip_asc">NIP (Terkecil &rarr; Terbesar / Senior ke Muda)</option>
            <option value="nip_desc">NIP (Terbesar &rarr; Terkecil)</option>
            <option value="unit_asc">Unit Kerja / OPD (A &rarr; Z)</option>
        </select>
        <button type="button" id="btn-apply-sort"
                class="rounded bg-slate-800 px-4 py-1.5 text-sm text-white hover:bg-slate-900">
            Urutkan
        </button>
        <span class="text-xs text-slate-500">
            Gunakan tombol &uarr; / &darr; di kolom Aksi untuk menggeser manual. Urutan tersimpan saat Anda menekan
            "Simpan Perubahan" atau "Simpan &amp; Download Excel".
        </span>
    </div>

    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table id="recap-table" class="w-full text-xs border-collapse">
            <thead class="bg-slate-200 text-slate-700">
                <tr>
                    <th class="border px-2 py-2 w-10">No</th>
                    @foreach ($ordered as $c)
                        <th data-col="{{ $c['key'] }}"
                            class="border px-2 py-2 {{ isset($activeMap[$c['key']]) ? '' : 'hidden' }}"><span class="th-label">{{ $c['label'] }}</span></th>
                    @endforeach
                    <th class="col-anchor border px-2 py-2 w-40">Status / Sumber</th>
                    <th class="border px-2 py-2 w-28">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($batch->rows as $i => $r)
                @php
                    $bg = match ($r->status) {
                        'error'   => 'bg-red-50',
                        'warning' => 'bg-amber-50',
                        default   => '',
                    };
                    $badge = match ($r->status) {
                        'error'   => ['Cek manual', 'text-red-700'],
                        'warning' => ['Periksa', 'text-amber-700'],
                        'manual'  => ['Dikoreksi', 'text-blue-700'],
                        default   => ['OK', 'text-green-700'],
                    };
                @endphp
                <tr data-row-id="{{ $r->id }}" class="{{ $bg }} align-top">
                    <td class="border px-2 py-1 text-center">{{ $i + 1 }}</td>
                    @foreach ($ordered as $c)
                        @php $on = isset($activeMap[$c['key']]); @endphp
                        <td data-col="{{ $c['key'] }}" class="border p-0 {{ $on ? '' : 'hidden' }}">
                            <textarea name="rows[{{ $r->id }}][{{ $c['key'] }}]" rows="2" {{ $on ? '' : 'disabled' }}
                                class="{{ $taClass }}">{{ $r->valueFor($c['key']) }}</textarea>
                        </td>
                    @endforeach
                    <td class="col-anchor border px-2 py-1">
                        <div class="font-medium {{ $badge[1] }}">{{ $badge[0] }}</div>
                        @if ($r->warning)
                            <div class="text-[11px] text-red-700">{{ $r->warning }}</div>
                        @endif
                        <div class="text-[10px] text-slate-400 break-all">{{ $r->source_file }}</div>
                    </td>
                    <td class="border px-2 py-1">
                        <div class="flex items-center justify-center gap-1">
                            <button type="button" class="row-up rounded px-1.5 text-sm leading-none hover:bg-slate-200 disabled:opacity-30 disabled:hover:bg-transparent"
                                    title="Geser ke atas">&uarr;</button>
                            <button type="button" class="row-down rounded px-1.5 text-sm leading-none hover:bg-slate-200 disabled:opacity-30 disabled:hover:bg-transparent"
                                    title="Geser ke bawah">&darr;</button>
                            <button type="submit" form="del-{{ $r->id }}" class="text-red-600 hover:underline">Hapus</button>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if ($batch->rows->isEmpty())
                <tr><td colspan="60" class="text-center text-slate-500 py-6">Belum ada data.</td></tr>
            @endif
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex flex-wrap gap-3">
        <button type="submit" form="form-add" class="px-4 py-2 rounded border bg-white hover:bg-slate-50 text-sm">
            + Tambah Baris
        </button>
        <button type="submit" name="action" value="save" class="px-4 py-2 rounded bg-blue-800 hover:bg-blue-900 text-white text-sm">
            Simpan Perubahan
        </button>
        <button type="submit" name="action" value="export" class="px-4 py-2 rounded bg-green-700 hover:bg-green-800 text-white text-sm">
            Simpan &amp; Download Excel
        </button>
        <a href="{{ route('recaps.index') }}" class="px-4 py-2 text-sm text-slate-600 hover:underline">Kembali</a>
    </div>
    <p class="text-xs text-slate-500 mt-2">
        Tips: "Tambah Baris", "Hapus", dan "Upload PDF Tambahan" me-reload halaman; simpan dulu perubahan tabel, kolom,
        urutan baris, dan data penandatangan yang sudah dibuat.
    </p>
</form>

{{-- Modal simpan template --}}
<div id="tpl-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <div class="w-full max-w-md space-y-3 rounded-lg bg-white p-5 shadow-xl">
        <h3 class="text-lg font-semibold">Simpan sebagai Template Baru</h3>

        <div>
            <label class="mb-1 block text-sm font-medium">Nama Template</label>
            <input type="text" id="tpl-name" maxlength="100" placeholder="Contoh: SK Mutasi"
                   class="w-full rounded border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Judul Default (opsional)</label>
            <input type="text" id="tpl-judul" maxlength="255"
                   class="w-full rounded border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
        </div>
        <p class="text-xs text-slate-500">Kolom yang disimpan: <span id="tpl-cols" class="font-medium"></span></p>

        <p id="tpl-msg" class="hidden rounded border px-3 py-2 text-sm"></p>

        <div class="flex justify-end gap-2">
            <button type="button" id="tpl-cancel" class="rounded border px-4 py-2 text-sm hover:bg-slate-50">Tutup</button>
            <button type="button" id="tpl-save" class="rounded bg-blue-800 px-4 py-2 text-sm text-white hover:bg-blue-900">Simpan Template</button>
        </div>
    </div>
</div>

<script>
window.RECAP = @json($recapState);
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var S = window.RECAP;
    var TA_CLASS = 'w-full min-w-[110px] bg-transparent px-2 py-1 focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600';

    var columns = S.columns.map(function (c) { return { key: c.key, label: c.label }; });
    var pool = {};
    S.pool.forEach(function (c) { pool[c.key] = c.label; });
    columns.forEach(function (c) { pool[c.key] = c.label; });

    var main      = document.getElementById('form-main');
    var extra     = document.getElementById('form-extra');
    var table     = document.getElementById('recap-table');
    var headRow   = table.tHead.rows[0];
    var tbody     = table.tBodies[0];
    var bodyRows  = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-row-id]'));
    var colInput  = document.getElementById('columns_json');
    var orderInput = document.getElementById('row_order_json');
    var listEl    = document.getElementById('col-list');
    var poolEl    = document.getElementById('col-pool');
    var poolEmpty = document.getElementById('col-pool-empty');
    var newLabel  = document.getElementById('new-col-label');
    var dirty = false;

    function markDirty() { dirty = true; }

    function slug(s) {
        return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 40);
    }

    function indexOfKey(key) {
        for (var i = 0; i < columns.length; i++) { if (columns[i].key === key) return i; }
        return -1;
    }

    function anchor(tr) { return tr.querySelector(':scope > .col-anchor'); }

    // ================= Kolom dinamis =================

    // Buat th + td (tersembunyi) untuk kunci yang belum punya kolom di tabel
    function ensureColumn(key, label) {
        if (headRow.querySelector(':scope > [data-col="' + key + '"]')) return;

        var th = document.createElement('th');
        th.className = 'border px-2 py-2 hidden';
        th.setAttribute('data-col', key);
        var sp = document.createElement('span');
        sp.className = 'th-label';
        sp.textContent = label;
        th.appendChild(sp);
        headRow.insertBefore(th, anchor(headRow));

        bodyRows.forEach(function (tr) {
            var td = document.createElement('td');
            td.className = 'border p-0 hidden';
            td.setAttribute('data-col', key);
            var ta = document.createElement('textarea');
            ta.rows = 2;
            ta.disabled = true;
            ta.name = 'rows[' + tr.getAttribute('data-row-id') + '][' + key + ']';
            ta.className = TA_CLASS;
            td.appendChild(ta);
            tr.insertBefore(td, anchor(tr));
        });
    }

    // Tampilkan kolom aktif sesuai urutan; kolom tidak aktif disembunyikan & dinonaktifkan
    // (input disabled tidak ikut terkirim, sehingga jumlah field form tetap kecil).
    function applyTable() {
        var active = {};
        columns.forEach(function (c) { active[c.key] = true; });

        [headRow].concat(bodyRows).forEach(function (tr) {
            Array.prototype.forEach.call(tr.querySelectorAll(':scope > [data-col]'), function (cell) {
                var on = !!active[cell.getAttribute('data-col')];
                cell.classList.toggle('hidden', !on);
                var ta = cell.querySelector('textarea');
                if (ta) ta.disabled = !on;
            });

            var a = anchor(tr);
            columns.forEach(function (c) {
                var cell = tr.querySelector(':scope > [data-col="' + c.key + '"]');
                if (cell) tr.insertBefore(cell, a);
            });
        });

        syncLabels();
    }

    function syncLabels() {
        columns.forEach(function (c) {
            var lab = headRow.querySelector(':scope > [data-col="' + c.key + '"] .th-label');
            if (lab) lab.textContent = c.label;
        });
        colInput.value = JSON.stringify(columns);
    }

    function iconBtn(text, title, disabled, onClick) {
        var b = document.createElement('button');
        b.type = 'button';
        b.textContent = text;
        b.title = title;
        b.disabled = disabled;
        b.className = 'rounded px-1.5 text-sm leading-none hover:bg-slate-200 disabled:opacity-30 disabled:hover:bg-transparent';
        b.addEventListener('click', onClick);
        return b;
    }

    function renderPanel() {
        listEl.innerHTML = '';

        columns.forEach(function (c, i) {
            var box = document.createElement('div');
            box.className = 'inline-flex items-center gap-1 rounded border bg-slate-50 px-1 py-1';

            box.appendChild(iconBtn('\u2190', 'Geser ke kiri', i === 0, function () { move(i, -1); }));

            var inp = document.createElement('input');
            inp.type = 'text';
            inp.value = c.label;
            inp.maxLength = 60;
            inp.title = 'Kunci data: ' + c.key;
            inp.className = 'w-32 rounded border px-1 py-0.5 text-xs';
            inp.addEventListener('input', function () {
                c.label = inp.value;
                markDirty();
                syncLabels();
            });
            box.appendChild(inp);

            box.appendChild(iconBtn('\u2192', 'Geser ke kanan', i === columns.length - 1, function () { move(i, 1); }));

            var del = iconBtn('\u00d7', 'Hapus kolom dari tabel', false, function () { removeAt(i); });
            del.className += ' text-red-600';
            box.appendChild(del);

            listEl.appendChild(box);
        });

        poolEl.innerHTML = '';
        var any = false;
        Object.keys(pool).forEach(function (key) {
            if (indexOfKey(key) !== -1) return;
            any = true;

            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'rounded-full border border-blue-300 bg-blue-50 px-3 py-1 text-xs text-blue-800 hover:bg-blue-100';
            b.textContent = '+ ' + pool[key];
            b.title = 'Kunci data: ' + key;
            b.addEventListener('click', function () {
                ensureColumn(key, pool[key]);
                columns.push({ key: key, label: pool[key] });
                changed();
            });
            poolEl.appendChild(b);
        });
        poolEmpty.classList.toggle('hidden', any);
    }

    function changed() {
        markDirty();
        applyTable();
        renderPanel();
    }

    function move(i, dir) {
        var j = i + dir;
        if (j < 0 || j >= columns.length) return;
        var tmp = columns[i];
        columns[i] = columns[j];
        columns[j] = tmp;
        changed();
    }

    function removeAt(i) {
        if (columns.length <= 1) {
            alert('Minimal harus ada 1 kolom.');
            return;
        }
        pool[columns[i].key] = columns[i].label;
        columns.splice(i, 1);
        changed();
    }

    function addCustom() {
        var label = newLabel.value.trim();
        if (!label) return;

        var key = slug(label) || 'kolom';
        if (indexOfKey(key) !== -1) {
            alert('Kolom "' + columns[indexOfKey(key)].label + '" sudah aktif.');
            return;
        }
        if (!pool[key]) pool[key] = label;

        ensureColumn(key, pool[key]);
        columns.push({ key: key, label: pool[key] });
        newLabel.value = '';
        changed();
    }

    document.getElementById('btn-add-col').addEventListener('click', addCustom);
    newLabel.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); addCustom(); }
    });

    // ================= Pengurutan & geser baris =================

    // Susunan baris saat halaman dibuka (= urutan yang terakhir tersimpan)
    var initialOrder = bodyRows.map(function (tr) { return tr.getAttribute('data-row-id'); });

    var collator = new Intl.Collator('id', { sensitivity: 'base', numeric: true });

    var PANGKAT_BASE = { 'I': 0, 'II': 4, 'III': 8, 'IV': 12 };
    var PANGKAT_RE = /\b(IV|III|II|I)\s*\/\s*([a-e])\b/i;

    // Baca nilai sel langsung dari textarea (tetap terbaca walau kolom disembunyikan)
    function cellValue(tr, key) {
        var ta = tr.querySelector('[data-col="' + key + '"] textarea');
        return ta ? ta.value.trim() : '';
    }

    // Skor pangkat ASN: IV/e = 17 ... I/a = 1; tidak cocok/kosong = 0
    function pangkatScore(tr) {
        // pangkat_baru dulu; kosong -> pangkat_lama; kosong -> pangkat_golongan (kolom bawaan)
        var text = cellValue(tr, 'pangkat_baru') || cellValue(tr, 'pangkat_lama') || cellValue(tr, 'pangkat_golongan');
        if (!text) return 0;

        var m = text.match(PANGKAT_RE);
        if (!m) return 0;

        var roman  = m[1].toUpperCase();
        var letter = m[2].toLowerCase().charCodeAt(0) - 96;   // a=1 ... e=5
        if (letter > 4 && roman !== 'IV') return 0;          // I/e, II/e, III/e tidak ada

        return PANGKAT_BASE[roman] + letter;
    }

    function nipValue(tr) { return cellValue(tr, 'nip').replace(/\s+/g, ''); }

    function cmpNama(a, b) {
        return collator.compare(cellValue(a, 'nama'), cellValue(b, 'nama'));
    }

    // Nilai kosong selalu di bawah, baik ascending maupun descending
    function cmpText(a, b, dir) {
        if (!a && !b) return 0;
        if (!a) return 1;
        if (!b) return -1;
        return dir * collator.compare(a, b);
    }

    function comparatorFor(mode) {
        switch (mode) {
            case 'nama_asc':  return function (a, b) { return cmpText(cellValue(a, 'nama'), cellValue(b, 'nama'), 1); };
            case 'nama_desc': return function (a, b) { return cmpText(cellValue(a, 'nama'), cellValue(b, 'nama'), -1); };

            case 'pangkat_desc':
            case 'pangkat_asc':
                var dir = (mode === 'pangkat_desc') ? -1 : 1;
                return function (a, b) {
                    var sa = pangkatScore(a), sb = pangkatScore(b);
                    if (sa === 0 && sb === 0) return cmpNama(a, b);
                    if (sa === 0) return 1;     // skor 0 selalu paling bawah
                    if (sb === 0) return -1;
                    if (sa !== sb) return dir * (sa - sb);
                    return cmpNama(a, b);
                };

            case 'nip_asc':
            case 'nip_desc':
                var d = (mode === 'nip_desc') ? -1 : 1;
                return function (a, b) {
                    var na = nipValue(a), nb = nipValue(b);
                    if (!na && !nb) return cmpNama(a, b);
                    if (!na) return 1;
                    if (!nb) return -1;
                    if (na !== nb) return d * (na < nb ? -1 : 1);
                    return cmpNama(a, b);
                };

            case 'unit_asc':
                return function (a, b) {
                    var ua = cellValue(a, 'unit_kerja'), ub = cellValue(b, 'unit_kerja');
                    var c = cmpText(ua, ub, 1);
                    return c !== 0 ? c : cmpNama(a, b);
                };
        }
        return null;
    }

    // Terapkan susunan baru: susun ulang DOM, nomor urut, tombol geser, dan row_order_json
    function applyRowOrder(newRows) {
        bodyRows = newRows;

        bodyRows.forEach(function (tr, i) {
            tbody.appendChild(tr);
            tr.querySelector('td:first-child').textContent = i + 1;

            var up = tr.querySelector('.row-up');
            var down = tr.querySelector('.row-down');
            if (up) up.disabled = (i === 0);
            if (down) down.disabled = (i === bodyRows.length - 1);
        });

        syncOrder();
    }

    function syncOrder() {
        orderInput.value = JSON.stringify(bodyRows.map(function (tr) { return tr.getAttribute('data-row-id'); }));
    }

    function applySort() {
        var mode = document.getElementById('sort-select').value;
        var rows = bodyRows.slice();

        if (mode === 'default') {
            var pos = {};
            initialOrder.forEach(function (id, i) { pos[id] = i; });
            rows.sort(function (a, b) {
                return pos[a.getAttribute('data-row-id')] - pos[b.getAttribute('data-row-id')];
            });
        } else {
            var cmp = comparatorFor(mode);
            if (!cmp) return;

            // Array.sort stabil: baris yang setara tetap pada urutan sebelumnya
            rows.sort(cmp);
        }

        applyRowOrder(rows);
        markDirty();
    }

    function moveRow(tr, dir) {
        var i = bodyRows.indexOf(tr);
        var j = i + dir;
        if (i < 0 || j < 0 || j >= bodyRows.length) return;

        var rows = bodyRows.slice();
        var tmp = rows[i];
        rows[i] = rows[j];
        rows[j] = tmp;

        applyRowOrder(rows);
        markDirty();

        // Pertahankan fokus pada tombol yang sama agar bisa menggeser berulang
        var btn = tr.querySelector(dir < 0 ? '.row-up' : '.row-down');
        if (btn && !btn.disabled) btn.focus();
    }

    document.getElementById('btn-apply-sort').addEventListener('click', applySort);

    tbody.addEventListener('click', function (e) {
        var btn = e.target.closest('.row-up, .row-down');
        if (!btn) return;

        var tr = btn.closest('tr[data-row-id]');
        if (tr) moveRow(tr, btn.classList.contains('row-up') ? -1 : 1);
    });

    // Inisialisasi status tombol & nilai row_order_json dari susunan awal
    applyRowOrder(bodyRows);

    // ================= Pejabat penandatangan: kembalikan ke default =================
    document.getElementById('btn-reset-ttd').addEventListener('click', function () {
        var k = S.kepala || {};
        Array.prototype.forEach.call(main.querySelectorAll('[data-ttd]'), function (inp) {
            inp.value = k[inp.getAttribute('data-ttd')] || '';
        });
        markDirty();
    });

    // ================= Status perubahan & konfirmasi upload susulan =================
    main.addEventListener('input', markDirty);
    main.addEventListener('submit', function () {
        colInput.value = JSON.stringify(columns);
        syncOrder();
        dirty = false;
    });
    extra.addEventListener('submit', function (e) {
        if (dirty && !confirm('Ada perubahan tabel/kolom/urutan/penandatangan yang belum disimpan dan akan hilang jika upload dilanjutkan. Lanjutkan?')) {
            e.preventDefault();
        }
    });

    // ================= Modal simpan template (fetch, tanpa reload) =================
    var modal    = document.getElementById('tpl-modal');
    var tplName  = document.getElementById('tpl-name');
    var tplJudul = document.getElementById('tpl-judul');
    var tplCols  = document.getElementById('tpl-cols');
    var tplMsg   = document.getElementById('tpl-msg');
    var tplSave  = document.getElementById('tpl-save');

    function showMsg(text, ok) {
        tplMsg.textContent = text;
        tplMsg.className = 'rounded border px-3 py-2 text-sm ' +
            (ok ? 'border-green-300 bg-green-50 text-green-800' : 'border-red-300 bg-red-50 text-red-800');
    }

    document.getElementById('btn-open-tpl').addEventListener('click', function () {
        tplJudul.value = main.querySelector('[name="judul"]').value;
        tplCols.textContent = columns.map(function (c) { return c.label || c.key; }).join(' | ');
        tplMsg.className = 'hidden';
        modal.classList.remove('hidden');
        tplName.focus();
    });

    document.getElementById('tpl-cancel').addEventListener('click', function () {
        modal.classList.add('hidden');
    });

    tplSave.addEventListener('click', function () {
        var name = tplName.value.trim();
        if (!name) { showMsg('Nama template wajib diisi.', false); return; }

        tplSave.disabled = true;

        fetch('{{ route('recaps.templates.store') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                nama_template: name,
                judul_default: tplJudul.value.trim(),
                columns_json: JSON.stringify(columns)
            })
        })
        .then(function (r) {
            return r.json().then(function (j) { return { ok: r.ok, j: j }; });
        })
        .then(function (res) {
            if (res.ok) {
                showMsg(res.j.message, true);
                tplName.value = '';
            } else {
                var errs = res.j.errors ? Object.keys(res.j.errors).map(function (k) { return res.j.errors[k][0]; }) : [];
                showMsg(errs.length ? errs.join(' ') : (res.j.message || 'Gagal menyimpan template.'), false);
            }
        })
        .catch(function () { showMsg('Gagal menghubungi server.', false); })
        .then(function () { tplSave.disabled = false; });
    });

    // Inisialisasi kolom
    applyTable();
    renderPanel();
});
</script>
@endsection