/* =========================================================
   common.js — utilitas bersama: pemanggil API, sesi,
   kerangka layout (sidebar + topbar), format, dan notifikasi.
   ========================================================= */
const Session = { csrf: '', nama: '' };

const MENUS = [
    { key: 'dashboard',  href: 'dashboard.html',  label: 'Dashboard',           icon: 'bi-speedometer2' },
    { key: 'kasir',      href: 'kasir.html',      label: 'Kasir / Transaksi',   icon: 'bi-cart-plus' },
    { key: 'produk',     href: 'produk.html',     label: 'Data Produk',         icon: 'bi-box-seam' },
    { key: 'kategori',   href: 'kategori.html',   label: 'Kategori Produk',     icon: 'bi-tags' },
    { key: 'pelanggan',  href: 'pelanggan.html',  label: 'Data Pelanggan',      icon: 'bi-people' },
    { key: 'supplier',   href: 'supplier.html',   label: 'Data Supplier',       icon: 'bi-truck' },
    { key: 'stok',       href: 'stok.html',       label: 'Stok Barang',         icon: 'bi-archive' },
    { key: 'riwayat',    href: 'riwayat.html',    label: 'Riwayat Transaksi',   icon: 'bi-clock-history' },
    { key: 'laporan',    href: 'laporan.html',    label: 'Laporan Penjualan',   icon: 'bi-file-earmark-bar-graph' },
    { key: 'pengaturan', href: 'pengaturan.html', label: 'Pengaturan Akun',     icon: 'bi-gear' },
];

/** Panggil API JSON. Melempar Error berisi pesan yang bisa ditampilkan ke pengguna. */
async function api(path, { method = 'GET', body } = {}) {
    const opts = { method, headers: {} };
    if (method !== 'GET') {
        opts.headers['Content-Type'] = 'application/json';
        opts.headers['X-CSRF-Token'] = Session.csrf;
        opts.body = JSON.stringify(body ?? {});
    }
    let res, data;
    try {
        res = await fetch('api/' + path, opts);
        data = await res.json();
    } catch (err) {
        throw new Error('Tidak bisa terhubung ke server. Pastikan Apache dan MySQL di XAMPP aktif.');
    }
    if (!data.ok) {
        if (res.status === 401 && !path.startsWith('auth.php?action=login')) {
            location.href = 'index.html';
        }
        throw new Error(data.message || 'Terjadi kesalahan.');
    }
    return data;
}

/** Pastikan admin sudah login; jika belum, arahkan ke halaman login. */
async function requireAuth() {
    const me = await api('auth.php?action=me');
    if (!me.logged_in) {
        location.replace('index.html');
        throw new Error('Belum login.');
    }
    Session.csrf = me.csrf;
    Session.nama = me.nama;
    return me;
}

async function logout() {
    try { await api('auth.php?action=logout', { method: 'POST' }); } catch (e) { /* abaikan */ }
    location.href = 'index.html';
}

/** Escape HTML agar aman ditampilkan */
function esc(s) {
    return String(s ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function rupiah(n) {
    return 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
}

function angka(n) {
    return Math.round(Number(n) || 0).toLocaleString('id-ID');
}

/** Format tanggal dari "YYYY-MM-DD HH:MM:SS" menjadi "dd/mm/yyyy hh:mm" */
function tanggalWaktu(s) {
    const d = new Date(String(s).replace(' ', 'T'));
    const p = n => String(n).padStart(2, '0');
    return `${p(d.getDate())}/${p(d.getMonth() + 1)}/${d.getFullYear()} ${p(d.getHours())}:${p(d.getMinutes())}`;
}

/** Notifikasi singkat di pojok kanan atas */
function toast(msg, type = 'success') {
    let box = document.getElementById('toastBox');
    if (!box) {
        box = document.createElement('div');
        box.id = 'toastBox';
        box.className = 'toast-box';
        document.body.appendChild(box);
    }
    const t = document.createElement('div');
    t.className = `alert alert-${type === 'error' ? 'danger' : 'success'} shadow-sm py-2 mb-2`;
    t.textContent = msg;
    box.appendChild(t);
    setTimeout(() => t.remove(), 3800);
}

/** Bangun kerangka layout di #app dan kembalikan elemen #content */
function renderLayout(activeKey, title) {
    document.getElementById('app').innerHTML = `
    <div class="app-wrapper">
        <aside class="sidebar" id="sidebar">
            <div class="brand">
                <i class="bi bi-shop"></i>
                <div><div class="brand-title">POS KASIR</div><small>Sistem Penjualan Toko</small></div>
            </div>
            <nav class="nav flex-column">
                ${MENUS.map(m => `
                    <a class="nav-link ${m.key === activeKey ? 'active' : ''}" href="${m.href}">
                        <i class="bi ${m.icon}"></i> <span>${m.label}</span>
                    </a>`).join('')}
                <a class="nav-link text-danger mt-2" href="#" id="btnLogout">
                    <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
                </a>
            </nav>
        </aside>
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
        <div class="main-area">
            <header class="topbar">
                <button class="btn btn-light d-lg-none" id="sidebarToggle" type="button" aria-label="Buka menu">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="page-title">${esc(title)}</h1>
                <div class="ms-auto user-chip">
                    <i class="bi bi-person-circle"></i><span>${esc(Session.nama || 'Admin')}</span>
                </div>
            </header>
            <main class="content" id="content"></main>
        </div>
    </div>`;

    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    document.getElementById('sidebarToggle').addEventListener('click', () => {
        sidebar.classList.toggle('open');
        backdrop.classList.toggle('show');
    });
    backdrop.addEventListener('click', () => {
        sidebar.classList.remove('open');
        backdrop.classList.remove('show');
    });
    document.getElementById('btnLogout').addEventListener('click', e => {
        e.preventDefault();
        logout();
    });
    return document.getElementById('content');
}

/** Tampilkan tombol show/hide password. Dipanggil sekali per halaman. */
function bindTogglePassword(btn, input) {
    btn.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
}
