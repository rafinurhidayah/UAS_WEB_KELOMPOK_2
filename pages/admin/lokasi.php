<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/controllers/AdminController.php';

$currentUser = Auth::guard(['Admin']);

$pageTitle = 'Lokasi Kampus';
$activeMenu = 'lokasi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new AdminController())->handle();
}

$master = new MasterDataModel();
$locations = $master->allLocations();

// Jumlah barang per lokasi untuk kolom "Barang"
$itemsByLocation = $master->countItemsByLocation();

// Mode edit: ?edit=<id> memuat data lokasi ke form samping.
$editLocation = null;
$editRaw = $_GET['edit'] ?? '';
$editId = filter_var($editRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($editId !== false && $editId !== null) {
    $editLocation = $master->findLocation($editId);
    if ($editLocation === null) {
        Helper::flash('error', 'Lokasi yang akan diedit tidak ditemukan.');
    }
}

$flashes = Helper::allFlash();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $pageTitle ?? 'Lokasi Kampus' ?> | SIPERUSAK</title>
<meta name="description" content="SIPERUSAK: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="lokasi" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Lokasi Kampus</h1><p class="secondary">Kelola gedung, lantai, dan ruangan penempatan barang.</p></div>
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
<div class="card flush"><div class="table-wrap"><table id="tbl-lokasi" style="min-width:640px"><thead><tr><th scope='col'>Gedung</th><th scope='col'>Lantai</th><th scope='col'>Nama Ruangan</th><th scope='col'>Keterangan</th><th scope='col'>Barang Aktif</th><th scope='col'>Status</th><th scope='col'>Aksi</th></tr></thead><tbody>
<?php foreach ($locations as $location): ?>
  <?php
    $idLokasi = (int) $location['id_lokasi'];
    $gedung = (string) $location['gedung'];
    $lantai = (string) $location['lantai'];
    $ruangan = (string) $location['nama_ruangan'];
    $keterangan = (string) ($location['keterangan'] ?? '');
    $aktif = (int) $location['status_aktif'] === 1;
  ?>
<tr data-item data-cat="<?= $aktif ? 'Aktif' : 'Nonaktif' ?>">
    <td><?= Helper::e($gedung) ?></td>
    <td><?= Helper::e($lantai) ?></td>
    <td><?= Helper::e($ruangan) ?></td>
    <td><?= Helper::e($keterangan) ?></td>
    <td><?= (int) ($itemsByLocation[$idLokasi] ?? 0) ?></td>
    <td><?= $aktif ? '<span class="pill aktif">Aktif</span>' : '<span class="pill">Nonaktif</span>' ?></td>
    <td class="actions"><div class="row">
      <a class="icon-btn" href="lokasi.php?edit=<?= $idLokasi ?>" aria-label="Edit <?= Helper::e($gedung) . ' - ' . Helper::e($ruangan) ?>" title="Edit"><span class="material-symbols-rounded" aria-hidden="true">edit</span></a>
      <form method="post" action="lokasi.php">
        <?= Helper::csrfField() ?>
        <input type="hidden" name="action" value="<?= $aktif ? 'deactivate_location' : 'activate_location' ?>">
        <input type="hidden" name="id_lokasi" value="<?= $idLokasi ?>">
        <button type="submit" class="icon-btn" aria-label="<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?> <?= Helper::e($gedung) . ' - ' . Helper::e($ruangan) ?>" title="<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?>"<?php if ($aktif): ?> data-confirm="Lokasi <?= Helper::e($gedung) . ' - ' . Helper::e($ruangan) ?> tidak akan tampil saat petugas menambah barang." data-confirm-title="Nonaktifkan lokasi?"<?php endif; ?>><span class="material-symbols-rounded" aria-hidden="true"><?= $aktif ? 'block' : 'check_circle' ?></span></button>
      </form>
      <form method="post" action="lokasi.php">
        <?= Helper::csrfField() ?>
        <input type="hidden" name="action" value="delete_location">
        <input type="hidden" name="id_lokasi" value="<?= $idLokasi ?>">
        <button type="button" class="icon-btn" aria-label="Hapus <?= Helper::e($gedung) . ' - ' . Helper::e($ruangan) ?>" title="Hapus" data-confirm="Lokasi akan dihapus secara permanen dan tidak dapat dikembalikan. Pastikan lokasi belum digunakan oleh barang atau laporan." data-confirm-title="Hapus Lokasi?" data-confirm-ok="Ya, Hapus Permanen"><span class="material-symbols-rounded" aria-hidden="true">delete</span></button>
      </form>
    </div></td>
</tr>
<?php endforeach; ?>
<tr class="empty-row" data-empty hidden><td colspan="7">Tidak ada data yang cocok dengan pencarian Anda.</td></tr>
</tbody></table></div></div>
<form class="card" id="form-lokasi" method="post" action="lokasi.php">
  <h2 class="t-headline-sm"><?= $editLocation !== null ? 'Edit Lokasi' : 'Tambah Lokasi' ?></h2>
  <?= Helper::csrfField() ?>
  <?php if ($editLocation !== null): ?>
  <input type="hidden" name="action" value="update_location">
  <input type="hidden" name="id_lokasi" value="<?= (int) $editLocation['id_lokasi'] ?>">
  <?php else: ?>
  <input type="hidden" name="action" value="store_location">
  <?php endif; ?>
  <div class="field"><label for="f-gedung">Gedung</label>
  <input class="input" id="f-gedung" name="gedung" type="text" placeholder="mis. Gedung A" value="<?= Helper::e($editLocation['gedung'] ?? '') ?>" required maxlength="80"></div>
  <div class="field"><label for="f-lantai">Lantai</label>
  <input class="input" id="f-lantai" name="lantai" type="text" placeholder="mis. 2" value="<?= Helper::e($editLocation['lantai'] ?? '') ?>" required maxlength="20"></div>
  <div class="field"><label for="f-ruangan">Nama Ruangan</label>
  <input class="input" id="f-ruangan" name="nama_ruangan" type="text" placeholder="mis. Ruang 203" value="<?= Helper::e($editLocation['nama_ruangan'] ?? '') ?>" required maxlength="80"></div>
  <div class="field"><label for="f-keterangan">Keterangan</label>
  <input class="input" id="f-keterangan" name="keterangan" type="text" placeholder="Keterangan lokasi" value="<?= Helper::e($editLocation['keterangan'] ?? '') ?>" maxlength="255"></div>
  <div class="field"><label for="f-status">Status</label><select class="select" id="f-status" name="status" required><option value="">Pilih status</option><option value="Aktif"<?php if (($editLocation['status_aktif'] ?? 1) == 1): ?> selected<?php endif; ?>>Aktif</option><option value="Nonaktif"<?php if ($editLocation !== null && (int) $editLocation['status_aktif'] !== 1): ?> selected<?php endif; ?>>Nonaktif</option></select></div>
  <div class="form-actions"><?php if ($editLocation !== null): ?><a class="btn btn-secondary" href="lokasi.php">Batal</a><?php else: ?><button class="btn btn-secondary" type="reset">Batal</button><?php endif; ?><button class="btn btn-primary" type="submit"><?= $editLocation !== null ? 'Simpan Perubahan' : 'Simpan' ?></button></div>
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
