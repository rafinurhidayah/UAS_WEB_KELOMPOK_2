<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';

$currentUser = Auth::guard(['Petugas']);
$pageTitle = 'Edit Barang';
$activeMenu = 'data-barang';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $pageTitle ?> | SIGAP</title>
<meta name="description" content="SIGAP: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css?v=2">
</head>
<body data-page="form-barang" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Edit Barang</h1><p class="secondary">Perbarui identitas, lokasi, atau kondisi barang AC-002.</p></div>
    </div>
<div class="split">
<form class="card" id="item-form" data-done="Perubahan barang berhasil disimpan." novalidate style="gap:18px;padding:28px">
  <div class="field"><label for="f-jenis">Jenis Fasilitas</label><select class="select" id="f-jenis" name="jenis"><option value="">Pilih salah satu</option><option value="AC" selected>AC</option><option value="Proyektor">Proyektor</option><option value="Komputer">Komputer</option><option value="Meja dan Kursi">Meja dan Kursi</option><option value="Kran Air">Kran Air</option><option value="Access Point">Access Point</option></select></div>
  <div class="field"><label for="f-lokasi">Lokasi Penempatan</label><select class="select" id="f-lokasi" name="lokasi"><option value="">Pilih salah satu</option><option value="Gedung A, Ruang 101">Gedung A, Ruang 101</option><option value="Gedung A, Ruang 201" selected>Gedung A, Ruang 201</option><option value="Gedung B, Ruang Seminar">Gedung B, Ruang Seminar</option><option value="Gedung B, Lantai 2">Gedung B, Lantai 2</option><option value="Gedung C, Lantai 1">Gedung C, Lantai 1</option><option value="Laboratorium Komputer">Laboratorium Komputer</option></select></div>
  <div class="form-row"><div class="field"><label for="f-kode">Kode Inventaris</label>
<input class="input" id="f-kode" name="kode" type="text" placeholder="" value="AC-002"></div><div class="field"><label for="f-nama">Nama / Identitas Barang</label>
<input class="input" id="f-nama" name="nama" type="text" placeholder="" value="AC Split 2 PK"></div></div>
  <div class="field"><label for="f-kondisi">Kondisi Barang</label><select class="select" id="f-kondisi" name="kondisi"><option value="">Pilih kondisi (Sangat Baik, Baik, Cukup, Buruk)</option><option value="sangat-baik">Sangat Baik</option><option value="baik">Baik</option><option value="cukup">Cukup</option><option value="buruk">Buruk</option></select></div>
  <div class="form-actions split">
    <button type="button" class="btn btn-danger" data-confirm="Barang yang pernah memiliki laporan tidak dihapus permanen, hanya dinonaktifkan agar riwayat tetap terjaga." data-confirm-title="Nonaktifkan barang AC-002?" data-redirect="data-barang.php" data-done="Barang AC-002 dinonaktifkan."><span class="material-symbols-rounded" aria-hidden="true">block</span>Nonaktifkan Barang</button>
    <div style="display:flex;gap:12px;flex-wrap:wrap"><a class="btn btn-secondary" href="data-barang.php">Batal</a><button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan Perubahan</button></div>
  </div>
</form>
<aside class="card"><h2 class="t-headline-sm">Riwayat Laporan Barang</h2><div class="stack-sm"><div class="mini-item"><div><div class="t-body-strong">LPR-2611-012</div><div class="t-caption muted">29 Nov 2026</div></div><span class="badge menunggu"><i></i>Menunggu</span></div>
<div class="mini-item"><div><div class="t-body-strong">LPR-2610-002</div><div class="t-caption muted">28 Okt 2026</div></div><span class="badge selesai"><i></i>Selesai</span></div></div>
<div class="note verified"><span class="material-symbols-rounded" aria-hidden="true">info</span><span>Barang yang pernah memiliki laporan tidak dapat dihapus permanen. Gunakan Nonaktifkan agar riwayat tetap terjaga.</span></div></aside>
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
