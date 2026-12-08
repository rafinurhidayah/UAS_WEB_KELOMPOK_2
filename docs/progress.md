# Progres Pengembangan SIPERUSAK

Dokumen ini mencatat perkembangan implementasi fitur SIPERUSAK.

## A. Sudah Selesai

- **Fondasi:** Database (`schema.sql`), Autentikasi (`Auth.php`, `AuthController`), RBAC, `UserModel`.
- **UI:** 24 halaman frontend, Layout terpusat (`sidebar.php`, `topbar.php`).
- **CRUD Kategori & Jenis Fasilitas:** Backend, integrasi UI, dan pengujian browser (Lolos).
- **Keamanan:** PDO Prepared Statements, CSRF, Password hashing (bcrypt), XSS Escaping.
- **Operasi:**
  - CRUD Kategori (Store, Update, Delete Permanen, Deactivate/Activate).
  - CRUD Jenis Fasilitas (Store, Update, Delete Permanen, Deactivate/Activate).
  - Dialog konfirmasi dinamis dengan proteksi tombol (tidak mengirim form sebelum konfirmasi).
- **CRUD Lokasi Kampus:** Backend, integrasi UI, dan pengujian (Lolos).
  - Implementasi:
    - READ lokasi dari database, termasuk lokasi aktif dan nonaktif.
    - CREATE lokasi.
    - UPDATE lokasi.
    - DEACTIVATE dan ACTIVATE.
    - DELETE permanen dengan perlindungan foreign key.
    - Penghitungan barang aktif per lokasi.
    - Validasi kombinasi gedung, lantai, dan ruangan agar tidak duplikat.
    - RBAC Admin dan CSRF.
    - Validasi server-side, validasi ID, status lokasi, dan escaping output.
    - Flash message dan Post/Redirect/Get.
  - Pengujian fungsional:
    - READ: PASS.
    - CREATE: PASS.
    - Validasi duplikasi: PASS.
    - UPDATE: PASS.
    - DEACTIVATE: PASS.
    - Pembatalan dialog Nonaktifkan: PASS.
    - ACTIVATE: PASS.
    - DELETE lokasi tanpa relasi: PASS.
    - Dialog konfirmasi penghapusan: PASS.
  - Pengujian integritas dan keamanan:
    - Penghapusan lokasi yang memiliki barang ditolak: PASS.
    - Penghapusan lokasi yang memiliki laporan ditolak: PASS.
    - POST tanpa token CSRF ditolak: PASS.
    - GET halaman Admin oleh pengguna non-Admin ditolak: PASS.
    - POST controller oleh pengguna non-Admin ditolak: PASS.
- **Accordion Lokasi Kampus & Kategori Fasilitas:**
  - Implementasi tampilan accordion menggunakan native HTML `<details>` dan `<summary>` dengan styling terisolasi via CSS `.saas-accordion` (`.acc-item`, `.acc-header`, `.acc-content`, `.acc-row-item`).
  - **Hierarki Lokasi Kampus:** Gedung → Lantai → Ruangan (Ruangan tampil sebagai baris kompak beserta status, jumlah barang aktif, dan tombol aksi).
  - **Hierarki Kategori Fasilitas:** Kategori → Jenis Fasilitas (Jenis fasilitas tampil sebagai baris kompak beserta tombol aksi).
  - Accordion dalam **kondisi awal tertutup (collapsed)** ketika halaman pertama kali dimuat.
  - Sederhanakan form Jenis Fasilitas dengan menghapus input field Ikon Material Symbols (backend secara otomatis menangani ikon bawaan `build`).
  - Hapus tampilan ikon dari baris daftar Jenis Fasilitas untuk keterbacaan antarmuka yang bersih.
  - **Pengujian Browser:**
    - Lokasi Kampus: 8/8 PASS (Navigasi Gedung/Lantai/Ruangan, Status, Aksi CRUD, Kondisi awal tertutup).
    - Kategori Fasilitas: 9/9 PASS (Navigasi Kategori/Jenis Fasilitas, Status, Form Jenis Fasilitas tanpa field Ikon, Daftar tanpa Ikon, Aksi CRUD, Kondisi awal tertutup).
    - Total: **17/17 skenario PASS**, tanpa temuan.
- **Fase 2: Manajemen Pengguna (Backend & Code Review):** Selesai.
  - CREATE Mahasiswa & Petugas (`store_user`).
  - UPDATE profil Mahasiswa & Petugas (`update_user` — nama, email, NIM/NIP, no_hp; tanpa password/role/status).
  - Aktivasi & Penonaktifan akun (`activate_user`, `deactivate_user`) dengan batasan: hanya Mahasiswa/Petugas, Admin tidak bisa nonaktifkan diri sendiri.
  - Validasi ketat: `postString()` menolak array/objek, trim kondisional (password `trim=false`), UTF-8 validation (`isValidUtf8`, `utf8Strlen`), panjang kolom sesuai schema (nama 100, email 120, nim_nip 20, no_hp 20).
  - Penanganan duplikasi email & NIM/NIP via `translateDuplicate` → `RuntimeException` user-friendly.
  - Role fallback lazy: baca `role` dulu, fallback ke `nama_role` jika kosong.
  - `updateManagedProfile()` mengembalikan `bool`; controller menangkap `false` → flash error.
  - CSRF & redirect aman: `return_to` divalidasi allowlist 5 halaman sebelum CSRF check; gagal CSRF redirect aman.
- **Fase 3: Manajemen Pengguna — Integrasi Frontend (Data Mahasiswa & Data Petugas):**
  - Halaman `pages/admin/data-mahasiswa.php` & `pages/admin/data-petugas.php` terhubung ke database via `UserModel::getByRole()`.
  - Pencarian (GET `search`) & filter status (GET `status`) berfungsi; parameter divalidasi & pertahankan filter via `http_build_query` dengan callback eksplisit mempertahankan string `"0"`.
  - Form CREATE & UPDATE (inline split layout, konsisten `lokasi.php`/`kategori.php`): field lengkap, CSRF, `return_to`, hidden `role` (Mahasiswa/Petugas), password hanya CREATE.
  - Aktivasi/Nonaktifkan via form POST + CSRF + `return_to` + dialog konfirmasi (existing JS).
  - Flash message ditampilkan via `Helper::allFlash()` + escape dengan fallback tipe aman (`$rawFlashType = $flash['type'] ?? 'info'`).
  - Validasi GET: `search` string trim, `status` dalam `STATUS_AKUN_LIST`, `edit` validasi int positif + pembatasan role.
  - **Pengujian Browser (terkonfirmasi):**
    - CREATE Mahasiswa: **PASS**
    - CREATE Petugas: **PASS**
    - UPDATE Mahasiswa: **PASS**
    - UPDATE Petugas: **PASS**
    - Persistensi data setelah refresh: **PASS**
    - Flash success (CREATE/UPDATE): **PASS**
    - Flash error (validasi/duplikat): **PASS**
    - Search Mahasiswa dan Petugas: **PASS**
    - Filter status: **PASS**
    - Pencarian dengan keyword `"0"` pada Data Mahasiswa: **PASS**
    - Pencarian dengan keyword `"0"` pada Data Petugas: **PASS**
    - Keyword `"0"` tetap dipertahankan ketika filter Semua, Aktif, dan Nonaktif dipilih: **PASS**
    - Parameter search dan status tetap dipertahankan dengan benar pada URL: **PASS**
    - CSRF token valid: **PASS**
    - CSRF token palsu (`invalid-token-test`): **PASS** (ditolak, flash error, redirect aman)
    - CSRF token tidak disertakan: **PASS** (ditolak, flash error, redirect aman)
    - CSRF token kosong: **PASS** (ditolak, flash error, redirect aman)
    - CSRF token array (`csrf_token[]=array-token-test`): **PASS** (ditolak, flash error "Token CSRF tidak valid.", redirect ke daftar mahasiswa, data ID 4 tidak berubah)
    - RBAC tanpa login: **PASS** (redirect login + flash error)
    - RBAC sebagai Mahasiswa: **PASS** (redirect dashboard Mahasiswa + flash error)
    - RBAC sebagai Petugas: **PASS** (redirect dashboard Petugas + flash error)
    - Edit menggunakan ID Admin: **PASS** (pesan penolakan "Hanya akun Mahasiswa atau Petugas yang dapat dikelola.")
    - Aktivasi dan penonaktifan akun Mahasiswa/Petugas: **PASS**
  - **Rekapitulasi pengujian CSRF (seluruh skenario PASS):**
    | Skenario | Status |
    | --- | --- |
    | Token CSRF valid | PASS |
    | Token CSRF tidak valid | PASS |
    | Token CSRF tidak disertakan | PASS |
    | Token CSRF kosong | PASS |
    | Token CSRF berbentuk array | PASS |

- **Modul Admin — Slice 1: Manajemen Laporan (Daftar Laporan Read-Only):**
  - Implementasi halaman `pages/admin/manajemen-laporan.php` dinamis menggunakan `ReportModel`.
  - Integrasi `ReportModel::all()` dan `countAll()` untuk penyajian data laporan dari database.
  - Fitur pencarian server-side (mendukung keyword `"0"` dan penanganan input non-scalar/array secara aman di `ReportModel::buildWhere()`).
  - Filter status laporan lengkap (Semua, Menunggu, Diverifikasi, Diproses, Selesai, Ditolak).
  - Pagination 10 data per halaman dengan normalisasi parameter URL (hanya membawa `q`, `status`, dan `page`).
  - Keamanan: Validasi ketat parameter `GET`, allowlist mapping class badge status menggunakan konstanta, dan escaping output via `Helper::e()`.
  - **Pengujian Browser (terkonfirmasi):**
    - Data dari database tampil: **PASS**
    - Pencarian laporan: **PASS**
    - Filter status (Semua, Menunggu, Diverifikasi, Diproses, Selesai, Ditolak): **PASS**
    - Pagination satu halaman: **PASS**
    - Hasil pencarian kosong: **PASS**
    - Pagination multi-halaman: **Belum diuji** (database hanya berisi 1 laporan)
    - Pencarian keyword `"0"` melalui browser: **Belum dikonfirmasi**
  - **Pemeriksaan Sintaks & Keamanan:**
    - PHP syntax check `manajemen-laporan.php`: **PASS**
    - PHP syntax check `ReportModel.php`: **PASS**

- **Modul Admin — Slice 2: Detail Laporan dan Aksi Admin:**
  - Halaman detail laporan (`pages/admin/detail-laporan.php`) menampilkan data laporan, informasi pelapor (`nim_pelapor`), foto bukti, dan riwayat perubahan status.
  - Admin dapat melakukan override status ke semua nilai dalam `STATUS_LAPORAN_LIST` (tidak terbatas `STATUS_LAPORAN_FLOW`).
  - Pemilihan status yang sama tidak memicu perubahan maupun penulisan riwayat baru (early return).
  - Status "Ditolak" mewajibkan catatan (validasi server-side dan client-side).
  - Penugasan dan penghapusan penugasan Petugas melalui form Assign Petugas terpisah dengan fallback redirect aman jika laporan tidak ditemukan.
  - Validasi ID laporan, RBAC Admin, CSRF, dan perlindungan open redirect: **PASS**.
  - Redirect pasca-aksi kembali ke halaman detail dengan `BASE_URL` yang benar: **PASS**.
  - **Pengujian Browser (7 skenario):** **PASS**.
  - Pemeriksaan sintaks: `node --check assets/js/pages/admin/detail-laporan.js` **PASS**, PHP syntax check `AdminController.php` dan `detail-laporan.php` **PASS**.

- **Modul Admin — Dashboard Admin Dinamis:**
  - Dashboard (`pages/admin/dashboard.php`) menampilkan statistik laporan, distribusi status, laporan per kategori, dan laporan terbaru dari database.
  - Pengambilan data melalui `AdminController::getDashboardData()` sebagai pemanggilan model melalui controller (sesuai pola MVC).
  - Statistik laporan menggunakan `ReportModel::statsSummary()`, `statsByCategory()`, dan `latest(5)`.
  - Total Mahasiswa dan Petugas diperoleh via `UserModel::countByRole()`.
  - Grafik status dan kategori menggunakan data database dengan bar-width dinamis (`data-w` attribute).
  - Tabel laporan terbaru menampilkan maksimal 5 laporan beserta tautan detail dengan ID yang benar.
  - Semua output dinamis di-escape menggunakan `Helper::e()`.
  - Menggunakan pola CSS `.bar-fill[data-w]` dan JavaScript animasi yang sudah ada di `app.js`.
  - **Pengujian Browser (8 skenario):**
    - Statistik total laporan, Menunggu, Diproses, Selesai: **PASS**
    - Grafik status dengan proporsi yang benar: **PASS**
    - Grafik kategori laporan: **PASS**
    - Tabel laporan terbaru dengan data database: **PASS**
    - Link detail laporan dengan ID yang benar: **PASS**
    - Akses tidak otorisasi (Mahasiswa/Petugas): **PASS**
    - Responsivitas desktop (grid 4 kolom → 2 kolom): **PASS**
    - Responsivitas mobile (statistik 2 kolom): **PASS**
  - Pemeriksaan sintaks: PHP syntax check `dashboard.php` dan `AdminController.php` **PASS**.

- **Modul Admin — Slice 1: READ-ONLY Pemantauan Inventaris (Data Barang):**
  - Halaman `pages/admin/data-barang.php` menampilkan tabel kode barang, nama barang, kategori, jenis fasilitas, kondisi, lokasi (gedung/ruangan), dan status (Aktif/Nonaktif).
  - Pencarian server-side mencakup kode barang, nama barang, jenis fasilitas, gedung, dan ruangan.
  - Filter kategori, kondisi, serta status aktif/nonaktif yang dapat dikombinasikan dengan tombol **Terapkan Filter**.
  - Tombol **Reset** mengembalikan seluruh data ke kondisi awal semua filter bersih.
  - Pagination server-side 10 data per halaman dengan normalisasi parameter URL.
  - Perbaikan query `countAll()` dan konsistensi filter status di `FacilityItemModel.php`.
  - Perbaikan penerjemahan status dropdown: Semua (`''`), Aktif (`'1'`), Nonaktif (`'0'`).
  - Perbaikan warning **Undefined array key "id_kategori"** dengan menggunakan variabel `$selectedCategory` untuk semua akses view.
  - Keamanan: RBAC Admin, PDO Prepared Statements, dan output escaping via `Helper::e()`.
  - UI mengikuti design system SIPERUSAK dengan tombol `btn btn-primary` dan `filter-btn`, serta spacing `flex-between`.
  - **Pengujian Browser:**
    - Pencarian (kunci/kata kunci): **PASS**
    - Filter status Semua, Aktif, Nonaktif: **PASS**
    - Filter kategori: **PASS**
    - Filter kondisi: **PASS**
    - Kombinasi filter (kategori + kondisi, pencarian + status, dll.): **PASS**
    - Tombol Reset: **PASS**
    - Tampilan 6 data dengan pagination: **PASS** (database berisi 6 barang)
    - Pagination alignment angka: **PASS**
    - Filter + pagination bersamaan: **PASS**
    - Responsivitas tabel dan pagination: **PASS**
  - **Pemeriksaan Tabel & UI:**
    - Spasi card-head ke table-wrap: **PASS** (gap 16px)
    - Padding tabel 14/18px: **PASS**
    - Hover row animasi: **PASS**
    - Aksi edit pada setiap baris: **PASS**
    - Badge status aktif/nonaktif: **PASS**
  - **Pemeriksaan Sintaks:**
    - PHP syntax check `data-barang.php`: **PASS**

- **Modul Admin — Slice 2: CRUD Barang Fasilitas (Create & Update):**
  - Backend: Implementasi `storeItem()` dan `updateItem()` di `AdminController.php` lengkap dengan validasi relasi kategori-jenis, unik kode barang, panjang input (kode max 20 karakter, nama label max 120 karakter), kondisi valid dari `KONDISI_LIST`, dan user feedback yang jelas.
  - Frontend: Dialog modal **Tambah Barang** (`modal-tambah-barang`) dan **Edit Barang** (`modal-edit-barang`) dengan form 2 kolom (`grid-2`), dropdown kategori → jenis dinamis, dan status kondisi.
  - Status aktif tidak dapat dimanipulasi oleh admin (hardcoded `1` pada create, tidak ada field status pada update).
  - Keamanan: CSRF token via `Helper::csrfField()`, escaping output dengan `Helper::e()`, JSON encoding aman (`JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`).
  - UI: Tombol **Tambah Barang** di header, toolbar reorganaisasi dengan `.titles` wrapper, spacing `.card.flush` diperbaiki (gap 16px antara card-head dan table-wrap), tabel dengan padding 14/18px, animasi hover pada row.
  - **Pengujian Browser:**
    - Tambah Barang sukses dengan data valid: **PASS**
    - Validasi duplikat kode barang: **PASS**
    - Validasi panjang input (kode max 20/karakter, nama max 120): **PASS**
    - Edit Barang memuat data yang benar: **PASS**
    - Update Barang berhasil: **PASS**
    - CSRF proteksi pada form: **PASS**
    - Modal Tambah/Edit menampilkan data yang benar: **PASS**
    - Dropdown kategori → jenis dinamis: **PASS**
    - Status aktif tidak dapat dimanipulasi: **PASS** (hardcoded)
  - **Pemeriksaan Keamanan:**
    - RBAC: `Auth::guard(['admin'])` pada data-barang.php: **PASS**
    - CSRF: `Helper::requireCsrf()` di AdminController::handle(): **PASS**
    - XSS escaping: `Helper::e()` untuk semua output: **PASS**
    - JSON encoding aman: **PASS**
  - **Pemeriksaan Sintaks:**
    - PHP syntax check `data-barang.php`: **PASS**
    - PHP syntax check `AdminController.php`: **PASS**
    - CSS valid: **PASS**

## B. Sedang Dikerjakan

*(Belum ada pekerjaan yang sedang dikerjakan.)*

## C. Belum Dikerjakan

### Modul Mahasiswa
- [ ] Integrasi data real (`ReportModel`, `FacilityItemModel`) pada halaman mahasiswa (menggantikan `facilities.js`).
- [ ] Integrasi `Uploader` untuk foto bukti laporan.
- [ ] Dashboard statistik dinamis.

### Modul Petugas
- [ ] Verifikasi laporan (Menunggu → Diverifikasi/Ditolak).
- [ ] Update status laporan (Diproses/Selesai).
- [ ] Manajemen barang fasilitas (`FacilityItemModel`).
- [ ] Assign petugas.

### Infrastruktur & Pengujian
- [ ] Endpoint JSON API (`/api`).
- [ ] Pengujian End-to-End.

## D. Roadmap Pengembangan

1. CRUD Lokasi.
2. Manajemen pengguna (backend selesai, frontend integrasi selesai).
3. Manajemen laporan.
4. Dashboard Admin Dinamis - **Selesai**.
5. Halaman pemantauan Data Barang Admin (READ-ONLY selesai).
6. CRUD Barang Fasilitas (Create & Update) - **Selesai** (dengan pagination, alignment, dan responsivitas).
