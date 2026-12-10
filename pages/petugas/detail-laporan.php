<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';
require_once __DIR__ . '/../../app/core/Helper.php';
require_once __DIR__ . '/../../app/config/Constants.php';
require_once __DIR__ . '/../../app/controllers/PetugasController.php';

$currentUser = Auth::guard([ROLE_PETUGAS]);
$pageTitle = 'Detail Laporan';
$activeMenu = 'daftar-laporan';

// Handle POST actions via PetugasController
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new PetugasController())->handle();
}

$idLaporan = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if (!$idLaporan) {
    Helper::flash('error', 'Laporan tidak ditemukan.');
    Helper::redirect('/pages/petugas/daftar-laporan.php');
}

$reportModel = new ReportModel();
$report = $reportModel->find($idLaporan);

if (!$report) {
    Helper::flash('error', 'Laporan tidak ditemukan.');
    Helper::redirect('/pages/petugas/daftar-laporan.php');
}

$photos = $reportModel->photos($idLaporan);
$history = $reportModel->history($idLaporan);

$statusSaatIni = (string) $report['status_laporan'];
$statusBadgeMap = [
    STATUS_LAPORAN_MENUNGGU     => 'menunggu',
    STATUS_LAPORAN_DIVERIFIKASI => 'diverifikasi',
    STATUS_LAPORAN_DIPROSES     => 'diproses',
    STATUS_LAPORAN_SELESAI      => 'selesai',
    STATUS_LAPORAN_DITOLAK      => 'ditolak',
];
$badgeClass = $statusBadgeMap[$statusSaatIni] ?? '';

// Determine allowed next statuses based on STATUS_LAPORAN_FLOW
$allowedNext = STATUS_LAPORAN_FLOW[$statusSaatIni] ?? [];

$fmtDateTime = fn($val) => ($ts = strtotime((string) $val)) > 0 ? date('d M Y · H:i', $ts) : '-';

$flashSuccess = Helper::getFlash('success');
$flashError = Helper::getFlash('error');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Detail Laporan <?= Helper::e($report['kode_laporan']) ?> | SIPERUSAK</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="detail-laporan" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles">
        <h1 class="t-display-m"><?= Helper::e($report['kode_laporan']) ?></h1>
        <p class="secondary"><?= Helper::e($report['nama_label']) ?> · <?= Helper::e($report['gedung']) ?>, <?= Helper::e($report['nama_ruangan']) ?></p>
      </div>
      <div class="actions">
        <span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($statusSaatIni) ?></span>
        <a class="btn btn-secondary" href="daftar-laporan.php"><span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>Kembali</a>
      </div>
    </div>

    <?php if ($flashSuccess): ?>
      <div class="alert alert-success" style="margin-bottom:1rem;"><?= Helper::e($flashSuccess['message'] ?? '') ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
      <div class="alert alert-error" style="margin-bottom:1rem;"><?= Helper::e($flashError['message'] ?? '') ?></div>
    <?php endif; ?>

    <div class="split wide-side">
      <div class="stack">
        <section class="card">
          <h2 class="t-headline-sm">Informasi Laporan</h2>
          <div class="kv-grid">
            <div class="kv"><div class="k">Pelapor</div><div class="v"><?= Helper::e($report['nama_pelapor']) ?></div></div>
            <div class="kv"><div class="k">NIM/NIP</div><div class="v"><?= Helper::e($report['nim_pelapor']) ?></div></div>
            <div class="kv"><div class="k">Tanggal Lapor</div><div class="v"><?= date('d M Y', strtotime((string)$report['created_at'])) ?></div></div>
            <div class="kv"><div class="k">Kode Inventaris</div><div class="v"><?= Helper::e($report['kode_barang']) ?></div></div>
            <div class="kv"><div class="k">Lokasi</div><div class="v"><?= Helper::e($report['gedung']) ?>, <?= Helper::e($report['nama_ruangan']) ?></div></div>
            <div class="kv"><div class="k">Kondisi Barang Saat Ini</div><div class="v"><?= Helper::e(ucfirst((string)$report['kondisi'])) ?></div></div>
          </div>
          <div class="kv"><div class="k">Deskripsi Kerusakan</div><div class="v"><?= nl2br(Helper::e($report['deskripsi'])) ?></div></div>
        </section>
        <section class="card">
          <h2 class="t-headline-sm">Foto Bukti</h2>
          <?php if ($photos === []): ?>
            <p>Tidak ada foto.</p>
          <?php else: ?>
            <div class="photos">
              <?php foreach ($photos as $p): ?>
                <div class="photo"><img src="<?= Helper::e(BASE_URL . '/' . $p['path_file']) ?>" alt="Foto" loading="lazy"></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </div>
      <div class="stack">
        <section class="card">
          <h2 class="t-headline-sm">Tindak Lanjut</h2>
          <form method="POST" action="detail-laporan.php?id=<?= (int)$idLaporan ?>" novalidate>
            <?= Helper::csrfField() ?>
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="id_laporan" value="<?= (int)$idLaporan ?>">
            <input type="hidden" name="return_to" value="/pages/petugas/detail-laporan.php?id=<?= (int)$idLaporan ?>">
            <div class="field">
              <label for="f-status">Ubah Status</label>
              <select class="select" id="f-status" name="status" required>
                <option value="">Pilih status</option>
                <?php foreach ($allowedNext as $nextStatus): ?>
                  <option value="<?= Helper::e($nextStatus) ?>"><?= Helper::e($nextStatus) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="f-catatan">Catatan Penanganan</label>
              <textarea class="textarea" id="f-catatan" name="catatan" rows="3" placeholder="Tulis catatan perkembangan atau alasan penolakan (wajib jika menolak)..."></textarea>
              <small class="muted">Wajib diisi jika status baru = Ditolak.</small>
            </div>
            <button class="btn btn-primary btn-block" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan Perubahan Status</button>
          </form>
        </section>
        <section class="card">
          <h2 class="t-headline-sm">Riwayat Status</h2>
          <div class="timeline">
            <?php foreach ($history as $h): ?>
              <?php $hStatus = (string) $h['status_baru']; ?>
              <div class="tl-item">
                <span class="tl-dot <?= Helper::e($statusBadgeMap[$hStatus] ?? '') ?>"></span>
                <div class="tl-body">
                  <span class="badge <?= Helper::e($statusBadgeMap[$hStatus] ?? '') ?>"><i></i><?= Helper::e($hStatus) ?></span>
                  <?php if (!empty($h['catatan'])): ?>
                    <p class="secondary"><?= Helper::e($h['catatan']) ?></p>
                  <?php endif; ?>
                  <span class="t-caption muted"><?= $fmtDateTime($h['created_at']) ?> oleh <?= Helper::e($h['nama_user']) ?> (<?= Helper::e($h['nama_role']) ?>)</span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      </div>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>