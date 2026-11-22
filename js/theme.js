/* ==========================================================================
   FlipPlay — Theme Toggle & Mobile Menu (Shared)
   ==========================================================================
   File ini digunakan oleh KEDUA halaman (index.html & vibe-grid.html).
   Berisi logika untuk:
   1. Mendeteksi preferensi tema (dark/light) dari localStorage atau sistem
   2. Toggle dark mode saat tombol tema diklik
   3. Toggle mobile menu (hamburger menu)
   ========================================================================== */

// =========================================================================
// 1. DETEKSI PREFERENSI TEMA SAAT HALAMAN DIMUAT
// -------------------------------------------------------------------------
// Mengecek localStorage terlebih dahulu. Jika belum ada preferensi tersimpan,
// gunakan preferensi sistem operasi (prefers-color-scheme).
// Ini memastikan tema yang dipilih user TETAP tersimpan antar halaman & sesi.
// =========================================================================

if (
  localStorage.getItem('theme') === 'dark' ||
  (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)
) {
  document.documentElement.classList.add('dark');
} else {
  document.documentElement.classList.remove('dark');
}

// =========================================================================
// 2. EVENT LISTENER: TOGGLE TEMA (DARK / LIGHT)
// -------------------------------------------------------------------------
// Mengambil SEMUA tombol toggle tema (desktop & mobile) lalu menambahkan
// event listener "click" pada masing-masing.
// Saat diklik:
//   - Toggle class "dark" pada <html>
//   - Simpan preferensi ke localStorage
// =========================================================================

const themeToggleBtns = [
  document.getElementById('theme-toggle'),
  document.getElementById('theme-toggle-mobile')
];

// forEach() — iterasi semua tombol toggle tema
themeToggleBtns.forEach(function (btn) {
  if (btn) {
    btn.addEventListener('click', function () {
      // Toggle class "dark" pada elemen <html>
      document.documentElement.classList.toggle('dark');

      // Simpan preferensi tema ke localStorage
      if (document.documentElement.classList.contains('dark')) {
        localStorage.setItem('theme', 'dark');
      } else {
        localStorage.setItem('theme', 'light');
      }
    });
  }
});

// =========================================================================
// 3. EVENT LISTENER: TOGGLE MOBILE MENU (HAMBURGER)
// -------------------------------------------------------------------------
// Menampilkan/menyembunyikan menu navigasi mobile saat tombol hamburger
// diklik. Menggunakan toggle class "hidden" dari Tailwind.
// =========================================================================

const menuBtn = document.getElementById('menu-btn');
const mobileMenu = document.getElementById('mobile-menu');

if (menuBtn && mobileMenu) {
  menuBtn.addEventListener('click', function () {
    mobileMenu.classList.toggle('hidden');
  });
}
