<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Helper.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/MasterDataModel.php';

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

    public function __construct(?MasterDataModel $master = null)
    {
        $this->master = $master ?? new MasterDataModel();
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

        if (!Helper::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helper::flash('error', 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
            Helper::redirect($this->redirectFor((string) ($_POST['action'] ?? '')));
        }

        $action = (string) ($_POST['action'] ?? '');

        try {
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

    /**
     * Halaman asal aksi untuk redirect Post/Redirect/Get.
     *
     * Diperluas seiring bertambahnya modul Admin (menghindari
     * hardcode satu halaman di banyak titik).
     */
    private function redirectFor(string $action): string
    {
        if (str_contains($action, 'location')) {
            return '/pages/admin/lokasi.php';
        }

        return str_contains($action, 'category') || str_contains($action, 'facility_type')
            ? '/pages/admin/kategori.php'
            : '/pages/admin/dashboard.php';
    }
}
