<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Helper.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Uploader.php';
require_once __DIR__ . '/../models/FacilityItemModel.php';
require_once __DIR__ . '/../models/ReportModel.php';

/**
 * Controller untuk modul Mahasiswa.
 *
 * Handle: create_report
 * - Validasi input & CSRF
 * - Upload bukti foto (Uploader)
 * - Simpan laporan (ReportModel::create)
 * - PRG + flash
 */
final class MahasiswaController
{
    private FacilityItemModel $facilityModel;
    private ReportModel $reportModel;

    private ?string $redirectTarget = null;

    public function __construct(
        ?FacilityItemModel $facilityModel = null,
        ?ReportModel $reportModel = null
    ) {
        $this->facilityModel = $facilityModel ?? new FacilityItemModel();
        $this->reportModel = $reportModel ?? new ReportModel();
    }

    /**
     * Entry point untuk request POST.
     *
     * @return void
     */
    public function handle(): void
    {
        // Hanya terima POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect(BASE_URL . '/pages/mahasiswa/daftar-fasilitas.php');
            return;
        }

        // RBAC: hanya Mahasiswa
        Auth::guard([ROLE_MAHASISWA]);

        // Validasi redirectTarget aman (Allowlist)
        // Hanya gunakan return_to dari POST jika redirectTarget belum ditetapkan
        // oleh action handler (untuk mencegah open redirect).
        $allowed = [
            BASE_URL . '/pages/mahasiswa/buat-laporan.php',
            BASE_URL . '/pages/mahasiswa/daftar-fasilitas.php',
        ];
        $returnTo = $_POST['return_to'] ?? '';
        if (is_string($returnTo) && !isset($this->redirectTarget) && in_array($returnTo, $allowed, true)) {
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
                'create_report' => $this->createReport(),
                default => $this->badAction(),
            };
        } catch (PDOException $exception) {
            error_log('[MAHASISWA] ' . $exception->getMessage());
            Helper::flash('error', 'Operasi gagal karena gangguan sistem. Silakan coba lagi.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            Helper::flash('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('[MAHASISWA] ' . $exception->getMessage());
            Helper::flash('error', 'Terjadi kesalahan. Silakan coba lagi.');
        }

        Helper::redirect($this->redirectFor($action));
    }

    /**
     * Aksi membuat laporan kerusakan.
     *
     * @return void
     */
    private function createReport(): void
    {
        // Validasi input
        $idBarang = $this->validateIdBarang();
        $deskripsi = $this->validateDeskripsi();
        $prioritas = $this->validatePrioritas();

        // Validasi barang: harus aktif & dapat id_lokasi
        $facility = $this->facilityModel->find($idBarang);
        if ($facility === null) {
            Helper::flash('error', 'Barang tidak ditemukan.');
            $this->redirectBack();
            return;
        }

        if ((int) $facility['status_aktif'] !== 1) {
            Helper::flash('error', 'Barang tidak aktif, tidak dapat dilaporkan.');
            $this->redirectBack();
            return;
        }

        // Upload foto bukti (opsional, max 5 file)
        $photoPaths = [];
        if (!empty($_FILES['foto']['name'][0])) {
            try {
                $photoPaths = Uploader::storeMany($_FILES['foto']);
            } catch (Throwable $e) {
                Helper::flash('error', 'Upload gagal: ' . $e->getMessage());
                $this->redirectBack();
                return;
            }
        }

        // Siapkan data laporan
        $idMahasiswa = Auth::id();
        $idLokasi = (int) $facility['id_lokasi'];

        $reportData = [
            'id_pelapor'  => $idMahasiswa,
            'id_barang'   => $idBarang,
            'id_lokasi'   => $idLokasi,
            'deskripsi'   => $deskripsi,
            'prioritas'   => $prioritas,
        ];

        // Simpan laporan (ReportModel::create generates kode_laporan internally)
        try {
            $this->reportModel->create($reportData, $photoPaths);
            Helper::flash('success', 'Laporan berhasil dikirim.');
        } catch (Throwable $e) {
            // Hapus foto yang sudah terupload jika gagal simpan laporan
            foreach ($photoPaths as $path) {
                Uploader::delete($path);
            }
            Helper::flash('error', 'Gagal menyimpan laporan: ' . $e->getMessage());
            $this->redirectBack();
            return;
        }

        // PRG: redirect ke riwayat laporan
        $this->redirectTarget = BASE_URL . '/pages/mahasiswa/riwayat-laporan.php';
    }

    /**
     * Validasi id_barang.
     *
     * @return int
     */
    private function validateIdBarang(): int
    {
        $raw = $_POST['id_barang'] ?? '';
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false || $id === null) {
            Helper::flash('error', 'Barang wajib dipilih.');
            $this->redirectBack();
        }

        return $id;
    }

    /**
     * Validasi deskripsi.
     *
     * @return string
     */
    private function validateDeskripsi(): string
    {
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));

        if ($deskripsi === '') {
            Helper::flash('error', 'Deskripsi kerusakan wajib diisi.');
            $this->redirectBack();
        }

        if (mb_strlen($deskripsi) > 1000) {
            Helper::flash('error', 'Deskripsi maksimal 1000 karakter.');
            $this->redirectBack();
        }

        return $deskripsi;
    }

    /**
     * Validasi prioritas.
     *
     * @return string
     */
    private function validatePrioritas(): string
    {
        $prioritas = (string) ($_POST['prioritas'] ?? '');
        if (!in_array($prioritas, PRIORITAS_LIST, true)) {
            Helper::flash('error', 'Prioritas tidak valid.');
            $this->redirectBack();
        }
        return $prioritas;
    }

    /**
     * Handle action tidak dikenal.
     *
     * @return void
     */
    private function badAction(): void
    {
        Helper::flash('error', 'Aksi tidak valid.');
        $this->redirectBack();
    }

    /**
     * Redirect kembali ke halaman buat laporan dengan return_to.
     *
     * @return void
     */
    private function redirectBack(): void
    {
        $returnTo = $_POST['return_to'] ?? '';
        $allowed = [
            BASE_URL . '/pages/mahasiswa/buat-laporan.php',
            BASE_URL . '/pages/mahasiswa/daftar-fasilitas.php',
        ];

        $target = in_array($returnTo, $allowed, true) ? $returnTo : BASE_URL . '/pages/mahasiswa/buat-laporan.php';
        Helper::redirect($target);
    }

    private function redirectFor(string $action): string
    {
        if ($this->redirectTarget !== null) {
            return $this->redirectTarget;
        }

        return BASE_URL . '/pages/mahasiswa/buat-laporan.php';
    }
}