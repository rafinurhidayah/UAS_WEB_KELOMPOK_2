<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Helper.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/MasterDataModel.php';
require_once __DIR__ . '/../models/UserModel.php';

/**
 * Handler aksi POST modul Admin.
 *
 * Entry point tunggal handle(): setiap permintaan melewati
 * Auth::guard([Admin]) dan verifikasi CSRF sebelum dispatch ke
 * aksi berdasarkan $_POST['action']. Semua operasi tulis berakhir
 * dengan flash + redirect (Post/Redirect/Get).
 *
 * Validasi bisnis (panjang, duplikasi) dilakukan oleh model melalui
 * InvalidArgumentException / RuntimeException, sehingga aksi di
 * controller cukup meneruskan input dan menangkap pengecualiannya.
 */
final class AdminController
{
    private MasterDataModel $master;

    private UserModel $users;

    private ?string $redirectTarget = null;

    public function __construct(?MasterDataModel $master = null, ?UserModel $users = null)
    {
        $this->master = $master ?? new MasterDataModel();
        $this->users = $users ?? new UserModel();
    }

    /**
     * Dispatch seluruh aksi POST modul Admin.
     */
    public function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('/pages/admin/dashboard.php');
        }

        Auth::guard([ROLE_ADMIN]);

        // Validasi redirectTarget aman (Allowlist)
        $allowed = ['/pages/admin/data-mahasiswa.php', '/pages/admin/data-petugas.php', '/pages/admin/lokasi.php', '/pages/admin/kategori.php', '/pages/admin/dashboard.php'];
        $returnTo = (string) ($_POST['return_to'] ?? '');
        if (in_array($returnTo, $allowed, true)) {
            $this->redirectTarget = $returnTo;
        }

        $action = (string) ($_POST['action'] ?? '');

        try {
            // Validasi CSRF sebelum dispatch action
            $csrfToken = $_POST['csrf_token'] ?? null;
            if (!is_string($csrfToken)) {
                throw new RuntimeException('Token CSRF tidak valid.');
            }
            Helper::requireCsrf($csrfToken);

            match ($action) {
                'store_category'      => $this->storeCategory(),
                'update_category'     => $this->updateCategory(),
                'deactivate_category' => $this->setCategoryStatus(false),
                'activate_category'   => $this->setCategoryStatus(true),
                'delete_category'     => $this->deleteCategory(),
                'store_location'      => $this->storeLocation(),
                'update_location'     => $this->updateLocation(),
                'deactivate_location' => $this->setLocationStatus(false),
                'activate_location'   => $this->setLocationStatus(true),
                'delete_location'     => $this->deleteLocation(),
                'store_facility_type'      => $this->storeFacilityType(),
                'update_facility_type'     => $this->updateFacilityType(),
                'deactivate_facility_type' => $this->setFacilityTypeStatus(false),
                'activate_facility_type'   => $this->setFacilityTypeStatus(true),
                'delete_facility_type'     => $this->deleteFacilityType(),
                'deactivate_user'          => $this->setUserStatus(false),
                'activate_user'            => $this->setUserStatus(true),
                'store_user'               => $this->storeUser(),
                'update_user'              => $this->updateUser(),
                default               => throw new InvalidArgumentException('Aksi tidak dikenal.'),
            };
        } catch (PDOException $exception) {
            error_log('[ADMIN] ' . $exception->getMessage());
            Helper::flash('error', 'Operasi gagal karena gangguan sistem. Silakan coba lagi.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            Helper::flash('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('[ADMIN] ' . $exception->getMessage());
            Helper::flash('error', 'Terjadi kesalahan. Silakan coba lagi.');
        }

        Helper::redirect($this->redirectFor($action));
    }

    // =================================================================
    // Kategori fasilitas
    // =================================================================

    private function storeCategory(): void
    {
        $this->master->createCategory([
            'nama_kategori' => (string) ($_POST['nama'] ?? ''),
            'deskripsi'     => (string) ($_POST['deskripsi'] ?? ''),
            'status_aktif'  => (string) ($_POST['status'] ?? 'Aktif'),
        ]);

        Helper::flash('success', 'Kategori baru disimpan.');
    }

    private function updateCategory(): void
    {
        $id = $this->categoryId();

        if ($this->master->findCategory($id) === null) {
            throw new InvalidArgumentException('Kategori tidak ditemukan.');
        }

        $this->master->updateCategory($id, [
            'nama_kategori' => (string) ($_POST['nama'] ?? ''),
            'deskripsi'     => (string) ($_POST['deskripsi'] ?? ''),
            'status_aktif'  => (string) ($_POST['status'] ?? 'Aktif'),
        ]);

        Helper::flash('success', 'Kategori berhasil diperbarui.');
    }

    private function setCategoryStatus(bool $active): void
    {
        $id = $this->categoryId();
        $category = $this->master->findCategory($id);

        if ($category === null) {
            throw new InvalidArgumentException('Kategori tidak ditemukan.');
        }

        $this->master->setCategoryStatus($id, $active);

        $label = (string) ($category['nama_kategori'] ?? '');
        Helper::flash('success', $active
            ? 'Kategori ' . $label . ' diaktifkan.'
            : 'Kategori ' . $label . ' dinonaktifkan.');
    }

    private function deleteCategory(): void
    {
        $id = $this->categoryId();

        if ($this->master->findCategory($id) === null) {
            throw new InvalidArgumentException('Kategori tidak ditemukan.');
        }

        $this->master->deleteCategory($id);

        Helper::flash('success', 'Kategori dihapus secara permanen.');
    }

    private function storeLocation(): void
    {
        $this->master->createLocation([
            'gedung'       => (string) ($_POST['gedung'] ?? ''),
            'lantai'       => (string) ($_POST['lantai'] ?? ''),
            'nama_ruangan' => (string) ($_POST['nama_ruangan'] ?? ''),
            'keterangan'   => (string) ($_POST['keterangan'] ?? ''),
            'status_aktif' => (string) ($_POST['status'] ?? 'Aktif'),
        ]);

        Helper::flash('success', 'Lokasi baru disimpan.');
    }

    private function updateLocation(): void
    {
        $id = $this->locationId();

        if ($this->master->findLocation($id) === null) {
            throw new InvalidArgumentException('Lokasi tidak ditemukan.');
        }

        $this->master->updateLocation($id, [
            'gedung'       => (string) ($_POST['gedung'] ?? ''),
            'lantai'       => (string) ($_POST['lantai'] ?? ''),
            'nama_ruangan' => (string) ($_POST['nama_ruangan'] ?? ''),
            'keterangan'   => (string) ($_POST['keterangan'] ?? ''),
            'status_aktif' => (string) ($_POST['status'] ?? 'Aktif'),
        ]);

        Helper::flash('success', 'Lokasi berhasil diperbarui.');
    }

    private function setLocationStatus(bool $active): void
    {
        $id = $this->locationId();
        $loc = $this->master->findLocation($id);

        if ($loc === null) {
            throw new InvalidArgumentException('Lokasi tidak ditemukan.');
        }

        $this->master->setLocationStatus($id, $active);

        $label = $loc['gedung'] . ' - ' . $loc['nama_ruangan'];
        Helper::flash('success', 'Lokasi ' . $label . ($active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    private function deleteLocation(): void
    {
        $id = $this->locationId();

        if ($this->master->findLocation($id) === null) {
            throw new InvalidArgumentException('Lokasi tidak ditemukan.');
        }

        $this->master->deleteLocation($id);

        Helper::flash('success', 'Lokasi dihapus secara permanen.');
    }

    /**
     * Membaca dan memvalidasi input string POST secara ketat (menolak array, objek, non-scalar).
     */
    private function postString(string $key, string $default = '', bool $trim = true): string
    {
        if (!isset($_POST[$key])) {
            return $default;
        }

        $value = $_POST[$key];

        if (is_array($value) || is_object($value) || is_resource($value)) {
            throw new InvalidArgumentException('Format input tidak valid.');
        }

        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        if (!is_scalar($value)) {
            throw new InvalidArgumentException('Format input tidak valid.');
        }

        $str = (string) $value;
        return $trim ? trim($str) : $str;
    }
    private function locationId(): int
    {
        $raw = $_POST['id_lokasi'] ?? '';
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false || $id === null) {
            throw new InvalidArgumentException('ID lokasi tidak valid.');
        }

        return $id;
    }

    /**
     * Validasi ID dari POST: wajib angka positif.
     */
    private function categoryId(): int
    {
        $id = (int) ($_POST['id_kategori'] ?? 0);

        if ($id <= 0) {
            throw new InvalidArgumentException('ID kategori tidak valid.');
        }

        return $id;
    }

    private function storeFacilityType(): void
    {
        $this->master->createFacilityType([
            'id_kategori'  => (int) ($_POST['id_kategori'] ?? 0),
            'nama_fasilitas' => (string) ($_POST['nama'] ?? ''),
            'deskripsi'    => (string) ($_POST['deskripsi'] ?? ''),
            'icon'         => (string) ($_POST['icon'] ?? 'build'),
            'status_aktif' => (string) ($_POST['status'] ?? 'Aktif'),
        ]);

        Helper::flash('success', 'Jenis fasilitas baru disimpan.');
    }

    private function updateFacilityType(): void
    {
        $id = $this->facilityTypeId();

        if ($this->master->findFacilityType($id) === null) {
            throw new InvalidArgumentException('Jenis fasilitas tidak ditemukan.');
        }

        $this->master->updateFacilityType($id, [
            'id_kategori'  => (int) ($_POST['id_kategori'] ?? 0),
            'nama_fasilitas' => (string) ($_POST['nama'] ?? ''),
            'deskripsi'    => (string) ($_POST['deskripsi'] ?? ''),
            'icon'         => (string) ($_POST['icon'] ?? 'build'),
            'status_aktif' => (string) ($_POST['status'] ?? 'Aktif'),
        ]);

        Helper::flash('success', 'Jenis fasilitas berhasil diperbarui.');
    }

    private function setFacilityTypeStatus(bool $active): void
    {
        $id = $this->facilityTypeId();
        $type = $this->master->findFacilityType($id);

        if ($type === null) {
            throw new InvalidArgumentException('Jenis fasilitas tidak ditemukan.');
        }

        $this->master->setFacilityTypeStatus($id, $active);

        $label = (string) ($type['nama_fasilitas'] ?? '');
        Helper::flash('success', $active
            ? 'Jenis ' . $label . ' diaktifkan.'
            : 'Jenis ' . $label . ' dinonaktifkan.');
    }

    private function facilityTypeId(): int
    {
        $id = (int) ($_POST['id_jenis'] ?? 0);

        if ($id <= 0) {
            throw new InvalidArgumentException('ID jenis fasilitas tidak valid.');
        }

        return $id;
    }

    private function deleteFacilityType(): void
    {
        $id = $this->facilityTypeId();

        if ($this->master->findFacilityType($id) === null) {
            throw new InvalidArgumentException('Jenis fasilitas tidak ditemukan.');
        }

        $this->master->deleteFacilityType($id);

        Helper::flash('success', 'Jenis fasilitas dihapus secara permanen.');
    }

    // =================================================================
    // Manajemen pengguna (aktivasi / penonaktifan akun)
    // =================================================================

    /**
     * Nonaktifkan/aktifkan akun Mahasiswa atau Petugas.
     *
     * Operasi target dibatasi pada role Mahasiswa dan Petugas (PRD 4.3).
     * Admin tidak dapat menonaktifkan akunnya sendiri, dan target role
     * Admin ditolak sekalipun POST dimanipulasi manual.
     */
    private function setUserStatus(bool $active): void
    {
        $targetId = $this->userId();
        $target = $this->users->findById($targetId);

        if ($target === null) {
            throw new InvalidArgumentException('Akun tidak ditemukan.');
        }

        $targetRole = (string) ($target['nama_role'] ?? '');
        if (!in_array($targetRole, [ROLE_MAHASISWA, ROLE_PETUGAS], true)) {
            throw new InvalidArgumentException('Hanya akun Mahasiswa atau Petugas yang dapat dikelola.');
        }

        if (!$active && Auth::id() === $targetId) {
            throw new InvalidArgumentException('Anda tidak dapat menonaktifkan akun sendiri.');
        }

        // Tentukan halaman redirect berdasarkan role target yang sudah divalidasi
        $this->redirectTarget = ($targetRole === ROLE_PETUGAS)
            ? '/pages/admin/data-petugas.php'
            : '/pages/admin/data-mahasiswa.php';

        $desiredStatus = $active ? STATUS_AKUN_AKTIF : STATUS_AKUN_NONAKTIF;
        $currentStatus = (string) ($target['status_akun'] ?? '');

        if ($currentStatus === $desiredStatus) {
            $label = (string) ($target['nama'] ?? '');
            Helper::flash('info', 'Akun ' . $label . ' sudah ' . ($active ? 'aktif' : 'nonaktif') . '.');
            return;
        }

        $updated = $this->users->updateStatus($targetId, $desiredStatus);

        if (!$updated) {
            throw new RuntimeException('Gagal memperbarui status akun.');
        }

        $label = (string) ($target['nama'] ?? '');
        Helper::flash('success', $active
            ? 'Akun ' . $label . ' diaktifkan.'
            : 'Akun ' . $label . ' dinonaktifkan.');
    }

    private function userId(): int
    {
        $raw = $_POST['id_user'] ?? '';
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false || $id === null) {
            throw new InvalidArgumentException('ID pengguna tidak valid.');
        }

        return $id;
    }

    private function storeUser(): void
    {
        $nama = $this->postString('nama');
        $email = strtolower($this->postString('email'));
        $nimNip = $this->postString('nim_nip');
        $noHp = $this->postString('no_hp');
        $password = $this->postString('password', '', false);

        $roleName = $this->postString('role');
        if ($roleName === '') {
            $roleName = $this->postString('nama_role');
        }

        if ($roleName === '' || !in_array($roleName, [ROLE_MAHASISWA, ROLE_PETUGAS], true)) {
            throw new InvalidArgumentException('Role wajib dikirim dan hanya boleh Mahasiswa atau Petugas.');
        }

        if ($nama === '' || $email === '' || $nimNip === '' || $password === '') {
            throw new InvalidArgumentException('Nama, email, NIM/NIP, dan password wajib diisi.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        $roles = $this->users->roles();
        $idRole = 0;
        foreach ($roles as $r) {
            if (($r['nama_role'] ?? '') === $roleName) {
                $idRole = (int) ($r['id_role'] ?? 0);
                break;
            }
        }

        if ($idRole <= 0) {
            throw new InvalidArgumentException('Role yang dipilih tidak valid.');
        }

        $this->redirectTarget = ($roleName === ROLE_PETUGAS)
            ? '/pages/admin/data-petugas.php'
            : '/pages/admin/data-mahasiswa.php';

        if ($this->users->emailExists($email)) {
            throw new RuntimeException('Email sudah terdaftar.');
        }

        if ($this->users->nimNipExists($nimNip)) {
            throw new RuntimeException('NIM/NIP sudah terdaftar.');
        }

        $this->users->create([
            'id_role'     => $idRole,
            'nama'        => $nama,
            'email'       => $email,
            'password'    => $password,
            'nim_nip'     => $nimNip,
            'no_hp'       => $noHp,
            'status_akun' => STATUS_AKUN_AKTIF,
        ]);

        Helper::flash('success', 'Akun ' . $nama . ' berhasil ditambahkan.');
    }

    private function updateUser(): void
    {
        $targetId = $this->userId();
        $target = $this->users->findById($targetId);

        if ($target === null) {
            throw new InvalidArgumentException('Akun tidak ditemukan.');
        }

        $targetRole = (string) ($target['nama_role'] ?? '');
        if (!in_array($targetRole, [ROLE_MAHASISWA, ROLE_PETUGAS], true)) {
            throw new InvalidArgumentException('Hanya akun Mahasiswa atau Petugas yang dapat dikelola.');
        }

        $this->redirectTarget = ($targetRole === ROLE_PETUGAS)
            ? '/pages/admin/data-petugas.php'
            : '/pages/admin/data-mahasiswa.php';

        $nama = $this->postString('nama');
        $email = strtolower($this->postString('email'));
        $nimNip = $this->postString('nim_nip');
        $noHp = $this->postString('no_hp');

        if ($nama === '' || $email === '' || $nimNip === '') {
            throw new InvalidArgumentException('Nama, email, dan NIM/NIP wajib diisi.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        $updated = $this->users->updateManagedProfile($targetId, [
            'nama'    => $nama,
            'email'   => $email,
            'nim_nip' => $nimNip,
            'no_hp'   => $noHp,
        ]);

        if (!$updated) {
            Helper::flash('error', 'Gagal memperbarui data akun.');
            return;
        }

        Helper::flash('success', 'Data akun ' . $nama . ' berhasil diperbarui.');
    }

    /**
     * Halaman asal aksi untuk redirect Post/Redirect/Get.
     *
     * Diperluas seiring bertambahnya modul Admin (menghindari
     * hardcode satu halaman di banyak titik).
     */
    private function redirectFor(string $action): string
    {
        if ($this->redirectTarget !== null) {
            return $this->redirectTarget;
        }

        if (str_contains($action, 'location')) {
            return '/pages/admin/lokasi.php';
        }

        return str_contains($action, 'category') || str_contains($action, 'facility_type')
            ? '/pages/admin/kategori.php'
            : '/pages/admin/dashboard.php';
    }
}
