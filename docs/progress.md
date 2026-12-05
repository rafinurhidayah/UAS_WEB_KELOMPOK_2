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

## B. Sedang Dikerjakan

_Tidak ada fitur yang sedang dikerjakan._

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

### Modul Admin
- [ ] Manajemen pengguna (mahasiswa & petugas).
- [ ] Manajemen laporan menyeluruh.
- [ ] Dashboard Admin dinamis.
- [ ] Halaman pemantauan Data Barang Admin.

### Infrastruktur & Pengujian
- [ ] Endpoint JSON API (`/api`).
- [ ] Pengujian End-to-End.

## D. Roadmap Pengembangan

1. CRUD Lokasi.
2. Manajemen pengguna.
3. Manajemen laporan.
4. Dashboard Admin dinamis.
5. Halaman pemantauan Data Barang Admin.
