@extends('layouts.app')
@section('title', 'Debug Teks PDF')

@section('content')
<div class="bg-white rounded-lg shadow p-5 max-w-4xl">
    <h2 class="font-semibold text-lg mb-1">Debug Teks PDF</h2>
    <p class="text-sm text-slate-600 mb-4">
        Upload 1 PDF untuk melihat teks mentah hasil ekstraksi dan hasil parsing.
        Gunakan untuk menyesuaikan pola Regex di <code>config/recap.php</code>.
    </p>

    <form method="POST" enctype="multipart/form-data" class="flex gap-3 items-center mb-5">
        @csrf
        <input type="file" name="file" accept="application/pdf" required class="text-sm border rounded px-3 py-2 bg-slate-50">
        <button class="bg-blue-800 text-white rounded px-4 py-2 text-sm">Analisis</button>
    </form>

    @if ($error)
        <div class="rounded border border-red-300 bg-red-50 px-4 py-3 text-red-800 text-sm">{{ $error }}</div>
    @endif

    @if ($parsed)
        <h3 class="font-medium mb-2">Hasil Parsing</h3>
        <table class="text-sm mb-5 border">
            @foreach ($parsed as $k => $v)
                <tr><td class="border px-3 py-1 font-medium bg-slate-50">{{ $k }}</td><td class="border px-3 py-1">{{ $v }}</td></tr>
            @endforeach
        </table>
    @endif

    @if ($text !== null)
        <h3 class="font-medium mb-2">Teks Mentah</h3>
        <pre class="bg-slate-900 text-green-300 text-xs p-4 rounded overflow-auto max-h-[480px] whitespace-pre-wrap">{{ $text ?: '(kosong: kemungkinan PDF hasil scan)' }}</pre>
    @endif
</div>
@endsection