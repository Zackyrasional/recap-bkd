@extends('layouts.app')
@section('title', 'Upload Batch')

@section('content')
<div class="grid md:grid-cols-5 gap-6">
    <section class="md:col-span-2 bg-white rounded-lg shadow p-5">
        <h2 class="font-semibold text-lg mb-4">Buat Rekapitulasi Baru</h2>

        <form id="form-upload" action="{{ route('recaps.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium mb-1">Pilih Template Format Tabel (Opsional)</label>
                <select name="template_id" id="template_id"
                        class="w-full border rounded px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <option value="" data-judul="" data-columns="">Otomatis (Scan Semua Kolom dari PDF)</option>
                    @foreach ($templates as $t)
                        <option value="{{ $t->id }}"
                                data-judul="{{ $t->judul_default }}"
                                data-columns="{{ collect($t->columns)->pluck('label')->implode(' | ') }}"
                                {{ (string) old('template_id') === (string) $t->id ? 'selected' : '' }}>
                            {{ $t->nama_template }}
                        </option>
                    @endforeach
                </select>
                <p id="tpl-info" class="text-xs text-slate-500 mt-1"></p>
                <a href="{{ route('recaps.templates.index') }}" class="text-xs text-blue-700 hover:underline">Kelola template</a>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Judul Rekapitulasi</label>
                <textarea name="judul" id="judul" rows="3" required
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-600"
                    placeholder="Daftar Rekapitulasi Usulan Kenaikan Pangkat Periode April 2026">{{ old('judul') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">File PDF</label>
                @include('recap._dropzone', [
                    'uid'      => 'main',
                    'formId'   => 'form-upload',
                    'submitId' => 'btn-upload',
                ])
                <p class="text-xs text-slate-500 mt-2">
                    Maksimal 100 file, masing-masing 20 MB. PDF multi-halaman yang berisi beberapa pegawai
                    akan dipecah otomatis menjadi beberapa baris.
                </p>
            </div>

            <button type="submit" id="btn-upload"
                class="w-full bg-blue-800 hover:bg-blue-900 text-white font-medium rounded px-4 py-2 opacity-50 cursor-not-allowed"
                disabled>
                Upload &amp; Proses
            </button>
        </form>
    </section>

    <section class="md:col-span-3 bg-white rounded-lg shadow p-5">
        <h2 class="font-semibold text-lg mb-4">Riwayat Rekapitulasi</h2>

        <table class="w-full text-sm">
            <thead>
                <tr class="text-left border-b text-slate-600">
                    <th class="py-2">Judul</th>
                    <th class="py-2">Jumlah</th>
                    <th class="py-2">Dibuat</th>
                    <th class="py-2"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($batches as $b)
                    <tr class="border-b align-top">
                        <td class="py-2 pr-2">{{ $b->judul }}</td>
                        <td class="py-2">{{ $b->rows_count }}</td>
                        <td class="py-2 whitespace-nowrap">{{ $b->created_at->format('d/m/Y H:i') }}</td>
                        <td class="py-2 text-right whitespace-nowrap">
                            <a href="{{ route('recaps.show', $b) }}" class="text-blue-700 hover:underline">Buka</a>
                            <form action="{{ route('recaps.destroy', $b) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Hapus rekapitulasi ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 hover:underline ml-2">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada rekapitulasi.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4">{{ $batches->links() }}</div>
    </section>
</div>

<script>
(function () {
    var sel   = document.getElementById('template_id');
    var judul = document.getElementById('judul');
    var info  = document.getElementById('tpl-info');
    var lastAuto = '';

    function apply() {
        var opt = sel.options[sel.selectedIndex];
        var def = opt.getAttribute('data-judul') || '';
        var cols = opt.getAttribute('data-columns') || '';

        if (opt.value === '') {
            info.textContent = 'Semua kolom yang terbaca dari PDF akan ditampilkan; susunannya bisa diatur di halaman preview.';
            return;
        }

        // Isi judul otomatis hanya jika kosong / belum diubah pengguna
        if (def && (judul.value.trim() === '' || judul.value === lastAuto)) {
            judul.value = def;
            lastAuto = def;
        }
        info.textContent = 'Kolom: ' + cols;
    }

    sel.addEventListener('change', apply);
    apply();
})();
</script>
@endsection