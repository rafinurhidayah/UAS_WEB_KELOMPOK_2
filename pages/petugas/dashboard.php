<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';
require_once __DIR__ . '/../../app/models/FacilityItemModel.php';
require_once __DIR__ . '/../../app/core/Helper.php';
require_once __DIR__ . '/../../app/config/Constants.php';

$currentUser = Auth::guard([ROLE_PETUGAS]);
$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';

$reportModel = new ReportModel();
$itemModel = new FacilityItemModel();

// Statistik kartu dashboard - semua laporan (petugas melihat semua)
$stats = $reportModel->statsSummary();
$perStatus = $reportModel->statsByStatus();
$totalBarang = $itemModel->countActive();

// Laporan terbaru (limit 5) - semua laporan
$recentReports = $reportModel->latest(5);

$statusBadgeMap = [
    STATUS_LAPORAN_MENUNGGU     => 'menunggu',
    STATUS_LAPORAN_DIVERIFIKASI => 'diverifikasi',
    STATUS_LAPORAN_DIPROSES     => 'diproses',
    STATUS_LAPORAN_SELESAI      => 'selesai',
    STATUS_LAPORAN_DITOLAK      => 'ditolak',
];

$prioritasBadgeMap = [
    PRIORITAS_RENDAH  => 'rendah',
    PRIORITAS_SEDANG  => 'sedang',
    PRIORITAS_TINGGI  => 'tinggi',
];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $pageTitle ?> | SIPERUSAK</title>
<meta name="description" content="SIPERUSAK: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="dashboard" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Dashboard Petugas</h1><p class="secondary">Ringkasan laporan masuk dan pendataan barang hari ini.</p></div>
      <div class="actions"><a class="btn btn-secondary" href="data-barang.php" ><span class="material-symbols-rounded" aria-hidden="true">add</span>Tambah Barang</a><a class="btn btn-primary" href="daftar-laporan.php" ><span class="material-symbols-rounded" aria-hidden="true">assignment</span>Daftar Laporan</a></div>
    </div>
    <section class="stats" aria-label="Ringkasan">
        <div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">inventory_2</span></span><span class="t-label-md secondary">Total Barang Aktif</span></div><div class="t-display"><?= (int) $totalBarang ?></div></div>
        <div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">hourglass_top</span></span><span class="t-label-md secondary">Laporan Menunggu</span></div><div class="t-display"><?= (int) $stats['menunggu'] ?></div></div>
        <div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">build</span></span><span class="t-label-md secondary">Sedang Diproses</span></div><div class="t-display"><?= (int) $stats['diproses'] ?></div></div>
        <div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">task_alt</span></span><span class="t-label-md secondary">Selesai</span></div><div class="t-display"><?= (int) $stats['selesai'] ?></div></div>
    </section>
    <div class="card flush">
        <div class="card-head"><h2 class="t-headline-sm">Laporan Terbaru</h2><a class="t-label-md primary-text" href="daftar-laporan.php">Lihat semua</a></div>
        <div class="table-wrap"><table id="tbl-dashboard" class="min-w-760"><thead><tr><th scope='col'>Kode Laporan</th><th scope='col'>Barang</th><th scope='col'>Pelapor</th><th scope='col'>Lokasi</th><th scope='col'>Tanggal</th><th scope='col'>Prioritas</th><th scope='col'>Status</th><th scope='col'>Aksi</th></tr></thead><tbody>
        <?php if ($recentReports === []): ?>
            <tr class="empty-row"><td colspan="8">Belum ada laporan.</td></tr>
        <?php else: ?>
            <?php foreach ($recentReports as $report):
                $st = (string) ($report['status_laporan'] ?? '');
                $badgeClass = $statusBadgeMap[$st] ?? '';
                $pr = (string) ($report['prioritas'] ?? '');
                $prioritasClass = $prioritasBadgeMap[$pr] ?? '';
                $detailUrl = 'detail-laporan.php?id=' . (int) $report['id_laporan'];
            ?>
            <tr data-item data-cat="<?= Helper::e($st) ?>">
                <td><?= Helper::e($report['kode_laporan']) ?></td>
                <td><?= Helper::e($report['kode_barang']) ?> · <?= Helper::e($report['nama_label']) ?></td>
                <td><?= Helper::e($report['nama_pelapor']) ?></td>
                <td><?= Helper::e($report['gedung']) ?>, <?= Helper::e($report['nama_ruangan']) ?></td>
                <td><?= date('d M Y', strtotime((string)$report['created_at'])) ?></td>
                <td><span class="badge <?= Helper::e($prioritasClass) ?>"><i></i><?= Helper::e(ucfirst($pr)) ?></span></td>
                <td><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($st) ?></span></td>
                <td class="actions"><div class="row"><a class="icon-btn" href="<?= Helper::e($detailUrl) ?>" aria-label="Lihat detail" title="Lihat detail"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></a></div></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody></table></div>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>