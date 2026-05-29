<?php
include 'config/koneksi.php';
include 'config/kolaborasi_helper.php';

ensureKolaborasiColumns($conn);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$query = mysqli_query($conn, "SELECT * FROM kolaborasi WHERE id='$id' LIMIT 1");
$project = mysqli_fetch_assoc($query);

if (!$project) {
    http_response_code(404);
}

if ($project) {
    $project['jenis_mitra'] = normalizeJenisMitra($project['jenis_mitra'] ?? '');
}

$relatedProjects = [];
if ($project) {
    $relatedQuery = mysqli_query($conn, "SELECT id, nama_proyek, jenis_mitra, mitra, status FROM kolaborasi WHERE id != '$id' ORDER BY id DESC LIMIT 3");
    while ($row = mysqli_fetch_assoc($relatedQuery)) {
        $row['jenis_mitra'] = normalizeJenisMitra($row['jenis_mitra'] ?? '');
        $relatedProjects[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $project ? e($project['nama_proyek']) : 'Detail Proyek'; ?> - BAPPERIDA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root {
      --primary: #0b2347;
      --primary-soft: #1f4f8c;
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

    .site-shell {
      padding: 36px 0 60px;
    }

    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: var(--primary);
      font-weight: 600;
      margin-bottom: 18px;
    }

    .detail-brand {
      display: inline-flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 18px;
      color: var(--text-main);
    }

    .detail-brand-logo {
      width: 42px;
      height: 52px;
      border-radius: 12px;
      border: 1px solid #dbe3ee;
      background: rgba(255,255,255,0.98);
      padding: 4px;
      box-shadow: var(--shadow);
    }

    .detail-brand-logo img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      display: block;
    }

    .hero-card,
    .content-card,
    .side-card {
      background: rgba(255,255,255,0.97);
      border: 1px solid var(--line);
      border-radius: 28px;
      box-shadow: var(--shadow);
    }

    .hero-card {
      overflow: hidden;
    }

    .hero-image {
      min-height: 360px;
      background:
        linear-gradient(135deg, rgba(11, 35, 71, 0.98), rgba(31, 79, 140, 0.92)),
        url('https://www.transparenttextures.com/patterns/cartographer.png');
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .hero-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      min-height: 360px;
    }

    .hero-image .placeholder {
      color: rgba(255,255,255,0.82);
      font-size: 3rem;
    }

    .hero-body {
      padding: 32px;
    }

    .meta-row {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
    }

    .meta-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 12px;
      border-radius: 999px;
      background: #eef3fb;
      color: var(--primary);
      font-size: 0.84rem;
      font-weight: 600;
    }

    .detail-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }

    .detail-item {
      background: #f8f5f0;
      border: 1px solid #dbe3ee;
      border-radius: 18px;
      padding: 16px;
    }

    .detail-item small {
      display: block;
      color: var(--text-soft);
      margin-bottom: 6px;
    }

    .section-title {
      font-size: 1.08rem;
      font-weight: 700;
      margin-bottom: 14px;
    }

    .related-link {
      display: block;
      padding: 16px;
      border-radius: 18px;
      border: 1px solid #dde6d7;
      color: var(--text-main);
      background: #fff;
    }

    .related-link:hover {
      border-color: #c9d5c0;
      box-shadow: 0 12px 30px rgba(18, 55, 42, 0.07);
    }

    @media (max-width: 991.98px) {
      .hero-image,
      .hero-image img {
        min-height: 260px;
      }

      .hero-body {
        padding: 24px;
      }

      .detail-grid {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 575.98px) {
      .site-shell {
        padding: 24px 0 40px;
      }

      .hero-card,
      .content-card,
      .side-card {
        border-radius: 22px;
      }

      .hero-body,
      .content-card,
      .side-card {
        padding: 18px !important;
      }

      .hero-image,
      .hero-image img {
        min-height: 220px;
      }

      .meta-row {
        gap: 8px;
      }

      .detail-item,
      .related-link {
        padding: 14px;
      }
    }
  </style>
</head>
<body>
  <div class="site-shell">
    <div class="container">
      <div class="detail-brand">
        <div class="detail-brand-logo">
          <img src="assets/img/logo-bandung.png" alt="Logo Kota Bandung">
        </div>
        <div>
          <strong>BAPPERIDA Kota Bandung</strong>
          <div class="text-secondary small">Portal Kolaborasi Penelitian dan Inovasi Daerah</div>
        </div>
      </div>
      <a href="index.php" class="back-link">
        <i class="bi bi-arrow-left-circle"></i>Kembali ke dashboard visitor
      </a>

      <?php if (!$project): ?>
        <div class="content-card p-5 text-center">
          <i class="bi bi-exclamation-circle fs-1 d-block mb-3 text-secondary"></i>
          <h2 class="mb-2">Proyek tidak ditemukan</h2>
          <p class="text-secondary mb-0">Data yang Anda cari tidak tersedia atau sudah dihapus dari sistem.</p>
        </div>
      <?php else: ?>
        <div class="hero-card mb-4">
          <div class="row g-0">
            <div class="col-lg-6">
              <div class="hero-image">
                <?php if (!empty($project['foto'])): ?>
                  <img src="<?= e($project['foto']); ?>" alt="<?= e($project['nama_proyek']); ?>">
                <?php else: ?>
                  <div class="placeholder"><i class="bi bi-image"></i></div>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-lg-6">
              <div class="hero-body">
                <div class="meta-row">
                  <span class="meta-pill"><i class="bi bi-diagram-3"></i><?= e($project['jenis_mitra']); ?></span>
                  <span class="meta-pill"><i class="bi bi-calendar3"></i><?= e($project['tahun']); ?></span>
                  <span class="meta-pill"><i class="bi bi-check2-circle"></i><?= e($project['status']); ?></span>
                </div>
                <h1 class="mb-3" style="font-size: clamp(1.8rem, 3vw, 2.5rem);"><?= e($project['nama_proyek']); ?></h1>
                <p class="text-secondary mb-4" style="line-height: 1.9;"><?= e($project['deskripsi'] ?? '-'); ?></p>

                <div class="detail-grid">
                  <div class="detail-item">
                    <small>Mitra</small>
                    <strong><?= e($project['mitra']); ?></strong>
                  </div>
                  <div class="detail-item">
                    <small>Jenis Kemitraan</small>
                    <strong><?= e($project['jenis_mitra']); ?></strong>
                  </div>
                  <div class="detail-item">
                    <small>Tahun Selesai</small>
                    <strong><?= e(formatYearOnly($project['tanggal_selesai'] ?? '')); ?></strong>
                  </div>
                  <div class="detail-item">
                    <small>Status Proyek</small>
                    <strong><?= e($project['status'] ?? '-'); ?></strong>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4">
          <div class="col-lg-8">
            <div class="content-card p-4">
              <h3 class="section-title">Ringkasan Proyek</h3>
              <p class="mb-0 text-secondary" style="line-height: 1.9;"><?= nl2br(e($project['deskripsi'] ?? '-')); ?></p>
            </div>
          </div>
          <div class="col-lg-4">
            <div class="side-card p-4 h-100">
              <h3 class="section-title">Proyek Lainnya</h3>
              <div class="d-grid gap-3">
                <?php if ($relatedProjects): ?>
                  <?php foreach ($relatedProjects as $related): ?>
                    <a href="detail.php?id=<?= (int) $related['id']; ?>" class="related-link">
                      <strong class="d-block mb-1"><?= e($related['nama_proyek']); ?></strong>
                      <small class="d-block text-secondary mb-2"><?= e($related['jenis_mitra']); ?> • <?= e($related['status']); ?></small>
                      <span class="text-secondary small"><?= e($related['mitra']); ?></span>
                    </a>
                  <?php endforeach; ?>
                <?php else: ?>
                  <p class="text-secondary mb-0">Belum ada proyek lain yang bisa ditampilkan.</p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
