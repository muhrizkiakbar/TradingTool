# UI refresh checklist

- [x] Fondasi: token warna, tipografi, radius, ikon SVG, dan design contract.
- [x] Shell: sidebar desktop, drawer mobile, breadcrumb, header, serta footer.
- [x] Komponen: tombol, input, password visibility, pesan validasi, dan modal.
- [x] Kalkulator StdDev, Algerian, dan Volatility: panel input/hasil dan empty state konsisten.
- [x] Expected Move: layout konsisten dan kolom Fungsi / Zona Reaksi selalu tersedia.
- [x] Jurnal: form berkelompok dan riwayat lebar penuh tanpa perubahan field/aksi.
- [x] Cheatsheet: navigasi antarbagian, panel/tabel konsisten, dan CSS cetak terpusat.
- [x] Autentikasi: login, register, forgot/reset/confirm password, dan verifikasi email.
- [x] Template profil dan dashboard mengikuti sistem visual yang sama.
- [x] Source/diff diperiksa dan aset berhasil dikompilasi; testing tidak dijalankan.

## Verifikasi akhir
- `npm run build` berhasil; aset produksi sudah dibuat.
- Kompilasi Blade dan parsing PHP berhasil untuk 40 template, tanpa render view atau request aplikasi.
- Syntax modul JavaScript dan 4 script inline berhasil diperiksa, tanpa menjalankan script aplikasi.
- `git diff --check` bersih. Rumus Expected Move, controller, route, dan kontrak request tetap dipertahankan.
- Ada peringatan nonblokir dari Browserslist tentang dataset browser yang lama; dependensi tidak diperbarui dalam perubahan UI ini.

Runtime dan pemeriksaan visual manual belum diverifikasi, sesuai instruksi pengguna. Template profil dan dashboard sudah diselaraskan, tetapi route profil yang belum terdaftar serta redirect dashboard tetap seperti semula.
