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
      <div class="actions"><a class="btn btn-primary" href="#form-kategori"><span class="material-symbols-rounded" aria-hidden="true">add</span>Tambah Kategori</a></div>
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
    $jenis = implode(', ', $typesByCategory[$idKategori] ?? []);
  ?>
<tr data-item data-cat="<?= $aktif ? 'Aktif' : 'Nonaktif' ?>">
    <td><?= Helper::e($namaKategori) ?></td>
    <td><?= Helper::e($jenis === '' ? '-' : $jenis) ?></td>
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
</div>
  </main>
</div>
</div>
<dialog id="confirm-dialog" aria-labelledby="dlg-title">
  <h3 id="dlg-title" data-dialog-title>Konfirmasi tindakan</h3>
  <p data-dialog-text></p>
  <div class="form-actions">
    <button type="button" class="btn btn-secondary" data-dialog-cancel>Batal</button>
    <button type="button" class="btn btn-danger" data-dialog-ok>Ya, lanjutkan</button>
  </div>
</dialog>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
