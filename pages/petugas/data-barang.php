<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/controllers/PetugasController.php';
require_once __DIR__ . '/../../app/models/FacilityItemModel.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/core/Helper.php';
require_once __DIR__ . '/../../app/config/Constants.php';

// Handle POST requests (create, update, kondisi, toggle status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new PetugasController())->handle();
}

// RBAC - hanya Petugas
$currentUser = Auth::guard([ROLE_PETUGAS]);

$pageTitle = 'Data Barang';
$activeMenu = 'data-barang';

// Load data untuk halaman (GET)
// Normalisasi filter: tolak nilai array/objek, validasi kondisi & status (selaras Admin).
$searchRaw = $_GET['search'] ?? '';
$searchFilter = is_scalar($searchRaw) ? trim((string) $searchRaw) : '';
if (strlen($searchFilter) > 120) {
    $searchFilter = substr($searchFilter, 0, 120);
}

$kategoriRaw = $_GET['kategori'] ?? '';
$kategoriFilterId = is_scalar($kategoriRaw) ? (int) $kategoriRaw : 0;

$kondisiRaw = $_GET['kondisi'] ?? '';
$kondisiFilter = is_scalar($kondisiRaw) && in_array((string) $kondisiRaw, KONDISI_LIST, true)
    ? (string) $kondisiRaw
    : '';

$statusRaw = $_GET['status'] ?? '';
$statusFilter = in_array($statusRaw, ['0', '1'], true) ? (string) $statusRaw : '';

$idLokasiRaw = $_GET['id_lokasi'] ?? '';
$idLokasiFilter = is_scalar($idLokasiRaw) ? (int) $idLokasiRaw : 0;

$filters = [
    'search'       => $searchFilter,
    'id_kategori'  => $kategoriFilterId > 0 ? $kategoriFilterId : '',
    'id_lokasi'    => $idLokasiFilter > 0 ? $idLokasiFilter : '',
    'kondisi'      => $kondisiFilter,
    'status_aktif' => $statusFilter,
];

// Hapus filter kosong
$filters = array_filter($filters, fn($v) => $v !== '' && $v !== null);

$data = PetugasController::getDataBarang($filters);

// Flash messages
$flashes = Helper::allFlash();

// Helper untuk badge kondisi (mapping seperti Admin)
$kondisiBadgeMap = [
    KONDISI_BAIK   => 'baik',
    KONDISI_RINGAN => 'cukup',
    KONDISI_BERAT  => 'buruk',
];

// Data untuk dropdown dan modal
$masterModel = new MasterDataModel();
$categoris = $masterModel->allCategories(true);
$allLocations = $masterModel->allLocations(true);

$allTypes = $masterModel->allFacilityTypes();
$typesByCategory = [];
foreach ($allTypes as $type) {
    $typesByCategory[(int) $type['id_kategori']][] = $type;
}

$editItem = null;
$editItemId = (int) ($_GET['edit'] ?? 0);
if ($editItemId > 0) {
    $itemModel = new FacilityItemModel();
    $editItem = $itemModel->find($editItemId);
    if ($editItem === null) {
        Helper::flash('error', 'Barang yang akan diedit tidak ditemukan.');
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Helper::e($pageTitle) ?> | SIPERUSAK</title>
<meta name="description" content="Kelola identitas, lokasi penempatan, dan kondisi barang fasilitas.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../../assets/css/style.css') ?>">
</head>
<body data-page="data-barang" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Data Barang</h1><p class="secondary">Kelola identitas, lokasi penempatan, dan kondisi barang fasilitas.</p></div>
      <button type="button" class="btn btn-primary" id="btn-tambah-barang"><span class="material-symbols-rounded" aria-hidden="true">add</span> Tambah Barang</button>
    </div>

    <?php if ($flashes !== []): ?>
      <div class="stack-sm">
        <?php foreach ($flashes as $flash): ?>
          <?php
            $flashType = in_array(($flash['type'] ?? 'info'), ['success', 'error', 'info'], true)
                ? $flash['type']
                : 'info';
          ?>
          <div class="note <?= $flashType ?>" role="alert">
            <span class="material-symbols-rounded" aria-hidden="true"><?= $flashType === 'error' ? 'error' : ($flashType === 'success' ? 'check_circle' : 'info') ?></span>
            <span><?= Helper::e($flash['message'] ?? '') ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <section class="filter-card">
      <form method="GET" class="filter-grid">
        <div class="field field--search">
          <label for="search">Cari Barang</label>
          <svg viewBox="0 0 24 24" stroke="1.75" stroke-linecap="round" stroke-linejoin="round" width="18px" height="18px" xmlns="http://www.w3.org/2000/svg"><path d="M21 21l-4.35-4.35m.75-4.65a7 7 0 1 0-14 0 7 7 0 0 0 14 0Z" fill="none"/></svg>
          <input type="text" id="search" name="search" value="<?= Helper::e($searchFilter) ?>" placeholder="Kode, nama, gedung, ruangan..." maxlength="120" autocomplete="off">
        </div>
        <div class="field">
          <label for="kategori">Kategori</label>
          <div class="select-wrap">
            <select id="kategori" name="kategori">
              <option value="">Semua Kategori</option>
              <?php foreach ($categoris as $cat): ?>
              <option value="<?= (int) $cat['id_kategori'] ?>" <?= $kategoriFilterId === (int) $cat['id_kategori'] ? 'selected' : '' ?>><?= Helper::e($cat['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
            <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>
        <div class="field">
          <label for="kondisi">Kondisi</label>
          <div class="select-wrap">
            <select id="kondisi" name="kondisi">
              <option value="">Semua Kondisi</option>
              <?php foreach (KONDISI_LIST as $k): ?>
              <option value="<?= Helper::e($k) ?>" <?= $kondisiFilter === $k ? 'selected' : '' ?>><?= Helper::e($k) ?></option>
              <?php endforeach; ?>
            </select>
            <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>
        <div class="field">
          <label for="status">Status</label>
          <div class="select-wrap">
            <select id="status" name="status">
              <option value="">Semua Status</option>
              <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>Aktif</option>
              <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
            <svg class="select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>
        <div class="filter-actions flex-between">
          <button type="submit" class="btn btn-primary">Terapkan Filter</button>
          <a href="?page=1" class="filter-btn" <?= ($searchFilter === '' && $kategoriFilterId === 0 && $kondisiFilter === '' && $statusFilter === '') ? 'data-disabled' : '' ?>>Reset</a>
        </div>
      </form>
      <div class="active-filters">
        <?php if ($searchFilter !== '' || $kategoriFilterId > 0 || $kondisiFilter !== '' || $statusFilter !== ''): ?>
        <?php if ($searchFilter !== ''): ?>
        <span class="filter-chip">Cari: <?= Helper::e($searchFilter) ?></span>
        <?php endif; ?>
        <?php if ($kategoriFilterId > 0): ?>
        <?php foreach ($categoris as $cat): ?>
          <?php if ($kategoriFilterId === (int) $cat['id_kategori']): ?>
          <span class="filter-chip">Kategori: <?= Helper::e($cat['nama_kategori']) ?></span>
          <?php endif; ?>
        <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($kondisiFilter !== ''): ?>
        <span class="filter-chip">Kondisi: <?= Helper::e($kondisiFilter) ?></span>
        <?php endif; ?>
        <?php if ($statusFilter !== ''): ?>
        <span class="filter-chip">Status: <?= Helper::e($statusFilter === '1' ? 'Aktif' : 'Nonaktif') ?></span>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </section>

    <section class="card flush">
      <div class="card-head">
        <div class="titles">
          <h2 class="t-headline-sm">Daftar Barang</h2>
          <span class="t-label-md secondary"><?= number_format($data['total'], 0, ',', '.') ?> data</span>
        </div>
      </div>
      <div class="table-wrap">
        <table id="tbl-data-barang" class="min-w-960">
          <thead>
            <tr>
              <th scope="col">Kode Barang</th>
              <th scope="col">Nama Barang</th>
              <th scope="col">Kategori</th>
              <th scope="col">Jenis Fasilitas</th>
              <th scope="col">Kondisi</th>
              <th scope="col">Gedung / Ruangan</th>
              <th scope="col">Status</th>
              <th scope="col">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!is_array($data['items']) || $data['items'] === []): ?>
            <tr class="empty-row" data-empty><td colspan="8">Belum ada data barang yang cocok.</td></tr>
            <?php else: ?>
            <?php foreach ($data['items'] as $item):
              $isActive = (int) ($item['status_aktif'] ?? 1) === 1;
              $statusClass = $isActive ? 'aktif' : 'nonaktif';
              $statusText = $isActive ? 'Aktif' : 'Nonaktif';
              $kondisi = (string) ($item['kondisi'] ?? '');
              $badgeClass = $kondisiBadgeMap[$kondisi] ?? '';
              $idBarang = (int) $item['id_barang'];
              $editUrl = 'data-barang.php?edit=' . $idBarang . '&page=' . (int) $data['page'];
              if ($searchFilter !== '') {
                $editUrl .= '&search=' . urlencode($searchFilter);
              }
              if ($kategoriFilterId > 0) {
                $editUrl .= '&kategori=' . $kategoriFilterId;
              }
              if ($kondisiFilter !== '') {
                $editUrl .= '&kondisi=' . urlencode($kondisiFilter);
              }
              if ($statusFilter !== '') {
                $editUrl .= '&status=' . urlencode($statusFilter);
              }
            ?>
            <tr data-item
                data-id="<?= $idBarang ?>"
                data-id-kategori="<?= (int) ($item['id_kategori'] ?? 0) ?>"
                data-id-jenis="<?= (int) ($item['id_jenis'] ?? 0) ?>"
                data-id-lokasi="<?= (int) ($item['id_lokasi'] ?? 0) ?>"
                data-kode-barang="<?= Helper::e($item['kode_barang'] ?? '') ?>"
                data-nama-label="<?= Helper::e($item['nama_label'] ?? '') ?>"
                data-kondisi="<?= Helper::e($kondisi) ?>"
                data-status="<?= $isActive ? 1 : 0 ?>">
              <td><?= Helper::e($item['kode_barang'] ?? '-') ?></td>
              <td><?= Helper::e($item['nama_label'] ?? '-') ?></td>
              <td><?= Helper::e($item['nama_kategori'] ?? '-') ?></td>
              <td><?= Helper::e($item['nama_fasilitas'] ?? '-') ?></td>
              <td><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($kondisi) ?></span></td>
              <td>
                <?php if (!empty($item['gedung']) || !empty($item['nama_ruangan'])): ?>
                  <span class="row-text"><?= Helper::e($item['gedung'] ?? '-') ?></span>
                  <span class="row-text muted">/ <?= Helper::e($item['nama_ruangan'] ?? '-') ?></span>
                <?php else: ?>
                  -
                <?php endif; ?>
              </td>
              <td><span class="badge <?= Helper::e($statusClass) ?>"><?= Helper::e($statusText) ?></span></td>
              <td>
                <a class="icon-btn" href="<?= Helper::e($editUrl) ?>" title="Edit"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a>
                <form method="POST" class="inline-form" data-confirm-form style="display:inline;">
                  <?= Helper::csrfField() ?>
                  <input type="hidden" name="action" value="toggle_item_status">
                  <input type="hidden" name="id_barang" value="<?= $idBarang ?>">
                  <input type="hidden" name="return_to" value="/pages/petugas/data-barang.php">
                  <button type="submit" class="icon-btn btn-toggle-status"
                    data-confirm="Barang <?= Helper::e($item['kode_barang']) ?> akan <?= $isActive ? 'dinonaktifkan' : 'diaktifkan' ?> dan <?= $isActive ? 'tidak akan muncul lagi di pilihan laporan mahasiswa' : 'akan muncul di pilihan laporan mahasiswa' ?>."
                    data-confirm-title="<?= $isActive ? 'Nonaktifkan barang?' : 'Aktifkan barang?' ?>"
                    data-done="Barang <?= Helper::e($item['kode_barang']) ?> <?= $isActive ? 'dinonaktifkan' : 'diaktifkan' ?>."
                    aria-label="<?= $isActive ? 'Nonaktifkan barang' : 'Aktifkan barang' ?>"
                    title="<?= $isActive ? 'Nonaktifkan barang' : 'Aktifkan barang' ?>">
                    <span class="material-symbols-rounded" aria-hidden="true"><?= $isActive ? 'block' : 'check_circle' ?></span>
                  </button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($data['total_pages'] > 1): ?>
      <div class="pager">
        <span class="t-caption muted">Halaman <?= $data['page'] ?> dari <?= $data['total_pages'] ?></span>
        <div class="pages">
          <?php
          $searchVal = $searchFilter;
          $kategoriVal = $kategoriFilterId;
          $kondisiVal = $kondisiFilter;
          $statusVal = $statusFilter !== '' ? $statusFilter : null;

          $baseParams = [];
          if ($searchVal !== '') $baseParams['search'] = $searchVal;
          if ($kategoriVal > 0) $baseParams['kategori'] = $kategoriVal;
          if ($kondisiVal !== '') $baseParams['kondisi'] = $kondisiVal;
          if ($statusVal !== null) $baseParams['status'] = $statusVal;
          ?>
          <?php for ($i = 1; $i <= $data['total_pages']; $i++): ?>
          <a href="<?= Helper::e('?page=' . $i . ($baseParams !== [] ? '&' . http_build_query($baseParams) : '')) ?>" class="page-btn<?= $i == $data['page'] ? ' active' : '' ?>"><?= $i ?></a>
          <?php endfor; ?>
        </div>
      </div>
      <?php endif; ?>
    </section>

    <dialog id="modal-tambah-barang" class="modal" aria-labelledby="modal-tambah-title">
      <form method="post" action="data-barang.php" id="form-tambah-barang" novalidate>
        <h3 id="modal-tambah-title">Tambah Barang Baru</h3>
        <?= Helper::csrfField() ?>
        <input type="hidden" name="action" value="store_item">
        <input type="hidden" name="return_to" value="/pages/petugas/data-barang.php">
        <div class="grid-2">
          <div class="field">
            <label for="t-kode-barang">Kode Barang</label>
            <input class="input" id="t-kode-barang" name="kode_barang" type="text" placeholder="mis. KOM-001" required maxlength="20">
          </div>
          <div class="field">
            <label for="t-nama-label">Nama Barang</label>
            <input class="input" id="t-nama-label" name="nama_label" type="text" placeholder="Nama lengkap barang" required maxlength="120">
          </div>
          <div class="field">
            <label for="t-kategori">Kategori</label>
            <select class="select" id="t-kategori" name="id_kategori" required>
              <option value="">Pilih kategori</option>
              <?php foreach ($categoris as $cat): ?>
                <option value="<?= (int) $cat['id_kategori'] ?>"><?= Helper::e($cat['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="t-jenis-fasilitas">Jenis Fasilitas</label>
            <select class="select" id="t-jenis-fasilitas" name="id_jenis" required>
              <option value="">Pilih jenis fasilitas</option>
            </select>
          </div>
          <div class="field">
            <label for="t-kondisi">Kondisi</label>
            <select class="select" id="t-kondisi" name="kondisi" required>
              <?php foreach (KONDISI_LIST as $k): ?>
                <option value="<?= Helper::e($k) ?>" <?= $k === KONDISI_BAIK ? 'selected' : '' ?>><?= Helper::e($k) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="t-id-lokasi">Lokasi</label>
            <select class="select" id="t-id-lokasi" name="id_lokasi" required>
              <option value="">Pilih lokasi</option>
              <?php foreach ($allLocations as $loc): ?>
                <option value="<?= (int) $loc['id_lokasi'] ?>">
                  <?= Helper::e($loc['gedung'] ?? '-') ?> · Lantai <?= Helper::e($loc['lantai'] ?? '-') ?> · <?= Helper::e($loc['nama_ruangan'] ?? '-') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-actions">
          <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </dialog>

    <dialog id="modal-edit-barang" class="modal" aria-labelledby="modal-edit-title">
      <form method="post" action="data-barang.php" id="form-edit-barang" novalidate>
        <h3 id="modal-edit-title">Edit Barang</h3>
        <?= Helper::csrfField() ?>
        <input type="hidden" name="action" value="update_item">
        <input type="hidden" name="id_barang" id="e-id-barang">
        <input type="hidden" name="return_to" value="/pages/petugas/data-barang.php">
        <div class="grid-2">
          <div class="field">
            <label for="e-kode-barang">Kode Barang</label>
            <input class="input" id="e-kode-barang" name="kode_barang" type="text" placeholder="Kode barang" required maxlength="20">
          </div>
          <div class="field">
            <label for="e-nama-label">Nama Barang</label>
            <input class="input" id="e-nama-label" name="nama_label" type="text" placeholder="Nama barang" required maxlength="120">
          </div>
          <div class="field">
            <label for="e-kategori">Kategori</label>
            <select class="select" id="e-kategori" name="id_kategori" required>
              <option value="">Pilih kategori</option>
              <?php foreach ($categoris as $cat): ?>
                <option value="<?= (int) $cat['id_kategori'] ?>"><?= Helper::e($cat['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="e-jenis-fasilitas">Jenis Fasilitas</label>
            <select class="select" id="e-jenis-fasilitas" name="id_jenis" required>
              <option value="">Pilih jenis fasilitas</option>
            </select>
          </div>
          <div class="field">
            <label for="e-kondisi">Kondisi</label>
            <select class="select" id="e-kondisi" name="kondisi" required>
              <?php foreach (KONDISI_LIST as $k): ?>
                <option value="<?= Helper::e($k) ?>"><?= Helper::e($k) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="e-id-lokasi">Lokasi</label>
            <select class="select" id="e-id-lokasi" name="id_lokasi" required>
              <option value="">Pilih lokasi</option>
              <?php foreach ($allLocations as $loc): ?>
                <option value="<?= (int) $loc['id_lokasi'] ?>">
                  <?= Helper::e($loc['gedung'] ?? '-') ?> · Lantai <?= Helper::e($loc['lantai'] ?? '-') ?> · <?= Helper::e($loc['nama_ruangan'] ?? '-') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-actions">
          <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </dialog>

    <dialog id="confirm-dialog" aria-labelledby="dlg-title">
      <h3 id="dlg-title" data-dialog-title>Konfirmasi tindakan</h3>
      <p data-dialog-text></p>
      <div class="form-actions">
        <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
        <button type="button" class="btn btn-danger" data-dialog-ok data-dialog-ok-label>Ya, lanjutkan</button>
      </div>
    </dialog>

  </main>
</div>
</div>

<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const categoris = <?= json_encode($categoris, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const typesByCategory = <?= json_encode($typesByCategory, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const allLocations = <?= json_encode($allLocations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

  const kategoriSelects = document.querySelectorAll('.select');
  kategoriSelects.forEach(function(select) {
    if (select.id === 't-kategori' || select.id === 'e-kategori') {
      select.addEventListener('change', function() {
        const kategoriId = this.value;
        const jenisSelect = document.getElementById(this.id === 't-kategori' ? 't-jenis-fasilitas' : 'e-jenis-fasilitas');

        if (!jenisSelect) return;

        jenisSelect.innerHTML = '<option value="">Pilih jenis fasilitas</option>';
        const types = typesByCategory[kategoriId] || [];
        types.forEach(function(type) {
          const opt = document.createElement('option');
          opt.value = type.id_jenis;
          opt.textContent = type.nama_fasilitas;
          jenisSelect.appendChild(opt);
        });
      });
    }
  });

  const modals = {
    'tambah': document.getElementById('modal-tambah-barang'),
    'edit': document.getElementById('modal-edit-barang')
  };

  const editItem = <?= json_encode($editItem, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  if (editItem) {
    const eKategori = document.getElementById('e-kategori');
    eKategori.value = editItem.id_kategori;
    const jenisList = typesByCategory[editItem.id_kategori] || [];
    const jenisSelect = document.getElementById('e-jenis-fasilitas');
    jenisSelect.innerHTML = '<option value="">Pilih jenis fasilitas</option>';
    jenisList.forEach(function(type) {
      const opt = document.createElement('option');
      opt.value = type.id_jenis;
      opt.textContent = type.nama_fasilitas;
      if (type.id_jenis == editItem.id_jenis) opt.selected = true;
      jenisSelect.appendChild(opt);
    });

    document.getElementById('e-id-barang').value = editItem.id_barang;
    document.getElementById('e-kode-barang').value = editItem.kode_barang;
    document.getElementById('e-nama-label').value = editItem.nama_label;
    document.getElementById('e-kondisi').value = (editItem.kondisi ?? 'baik');
    document.getElementById('e-id-lokasi').value = (editItem.id_lokasi ?? '');

    const editDialog = document.getElementById('modal-edit-barang');
    editDialog.showModal();
  }

  const tambahBtn = document.getElementById('btn-tambah-barang');
  if (tambahBtn) {
    tambahBtn.addEventListener('click', function() {
      document.getElementById('t-kategori').value = '';
      document.getElementById('t-jenis-fasilitas').innerHTML = '<option value="">Pilih jenis fasilitas</option>';
      document.getElementById('t-kode-barang').value = '';
      document.getElementById('t-nama-label').value = '';
      document.getElementById('t-kondisi').value = 'baik';
      document.getElementById('t-id-lokasi').value = '';
      document.getElementById('t-jenis-fasilitas').value = '';
      document.getElementById('modal-tambah-barang').showModal();
    });
  }

  document.querySelectorAll('[data-dialog-cancel]').forEach(function(btn) {
    btn.addEventListener('click', function() {
      const dialog = this.closest('dialog');
      if (dialog) dialog.close();
    });
  });

  document.getElementById('form-tambah-barang').addEventListener('submit', function() {
    const dialog = document.getElementById('modal-tambah-barang');
    if (dialog) dialog.close();
  });

  document.getElementById('form-edit-barang').addEventListener('submit', function() {
    const dialog = document.getElementById('modal-edit-barang');
    if (dialog) dialog.close();
  });
});
</script>
</body>
</html>