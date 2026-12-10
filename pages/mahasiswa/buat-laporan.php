<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/Constants.php';
require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/core/Helper.php';
require_once __DIR__ . '/../../app/models/FacilityItemModel.php';
require_once __DIR__ . '/../../app/models/MasterDataModel.php';
require_once __DIR__ . '/../../app/controllers/MahasiswaController.php';

// Handle POST request (self-submit PRG pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new MahasiswaController())->handle();
}

$currentUser = Auth::guard([ROLE_MAHASISWA]);

$pageTitle = 'Buat Laporan';
$activeMenu = 'buat-laporan';

// Load models
$facilityModel = new FacilityItemModel();
$masterModel = new MasterDataModel();

// Get all active facility items for dropdown
$facilityOptions = $facilityModel->options();

// Get pre-selected item from query string (kode_barang)
$prefillKode = $_GET['kode'] ?? '';
$prefillItem = null;
if ($prefillKode !== '') {
    $prefillItem = $facilityModel->findByKode($prefillKode);
}

// Flash messages
$flashSuccess = Helper::getFlash('success');
$flashError = Helper::getFlash('error');

// CSRF token for form
$csrfField = Helper::csrfField();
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
<body data-page="buat-laporan" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Buat Laporan Kerusakan</h1><p class="secondary">Lengkapi formulir berikut. Kode laporan dibuat otomatis oleh sistem.</p></div>
    </div>

    <?php if ($flashSuccess): ?>
      <div class="alert alert-success" role="alert"><?= Helper::e($flashSuccess['message'] ?? '') ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
      <div class="alert alert-error" role="alert"><?= Helper::e($flashError['message'] ?? '') ?></div>
    <?php endif; ?>

    <div class="split">
      <form class="card gap-18-p-28" id="report-form" novalidate method="POST" action="<?= Helper::e(BASE_URL . '/pages/mahasiswa/buat-laporan.php') ?>" enctype="multipart/form-data">
        <?= $csrfField ?>
        <input type="hidden" name="action" value="create_report">
        <input type="hidden" name="return_to" value="<?= Helper::e(BASE_URL . '/pages/mahasiswa/buat-laporan.php') ?>">

        <div class="field">
          <label for="f-barang">Barang / Kode Inventaris <span class="required" aria-hidden="true">*</span></label>
          <select class="select" id="f-barang" name="id_barang" required>
            <option value="">Pilih barang terdaftar</option>
            <?php foreach ($facilityOptions as $item):
              $itemKode = Helper::e($item['kode_barang']);
              $itemNama = Helper::e($item['nama_label']);
              $itemJenis = Helper::e($item['nama_fasilitas']);
              $itemLokasi = Helper::e($item['gedung'] . ($item['lantai'] ? ', Lantai ' . $item['lantai'] : '') . ($item['nama_ruangan'] ? ', ' . $item['nama_ruangan'] : ''));
              $itemKondisi = Helper::e($item['kondisi']);
              $selected = ($prefillItem !== null && (int)$item['id_barang'] === (int)$prefillItem['id_barang']) ? 'selected' : '';
            ?>
              <option value="<?= (int)$item['id_barang'] ?>" data-jenis="<?= $itemJenis ?>" data-nama="<?= $itemNama ?>" data-lokasi="<?= $itemLokasi ?>" data-kondisi="<?= $itemKondisi ?>" <?= $selected ?>>
                <?= $itemKode ?> · <?= $itemNama ?>
              </option>
            <?php endforeach; ?>
          </select>
          <span class="hint">Pilih barang yang akan dilaporkan. Jenis, lokasi, dan kondisi akan terisi otomatis.</span>
        </div>

        <div class="field">
          <label for="f-jenis">Jenis Fasilitas</label>
          <select class="select" id="f-jenis" name="jenis" disabled>
            <option value="">Terisi otomatis</option>
          </select>
        </div>

        <div class="field">
          <label for="f-lokasi">Lokasi Fasilitas</label>
          <select class="select" id="f-lokasi" name="lokasi" disabled>
            <option value="">Terisi otomatis</option>
          </select>
        </div>

        <div class="field">
          <label for="f-kondisi">Kondisi Saat Ini</label>
          <select class="select" id="f-kondisi" name="kondisi" disabled>
            <option value="">Terisi otomatis</option>
          </select>
        </div>

        <div class="field">
          <label for="f-deskripsi">Deskripsi Kerusakan <span class="required" aria-hidden="true">*</span></label>
          <textarea class="textarea" id="f-deskripsi" name="deskripsi" rows="5" placeholder="Jelaskan kondisi kerusakan secara jelas dan objektif..." required maxlength="1000"></textarea>
          <span class="hint">Maksimal 1000 karakter.</span>
        </div>

        <div class="field">
          <label for="f-prioritas">Prioritas <span class="required" aria-hidden="true">*</span></label>
          <select class="select" id="f-prioritas" name="prioritas" required>
            <option value="">Pilih prioritas</option>
            <?php foreach (PRIORITAS_LIST as $p): ?>
              <option value="<?= Helper::e($p) ?>"><?= Helper::e(ucfirst($p)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <span class="field-label">Foto Bukti Kerusakan</span>
          <label class="dropzone" tabindex="0">
            <span class="material-symbols-rounded" aria-hidden="true">cloud_upload</span>
            <span class="t-body-strong">Unggah foto bukti kerusakan</span>
            <span class="t-caption muted">Format JPG, PNG, atau WebP, ukuran maksimal 5 MB per file (maks. 5 foto)</span>
            <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple id="foto-input">
          </label>
          <div class="preview-grid" id="previews" role="list" aria-label="Pratinjau foto bukti"></div>
        </div>

        <div class="form-actions">
          <a class="btn btn-secondary" href="daftar-fasilitas.php"><span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>Kembali</a>
          <button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">send</span>Kirim Laporan</button>
        </div>
      </form>
      <aside class="card" aria-label="Ringkasan barang">
        <h2 class="t-headline-sm">Ringkasan Barang</h2>
        <div class="stack-sm">
          <div class="kv"><div class="k">Kode Inventaris</div><div class="v" id="sum-kode">-</div></div>
          <div class="kv"><div class="k">Nama Barang</div><div class="v" id="sum-nama">-</div></div>
          <div class="kv"><div class="k">Jenis Fasilitas</div><div class="v" id="sum-jenis">-</div></div>
          <div class="kv"><div class="k">Lokasi</div><div class="v" id="sum-lokasi">-</div></div>
          <div class="kv"><div class="k">Kondisi</div><div class="v" id="sum-kondisi">-</div></div>
        </div>
        <div class="note waiting"><span class="material-symbols-rounded" aria-hidden="true">info</span><span>Status awal laporan adalah Menunggu hingga diverifikasi petugas.</span></div>
      </aside>
    </div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const barangSelect = document.getElementById('f-barang');
  const jenisSelect = document.getElementById('f-jenis');
  const lokasiSelect = document.getElementById('f-lokasi');
  const kondisiSelect = document.getElementById('f-kondisi');

  // Summary elements
  const sumKode = document.getElementById('sum-kode');
  const sumNama = document.getElementById('sum-nama');
  const sumJenis = document.getElementById('sum-jenis');
  const sumLokasi = document.getElementById('sum-lokasi');
  const sumKondisi = document.getElementById('sum-kondisi');

  function updateSummary(option) {
    if (!option || option.value === '') {
      sumKode.textContent = '-';
      sumNama.textContent = '-';
      sumJenis.textContent = '-';
      sumLokasi.textContent = '-';
      sumKondisi.textContent = '-';
      return;
    }
    sumKode.textContent = option.value ? (option.dataset.kode || '-') : '-';
    sumNama.textContent = option.dataset.nama || '-';
    sumJenis.textContent = option.dataset.jenis || '-';
    sumLokasi.textContent = option.dataset.lokasi || '-';
    sumKondisi.textContent = option.dataset.kondisi ? option.dataset.kondisi.charAt(0).toUpperCase() + option.dataset.kondisi.slice(1) : '-';

    // Also update the disabled selects
    jenisSelect.value = option.dataset.jenis || '';
    lokasiSelect.value = option.dataset.lokasi || '';
    kondisiSelect.value = option.dataset.kondisi || '';
  }

  // Initialize from pre-selected
  const selectedOption = barangSelect.options[barangSelect.selectedIndex];
  updateSummary(selectedOption);

  barangSelect.addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    updateSummary(opt);
  });

  // File preview
  const fotoInput = document.getElementById('foto-input');
  const previews = document.getElementById('previews');

  fotoInput.addEventListener('change', function() {
    previews.innerHTML = '';
    const files = Array.from(this.files).slice(0, 5);
    files.forEach((file, index) => {
      if (!file.type.match(/^image\/(jpeg|png|webp)$/)) {
        return;
      }
      const reader = new FileReader();
      reader.onload = function(e) {
        const wrapper = document.createElement('div');
        wrapper.className = 'preview-item';
        wrapper.innerHTML = `
          <img src="${e.target.result}" alt="Pratinjau foto ${index + 1}" loading="lazy">
          <button type="button" class="preview-remove" data-index="${index}" aria-label="Hapus foto">
            <span class="material-symbols-rounded">close</span>
          </button>
        `;
        previews.appendChild(wrapper);
      };
      reader.readAsDataURL(file);
    });
  });

  // Remove preview (note: this only removes from UI, not from file input - user needs to re-select)
  previews.addEventListener('click', function(e) {
    const btn = e.target.closest('.preview-remove');
    if (btn) {
      btn.closest('.preview-item').remove();
    }
  });
});
</script>
<script src="../../assets/js/app.js"></script>
</body>
</html>