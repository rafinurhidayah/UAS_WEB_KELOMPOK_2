<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';
require_once __DIR__ . '/../../app/core/Helper.php';
require_once __DIR__ . '/../../app/config/Constants.php';

$currentUser = Auth::guard([ROLE_MAHASISWA]);
$userId = (int) $currentUser['id_user'];

$pageTitle = 'Riwayat Laporan';
$activeMenu = 'riwayat';

$reportModel = new ReportModel();

// Filters
$search = trim((string) ($_GET['search'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
if ($status !== '' && !in_array($status, STATUS_LAPORAN_LIST, true)) {
    $status = '';
}

$filters = [
    'id_pelapor' => $userId,
    'search'     => $search !== '' ? $search : null,
    'status_laporan' => $status !== '' ? $status : null,
    'sort'       => 'terbaru',
];

$reports = $reportModel->all($filters);

$statusBadgeMap = [
    STATUS_LAPORAN_MENUNGGU     => 'menunggu',
    STATUS_LAPORAN_DIVERIFIKASI => 'diverifikasi',
    STATUS_LAPORAN_DIPROSES     => 'diproses',
    STATUS_LAPORAN_SELESAI      => 'selesai',
    STATUS_LAPORAN_DITOLAK      => 'ditolak',
];

$flashSuccess = Helper::getFlash('success');
$flashError = Helper::getFlash('error');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Helper::e($pageTitle) ?> | SIPERUSAK</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="riwayat" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Riwayat Laporan</h1><p class="secondary">Semua laporan yang pernah Anda kirim beserta status terbarunya.</p></div>
    </div>

    <?php if ($flashSuccess): ?>
      <div class="alert alert-success" style="margin-bottom:1rem;"><?= Helper::e($flashSuccess['message'] ?? '') ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
      <div class="alert alert-error" style="margin-bottom:1rem;"><?= Helper::e($flashError['message'] ?? '') ?></div>
    <?php endif; ?>

    <div data-filter-scope class="stack">
        <form method="GET" class="filters">
            <div class="searchbox">
                <span class="material-symbols-rounded" aria-hidden="true">search</span>
                <input class="input" type="search" name="search" placeholder="Cari kode laporan atau nama barang" value="<?= Helper::e($search) ?>">
            </div>
            <div class="chips">
                <button type="submit" name="status" value="" class="chip <?= $status === '' ? 'active' : '' ?>">Semua</button>
                <?php foreach (STATUS_LAPORAN_LIST as $s): ?>
                    <button type="submit" name="status" value="<?= Helper::e($s) ?>" class="chip <?= $status === $s ? 'active' : '' ?>"><?= Helper::e($s) ?></button>
                <?php endforeach; ?>
            </div>
        </form>
        <div class="card flush">
            <div class="table-wrap">
                <table id="tbl-riwayat" class="min-w-760">
                    <thead><tr><th scope='col'>Kode Laporan</th><th scope='col'>Barang</th><th scope='col'>Lokasi</th><th scope='col'>Tanggal</th><th scope='col'>Status</th><th scope='col'>Aksi</th></tr></thead>
                    <tbody>
                        <?php if ($reports === []): ?>
                            <tr class="empty-row"><td colspan="6">Belum ada laporan kerusakan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reports as $report):
                                $st = (string) ($report['status_laporan'] ?? '');
                                $badgeClass = $statusBadgeMap[$st] ?? '';
                            ?>
                            <tr>
                                <td><?= Helper::e($report['kode_laporan']) ?></td>
                                <td><?= Helper::e($report['nama_label']) ?></td>
                                <td><?= Helper::e($report['gedung']) ?>, <?= Helper::e($report['nama_ruangan']) ?></td>
                                <td><?= date('d M Y', strtotime((string)$report['created_at'])) ?></td>
                                <td><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($st) ?></span></td>
                                <td class="actions"><div class="row"><a class="icon-btn" href="detail-laporan.php?id=<?= (int)$report['id_laporan'] ?>" aria-label="Lihat detail"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></a></div></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="pager"><span class="t-caption muted">Menampilkan <?= count($reports) ?> laporan</span></div>
        </div>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
