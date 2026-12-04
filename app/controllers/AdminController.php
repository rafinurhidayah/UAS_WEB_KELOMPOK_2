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

    /**
     * Halaman asal aksi untuk redirect Post/Redirect/Get.
     *
     * Diperluas seiring bertambahnya modul Admin (menghindari
     * hardcode satu halaman di banyak titik).
     */
    private function redirectFor(string $action): string
    {
        return str_contains($action, 'category')
            ? '/pages/admin/kategori.php'
            : '/pages/admin/dashboard.php';
    }
}
