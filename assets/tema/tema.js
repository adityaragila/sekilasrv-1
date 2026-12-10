// mengatur dark mode dan light mode
(function () {
    var KUNCI = 'sekilasrv-tema';
    var root = document.documentElement;

    // menentukan tema awal: pilihan tersimpan, kalau tidak ada ikut pengaturan perangkat
    var tersimpan = null;
    try { tersimpan = localStorage.getItem(KUNCI); } catch (e) {}
    var awal = tersimpan || (window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
    root.setAttribute('data-theme', awal);

    function gantiTema() {
        var baru = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        root.classList.add('tema-transisi');
        root.setAttribute('data-theme', baru);
        try { localStorage.setItem(KUNCI, baru); } catch (e) {}
        setTimeout(function () { root.classList.remove('tema-transisi'); }, 300);
    }

    // membuat tombol ganti tema setelah halaman siap
    document.addEventListener('DOMContentLoaded', function () {
        var tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.className = 'tema-toggle';
        tombol.setAttribute('aria-label', 'Ganti tema terang atau gelap');
        tombol.title = 'Ganti tema';
        tombol.innerHTML =
            '<svg class="ikon-bulan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>' +
            '<svg class="ikon-matahari" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';
        tombol.addEventListener('click', gantiTema);
        document.body.appendChild(tombol);
    });
})();
