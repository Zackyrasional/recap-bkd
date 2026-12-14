<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Rekapitulasi') - BKD Provinsi Jambi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800">
    <header class="bg-blue-900 text-white shadow">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
            <div>
                <div class="text-xs tracking-widest uppercase text-blue-200">Pemerintah Provinsi Jambi</div>
                <div class="font-semibold">Badan Kepegawaian Daerah &mdash; Sistem Rekapitulasi Dokumen</div>
            </div>
            <nav class="text-sm space-x-4">
                <a href="{{ route('recaps.index') }}" class="hover:underline">Beranda</a>
                <a href="{{ route('recaps.debug') }}" class="hover:underline">Debug Teks PDF</a>
            </nav>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-6">
        @if (session('success'))
            <div class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-3 text-red-800">
                <ul class="list-disc pl-5 text-sm">
                    @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>