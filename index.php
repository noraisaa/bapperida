<?php
include 'config/koneksi.php';
include 'config/kolaborasi_helper.php';

ensureKolaborasiColumns($conn);

$jenisMitraOptions = getJenisMitraOptions();
$keyword = trim($_GET['cari'] ?? '');
$tahunFilter = trim($_GET['tahun'] ?? '');
$jenisMitraFilter = trim($_GET['jenis_mitra'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$itemsPerPage = 3;

$conditions = [];

if ($keyword !== '') {
    $safeKeyword = mysqli_real_escape_string($conn, $keyword);
    $conditions[] = "(nama_proyek LIKE '%$safeKeyword%' OR mitra LIKE '%$safeKeyword%' OR deskripsi LIKE '%$safeKeyword%' OR jenis_mitra LIKE '%$safeKeyword%')";
}

if ($tahunFilter !== '') {
    $safeTahun = mysqli_real_escape_string($conn, $tahunFilter);
    $conditions[] = "tahun = '$safeTahun'";
}

if ($jenisMitraFilter !== '') {
    $safeJenis = mysqli_real_escape_string($conn, $jenisMitraFilter);
    $conditions[] = "jenis_mitra = '$safeJenis'";
}

if ($statusFilter !== '') {
    $safeStatus = mysqli_real_escape_string($conn, $statusFilter);
    $conditions[] = "status = '$safeStatus'";
}

$whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM kolaborasi $whereSql");
$filteredTotal = mysqli_fetch_assoc($countResult)['total'] ?? 0;
$totalPages = max(1, (int) ceil($filteredTotal / $itemsPerPage));

if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}

$offset = ($currentPage - 1) * $itemsPerPage;
$result = mysqli_query($conn, "SELECT * FROM kolaborasi $whereSql ORDER BY tahun DESC, id DESC LIMIT $itemsPerPage OFFSET $offset");
$kolaborasiList = [];
while ($row = mysqli_fetch_assoc($result)) {
    $row['jenis_mitra'] = normalizeJenisMitra($row['jenis_mitra'] ?? '');
    $kolaborasiList[] = $row;
}

$tahunResult = mysqli_query($conn, "SELECT DISTINCT tahun FROM kolaborasi WHERE tahun IS NOT NULL AND tahun != '' ORDER BY tahun DESC");
$tahunList = [];
while ($tahunRow = mysqli_fetch_assoc($tahunResult)) {
    $tahunList[] = $tahunRow['tahun'];
}

$totalKolaborasi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kolaborasi"))['total'];
$totalAktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kolaborasi WHERE status='Aktif'"))['total'];
$totalSelesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kolaborasi WHERE status='Selesai'"))['total'];
$totalMitra = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT mitra) as total FROM kolaborasi"))['total'];
$paginationQuery = $_GET;
unset($paginationQuery['page']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sistem Kolaborasi BAPPERIDA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root {
      --primary: #0b2347;
      --primary-soft: #1f4f8c;
      --accent: #d73b36;
      --surface: #ffffff;
      --line: rgba(219, 227, 238, 0.95);
      --text-main: #12365d;
      --text-soft: #60738f;
      --shadow: 0 24px 60px rgba(11, 35, 71, 0.11);
    }

    body {
      margin: 0;
      font-family: 'Poppins', sans-serif;
      color: var(--text-main);
      background:
        radial-gradient(circle at top left, rgba(215, 59, 54, 0.08), transparent 18%),
        linear-gradient(180deg, #fcfbf8 0%, #f5f1ec 100%);
    }

    .site-nav {
      background: rgba(255,255,255,0.96);
      border-bottom: 1px solid var(--line);
      box-shadow: 0 10px 35px rgba(18, 55, 42, 0.06);
    }

    .brand-wrap {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .brand-badge {
      width: 32px;
      height: 40px;
      border-radius: 10px;
      background: rgba(255,255,255,0.98);
      border: 1px solid #dbe4d4;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 3px;
      box-shadow: var(--shadow);
    }

    .brand-text strong {
      font-size: 0.98rem;
      line-height: 1.1;
    }

    .brand-text .small {
      font-size: 0.72rem;
    }

    .brand-badge img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }

    .hero {
      padding: 12px 0 8px;
    }

    .hero-card {
      background:
        linear-gradient(135deg, rgba(11, 35, 71, 0.98), rgba(31, 79, 140, 0.92)),
        url('https://www.transparenttextures.com/patterns/cartographer.png');
      color: #fff;
      border-radius: 18px;
      overflow: hidden;
      position: relative;
      box-shadow: 0 24px 60px rgba(18, 55, 42, 0.16);
    }

    .hero-card::before {
      content: "";
      position: absolute;
      inset: auto -90px -110px auto;
      width: 220px;
      height: 220px;
      background: radial-gradient(circle, rgba(215, 59, 54, 0.28), transparent 70%);
    }

    .hero-content {
      position: relative;
      z-index: 1;
      padding: 16px 18px;
    }

    .hero h1 {
      font-size: clamp(1.34rem, 2.3vw, 1.9rem);
      line-height: 1.2;
      margin-bottom: 6px;
      font-weight: 700;
    }

    .hero p {
      color: rgba(255,255,255,0.78);
      font-size: 0.9rem;
      line-height: 1.55;
      max-width: 680px;
    }

    .stats-grid {
      margin-top: 8px;
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 8px;
    }

    .stat-box {
      display: flex;
      align-items: center;
      gap: 10px;
      background: rgba(255,255,255,0.1);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 14px;
      padding: 10px 12px;
    }

    .stat-box strong {
      display: block;
      min-width: 36px;
      font-size: 0.98rem;
      margin-bottom: 0;
      line-height: 1;
    }

    .stat-box span {
      font-size: 0.76rem;
      line-height: 1.25;
    }

    .section-card {
      background: rgba(255,255,255,0.96);
      border-radius: 16px;
      border: 1px solid var(--line);
      box-shadow: var(--shadow);
    }

    .search-card {
      margin-top: -8px;
      position: relative;
      z-index: 2;
    }

    .project-card {
      background: #fff;
      border-radius: 14px;
      border: 1px solid #dde6d7;
      overflow: hidden;
      height: 100%;
      min-height: 410px;
      display: flex;
      flex-direction: column;
      box-shadow: 0 20px 50px rgba(18, 55, 42, 0.08);
    }

    .project-image {
      height: 108px;
      background: linear-gradient(135deg, #12372a, #436850);
      position: relative;
      overflow: hidden;
    }

    .project-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .project-image .placeholder {
      width: 100%;
      height: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: rgba(255,255,255,0.82);
      font-size: 2rem;
      background:
        linear-gradient(135deg, rgba(18, 55, 42, 0.95), rgba(67, 104, 80, 0.9)),
        url('https://www.transparenttextures.com/patterns/cartographer.png');
    }

    .project-body {
      padding: 12px;
      display: flex;
      flex-direction: column;
      flex: 1;
    }

    .project-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin-bottom: 8px;
    }

    .meta-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 9px;
      border-radius: 999px;
      background: #eef3fb;
      color: var(--primary);
      font-size: 0.72rem;
      font-weight: 600;
    }

    .project-title {
      font-size: 0.82rem;
      line-height: 1.4;
      margin-bottom: 4px;
    }

    .project-description {
      color: var(--text-soft);
      margin-bottom: 6px;
      line-height: 1.35;
      min-height: 72px;
      max-height: 72px;
      overflow: hidden;
      font-size: 0.76rem;
    }

    .project-details {
      font-size: 0.76rem;
      color: var(--text-soft);
    }

    .project-details strong {
      color: var(--text-main);
    }

    .project-footer {
      margin-top: auto;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .btn-project-detail {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 0.42rem 0.64rem;
      border-radius: 10px;
      background: var(--primary);
      color: #fff;
      font-weight: 600;
      border: 1px solid var(--primary);
      font-size: 0.74rem;
    }

    .btn-project-detail:hover {
      background: var(--primary-soft);
      border-color: var(--primary-soft);
      color: #fff;
    }

    .filter-panel {
      background: linear-gradient(180deg, #ffffff 0%, #f8f5f0 100%);
      border: 1px solid #dbe3ee;
      border-radius: 18px;
      padding: 10px;
    }

    .filter-label {
      font-size: 0.78rem;
      font-weight: 600;
      color: var(--text-main);
      margin-bottom: 0.55rem;
    }

    .filter-input,
    .filter-select {
      min-height: 44px;
      border-radius: 12px;
      border: 1px solid #d8e1ec;
      background-color: #fff;
      color: var(--text-main);
      box-shadow: none;
      font-size: 0.84rem;
    }

    .filter-input::placeholder {
      color: #7386a2;
      font-size: 0.82rem;
    }

    .filter-input:focus,
    .filter-select:focus {
      border-color: rgba(11, 35, 71, 0.35);
      box-shadow: 0 0 0 0.2rem rgba(11, 35, 71, 0.09);
    }

    .filter-select.placeholder {
      color: #7386a2;
    }

    .filter-input {
      padding-left: 14px;
      padding-right: 14px;
    }

    .filter-select {
      text-align: center;
      text-align-last: center;
      padding-left: 12px;
      padding-right: 32px;
    }

    .btn-filter {
      min-height: 44px;
      height: 44px;
      width: 44px;
      border-radius: 12px;
      font-weight: 600;
      background: var(--primary);
      border-color: var(--primary);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      font-size: 0.84rem;
      line-height: 1.1;
      padding: 0;
      white-space: nowrap;
    }

    .btn-filter:hover {
      background: var(--primary-soft);
      border-color: var(--primary-soft);
    }

    .btn-reset-filter {
      min-height: 58px;
      border-radius: 18px;
      font-weight: 600;
      color: var(--text-main);
      background: #f2f5ee;
      border: 1px solid #d6dfcf;
    }

    .btn-reset-filter:hover {
      background: #e6ece0;
      border-color: #c9d5c0;
    }

    .filter-actions {
      display: flex;
      align-items: flex-end;
      height: 100%;
    }

    .footer-panel {
      background: linear-gradient(180deg, #0b2347 0%, #08182f 100%);
      color: #fff;
      margin-top: 12px;
    }

    .pagination-wrap {
      margin-top: 14px;
      display: flex;
      justify-content: center;
    }

    .pagination {
      gap: 8px;
      flex-wrap: wrap;
    }

    .page-link {
      min-width: 36px;
      height: 36px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 12px !important;
      border: 1px solid #d6dfcf;
      color: var(--text-main);
      font-weight: 600;
      font-size: 0.76rem;
      background: #fff;
    }

    .page-item.active .page-link {
      background: var(--primary);
      border-color: var(--primary);
      color: #fff;
    }

    .page-item.disabled .page-link {
      color: #9aa89b;
      background: #f3f6ef;
      border-color: #d6dfcf;
    }

    .footer-panel p,
    .footer-panel li,
    .footer-panel a,
    .footer-panel small {
      color: rgba(255,255,255,0.76);
      text-decoration: none;
    }

    .map-frame {
      border: 0;
      width: 100%;
      min-height: 150px;
      border-radius: 18px;
    }

    @media (max-width: 991.98px) {
      .hero-content {
        padding: 32px;
      }

      .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .search-card {
        margin-top: 24px;
      }

      .filter-actions {
        display: block;
      }

      .project-image {
        height: 200px;
      }

      .pagination-wrap {
        justify-content: flex-start;
      }
    }

    @media (max-width: 575.98px) {
      .top-strip .container,
      .site-nav .container {
        justify-content: center !important;
        text-align: center;
      }

      .brand-wrap {
        justify-content: center;
      }

      .top-strip {
        font-size: 0.76rem;
      }

      .hero {
        padding: 42px 0 28px;
      }

      .hero-card,
      .section-card,
      .filter-panel,
      .project-card,
      .map-frame {
        border-radius: 22px;
      }

      .hero-content {
        padding: 24px 20px;
      }

      .hero h1 {
        font-size: 1.8rem;
      }

      .hero p {
        font-size: 0.94rem;
      }

      .stat-box {
        padding: 16px 18px;
      }

      .stats-grid {
        grid-template-columns: 1fr;
      }

      .search-card {
        margin-top: 18px;
      }

      .filter-panel {
        padding: 16px;
      }

      .filter-label {
        font-size: 0.84rem;
      }

      .filter-input,
      .filter-select {
        min-height: 52px;
        font-size: 0.88rem;
      }

      .filter-select {
        text-align: left;
        text-align-last: left;
      }

      .btn-filter {
        min-height: 52px;
        height: 52px;
        width: 52px;
      }

      .project-image {
        height: 185px;
      }

      .project-body {
        padding: 18px;
      }

      .project-title {
        font-size: 1.02rem;
      }

      .project-description,
      .project-details {
        font-size: 0.9rem;
      }

      .project-footer {
        align-items: stretch;
      }

      .btn-project-detail {
        width: 100%;
        justify-content: center;
      }

      .page-link {
        min-width: 42px;
        height: 42px;
        font-size: 0.88rem;
      }

      .footer-panel {
        margin-top: 44px;
      }

      .map-frame {
        min-height: 220px;
      }
    }
  </style>
</head>
<body>
  <nav class="site-nav">
    <div class="container py-2 d-flex justify-content-between align-items-center flex-wrap gap-3">
      <div class="brand-wrap">
        <div class="brand-badge">
          <img src="assets/img/logo-bandung.png" alt="Logo Kota Bandung">
        </div>
        <div class="brand-text">
          <strong>BAPPERIDA</strong>
          <div class="text-secondary small">Sistem Kolaborasi Penelitian dan Inovasi</div>
        </div>
      </div>
      <a href="login.html" class="btn btn-primary rounded-pill px-3 py-1" style="font-size:0.72rem;">
        <i class="bi bi-box-arrow-in-right me-2"></i>Login Admin
      </a>
    </div>
  </nav>

  <section class="hero">
    <div class="container">
      <div class="hero-card">
        <div class="hero-content">
          <span class="badge rounded-pill text-bg-light text-primary mb-3">Dashboard Visitor</span>
          <h1>Kolaborasi & Inovasi BAPPERIDA Kota Bandung</h1>
          <div class="stats-grid">
            <div class="stat-box">
              <strong><?= $totalKolaborasi; ?></strong>
              <span>Total Kolaborasi</span>
            </div>
            <div class="stat-box">
              <strong><?= $totalAktif; ?></strong>
              <span>Kolaborasi Aktif</span>
            </div>
            <div class="stat-box">
              <strong><?= $totalSelesai; ?></strong>
              <span>Kolaborasi Selesai</span>
            </div>
            <div class="stat-box">
              <strong><?= $totalMitra; ?></strong>
              <span>Total Mitra</span>
            </div>
          </div>
        </div>
      </div>

      <div class="section-card search-card p-3 p-lg-3">
        <form method="GET" action="index.php">
          <div class="filter-panel">
            <div class="row g-3">
            <div class="col-lg-5">
              <label class="filter-label">Cari proyek, mitra, atau deskripsi</label>
              <input type="text" name="cari" class="form-control form-control-lg filter-input" value="<?= e($keyword); ?>" placeholder="Contoh: digitalisasi, universitas, kecamatan, inovasi">
            </div>
            <div class="col-lg-2">
              <label class="filter-label">Jenis Mitra</label>
              <select name="jenis_mitra" class="form-select form-select-lg filter-select <?= $jenisMitraFilter === '' ? 'placeholder' : ''; ?>">
                <option value="" <?= $jenisMitraFilter === '' ? 'selected' : ''; ?> disabled hidden>Pilih jenis mitra</option>
                <?php foreach ($jenisMitraOptions as $option): ?>
                  <option value="<?= e($option); ?>" <?= $jenisMitraFilter === $option ? 'selected' : ''; ?>><?= e($option); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-lg-2">
              <label class="filter-label">Tahun</label>
              <select name="tahun" class="form-select form-select-lg filter-select <?= $tahunFilter === '' ? 'placeholder' : ''; ?>">
                <option value="" <?= $tahunFilter === '' ? 'selected' : ''; ?> disabled hidden>Pilih tahun</option>
                <?php foreach ($tahunList as $tahunItem): ?>
                  <option value="<?= e($tahunItem); ?>" <?= $tahunFilter === (string) $tahunItem ? 'selected' : ''; ?>><?= e($tahunItem); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-lg-2">
              <label class="filter-label">Status</label>
              <select name="status" class="form-select form-select-lg filter-select <?= $statusFilter === '' ? 'placeholder' : ''; ?>">
                <option value="" <?= $statusFilter === '' ? 'selected' : ''; ?> disabled hidden>Pilih status</option>
                <option value="Aktif" <?= $statusFilter === 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
                <option value="Selesai" <?= $statusFilter === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
              </select>
            </div>
            <div class="col-auto d-flex align-items-end">
              <div class="filter-actions">
                <button type="submit" class="btn btn-primary btn-lg btn-filter" aria-label="Filter data kolaborasi" title="Filter data kolaborasi">
                  <i class="bi bi-funnel"></i>
                </button>
              </div>
            </div>
          </div>
          </div>
        </form>
      </div>
    </div>
  </section>

  <section class="pb-4">
    <div class="container">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-2">
        <div>
          <h3 class="mb-1">Daftar Kolaborasi</h3>
        </div>
        <span class="meta-pill"><i class="bi bi-collection"></i><?= $filteredTotal; ?> data tampil</span>
      </div>

      <div class="row g-3">
        <?php if ($kolaborasiList): ?>
          <?php foreach ($kolaborasiList as $item): ?>
            <div class="col-md-6 col-xl-4">
              <article class="project-card">
                <div class="project-image">
                  <?php if (!empty($item['foto'])): ?>
                    <img src="<?= e($item['foto']); ?>" alt="<?= e($item['nama_proyek']); ?>">
                  <?php else: ?>
                    <div class="placeholder"><i class="bi bi-image"></i></div>
                  <?php endif; ?>
                </div>
                <div class="project-body">
                  <div class="project-meta">
                    <span class="meta-pill"><i class="bi bi-diagram-3"></i><?= e($item['jenis_mitra']); ?></span>
                    <span class="meta-pill"><i class="bi bi-calendar3"></i><?= e($item['tahun']); ?></span>
                    <span class="meta-pill"><i class="bi bi-check2-circle"></i><?= e($item['status']); ?></span>
                  </div>
                  <h5 class="project-title"><?= e($item['nama_proyek']); ?></h5>
                  <p class="project-description"><?= e(excerptText($item['deskripsi'] ?? '-', 180)); ?></p>
                  <div class="project-details d-grid gap-2">
                    <div><strong>Mitra:</strong> <?= e($item['mitra']); ?></div>
                    <div><strong>Selesai:</strong> <?= e(formatYearOnly($item['tanggal_selesai'] ?? '')); ?></div>
                  </div>
                  <div class="project-footer">
                    <span class="meta-pill"><i class="bi bi-stars"></i>Highlight Proyek</span>
                    <a href="detail.php?id=<?= (int) $item['id']; ?>" class="btn-project-detail">
                      <i class="bi bi-arrow-right-circle"></i>Lihat Detail
                    </a>
                  </div>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="col-12">
          <div class="section-card p-4 text-center">
              <i class="bi bi-inboxes fs-1 d-block mb-3 text-secondary"></i>
              <h4>Belum ada data yang sesuai</h4>
              <p class="text-secondary mb-0">Coba ubah kata kunci pencarian atau reset filter yang sedang aktif.</p>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <?php if ($totalPages > 1): ?>
        <div class="pagination-wrap">
          <nav aria-label="Pagination daftar kolaborasi">
            <ul class="pagination mb-0">
              <?php
                $prevQuery = $paginationQuery;
                $prevQuery['page'] = max(1, $currentPage - 1);
                $nextQuery = $paginationQuery;
                $nextQuery['page'] = min($totalPages, $currentPage + 1);
              ?>
              <li class="page-item <?= $currentPage <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?= e(http_build_query($prevQuery)); ?>" aria-label="Halaman sebelumnya">
                  <i class="bi bi-chevron-left"></i>
                </a>
              </li>

              <?php for ($page = 1; $page <= $totalPages; $page++): ?>
                <?php $pageQuery = $paginationQuery; $pageQuery['page'] = $page; ?>
                <li class="page-item <?= $page === $currentPage ? 'active' : ''; ?>">
                  <a class="page-link" href="?<?= e(http_build_query($pageQuery)); ?>"><?= $page; ?></a>
                </li>
              <?php endfor; ?>

              <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : ''; ?>">
                <a class="page-link" href="?<?= e(http_build_query($nextQuery)); ?>" aria-label="Halaman berikutnya">
                  <i class="bi bi-chevron-right"></i>
                </a>
              </li>
            </ul>
          </nav>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <footer class="footer-panel py-3">
    <div class="container">
      <div class="row g-3 align-items-stretch">
        <div class="col-lg-6">
          <h4 class="mb-2" style="font-size:1.05rem;">BAPPERIDA Kota Bandung</h4>
          <p class="mb-2" style="font-size:0.76rem;">Badan Perencanaan Pembangunan, Riset, dan Inovasi Daerah Kota Bandung.</p>
          <div class="d-grid gap-1" style="font-size:0.76rem;">
            <div><i class="bi bi-geo-alt-fill me-2"></i>Jl. Aceh No. 36, Kota Bandung, Jawa Barat</div>
            <div><i class="bi bi-envelope-fill me-2"></i>litbangkotabandung@gmail.com</div>
            <div><i class="bi bi-telephone-fill me-2"></i>(022) 4222316</div>
            <div><i class="bi bi-clock-fill me-2"></i>Layanan informasi Senin - Jumat</div>
          </div>
        </div>
        <div class="col-lg-6">
          <h5 class="mb-2" style="font-size:0.95rem;">Lokasi Google Maps</h5>
          <iframe class="map-frame" loading="lazy" allowfullscreen src="https://www.google.com/maps?q=Bapperida%20Kota%20Bandung&output=embed"></iframe>
        </div>
      </div>
      <div class="border-top border-light border-opacity-10 mt-2 pt-2 d-flex justify-content-between flex-wrap gap-2">
        <small style="font-size:0.72rem;">&copy; <?= date('Y'); ?> BAPPERIDA Kota Bandung</small>
        <small style="font-size:0.72rem;">Informasi kolaborasi penelitian dan inovasi</small>
      </div>
    </div>
  </footer>
</body>
</html>
