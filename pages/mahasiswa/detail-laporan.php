<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';
require_once __DIR__ . '/../../app/core/Helper.php';
require_once __DIR__ . '/../../app/config/Constants.php';

$currentUser = Auth::guard([ROLE_MAHASISWA]);
$userId = (int) $currentUser['id_user'];

$idLaporan = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if (!$idLaporan) {
    Helper::flash('error', 'Laporan tidak ditemukan.');
    Helper::redirect('/pages/mahasiswa/riwayat-laporan.php');
}

$reportModel = new ReportModel();
$report = $reportModel->find($idLaporan);

if (!$report || (int)$report['id_pelapor'] !== $userId) {
    Helper::flash('error', 'Laporan tidak ditemukan atau Anda tidak memiliki akses.');
    Helper::redirect('/pages/mahasiswa/riwayat-laporan.php');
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

$fmtDateTime = fn($val) => ($ts = strtotime((string) $val)) > 0 ? date('d M Y · H:i', $ts) : '-';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Detail Laporan <?= Helper::e($report['kode_laporan']) ?> | SIPERUSAK</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="detail" data-base="../../">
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
      <div class="actions"><a class="btn btn-secondary" href="riwayat-laporan.php"><span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>Kembali</a></div>
    </div>
    <div class="split wide-side">
      <div class="stack">
        <section class="card">
          <h2 class="t-headline-sm">Informasi Laporan</h2>
          <div class="kv-grid">
            <div class="kv"><div class="k">Status</div><div class="v"><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($statusSaatIni) ?></span></div></div>
            <div class="kv"><div class="k">Tanggal</div><div class="v"><?= date('d M Y', strtotime((string)$report['created_at'])) ?></div></div>
            <div class="kv"><div class="k">Barang</div><div class="v"><?= Helper::e($report['nama_label']) ?></div></div>
          </div>
          <div class="kv"><div class="k">Deskripsi</div><div class="v"><?= nl2br(Helper::e($report['deskripsi'])) ?></div></div>
        </section>
        <section class="card">
          <h2 class="t-headline-sm">Foto Bukti</h2>
          <?php if ($photos === []): ?><p>Tidak ada foto.</p>
          <?php else: ?><div class="photos"><?php foreach ($photos as $p): ?><div class="photo"><img src="<?= Helper::e(BASE_URL . '/' . $p['path_file']) ?>" alt="Foto" loading="lazy"></div><?php endforeach; ?></div><?php endif; ?>
        </section>
      </div>
      <section class="card">
        <h2 class="t-headline-sm">Timeline</h2>
        <div class="timeline">
            <?php foreach ($history as $h): ?>
                <div class="tl-item">
                    <span class="tl-dot <?= Helper::e($statusBadgeMap[$h['status_baru']] ?? '') ?>"></span>
                    <div class="tl-body">
                        <span class="badge <?= Helper::e($statusBadgeMap[$h['status_baru']] ?? '') ?>"><i></i><?= Helper::e($h['status_baru']) ?></span>
                        <p class="secondary"><?= Helper::e($h['catatan'] ?? '') ?></p>
                        <span class="t-caption muted"><?= $fmtDateTime($h['created_at']) ?> oleh <?= Helper::e($h['nama_user']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
      </section>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
