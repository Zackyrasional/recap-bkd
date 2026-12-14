{{--
  Komponen Drag & Drop multi-file (Vanilla JS).
  Parameter: $uid, $formId, $submitId
--}}
<div class="space-y-3">
    <div id="dz-{{ $uid }}" tabindex="0" role="button"
         class="cursor-pointer rounded-lg border-2 border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center transition hover:border-blue-600 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-600">
        <svg class="mx-auto h-10 w-10 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 16V4m0 0l-4 4m4-4l4 4M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
        </svg>
        <p class="mt-2 text-sm font-medium text-slate-700">Seret &amp; lepas file PDF di sini</p>
        <p class="text-xs text-slate-500">atau klik untuk memilih file. Boleh klik berkali-kali dari folder berbeda; file yang sudah dipilih tidak akan terhapus.</p>
    </div>

    {{-- Input pemilih (tanpa name) dan input asli yang ikut terkirim --}}
    <input type="file" id="picker-{{ $uid }}" accept="application/pdf,.pdf" multiple class="hidden">
    <input type="file" id="files-{{ $uid }}" name="files[]" multiple class="hidden">

    <p id="msg-{{ $uid }}" class="hidden rounded border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-800"></p>

    <div id="bar-{{ $uid }}" class="hidden">
        <div class="flex items-center justify-between text-sm">
            <span><strong id="count-{{ $uid }}">0</strong> file terpilih
                (<span id="total-{{ $uid }}">0 B</span>)</span>
            <button type="button" id="clear-{{ $uid }}" class="text-xs text-red-600 hover:underline">Kosongkan semua</button>
        </div>
    </div>

    <ul id="list-{{ $uid }}" class="hidden max-h-64 divide-y overflow-y-auto rounded border bg-white text-sm"></ul>
</div>

<script>
// Dibungkus DOMContentLoaded: tombol submit berada SETELAH partial ini di DOM,
// sehingga baru bisa ditemukan setelah seluruh halaman selesai diparse.
document.addEventListener('DOMContentLoaded', function () {
    var MAX_FILES = 100;
    var MAX_SIZE  = 20 * 1024 * 1024; // 20 MB

    var zone      = document.getElementById('dz-{{ $uid }}');
    var picker    = document.getElementById('picker-{{ $uid }}');
    var real      = document.getElementById('files-{{ $uid }}');
    var list      = document.getElementById('list-{{ $uid }}');
    var bar       = document.getElementById('bar-{{ $uid }}');
    var countEl   = document.getElementById('count-{{ $uid }}');
    var totalEl   = document.getElementById('total-{{ $uid }}');
    var msg       = document.getElementById('msg-{{ $uid }}');
    var clearBtn  = document.getElementById('clear-{{ $uid }}');
    var form      = document.getElementById('{{ $formId }}');
    var submitBtn = document.getElementById('{{ $submitId }}');

    // Pengaman: jika salah satu elemen tidak ada, hentikan tanpa error di Console
    if (!zone || !picker || !real || !form || !submitBtn) {
        console.warn('Dropzone {{ $uid }}: elemen form/tombol submit tidak ditemukan.');
        return;
    }

    var dt = new DataTransfer();

    function fmt(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function keyOf(f) { return f.name + '|' + f.size + '|' + f.lastModified; }

    function showMessages(lines) {
        if (!lines.length) {
            msg.classList.add('hidden');
            msg.textContent = '';
            return;
        }
        msg.textContent = lines.join(' ');
        msg.classList.remove('hidden');
    }

    function addFiles(fileList) {
        var existing = {};
        Array.prototype.forEach.call(dt.files, function (f) { existing[keyOf(f)] = true; });

        var notPdf = 0, tooBig = 0, dup = 0, over = 0;

        Array.prototype.forEach.call(fileList, function (f) {
            var isPdf = f.type === 'application/pdf' || /\.pdf$/i.test(f.name);
            if (!isPdf)               { notPdf++; return; }
            if (f.size > MAX_SIZE)    { tooBig++; return; }
            if (existing[keyOf(f)])   { dup++;    return; }
            if (dt.items.length >= MAX_FILES) { over++; return; }

            dt.items.add(f);
            existing[keyOf(f)] = true;
        });

        var notes = [];
        if (notPdf) notes.push(notPdf + ' file dilewati karena bukan PDF.');
        if (tooBig) notes.push(tooBig + ' file dilewati karena melebihi 20 MB.');
        if (dup)    notes.push(dup + ' file dilewati karena sudah ada di antrean.');
        if (over)   notes.push(over + ' file dilewati karena melebihi batas ' + MAX_FILES + ' file.');
        showMessages(notes);

        sync();
    }

    function removeAt(index) {
        var next = new DataTransfer();
        for (var i = 0; i < dt.files.length; i++) {
            if (i !== index) next.items.add(dt.files[i]);
        }
        dt = next;
        showMessages([]);
        sync();
    }

    function clearAll() {
        dt = new DataTransfer();
        showMessages([]);
        sync();
    }

    function sync() {
        real.files = dt.files;
        render();
    }

    function render() {
        list.innerHTML = '';
        var total = 0;

        for (var i = 0; i < dt.files.length; i++) {
            (function (idx) {
                var f = dt.files[idx];
                total += f.size;

                var li = document.createElement('li');
                li.className = 'flex items-center gap-2 px-3 py-2';

                var no = document.createElement('span');
                no.className = 'w-6 shrink-0 text-xs text-slate-400';
                no.textContent = (idx + 1) + '.';

                var name = document.createElement('span');
                name.className = 'min-w-0 flex-1 truncate';
                name.title = f.name;
                name.textContent = f.name;

                var size = document.createElement('span');
                size.className = 'shrink-0 text-xs text-slate-500';
                size.textContent = fmt(f.size);

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'shrink-0 rounded px-2 text-lg leading-none text-red-600 hover:bg-red-50';
                btn.title = 'Hapus dari antrean';
                btn.setAttribute('aria-label', 'Hapus ' + f.name);
                btn.textContent = '\u00d7';
                btn.addEventListener('click', function () { removeAt(idx); });

                li.appendChild(no);
                li.appendChild(name);
                li.appendChild(size);
                li.appendChild(btn);
                list.appendChild(li);
            })(i);
        }

        var n = dt.files.length;
        countEl.textContent = n;
        totalEl.textContent = fmt(total);
        bar.classList.toggle('hidden', n === 0);
        list.classList.toggle('hidden', n === 0);

        submitBtn.disabled = (n === 0);
        submitBtn.classList.toggle('opacity-50', n === 0);
        submitBtn.classList.toggle('cursor-not-allowed', n === 0);
    }

    // Klik / keyboard pada kotak -> buka dialog pemilih file
    zone.addEventListener('click', function () { picker.click(); });
    zone.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); picker.click(); }
    });

    // Pilihan dari dialog: TAMBAHKAN ke antrean, lalu kosongkan picker
    picker.addEventListener('change', function () {
        addFiles(picker.files);
        picker.value = '';
    });

    // Drag & drop
    var active = ['border-blue-600', 'bg-blue-50'];
    ['dragenter', 'dragover'].forEach(function (ev) {
        zone.addEventListener(ev, function (e) {
            e.preventDefault();
            active.forEach(function (c) { zone.classList.add(c); });
        });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        zone.addEventListener(ev, function (e) {
            e.preventDefault();
            active.forEach(function (c) { zone.classList.remove(c); });
        });
    });
    zone.addEventListener('drop', function (e) {
        if (e.dataTransfer && e.dataTransfer.files.length) addFiles(e.dataTransfer.files);
    });

    // Cegah browser membuka PDF jika file terlepas di luar kotak
    ['dragover', 'drop'].forEach(function (ev) {
        window.addEventListener(ev, function (e) { e.preventDefault(); });
    });

    clearBtn.addEventListener('click', clearAll);

    // Cegah submit kosong; tampilkan status "Memproses..." jika submit jadi dilakukan
    form.addEventListener('submit', function (e) {
        if (dt.files.length === 0) { e.preventDefault(); return; }
        setTimeout(function () {
            if (!e.defaultPrevented) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Memproses ' + dt.files.length + ' file...';
            }
        }, 0);
    });

    render();
});
</script>