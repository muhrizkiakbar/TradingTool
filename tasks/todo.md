# Daftar Tugas: Dashboard Trading Tool

## Fase 1: Fondasi Data & Layanan Perbandingan
- [x] **Task 1: Migrasi, Model, dan Validasi Area Level Potensial**
  - Buat migrasi `database/migrations/2026_12_20_000001_create_expected_move_potential_areas_table.php` (`user_id`, `symbol`, `title`, `zone_type`, `status`, `price_low`, `price_high`, `decimals`, `source_summary`, `notes`, index `['user_id', 'symbol', 'status']`).
  - Buat `app/Models/ExpectedMovePotentialArea.php` (`ZONE_TYPES`, `STATUSES` untuk `active`/`triggered`/`invalidated`, `formatRange()`, `toArrayPayload()`).
  - Buat `app/Http/Requests/PotentialAreaRequest.php`, `app/Http/Requests/StorePotentialAreaRequest.php`, dan `app/Http/Requests/UpdatePotentialAreaRequest.php`.

- [x] **Task 2: Service Pencarian & Perbandingan 5 Hari + Konfluensi**
  - Buat `app/Services/ExpectedMoveComparisonService.php`.
  - Sediakan pencarian snapshot milik user (`q` untuk judul/simbol/tanggal/harga/catatan + filter `symbol` opsional), pemuatan maksimal 5 snapshot pilihan secara berurutan, penyusunan matriks grid per `pct`, kalkulasi selisih antar kolom berurutan, serta deteksi cluster konfluensi lintas hari sesuai toleransi instrumen.

## Checkpoint 1: Fondasi Data & Service
- [x] Model, migrasi, form request, dan service perbandingan 5 hari siap dipakai controller.

## Fase 2: Controller, Route, & Navigasi
- [x] **Task 3: Controller Dashboard, Endpoint Perbandingan/Search, & CRUD Area Potensial**
  - Buat `app/Http/Controllers/DashboardController.php` (render halaman utama + endpoint JSON untuk pencarian snapshot dan pengambilan data perbandingan 5 hari secara dinamis).
  - Buat `app/Http/Controllers/ExpectedMovePotentialAreaController.php` (`store`, `update`, `destroy`) dengan proteksi `user_id` (`403`).
  - Perbarui `routes/web.php`, `resources/views/layouts/app.blade.php`, dan `resources/views/layouts/navigation.blade.php`.

## Checkpoint 2: Alur Backend
- [x] Route dashboard, endpoint pencarian/perbandingan 5 hari, dan CRUD area potensial lengkap.

## Fase 3: UI Dashboard & Interaksi Frontend
- [x] **Task 4: Tampilan Blade Dashboard & Ikon**
  - Tambah ikon pendukung (`home`, `layers`) di `resources/views/components/icon.blade.php`.
  - Bangun `resources/views/dashboard.blade.php` dengan 3 bagian utama: Acuan Emas (GVZ, Daily Open XAU/USD, status stale/fallback, referensi 1σ harian), Perbandingan Expected Move 5 Hari (panel search & pilih manual maksimal 5 snapshot, ringkasan 5 slot, cluster konfluensi + tombol `"Tandai Area"`, dan tabel perbandingan 5 kolom dengan highlight area aktif), serta Area Level Potensial (filter status, tambah/edit rentang area, ubah status cepat, salin harga, hapus, dan tautan `"Catat di Jurnal"`).

- [x] **Task 5: Interaksi JavaScript Dashboard**
  - Buat `resources/js/dashboard.js` dan daftarkan di `resources/js/app.js`.
  - Implementasikan pencarian snapshot dengan debounce, manajemen pilih/hapus maksimal 5 slot + sinkronisasi query URL (`?snapshots=...`), fetch perbandingan 5 hari, modal tambah/edit area potensial (manual maupun prefill rentang dari cluster/baris perbandingan), ubah status cepat (`Aktif` / `Tersentuh` / `Batal`), highlight level yang masuk area aktif, salin clipboard, dan toast notifikasi.

## Checkpoint 3: Build & Review Akhir
- [x] Jalankan `npm run build` dan pastikan aset Vite terkompilasi bersih.
- [x] Jalankan `git diff --check` dan tinjau seluruh perubahan tanpa menjalankan test suite (sesuai instruksi pengguna).
