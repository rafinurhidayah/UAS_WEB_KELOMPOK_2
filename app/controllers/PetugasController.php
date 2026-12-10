<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Helper.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/MasterDataModel.php';
require_once __DIR__ . '/../models/FacilityItemModel.php';
require_once __DIR__ . '/../models/ReportModel.php';

/**
 * Handler aksi POST modul Petugas.
 *
 * Entry point tunggal handle(): setiap permintaan melewati
 * Auth::guard([ROLE_PETUGAS]) dan verifikasi CSRF sebelum dispatch ke
 * aksi berdasarkan $_POST['action']. Semua operasi tulis berakhir
 * dengan flash + redirect (Post/Redirect/Get).
 *
 * Validasi bisnis (panjang, duplikasi, kondisi valid) dilakukan oleh model
 * melalui InvalidArgumentException / RuntimeException, sehingga aksi di
 * controller cukup meneruskan input dan menangkap pengecualiannya.
 */
final class PetugasController
{
    private MasterDataModel $master;
    private FacilityItemModel $items;
    private ReportModel $reports;
    private ?string $redirectTarget = null;

    public function __construct(
        ?MasterDataModel $master = null,
        ?FacilityItemModel $items = null,
        ?ReportModel $reports = null
    ) {
        $this->master = $master ?? new MasterDataModel();
        $this->items = $items ?? new FacilityItemModel();
        $this->reports = $reports ?? new ReportModel();
    }

    /**
     * Dispatch seluruh aksi POST modul Petugas.
     */
    public function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('/pages/petugas/data-barang.php');
        }

        Auth::guard([ROLE_PETUGAS]);

        // Validasi redirectTarget aman (Allowlist)
        // Hanya gunakan return_to dari POST jika redirectTarget belum ditetapkan
        // oleh action handler.
        $allowed = [
            '/pages/petugas/data-barang.php',
            '/pages/petugas/dashboard.php',
            '/pages/petugas/detail-laporan.php',
            '/pages/petugas/daftar-laporan.php',
        ];
        $returnTo = $_POST['return_to'] ?? '';
        if (is_string($returnTo) && !isset($this->redirectTarget) && in_array($returnTo, $allowed, true)) {
            $this->redirectTarget = $returnTo;
        }

        $actionRaw = $_POST['action'] ?? '';
        $action = is_string($actionRaw) ? $actionRaw : '';

        try {
            // Validasi CSRF sebelum dispatch action
            $csrfToken = $_POST['csrf_token'] ?? null;
            if (!is_string($csrfToken)) {
                throw new RuntimeException('Token CSRF tidak valid.');
            }
            Helper::requireCsrf($csrfToken);

            match ($action) {
                'store_item'         => $this->storeItem(),
                'update_item'        => $this->updateItem(),
                'update_kondisi'     => $this->updateKondisi(),
                'toggle_item_status' => $this->toggleItemStatus(),
                'update_status'      => $this->updateStatus(),
                default              => throw new InvalidArgumentException('Aksi tidak dikenal.'),
            };
        } catch (PDOException $exception) {
            error_log('[PETUGAS] ' . $exception->getMessage());
            Helper::flash('error', 'Operasi gagal karena gangguan sistem. Silakan coba lagi.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            Helper::flash('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('[PETUGAS] ' . $exception->getMessage());
            Helper::flash('error', 'Terjadi kesalahan. Silakan coba lagi.');
        }

        Helper::redirect($this->redirectFor($action));
    }

    // =================================================================
    // Barang fasilitas (Create / Update / Kondisi / Status)
    // =================================================================

    private function storeItem(): void
    {
        $idKategori = $this->postInt('id_kategori');
        $idJenis = $this->postInt('id_jenis');
        $idLokasi = $this->postInt('id_lokasi');
        $kodeBarang = $this->postString('kode_barang');
        $namaLabel = $this->postString('nama_label');
        $kondisi = $this->postString('kondisi', KONDISI_BAIK);

        if ($idKategori <= 0 || $idJenis <= 0 || $idLokasi <= 0) {
            throw new InvalidArgumentException('Kategori, jenis fasilitas, dan lokasi wajib dipilih.');
        }

        $jenis = $this->master->findFacilityType($idJenis);
        if ($jenis === null || (int) ($jenis['id_kategori'] ?? 0) !== $idKategori) {
            throw new InvalidArgumentException('Jenis fasilitas tidak valid untuk kategori yang dipilih.');
        }

        if ($kodeBarang === '' || $namaLabel === '') {
            throw new InvalidArgumentException('Kode barang dan nama label wajib diisi.');
        }

        if (strlen($kodeBarang) > 20) {
            throw new InvalidArgumentException('Kode barang maksimal 20 karakter.');
        }

        if (strlen($namaLabel) > 120) {
            throw new InvalidArgumentException('Nama label maksimal 120 karakter.');
        }

        if (!in_array($kondisi, KONDISI_LIST, true)) {
            throw new InvalidArgumentException('Kondisi fasilitas tidak valid.');
        }

        if ($this->items->kodeExists($kodeBarang)) {
            throw new InvalidArgumentException('Kode barang sudah digunakan.');
        }

        $createdBy = Auth::id();
        if ($createdBy === null) {
            throw new RuntimeException('User petugas tidak valid.');
        }

        $this->items->create([
            'id_kategori'  => $idKategori,
            'id_jenis'     => $idJenis,
            'id_lokasi'    => $idLokasi,
            'kode_barang'  => $kodeBarang,
            'nama_label'   => $namaLabel,
            'kondisi'      => $kondisi,
            'status_aktif' => 1,
            'created_by'   => $createdBy,
        ]);

        Helper::flash('success', 'Barang berhasil ditambahkan.');
    }

    private function updateItem(): void
    {
        $id = $this->itemId();

        $item = $this->items->find($id);
        if ($item === null) {
            throw new InvalidArgumentException('Barang tidak ditemukan.');
        }

        $idKategori = $this->postInt('id_kategori');
        $idJenis = $this->postInt('id_jenis');
        $idLokasi = $this->postInt('id_lokasi');
        $kodeBarang = $this->postString('kode_barang');
        $namaLabel = $this->postString('nama_label');
        $kondisi = $this->postString('kondisi', KONDISI_BAIK);

        if ($idKategori <= 0 || $idJenis <= 0 || $idLokasi <= 0) {
            throw new InvalidArgumentException('Kategori, jenis fasilitas, dan lokasi wajib dipilih.');
        }

        $jenis = $this->master->findFacilityType($idJenis);
        if ($jenis === null || (int) ($jenis['id_kategori'] ?? 0) !== $idKategori) {
            throw new InvalidArgumentException('Jenis fasilitas tidak valid untuk kategori yang dipilih.');
        }

        if ($kodeBarang === '' || $namaLabel === '') {
            throw new InvalidArgumentException('Kode barang dan nama label wajib diisi.');
        }

        if (strlen($kodeBarang) > 20) {
            throw new InvalidArgumentException('Kode barang maksimal 20 karakter.');
        }

        if (strlen($namaLabel) > 120) {
            throw new InvalidArgumentException('Nama label maksimal 120 karakter.');
        }

        if (!in_array($kondisi, KONDISI_LIST, true)) {
            throw new InvalidArgumentException('Kondisi fasilitas tidak valid.');
        }

        if ($this->items->kodeExists($kodeBarang, $id)) {
            throw new InvalidArgumentException('Kode barang sudah digunakan.');
        }

        $this->items->update($id, [
            'id_kategori' => $idKategori,
            'id_jenis'    => $idJenis,
            'id_lokasi'   => $idLokasi,
            'kode_barang' => $kodeBarang,
            'nama_label'  => $namaLabel,
            'kondisi'     => $kondisi,
        ]);

        Helper::flash('success', 'Barang berhasil diperbarui.');
    }

    private function updateKondisi(): void
    {
        $id = $this->itemId();

        $item = $this->items->find($id);
        if ($item === null) {
            throw new InvalidArgumentException('Barang tidak ditemukan.');
        }

        $kondisi = $this->postString('kondisi');
        if (!in_array($kondisi, KONDISI_LIST, true)) {
            throw new InvalidArgumentException('Kondisi fasilitas tidak valid.');
        }

        $this->items->updateKondisi($id, $kondisi);

        Helper::flash('success', 'Kondisi barang berhasil diperbarui.');
    }

    private function toggleItemStatus(): void
    {
        $id = $this->itemId();

        $item = $this->items->find($id);
        if ($item === null) {
            throw new InvalidArgumentException('Barang tidak ditemukan.');
        }

        $newStatus = !((bool) ($item['status_aktif'] ?? 0));
        $this->items->setStatus($id, $newStatus);

        $label = (string) ($item['kode_barang'] ?? $item['nama_label'] ?? "ID $id");
        Helper::flash('success', $newStatus
            ? "Barang $label diaktifkan."
            : "Barang $label dinonaktifkan.");
    }

    /**
     * Update status laporan dengan validasi STATUS_LAPORAN_FLOW.
     * Wajib catatan jika status baru = 'Ditolak'.
     */
    private function updateStatus(): void
    {
        $idLaporan = $this->postInt('id_laporan');
        if ($idLaporan <= 0) {
            throw new InvalidArgumentException('ID laporan tidak valid.');
        }

        $statusBaru = $this->postString('status');
        if (!in_array($statusBaru, STATUS_LAPORAN_LIST, true)) {
            throw new InvalidArgumentException('Status laporan tidak valid.');
        }

        // Ambil laporan saat ini untuk validasi flow
        $report = $this->reports->find($idLaporan);
        if ($report === null) {
            throw new InvalidArgumentException('Laporan tidak ditemukan.');
        }

        $statusSaatIni = (string) $report['status_laporan'];

        // Cek apakah transisi diizinkan oleh STATUS_LAPORAN_FLOW
        $allowedTransitions = STATUS_LAPORAN_FLOW[$statusSaatIni] ?? [];
        if (!in_array($statusBaru, $allowedTransitions, true)) {
            throw new InvalidArgumentException(
                "Transisi status dari '$statusSaatIni' ke '$statusBaru' tidak diizinkan."
            );
        }

        // Wajib catatan jika status baru = Ditolak
        $catatan = $this->postString('catatan');
        if ($statusBaru === STATUS_LAPORAN_DITOLAK && $catatan === '') {
            throw new InvalidArgumentException('Catatan wajib diisi ketika menolak laporan.');
        }

        $idUser = Auth::id();
        if ($idUser === null) {
            throw new RuntimeException('User petugas tidak valid.');
        }

        // Update status via ReportModel (transaction-safe)
        $this->reports->updateStatus($idLaporan, $statusBaru, $idUser, $catatan);

        Helper::flash('success', "Status laporan berhasil diubah menjadi '$statusBaru'.");

        // Set redirect target ke detail laporan
        $this->redirectTarget = "/pages/petugas/detail-laporan.php?id=$idLaporan";
    }

    // =================================================================
    // Helper validasi input
    // =================================================================

    /**
     * Membaca dan memvalidasi input string POST secara ketat (menolak array, objek, non-scalar).
     * Sama seperti AdminController::postString().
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

    /**
     * Membaca input integer POST secara ketat. Nilai tidak valid menghasilkan 0
     * agar ditangani validasi pemanggil; array/objek ditolak sebagai format tidak valid.
     */
    private function postInt(string $key): int
    {
        if (!isset($_POST[$key])) {
            return 0;
        }

        $value = $_POST[$key];

        if (is_array($value) || is_object($value) || is_resource($value) || is_bool($value)) {
            throw new InvalidArgumentException('Format input tidak valid.');
        }

        $int = filter_var($value, FILTER_VALIDATE_INT);

        return $int === false ? 0 : $int;
    }

    /**
     * Validasi ID barang dari POST: wajib angka positif.
     */
    private function itemId(): int
    {
        $raw = $_POST['id_barang'] ?? '';
        if (is_array($raw) || is_object($raw)) {
            throw new InvalidArgumentException('ID barang tidak valid.');
        }
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false || $id === null) {
            throw new InvalidArgumentException('ID barang tidak valid.');
        }

        return $id;
    }

    /**
     * Halaman asal aksi untuk redirect Post/Redirect/Get.
     */
    private function redirectFor(string $action): string
    {
        if ($this->redirectTarget !== null) {
            return $this->redirectTarget;
        }

        if (str_contains($action, 'item')) {
            return '/pages/petugas/data-barang.php';
        }

        if ($action === 'update_status') {
            return '/pages/petugas/daftar-laporan.php';
        }

        return '/pages/petugas/dashboard.php';
    }

    /**
     * Data untuk halaman data-barang (list + filter + pagination).
     * Dipanggil dari view (data-barang.php) saat GET.
     */
    public static function getDataBarang(array $filters = []): array
    {
        $itemsModel = new FacilityItemModel();
        $masterModel = new MasterDataModel();

        $limit = 10;
        $offset = 0;

        $pageRaw = $_GET['page'] ?? 1;
        $page = is_scalar($pageRaw) ? (int) $pageRaw : 1;
        if ($page < 1) {
            $page = 1;
        }
        $offset = ($page - 1) * $limit;

        $items = $itemsModel->all(array_merge($filters, [
            'limit'  => $limit,
            'offset' => $offset,
        ]));

        $total = $itemsModel->countAll($filters);

        // Data untuk dropdown filter
        $categories = $masterModel->allCategories(true);
        $locations  = $masterModel->allLocations(true);

        return [
            'items'        => $items,
            'page'         => $page,
            'total'        => $total,
            'total_pages'  => (int) ceil($total / $limit),
            'filters'      => $filters,
            'categories'   => $categories,
            'locations'    => $locations,
        ];
    }
}