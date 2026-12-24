{{-- resources/views/partials/realtime.blade.php --}}
{{-- Taruh sebelum </body> di SEMUA layout. --}}
<script src="{{ rtrim(config('services.realtime.url'), '/') }}/socket.io/socket.io.js"></script>
<script>
(function () {
    const INTERVAL = 5000; // cadangan polling (ms)
    const status = window.realtime = { terhubung: false };
    const lapor = () => window.dispatchEvent(new CustomEvent('realtime-status', { detail: status }));

    const konten = () => document.getElementById('konten-utama');
    let terakhir = null; // HTML terakhir dari server (bukan dari DOM, karena DOM diubah Alpine)
    let sibuk = false;

    // Tandai form yang sedang diisi supaya isiannya tidak hilang saat refresh
    document.addEventListener('input', (e) => {
        const f = e.target.closest && e.target.closest('form');
        if (f) f.setAttribute('data-kotor', '');
    }, true);

    function amanDiganti() {
        const el = konten();
        if (!el || document.hidden) return false;
        if (el.querySelector('[data-realtime-manual]')) return false;  // halaman mengatur sendiri (dashboard)
        if (el.querySelector('[data-jangan-refresh]')) return false;   // mis. modal sedang terbuka
        const a = document.activeElement;
        if (a && el.contains(a) && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName)) return false;
        if (el.querySelector('form[data-kotor]')) return false;
        return true;
    }

    async function ambil() {
        const r = await fetch(location.href, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
        });
        if (!r.ok || r.redirected) return null; // sesi habis / error: jangan diganti
        const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
        const el = doc.getElementById('konten-utama');
        return el ? el.innerHTML : null;
    }

    async function segarkan() {
        if (sibuk || !amanDiganti()) return;
        sibuk = true;
        try {
            const html = await ambil();
            if (html === null) return;
            if (terakhir === null) { terakhir = html; return; }
            if (html === terakhir) return;       // tidak ada perubahan
            if (!amanDiganti()) return;          // coba lagi di putaran berikutnya
            const y = window.scrollY;
            konten().innerHTML = html;           // Alpine otomatis menginisialisasi isi baru
            terakhir = html;
            window.scrollTo(0, y);
        } catch (e) {
            console.error('Gagal menyegarkan halaman:', e);
        } finally {
            sibuk = false;
        }
    }

    // simpan kondisi awal halaman
    ambil().then((h) => { if (terakhir === null) terakhir = h; }).catch(() => {});

    window.addEventListener('stok-berubah', segarkan);
    setInterval(segarkan, INTERVAL);

    // socket.io (kalau server Node mati, polling di atas tetap jalan)
    if (typeof io !== 'undefined') {
        const socket = io('{{ rtrim(config('services.realtime.url'), '/') }}');
        let tunda = null;
        socket.on('connect', () => { status.terhubung = true; lapor(); });
        socket.on('disconnect', () => { status.terhubung = false; lapor(); });
        socket.on('connect_error', () => { status.terhubung = false; lapor(); });
        socket.on('stok-berubah', () => {
            clearTimeout(tunda);
            tunda = setTimeout(() => window.dispatchEvent(new CustomEvent('stok-berubah')), 300);
        });
    }
})();
</script>