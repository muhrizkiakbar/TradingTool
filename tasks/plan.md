# Penyegaran UI Trading Tool

## Cakupan
Perbarui seluruh tampilan Blade yang tersedia tanpa mengubah route, rumus, kontrak request, autentikasi, atau data. Pertahankan perubahan lokal yang sudah ada. Expected Move wajib menampilkan kolom **Fungsi / Zona Reaksi** di semua ukuran layar.

## Arah desain
- Workspace finansial: navigasi navy, permukaan terang, aksen teal, dan angka tabular.
- Satu sistem panel, field, tombol, tabel, fokus keyboard, dan empty state.
- Sidebar tetap pada desktop; drawer dengan label, Escape, pengembalian fokus, dan batas fokus pada mobile.
- Kalkulator menempatkan input dan hasil secara berdampingan hanya ketika ruang cukup.
- Form jurnal dikelompokkan dalam panel yang bisa dibuka/tutup; riwayat memakai lebar area kerja.
- Cheatsheet mendapat tautan bagian dan styling cetak terpusat; isi analisis tetap dipertahankan.
- Semua halaman autentikasi memakai shell dan komponen form yang sama.

## Urutan
1. Token visual, ikon, dan panduan desain.
2. Shell aplikasi, navigasi, dan komponen form.
3. Kalkulator dan tabel Expected Move.
4. Jurnal dan pengelompokan form.
5. Cheatsheet dan format cetak.
6. Halaman autentikasi, profil, dan template dashboard.
7. Inspeksi source/diff dan kompilasi aset.

## Batas verifikasi
Pengguna melarang testing. Tidak menjalankan test suite, browser probe, request aplikasi, harness, atau menyiapkan runtime testing. Verifikasi terbatas pada source, diff, syntax/build aset. Tampilan dan interaksi runtime diserahkan untuk pemeriksaan manual pengguna.

## Sumber panduan
Skill UI UX Pro Max, Frontend UI Engineering, dan Humanizer. Copy memakai bahasa Indonesia yang langsung menjelaskan tindakan; istilah trading dan isi analisis tetap dipertahankan. Distribusi skill lokal hanya berisi SKILL.md; script/dataset pencarian tidak tersedia setelah penelusuran. Gunakan aturan desain yang termuat dalam skill dan source aplikasi, bukan keluaran generator yang tidak dijalankan.
