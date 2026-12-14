@extends('layouts.app')
@section('title', 'Kelola Template')

@section('content')
<div class="bg-white rounded-lg shadow p-5 max-w-4xl">
    <div class="flex items-center justify-between mb-4">
        <h2 class="font-semibold text-lg">Template Format Tabel</h2>
        <a href="{{ route('recaps.index') }}" class="text-sm text-blue-700 hover:underline">&larr; Kembali</a>
    </div>

    <p class="text-sm text-slate-600 mb-4">
        Template baru dibuat dari halaman preview rekapitulasi (tombol "Simpan Susunan Tabel sebagai Template Baru").
        Menghapus template tidak mengubah rekapitulasi yang sudah dibuat dengan template tersebut.
    </p>

    <table class="w-full text-sm">
        <thead>
            <tr class="text-left border-b text-slate-600">
                <th class="py-2">Nama Template</th>
                <th class="py-2">Judul Default</th>
                <th class="py-2">Kolom</th>
                <th class="py-2"></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($templates as $t)
                <tr class="border-b align-top">
                    <td class="py-2 pr-2 font-medium">{{ $t->nama_template }}</td>
                    <td class="py-2 pr-2">{{ $t->judul_default }}</td>
                    <td class="py-2 pr-2 text-xs text-slate-600">
                        ({{ count($t->columns) }}) {{ collect($t->columns)->pluck('label')->implode(', ') }}
                    </td>
                    <td class="py-2 text-right whitespace-nowrap">
                        <form action="{{ route('recaps.templates.destroy', $t) }}" method="POST" class="inline"
                              onsubmit="return confirm('Hapus template &quot;{{ addslashes($t->nama_template) }}&quot;?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 hover:underline">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada template.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection