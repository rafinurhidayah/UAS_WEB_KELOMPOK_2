<?php
declare(strict_types=1);

require_once __DIR__ . '/app/config/Constants.php';
require_once __DIR__ . '/app/core/Auth.php';
require_once __DIR__ . '/app/core/Helper.php';
require_once __DIR__ . '/app/models/FacilityItemModel.php';
require_once __DIR__ . '/app/models/ReportModel.php';

$currentUser = Auth::user();
$flashes = Helper::allFlash();

// Dashboard path based on role
$dashboardPath = '/pages/auth/login.php';
if ($currentUser !== null) {
    $dashboardPath = ROLE_HOME[(string) ($currentUser['nama_role'] ?? '')] ?? '/index.php';
}
$dashboardHref = $currentUser !== null && is_file(APP_ROOT . $dashboardPath)
    ? ltrim($dashboardPath, '/')
    : 'index.php';

// Load models for public catalog
$facilityModel = new FacilityItemModel();
$reportModel = new ReportModel();

// Get active facilities for public display (limit to 6 for hero section)
$featuredFacilities = $facilityModel->catalog(['limit' => 6]);

// Get statistics for public display
$stats = $reportModel->statsSummary();

// Helper to map kondisi to quality class and label
function kondisiToQualityClass(string $kondisi): string
{
    return match ($kondisi) {
        'baik' => 'baik',
        'ringan' => 'cukup',
        'berat' => 'buruk',
        default => 'baik',
    };
}

function formatLocation(array $facility): string
{
    $parts = [];
    if (!empty($facility['building'])) {
        $parts[] = $facility['building'];
    }
    return $parts !== [] ? implode(', ', $parts) : '-';
}

// Determine report button behavior
// If logged in as Mahasiswa -> go to buat-laporan.php
// If logged in as other role -> go to their dashboard
// If not logged in -> go to login page with redirect back
function getReportAction(array $facility, ?array $currentUser): string
{
    $kode = $facility['code'] ?? '';
    $base = BASE_URL . '/pages/mahasiswa/buat-laporan.php?kode=' . urlencode($kode);

    if ($currentUser === null) {
        // Not logged in -> login page with redirect
        $redirect = urlencode(BASE_URL . '/pages/mahasiswa/buat-laporan.php?kode=' . urlencode($kode));
        return BASE_URL . '/pages/auth/login.php?redirect=' . $redirect;
    }

    $role = (string) ($currentUser['nama_role'] ?? '');
    if ($role === ROLE_MAHASISWA) {
        return $base;
    }

    // Petugas/Admin -> their dashboard
    return BASE_URL . '/' . ($dashboardPath ?? 'index.php');
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Beranda | SIPERUSAK</title>
<meta name="description" content="SIPERUSAK: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body data-page="beranda" data-base="">
<header class="pub-header">
<a class="brand pad-0" href="index.php"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">apartment</span></span><div><div class="brand-name">SIPERUSAK</div><div class="t-caption muted">Portal Fasilitas Kampus</div></div></a>
<nav class="pub-nav" aria-label="Navigasi utama"><a href="index.php" class="active">Beranda</a><a href="index.php#fasilitas">Fasilitas</a><a href="index.php#alur">Alur Pelaporan</a><a href="index.php#statistik">Statistik</a></nav>
<div class="pub-actions">
  <?php if ($currentUser !== null): ?>
    <span class="t-label-md" style="align-self:center"><?= Helper::e($currentUser['nama']) ?></span>
    <a class="btn btn-secondary" href="<?= Helper::e($dashboardHref) ?>"><span class="material-symbols-rounded" aria-hidden="true">dashboard</span>Dashboard</a>
    <a class="btn btn-primary" href="pages/auth/logout.php"><span class="material-symbols-rounded" aria-hidden="true">logout</span>Keluar</a>
  <?php else: ?>
    <a class="btn btn-ghost" href="pages/auth/login.php">Masuk</a>
    <a class="btn btn-primary" href="pages/auth/register.php">Daftar Mahasiswa</a>
  <?php endif; ?>
</div>
</header>
<main>
<?php if ($flashes !== []): ?>
<div class="container" style="padding-top:16px">
  <div class="stack-sm">
    <?php foreach ($flashes as $flash): ?>
      <?php
        $flashType = in_array(($flash['type'] ?? 'info'), ['success', 'error', 'info'], true) ? $flash['type'] : 'info';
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
      <div class="note" role="status" style="<?= $flashStyle ?>">
        <span class="material-symbols-rounded" aria-hidden="true"><?= $flashIcon ?></span>
        <span><?= Helper::e($flash['message'] ?? '') ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
<div class="container">
<section class="hero" aria-labelledby="hero-title">
  <div class="hero-left">
    <span class="eyebrow"><i></i>Portal Pelaporan Fasilitas Kampus</span>
    <h1 id="hero-title">Pelaporan Kerusakan Fasilitas Kampus Lebih Mudah</h1>
    <p class="lead">SIPERUSAK membantu mahasiswa melaporkan kerusakan fasilitas kampus dan memantau proses penanganannya secara terstruktur, transparan, dan akuntabel oleh Biro Sarana &amp; Prasarana.</p>
    <div class="cta-row">
      <?php if ($currentUser !== null): ?>
        <a class="btn btn-primary" href="<?= Helper::e($dashboardHref) ?>"><span class="material-symbols-rounded" aria-hidden="true">add_circle</span>Mulai Buat Laporan</a>
      <?php else: ?>
        <a class="btn btn-primary" href="pages/auth/register.php"><span class="material-symbols-rounded" aria-hidden="true">add_circle</span>Mulai Buat Laporan</a>
      <?php endif; ?>
      <a class="btn btn-secondary" href="#fasilitas"><span class="material-symbols-rounded" aria-hidden="true">search</span>Lihat Fasilitas</a>
    </div>
    <div class="trust"><span><span class="material-symbols-rounded" aria-hidden="true">inventory_2</span>Katalog Terpadu Sarpras</span><span><span class="material-symbols-rounded" aria-hidden="true">schedule</span>Pelacakan Progres Terbuka</span><span><span class="material-symbols-rounded" aria-hidden="true">assignment_turned_in</span>Transparansi Penanganan</span></div>
  </div>
  <aside class="card" aria-label="Portal layanan">
    <div class="flex-between">
      <div class="flex-center-gap"><span class="icon-box"><span class="material-symbols-rounded" aria-hidden="true">domain_verification</span></span><div><div class="t-headline-sm">Portal Layanan Sarpras</div><div class="t-caption muted">Sistem Terpadu Inventaris Kampus</div></div></div>
      <span class="pill">Aktif</span>
    </div>
    <div class="portal-row"><span class="material-symbols-rounded" aria-hidden="true">search</span><div><div class="t-body-strong">Identifikasi Fasilitas</div><p class="t-caption secondary">Pilih gedung, ruang, dan nama sarana yang mengalami kendala teknis.</p></div></div>
    <div class="portal-row"><span class="material-symbols-rounded" aria-hidden="true">fact_check</span><div><div class="t-body-strong">Pelaporan Terstruktur</div><p class="t-caption secondary">Lengkapi dokumentasi foto fisik dan deskripsi keluhan secara objektif.</p></div></div>
    <div class="portal-row"><span class="material-symbols-rounded" aria-hidden="true">timeline</span><div><div class="t-body-strong">Monitoring Penanganan</div><p class="t-caption secondary">Pantau tahapan verifikasi administrasi hingga perbaikan oleh tim sarpras.</p></div></div>
  </aside>
</section>
</div>
<section class="section tight-top" id="statistik" aria-label="Statistik"><div class="container"><div class="stats"><div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">assignment</span></span><span class="t-label-md secondary">Total Laporan</span></div><div class="t-display"><?= (int)($stats['total'] ?? 0) ?></div></div><div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">hourglass_top</span></span><span class="t-label-md secondary">Menunggu Verifikasi</span></div><div class="t-display"><?= (int)($stats['Menunggu'] ?? 0) ?></div></div><div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">build</span></span><span class="t-label-md secondary">Sedang Ditangani</span></div><div class="t-display"><?= (int)(($stats['Diverifikasi'] ?? 0) + ($stats['Diproses'] ?? 0)) ?></div></div><div class="card stat"><div class="stat-top"><span class="icon-box sm"><span class="material-symbols-rounded" aria-hidden="true">task_alt</span></span><span class="t-label-md secondary">Laporan Selesai</span></div><div class="t-display"><?= (int)($stats['Selesai'] ?? 0) ?></div></div></div></div></section>
<section class="section" id="fasilitas"><div class="container">
  <div class="section-head"><h2 class="t-headline-lg">Fasilitas Kampus</h2><p class="secondary">Direktori sarana dan prasarana yang dapat dilaporkan oleh mahasiswa.</p></div>
  <div class="fac-grid">
    <?php if ($featuredFacilities === []): ?>
      <p class="t-caption secondary" style="grid-column: 1/-1;">Belum ada data fasilitas.</p>
    <?php else: ?>
      <?php foreach ($featuredFacilities as $facility):
        $qualityClass = kondisiToQualityClass($facility['status'] ?? 'baik');
        $location = formatLocation($facility);
        $kode = Helper::e($facility['code'] ?? '');
        $nama = Helper::e($facility['name'] ?? '');
        $kategori = Helper::e($facility['category'] ?? '');
        $icon = $facility['icon'] ?? 'build';
        $statusLabel = ucfirst($facility['status'] ?? 'baik');
        $reportUrl = getReportAction($facility, $currentUser);
      ?>
      <article class="card fac-card">
        <div class="fac-head"><span class="icon-box"><span class="material-symbols-rounded" aria-hidden="true"><?= Helper::e($icon) ?></span></span><div><h3 class="t-headline-sm"><?= $nama ?></h3><div class="t-caption muted"><?= $kode ?> · <?= $kategori ?></div></div></div>
        <div class="fac-loc"><span class="material-symbols-rounded" aria-hidden="true">location_on</span><span><?= Helper::e($location) ?></span></div>
        <span class="quality <?= $qualityClass ?>"><i></i><?= Helper::e($statusLabel) ?></span>
        <a class="btn btn-secondary btn-block" href="<?= Helper::e($reportUrl) ?>"><span class="material-symbols-rounded" aria-hidden="true">report</span>Laporkan</a>
      </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <div class="text-center" style="margin-top:16px"><a class="btn btn-secondary" href="pages/mahasiswa/daftar-fasilitas.php"><span class="material-symbols-rounded" aria-hidden="true">inventory_2</span>Lihat Semua Fasilitas</a></div>
</div></section>
<section class="section tight-top" id="alur"><div class="container">
  <div class="section-head"><h2 class="t-headline-lg">3 Langkah Mudah Pengaduan Sarpras</h2></div>
  <div class="steps"><div class="card"><span class="step-num">1</span><h3 class="t-headline-sm">Temukan Fasilitas</h3><p class="secondary">Pilih jenis fasilitas, lokasi, dan kode inventaris barang yang rusak.</p></div><div class="card"><span class="step-num">2</span><h3 class="t-headline-sm">Unggah Foto &amp; Deskripsi</h3><p class="secondary">Sertakan foto bukti dan uraikan kerusakan secara jelas dan objektif.</p></div><div class="card"><span class="step-num">3</span><h3 class="t-headline-sm">Pantau Penanganan Petugas</h3><p class="secondary">Lihat perubahan status dan catatan tindak lanjut hingga laporan selesai.</p></div></div>
</div></section>
<section class="section tight-top"><div class="container">
  <div class="cta-banner"><div><h2 class="t-headline-lg">Temukan Kerusakan Fasilitas?</h2><p>Buat akun mahasiswa dan laporkan sekarang agar segera ditangani Biro Sarana &amp; Prasarana.</p></div>
  <?php if ($currentUser !== null): ?>
    <a class="btn btn-secondary" href="<?= Helper::e($dashboardHref) ?>">Buka Dashboard</a>
  <?php else: ?>
    <a class="btn btn-secondary" href="pages/auth/register.php">Daftar Mahasiswa</a>
  <?php endif; ?>
  </div>
</div></section>
</main>
<footer class="footer"><div class="container">© 2026 SIPERUSAK Biro Sarana &amp; Prasarana Kampus. Hak Cipta Dilindungi.</div></footer>
<?= Auth::userScript() ?>
<script src="assets/js/app.js"></script>
</body>
</html>