<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/Constants.php';
require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/core/Helper.php';
require_once __DIR__ . '/../../app/models/FacilityItemModel.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';

$currentUser = Auth::guard([ROLE_MAHASISWA]);

$pageTitle = 'Daftar Fasilitas';
$activeMenu = 'fasilitas';

// Load models
$facilityModel = new FacilityItemModel();
$masterModel = new MasterDataModel();

// Get categories for filter chips
$categories = $masterModel->allCategories(true);

// Get filter params
$filterKategori = $_GET['kategori'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$filterSearch = $_GET['search'] ?? '';

// Build filters for catalog
$filters = [];
if ($filterKategori !== '') {
    $filters['kategori'] = $filterKategori;
}
if ($filterStatus !== '') {
    $filters['status'] = $filterStatus;
}
if ($filterSearch !== '') {
    $filters['search'] = $filterSearch;
}

// Get facilities from catalog
$facilities = $facilityModel->catalog($filters);

// Helper to map kondisi to quality class
function kondisiToQualityClass(string $kondisi): string
{
    return match ($kondisi) {
        'baik' => 'baik',
        'ringan' => 'cukup',
        'berat' => 'buruk',
        default => 'baik',
    };
}

// Helper to format location
function formatLocation(array $facility): string
{
    $parts = [];
    if (!empty($facility['building'])) {
        $parts[] = $facility['building'];
    }
    // Note: v_fasilitas might not have floor/room separately, check 'building' field
    return $parts !== [] ? implode(', ', $parts) : '-';
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($pageTitle) ?> | SIPERUSAK</title>
<meta name="description" content="SIPERUSAK: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body data-page="fasilitas" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Daftar Fasilitas</h1><p class="secondary">Pilih barang untuk melaporkan kerusakan.</p></div>
    </div>
    <div data-filter-scope class="stack">
      <div class="filters">
        <div class="searchbox"><span class="material-symbols-rounded" aria-hidden="true">search</span><input class="input" type="search" data-search placeholder="Cari nama barang atau kode" aria-label="Cari nama barang atau kode" value="<?= Helper::e($filterSearch) ?>"></div>
        <div class="chips">
          <button type="button" class="chip <?= $filterKategori === '' ? 'active' : '' ?>" data-chip="Semua" aria-pressed="<?= $filterKategori === '' ? 'true' : 'false' ?>">Semua</button>
          <?php foreach ($categories as $cat): ?>
            <button type="button" class="chip <?= $filterKategori === $cat['nama_kategori'] ? 'active' : '' ?>" data-chip="<?= Helper::e($cat['nama_kategori']) ?>" aria-pressed="<?= $filterKategori === $cat['nama_kategori'] ? 'true' : 'false' ?>"><?= Helper::e($cat['nama_kategori']) ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="fac-grid">
        <?php if ($facilities === []): ?>
          <p class="empty-row text-center-py" data-empty>Tidak ada barang yang cocok dengan pencarian Anda.</p>
        <?php else: ?>
          <?php foreach ($facilities as $facility):
            $qualityClass = kondisiToQualityClass($facility['status'] ?? 'baik');
            $location = formatLocation($facility);
            $kode = Helper::e($facility['code'] ?? '');
            $nama = Helper::e($facility['name'] ?? '');
            $kategori = Helper::e($facility['category'] ?? '');
            $icon = $facility['icon'] ?? 'build';
            $statusLabel = ucfirst($facility['status'] ?? 'baik');
          ?>
          <article class="card fac-card" data-item data-cat="<?= $kategori ?>">
            <div class="fac-head"><span class="icon-box"><span class="material-symbols-rounded" aria-hidden="true"><?= Helper::e($icon) ?></span></span><div><h3 class="t-headline-sm"><?= $nama ?></h3><div class="t-caption muted"><?= $kode ?> · <?= $kategori ?></div></div></div>
            <div class="fac-loc"><span class="material-symbols-rounded" aria-hidden="true">location_on</span><span><?= Helper::e($location) ?></span></div>
            <span class="quality <?= $qualityClass ?>"><i></i><?= Helper::e($statusLabel) ?></span>
            <a class="btn btn-secondary btn-block" href="buat-laporan.php?kode=<?= $kode ?>"><span class="material-symbols-rounded" aria-hidden="true">report</span>Laporkan</a>
          </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="card flush"><div class="pager"><span class="t-caption muted">Menampilkan <span data-count><?= count($facilities) ?></span> barang</span></div></div>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>