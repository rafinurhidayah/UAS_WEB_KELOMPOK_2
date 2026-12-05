<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentUser = Auth::guard(['Admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new AdminController())->handle();
}

$master = new MasterDataModel();
$categories = $master->allCategories();

// Kolom "Jenis Fasilitas" dan "Barang" dihitung dari database, bukan hardcoded.
$typesByCategory = [];
foreach ($master->allFacilityTypes() as $type) {
    $typesByCategory[(int) $type['id_kategori']][] = (string) $type['nama_fasilitas'];
}
$itemsByCategory = $master->countItemsByCategory();

// Mode edit: ?edit=<id> memuat data kategori ke form samping.
$editCategory = null;
$editId = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    $editCategory = $master->findCategory($editId);
    if ($editCategory === null) {
        Helper::flash('error', 'Kategori yang akan diedit tidak ditemukan.');
    }
}

// Mode edit jenis: ?edit_jenis=<id>
$editJenis = null;
$editJenisId = (int) ($_GET['edit_jenis'] ?? 0);
if ($editJenisId > 0) {
    $editJenis = $master->findFacilityType($editJenisId);
    if ($editJenis === null) {
        Helper::flash('error', 'Jenis fasilitas tidak ditemukan.');
    }
}

$flashes = Helper::allFlash();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $pageTitle ?? 'Kategori Fasilitas' ?> | SIPERUSAK</title>
<meta name="description" content="SIPERUSAK: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="kategori" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Kategori Fasilitas</h1><p class="secondary">Kelola kategori beserta jenis fasilitas di dalamnya.</p></div>
      <div class="actions"></div>
    </div>

    <?php if ($flashes !== []): ?>
      <div class="stack-sm">
        <?php foreach ($flashes as $flash): ?>
          <?php
            $flashType = in_array(($flash['type'] ?? 'info'), ['success', 'error', 'info'], true)
                ? $flash['type']
                : 'info';
            $flashStyle = match ($flashType) {
                'success' => 'background:var(--completed-bg);color:var(--completed-text);border-color:var(--completed-border)',
                'error'   => 'background:var(--error-bg);color:var(--error-text);border-color:var(--error-border)',
                default   => 'background:var(--verified-bg);color:var(--verified-text);border-color:var(--verified-border)',
            };
            $flashIcon = match ($flashType) {
                'success' => 'check_circle',
                'error'   => 'error',
                default   => 'info',
            };
          ?>
          <div class="note" role="alert" style="<?= $flashStyle ?>; margin-bottom:12px">
            <span class="material-symbols-rounded" aria-hidden="true"><?= $flashIcon ?></span>
            <span><?= Helper::e($flash['message'] ?? '') ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

<div class="split">
<div class="card flush"><div class="table-wrap"><table id="tbl-kategori" style="min-width:600px"><thead><tr><th scope='col'>Kategori</th><th scope='col'>Jenis Fasilitas</th><th scope='col'>Barang</th><th scope='col'>Status</th><th scope='col'>Aksi</th></tr></thead><tbody>
<?php foreach ($categories as $category): ?>
  <?php
    $idKategori = (int) $category['id_kategori'];
    $namaKategori = (string) $category['nama_kategori'];
    $aktif = (int) $category['status_aktif'] === 1;
    $jenisList = $master->allFacilityTypes($idKategori);
  ?>
<tr data-item data-cat="<?= $aktif ? 'Aktif' : 'Nonaktif' ?>">
    <td><?= Helper::e($namaKategori) ?></td>
    <td>
      <ul style="padding-left: 1.2rem; margin: 0;">
        <?php foreach ($jenisList as $jenis): ?>
          <li style="margin-bottom: 6px; display: flex; align-items: center; justify-content: space-between;">
            <span><?= Helper::e($jenis['nama_fasilitas']) ?> <?= ((int)$jenis['status_aktif'] !== 1) ? '<span class="pill" style="font-size:10px; padding:2px 6px; margin-left:4px;">Nonaktif</span>' : '' ?></span>
            <div style="display:inline-flex; gap: 4px; align-items: center;">
               <a href="kategori.php?edit_jenis=<?= $jenis['id_jenis'] ?>" class="icon-btn" style="width:24px;height:24px;" title="Edit"><span class="material-symbols-rounded" style="font-size:14px;">edit</span></a>
               <form method="post" action="kategori.php" style="display:inline;">
                 <?= Helper::csrfField() ?>
                 <input type="hidden" name="action" value="<?= ((int)$jenis['status_aktif'] === 1) ? 'deactivate_facility_type' : 'activate_facility_type' ?>">
                 <input type="hidden" name="id_jenis" value="<?= (int)$jenis['id_jenis'] ?>">
                 <button type="submit" class="icon-btn" style="width:24px;height:24px;" title="<?= ((int)$jenis['status_aktif'] === 1) ? 'Nonaktifkan' : 'Aktifkan' ?>"<?php if ((int)$jenis['status_aktif'] === 1): ?> data-confirm="Jenis fasilitas <?= Helper::e($jenis['nama_fasilitas']) ?> tidak akan bisa dipilih." data-confirm-title="Nonaktifkan jenis fasilitas?"<?php endif; ?>><span class="material-symbols-rounded" style="font-size:14px;"><?= ((int)$jenis['status_aktif'] === 1) ? 'block' : 'check_circle' ?></span></button>
               </form>
               <form method="post" action="kategori.php" style="display:inline;">
                 <?= Helper::csrfField() ?>
                 <input type="hidden" name="action" value="delete_facility_type">
                 <input type="hidden" name="id_jenis" value="<?= (int)$jenis['id_jenis'] ?>">
                 <button type="button" class="icon-btn" style="width:24px;height:24px;" aria-label="Hapus <?= Helper::e($jenis['nama_fasilitas']) ?>" title="Hapus" data-confirm="Jenis fasilitas ini akan dihapus secara permanen dan tidak dapat dikembalikan. Pastikan data ini belum digunakan oleh barang atau laporan." data-confirm-title="Hapus Jenis Fasilitas?" data-confirm-ok="Ya, Hapus Permanen"><span class="material-symbols-rounded" style="font-size:14px;">delete</span></button>
               </form>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </td>
    <td><?= (int) ($itemsByCategory[$idKategori] ?? 0) ?></td>
    <td><?= $aktif ? '<span class="pill aktif">Aktif</span>' : '<span class="pill">Nonaktif</span>' ?></td>
    <td class="actions"><div class="row">
      <a class="icon-btn" href="kategori.php?edit=<?= $idKategori ?>" aria-label="Edit <?= Helper::e($namaKategori) ?>" title="Edit"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a>
      <form method="post" action="kategori.php">
        <?= Helper::csrfField() ?>
        <input type="hidden" name="action" value="<?= $aktif ? 'deactivate_category' : 'activate_category' ?>">
        <input type="hidden" name="id_kategori" value="<?= $idKategori ?>">
        <button type="submit" class="icon-btn" aria-label="<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?> <?= Helper::e($namaKategori) ?>" title="<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?>"<?php if ($aktif): ?> data-confirm="Kategori <?= Helper::e($namaKategori) ?> tidak akan tampil saat petugas menambah barang." data-confirm-title="Nonaktifkan kategori?"<?php endif; ?>><span class="material-symbols-rounded" aria-hidden="true"><?= $aktif ? 'block' : 'check_circle' ?></span></button>
      </form>
      <form method="post" action="kategori.php">
        <?= Helper::csrfField() ?>
        <input type="hidden" name="action" value="delete_category">
        <input type="hidden" name="id_kategori" value="<?= $idKategori ?>">
        <button type="button" class="icon-btn" aria-label="Hapus <?= Helper::e($namaKategori) ?>" title="Hapus" data-confirm="Kategori ini akan dihapus secara permanen dan tidak dapat dikembalikan. Pastikan tidak ada jenis fasilitas yang masih terhubung." data-confirm-title="Hapus Kategori?" data-confirm-ok="Ya, Hapus Permanen"><span class="material-symbols-rounded" aria-hidden="true">delete</span></button>
      </form>
    </div></td>
</tr>
<?php endforeach; ?>
<tr class="empty-row" data-empty hidden><td colspan="5">Tidak ada data yang cocok dengan pencarian Anda.</td></tr>
</tbody></table></div></div>
<form class="card" id="form-kategori" method="post" action="kategori.php" novalidate>
  <h2 class="t-headline-sm"><?= $editCategory !== null ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
  <?= Helper::csrfField() ?>
  <?php if ($editCategory !== null): ?>
  <input type="hidden" name="action" value="update_category">
  <input type="hidden" name="id_kategori" value="<?= (int) $editCategory['id_kategori'] ?>">
  <?php else: ?>
  <input type="hidden" name="action" value="store_category">
  <?php endif; ?>
  <div class="field"><label for="f-nama">Nama Kategori</label>
<input class="input" id="f-nama" name="nama" type="text" placeholder="mis. Elektronik" value="<?= Helper::e($editCategory['nama_kategori'] ?? '') ?>" required></div><div class="field"><label for="f-deskripsi">Deskripsi</label>
<input class="input" id="f-deskripsi" name="deskripsi" type="text" placeholder="Keterangan singkat kategori" value="<?= Helper::e($editCategory['deskripsi'] ?? '') ?>"></div>
  <div class="field"><label for="f-status">Status</label><select class="select" id="f-status" name="status"><option value="">Pilih status</option><option value="Aktif"<?php if (($editCategory['status_aktif'] ?? 1) == 1): ?> selected<?php endif; ?>>Aktif</option><option value="Nonaktif"<?php if ($editCategory !== null && (int) $editCategory['status_aktif'] !== 1): ?> selected<?php endif; ?>>Nonaktif</option></select></div>
  <div class="form-actions"><?php if ($editCategory !== null): ?><a class="btn btn-secondary" href="kategori.php">Batal</a><?php else: ?><button class="btn btn-secondary" type="reset">Batal</button><?php endif; ?><button class="btn btn-primary" type="submit"><?= $editCategory !== null ? 'Simpan Perubahan' : 'Simpan' ?></button></div>
</form>

<form class="card" id="form-jenis" method="post" action="kategori.php" novalidate>
  <h2 class="t-headline-sm"><?= $editJenis !== null ? 'Edit Jenis Fasilitas' : 'Tambah Jenis Fasilitas' ?></h2>
  <?= Helper::csrfField() ?>
  <?php if ($editJenis !== null): ?>
  <input type="hidden" name="action" value="update_facility_type">
  <input type="hidden" name="id_jenis" value="<?= (int) $editJenis['id_jenis'] ?>">
  <?php else: ?>
  <input type="hidden" name="action" value="store_facility_type">
  <?php endif; ?>
  <div class="field"><label for="f-id-kategori">Kategori</label>
  <select class="select" id="f-id-kategori" name="id_kategori" required>
    <option value="">Pilih kategori</option>
    <?php foreach ($categories as $cat): ?>
      <option value="<?= (int)$cat['id_kategori'] ?>" <?= (($editJenis['id_kategori'] ?? 0) == $cat['id_kategori']) ? 'selected' : '' ?>><?= Helper::e($cat['nama_kategori']) ?></option>
    <?php endforeach; ?>
  </select></div>
  <div class="field"><label for="f-jenis-nama">Nama Jenis Fasilitas</label>
<input class="input" id="f-jenis-nama" name="nama" type="text" placeholder="mis. AC" value="<?= Helper::e($editJenis['nama_fasilitas'] ?? '') ?>" required></div>
  <div class="field"><label for="f-jenis-deskripsi">Deskripsi</label>
<input class="input" id="f-jenis-deskripsi" name="deskripsi" type="text" placeholder="Keterangan singkat" value="<?= Helper::e($editJenis['deskripsi'] ?? '') ?>"></div>
  <div class="field"><label for="f-jenis-icon">Ikon (Material Symbols)</label>
<input class="input" id="f-jenis-icon" name="icon" type="text" placeholder="mis. build" value="<?= Helper::e($editJenis['icon'] ?? 'build') ?>"></div>
  <div class="field"><label for="f-jenis-status">Status</label><select class="select" id="f-jenis-status" name="status"><option value="Aktif"<?php if (($editJenis['status_aktif'] ?? 1) == 1): ?> selected<?php endif; ?>>Aktif</option><option value="Nonaktif"<?php if ($editJenis !== null && (int) $editJenis['status_aktif'] !== 1): ?> selected<?php endif; ?>>Nonaktif</option></select></div>
  <div class="form-actions"><?php if ($editJenis !== null): ?><a class="btn btn-secondary" href="kategori.php">Batal</a><?php else: ?><button class="btn btn-secondary" type="reset">Batal</button><?php endif; ?><button class="btn btn-primary" type="submit"><?= $editJenis !== null ? 'Simpan Perubahan' : 'Simpan' ?></button></div>
</form>
</div>
  </main>
</div>
</div>
<dialog id="confirm-dialog" aria-labelledby="dlg-title">
  <h3 id="dlg-title" data-dialog-title>Konfirmasi tindakan</h3>
  <p data-dialog-text></p>
  <div class="form-actions">
    <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
    <button type="button" class="btn btn-danger" data-dialog-ok data-dialog-ok-label>Ya, lanjutkan</button>
  </div>
</dialog>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
