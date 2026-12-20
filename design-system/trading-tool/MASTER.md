# Trading Tool — Workspace Design Contract

## Basis
Panduan UI UX Pro Max yang tersedia di skill lokal, Frontend UI Engineering, Humanizer, dan inventaris Blade aplikasi. Ini keputusan desain implementasi, bukan output pencarian dataset; script/dataset skill tidak terpasang.

## Pekerjaan layar
Membantu pengguna memasukkan parameter, membaca harga hasil perhitungan, mencatat setup, dan menemukan referensi tanpa dekorasi yang bersaing dengan angka.

## Token
- Background: slate-50, surface: white, divider: slate-200.
- Sidebar/ink: slate-950 dan slate-900.
- Brand teal: 50 #f0fdfa, 100 #ccfbf1, 200 #99f6e4, 300 #5eead4, 400 #2dd4bf, 500 #14b8a6, 600 #0d9488, 700 #0f766e, 800 #115e59, 900 #134e4a, 950 #042f2e.
- CTA utama: brand-700 dengan teks putih; hover brand-800.
- Success/buy: emerald, danger/sell: red atau rose, attention: amber. Warna selalu ditemani teks.
- Font: Figtree 400–800, fallback system sans. Angka finansial tabular; font mono untuk harga/rumus.
- Radius: field/button 10–12px, panel 16px; tanpa pembulatan berlebih.
- Spacing: skala Tailwind 4/8px, gutter 16/24/32px.
- Gerak: opacity/color 150ms; patuhi prefers-reduced-motion.

## Layout
- Sidebar 248px mulai 1024px; konten memiliki min-width: 0.
- Drawer mobile punya overlay, close button, Escape, focus return, focus containment, dan inert di area belakang.
- Header halaman: eyebrow kontekstual, judul, deskripsi, aksi terkait bila ada.
- Area kerja maksimum 1440px; bukan hero marketing.
- Kalkulator satu kolom hingga ruang cukup (1280px viewport), lalu input ~340px dan hasil fleksibel.
- Tabel lebar digulir dalam region sendiri; jangan menyembunyikan fungsi/zona Expected Move pada mobile.
- Jurnal: form disclosure berkelompok, riwayat memakai lebar penuh. Tidak membuat statistik yang tidak tersedia dari source.

## Komponen & state
- Gunakan workspace-panel, ui-button, form-input, workspace-table, empty-state, dan section-navigation.
- Semua kontrol punya nama/label dan focus-visible yang jelas.
- Pilihan, disabled, invalid, loading, empty, dan success tetap terlihat lewat semantics dan teks.
- Jangan mengganti atau menghapus id/name/data-error-field yang digunakan script kalkulator.
- Gunakan ikon outline SVG satu keluarga; jangan menambahkan dependency ikon atau grafik.
- Halaman auth mendukung password manager, paste, autocomplete, dan toggle password.
- Cetak menghilangkan shell/navigasi/aksi tanpa menghilangkan isi cheatsheet.

## Dihindari
Grafik pasar palsu, badge live tanpa sumber, statistik contoh yang diklaim aktual, navigasi hover-only, gradien dominan, emoji sebagai ikon struktural, teks kecil berkontras rendah, perubahan rumus/backend, dan testing yang dilarang pengguna.

## Status verifikasi
Inspeksi source dan build aset saja. Tidak mengklaim hasil browser/aksesibilitas runtime atau tampilan visual sudah teruji.
