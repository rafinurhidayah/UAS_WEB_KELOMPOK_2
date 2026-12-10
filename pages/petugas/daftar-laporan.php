<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/models/ReportModel.php';
require_once __DIR__ . '/../../app/core/Helper.php';
require_once __DIR__ . '/../../app/config/Constants.php';
require_once __DIR__ . '/../../app/controllers/PetugasController.php';

$currentUser = Auth::guard([ROLE_PETUGAS]);
$pageTitle = 'Daftar Laporan';
$activeMenu = 'daftar-laporan';

// Handle POST actions via PetugasController
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new PetugasController())->handle();
}

$reportModel = new ReportModel();

// Filters
$search = trim((string) ($_GET['search'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
if ($status !== '' && !in_array($status, STATUS_LAPORAN_LIST, true)) {
    $status = '';
}

$prioritas = trim((string) ($_GET['prioritas'] ?? ''));
if ($prioritas !== '' && !in_array($prioritas, PRIORITAS_LIST, true)) {
    $prioritas = '';
}

$filters = [
    'search'        => $search !== '' ? $search : null,
    'status_laporan' => $status !== '' ? $status : null,
    'prioritas'     => $prioritas !== '' ? $prioritas : null,
    'sort'          => 'terbaru',
    'limit'         => 10,
];

$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$filters['offset'] = ($page - 1) * 10;

$reports = $reportModel->all($filters);
$total = $reportModel->countAll($filters);
$totalPages = (int) ceil($total / 10);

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

$flashSuccess = Helper::getFlash('success');
$flashError = Helper::getFlash('error');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= Helper::e($pageTitle) ?> | SIPERUSAK</title>
<meta name="description" content="SIPERUSAK: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="daftar-laporan" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Daftar Laporan</h1><p class="secondary">Periksa, verifikasi, atau tolak laporan kerusakan yang masuk.</p></div>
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
            <div class="chips">
                <button type="submit" name="prioritas" value="" class="chip <?= $prioritas === '' ? 'active' : '' ?>">Semua Prioritas</button>
                <?php foreach (PRIORITAS_LIST as $p): ?>
                    <button type="submit" name="prioritas" value="<?= Helper::e($p) ?>" class="chip <?= $prioritas === $p ? 'active' : '' ?>"><?= Helper::e(ucfirst($p)) ?></button>
                <?php endforeach; ?>
            </div>
        </form>
        <div class="card flush">
            <div class="table-wrap">
                <table id="tbl-laporan" class="min-w-760">
                    <thead>
                        <tr>
                            <th scope='col'>Kode Laporan</th>
                            <th scope='col'>Barang</th>
                            <th scope='col'>Pelapor</th>
                            <th scope='col'>Lokasi</th>
                            <th scope='col'>Tanggal</th>
                            <th scope='col'>Prioritas</th>
                            <th scope='col'>Status</th>
                            <th scope='col'>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($reports === []): ?>
                            <tr class="empty-row"><td colspan="8">Tidak ada laporan yang cocok.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reports as $report):
                                $st = (string) ($report['status_laporan'] ?? '');
                                $badgeClass = $statusBadgeMap[$st] ?? '';
                                $pr = (string) ($report['prioritas'] ?? '');
                                $prioritasClass = $prioritasBadgeMap[$pr] ?? '';
                            ?>
                            <tr data-item data-cat="<?= Helper::e($st) ?>">
                                <td><?= Helper::e($report['kode_laporan']) ?></td>
                                <td><?= Helper::e($report['kode_barang']) ?> · <?= Helper::e($report['nama_label']) ?></td>
                                <td><?= Helper::e($report['nama_pelapor']) ?></td>
                                <td><?= Helper::e($report['gedung']) ?>, <?= Helper::e($report['nama_ruangan']) ?></td>
                                <td><?= date('d M Y', strtotime((string)$report['created_at'])) ?></td>
                                <td><span class="badge <?= Helper::e($prioritasClass) ?>"><i></i><?= Helper::e(ucfirst($pr)) ?></span></td>
                                <td><span class="badge <?= Helper::e($badgeClass) ?>"><i></i><?= Helper::e($st) ?></span></td>
                                <td class="actions"><div class="row"><a class="icon-btn" href="detail-laporan.php?id=<?= (int)$report['id_laporan'] ?>" aria-label="Lihat detail"><span class="material-symbols-rounded" aria-hidden="true">visibility</span></a></div></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="pager">
                <span class="t-caption muted">Menampilkan <?= count($reports) ?> dari <?= $total ?> laporan</span>
                <div class="pages">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="page-btn active" aria-current="page"><?= $i ?></span>
                        <?php else: ?>
                            <a class="page-btn" href="?<?= http_build_query(array_merge($filters, ['page' => $i, 'offset' => null])) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>