# Rencana Implementasi: Dashboard Trading Tool

## Ringkasan
Mengaktifkan `/dashboard` sebagai halaman utama workspace yang menampilkan acuan pasar emas (GVZ dan Daily Open XAU/USD), perbandingan level Expected Move hingga lima hari yang dipilih secara manual dengan fitur pencarian snapshot, deteksi area konfluensi lintas hari, serta fitur penandaan area level potensial (rentang harga `price_low`–`price_high`) lengkap dengan status `Aktif`, `Tersentuh`, dan `Batal`. Rencana ini disusun tanpa mengubah rumus Expected Move, Market Intelligence, maupun Trading Journal yang sudah ada, dan tidak menjalankan test suite sesuai instruksi pengguna.

## Keputusan Arsitektur
- **Aktivasi route `/dashboard`:** Mengganti redirect `GET /dashboard` di `routes/web.php` dengan `DashboardController` yang merender `resources/views/dashboard.blade.php`. Route `/` dan redirect setelah login (`AuthenticatedSessionController`) tetap mengarah ke `route('dashboard')`.
- **Navigasi workspace:** Menambahkan tautan `Dashboard` sebagai menu pertama di bagian `Workspace` pada `resources/views/layouts/navigation.blade.php`, dan membatasi state aktif `Trading Journal` hanya untuk `trading-journals.*` (menghapus `'dashboard'`). Judul halaman di `resources/views/layouts/app.blade.php` ditambahkan untuk `request()->routeIs('dashboard')`.
- **Reuse data emas tanpa duplikasi:** Dashboard memanggil `App\Services\GoldMarketService::quotes()` secara langsung untuk menampilkan GVZ dan Daily Open XAU/USD lengkap dengan status `stale` dan waktu acuan sesuai timezone `config('services.market_intelligence.timezone', 'Asia/Makassar')`. Jika kedua quote tersedia, kartu menampilkan referensi estimasi rentang 1σ harian (`S × (GVZ / 100) × √(1 / 365)`) beserta tombol ke `/trading-tool/expected-move` dan `/market-intelligence`.
- **Perbandingan Expected Move 5 Hari (Pemilihan Manual + Pencarian):**
  - Tidak memaksakan pilihan otomatis; pengguna memilih sendiri hingga **5 snapshot** (Slot 1–5) melalui panel pencarian snapshot (`ExpectedMoveSnapshot` milik `Auth::id()`).
  - Fitur pencarian mendukung kata kunci (judul, simbol, tanggal referensi, catatan, harga anchor, catatan level) serta filter simbol opsional, memanfaatkan endpoint JSON snapshot yang diperluas atau endpoint pencarian dashboard agar ringan saat daftar snapshot bertambah banyak.
  - Pilihan hingga 5 snapshot dapat dimuat dan disinkronkan lewat query string (`?snapshots=id1,id2,...`) sehingga halaman tetap mempertahankan perbandingan saat reload, serta dapat dikosongkan, diganti, atau diatur urutannya per slot.
  - `App\Services\ExpectedMoveComparisonService` menerima daftar ID snapshot pilihan (maksimal 5, valid milik `Auth::id()`), menyusun matriks grid per `pct` (`+200.0%` hingga `-200.0%`, dengan filter `Semua ±200%`, `Zona Inti ±100%`, atau `Utama & Reaksi`), menghitung selisih perubahan harga (`Δ`) antar kolom berurutan, dan menampilkan status perilaku (`behavior_status`) serta sesi tersentuh (`touched_session`) tiap hari.
  - Mendeteksi **cluster konfluensi lintas hari** dari snapshot yang dibandingkan apabila level dari minimal 2 hari berbeda berada dalam toleransi harga instrumen (adaptif untuk emas, FX mayor, pair JPY/XAG, dan indeks/kripto, dengan input toleransi yang dapat disesuaikan).
- **Penandaan Area Level Potensial (`ExpectedMovePotentialArea`):**
  - Berfokus khusus pada **area harga** (`price_low`–`price_high`) yang disimpan di tabel baru `expected_move_potential_areas` milik `user_id`.
  - Kolom utama: `user_id`, `symbol` (string 30), `title` (string 120), `zone_type` (`support`, `resistance`, `demand`, `supply`, `confluence`, `watchlist`), `status` (`active` / Aktif, `triggered` / Tersentuh, `invalidated` / Batal), `price_low` (`decimal(18,6)`), `price_high` (`decimal(18,6)`), `decimals` (`unsignedTinyInteger`), `source_summary` (string 160 nullable), `notes` (`text` nullable), dengan indeks `['user_id', 'symbol', 'status']`.
  - User dapat membuat area baru secara manual (mengisi `price_low` dan `price_high`, atau memilih titik atas dan bawah dari baris tabel perbandingan) maupun 1 klik dari cluster konfluensi lintas hari yang langsung mengisi rentang harga min–max area tersebut.
  - Area berstatus `Aktif` otomatis memberi penanda visual pada level di tabel perbandingan 5 hari yang harganya berada di dalam rentang `price_low`–`price_high` untuk simbol yang sama.
  - Setiap kartu area potensial memiliki kontrol cepat untuk mengubah status (`Aktif`, `Tersentuh`, `Batal`), edit catatan/rentang, salin rentang harga, hapus, dan tombol `"Catat di Jurnal"` menuju `route('trading-journals.index')`.

## Urutan Kerja

### Fase 1: Fondasi Data & Layanan Perbandingan
- **Task 1: Migrasi, Model, dan Form Request untuk Area Level Potensial**
  - Membuat migrasi `create_expected_move_potential_areas_table`.
  - Membuat model `App\Models\ExpectedMovePotentialArea` dengan konstanta `ZONE_TYPES` dan `STATUSES` (`active` = Aktif, `triggered` = Tersentuh, `invalidated` = Batal), relasi `user()`, helper `formatRange()` dan `containsPrice()`, serta serializer `toArrayPayload()`.
  - Membuat `StorePotentialAreaRequest` dan `UpdatePotentialAreaRequest` dengan normalisasi simbol huruf kapital, validasi `price_low <= price_high`, `zone_type`, `status`, `decimals` (`2..5`), dan pesan validasi berbahasa Indonesia.
- **Task 2: Service Perbandingan 5 Hari & Deteksi Konfluensi**
  - Membuat `App\Services\ExpectedMoveComparisonService` untuk:
    1. Mencari snapshot milik user berdasarkan query pencarian & simbol (maksimal hasil terpaginasi/terbatas untuk picker).
    2. Memuat hingga 5 snapshot pilihan secara berurutan sesuai pilihan user, menyusun matriks grid per `pct`, menghitung delta harga antar kolom berurutan, dan mendeteksi cluster konfluensi harga lintas hari.

### Checkpoint 1: Fondasi Data & Service
- Skema database, model, validasi area potensial, dan service perbandingan 5 hari lengkap serta siap dipakai controller.

### Fase 2: Controller, Route, dan Endpoint API
- **Task 3: DashboardController, Endpoint Pencarian/Perbandingan, & CRUD Area Potensial**
  - Membuat `App\Http\Controllers\DashboardController` (`__invoke` serta endpoint JSON `compare` / `searchSnapshots` bila dipanggil asinkron dari JS tanpa reload halaman penuh).
  - Membuat `App\Http\Controllers\ExpectedMovePotentialAreaController` (`store`, `update`, `destroy`) dengan otorisasi `abort_if($area->user_id !== Auth::id(), 403)` dan respons JSON + redirect fallback.
  - Memperbarui `routes/web.php`, `resources/views/layouts/app.blade.php`, dan `resources/views/layouts/navigation.blade.php`.

### Checkpoint 2: Alur Backend
- Route `/dashboard`, endpoint pencarian snapshot & perbandingan 5 hari asinkron, dan endpoint CRUD area potensial terhubung dan terproteksi per user.

### Fase 3: Antarmuka Dashboard & Interaksi Frontend
- **Task 4: Desain UI & Struktur Halaman Dashboard**
  - Menambah ikon yang diperlukan di `resources/views/components/icon.blade.php` (misalnya `home` dan `layers`/`pin`).
  - Memperbarui `resources/views/dashboard.blade.php` mengikuti sistem desain `MASTER.md` (`workspace-panel`, `workspace-panel-flush`, `ui-button`, `form-input`, `font-mono tabular-nums`, minimal 44x44px touch target):
    1. **Acuan Pasar Emas:** kartu GVZ, Daily Open XAU/USD, status stale/fallback, estimasi 1σ harian, serta tautan ke `/trading-tool/expected-move` dan `/market-intelligence`.
    2. **Perbandingan Expected Move 5 Hari:** panel pencarian & pemilihan manual hingga 5 snapshot (`Slot 1`–`Slot 5`), filter baris grid (`±100%`, `Semua ±200%`, `Utama & Reaksi`), ringkasan parameter per slot, daftar cluster konfluensi lintas hari dengan aksi `"Tandai Area"`, dan tabel perbandingan 5 kolom dengan highlight level yang masuk area potensial aktif.
    3. **Area Level Potensial:** filter status (`Semua`, `Aktif`, `Tersentuh`, `Batal`), tombol tambah area manual, daftar area dengan kontrol ubah status cepat (`Aktif` / `Tersentuh` / `Batal`), edit area/catatan, salin rentang, hapus, dan `"Catat di Jurnal"`.
- **Task 5: Modul Alpine.js Dashboard (`resources/js/dashboard.js`)**
  - Membuat modul `dashboardWorkspace` dan mendaftarkannya di `resources/js/app.js`.
  - Menangani pencarian snapshot dengan debounce, tambah/hapus/ganti hingga 5 slot snapshot + sinkronisasi query string (`?snapshots=...`), fetch matriks perbandingan 5 hari secara asinkron, penandaan area potensial (manual maupun prefill dari cluster/baris tabel), CRUD area + ganti status cepat via `fetch` + CSRF, highlight otomatis level di tabel, serta salin clipboard dan toast status.

### Checkpoint 3: Build & Verifikasi Akhir
- Menjalankan `npm run build` untuk memastikan aset CSS/JS terkompilasi bersih.
- Menjalankan `git diff --check` dan inspeksi source/Blade tanpa menjalankan test suite (sesuai instruksi pengguna).

## Risiko & Mitigasi
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Perbandingan 5 kolom cukup lebar di layar tablet/mobile | Tabel terpotong atau overflow halaman | Bungkus tabel dalam container `overflow-x-auto` berlabel ARIA dengan kolom `Grid %` tetap mudah dibaca dan ringkasan parameter per slot tersusun responsif |
| User membandingkan 5 snapshot dengan simbol berbeda atau `show_extremes` berbeda | Delta antarhari dan konfluensi tidak bermakna jika simbol beda | Tampilkan peringatan jelas jika slot yang dipilih memiliki simbol berbeda, batasi deteksi konfluensi pada simbol yang seragam (atau grup per simbol), dan tampilkan `—` untuk level ekstensi yang tidak dimiliki snapshot tertentu |
| Sumber eksternal GVZ atau Daily Open XAU/USD gagal diakses | Kartu acuan emas kosong | Mengandalkan cache dan fallback `last-known` pada `GoldMarketService` serta pesan fallback yang informatif |
| Larangan menjalankan test suite dari pengguna | Verifikasi runtime tidak dijalankan otomatis | Verifikasi lewat inspeksi source, `npm run build`, dan `git diff --check`, lalu serahkan pemeriksaan manual di browser ke pengguna |
