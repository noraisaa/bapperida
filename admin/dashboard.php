<?php
include '../layout/header.php';
include '../layout/sidebar.php';
include '../config/koneksi.php';
include '../config/kolaborasi_helper.php';

ensureKolaborasiColumns($conn);

// HITUNG DATA
$aktif = mysqli_fetch_assoc(mysqli_query($conn, 
  "SELECT COUNT(*) as total FROM kolaborasi WHERE status='Aktif'"))['total'];

$selesai = mysqli_fetch_assoc(mysqli_query($conn, 
  "SELECT COUNT(*) as total FROM kolaborasi WHERE status='Selesai'"))['total'];

$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kolaborasi"))['total'];
$mitra = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT mitra) as total FROM kolaborasi"))['total'];
$tahunTerbaru = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(tahun) as tahun FROM kolaborasi"))['tahun'] ?? '-';
$proyekTerbaru = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_proyek, jenis_mitra, mitra FROM kolaborasi ORDER BY id DESC LIMIT 1"));
$jenisMitraOptions = getJenisMitraOptions();
$mitraCounts = array_fill_keys($jenisMitraOptions, 0);
$jenisMitraSummary = mysqli_query($conn, "SELECT jenis_mitra, COUNT(*) as total FROM kolaborasi GROUP BY jenis_mitra");
while ($mitraRow = mysqli_fetch_assoc($jenisMitraSummary)) {
  $normalizedJenis = normalizeJenisMitra($mitraRow['jenis_mitra'] ?? '');
  if (!isset($mitraCounts[$normalizedJenis])) {
    $mitraCounts[$normalizedJenis] = 0;
  }
  $mitraCounts[$normalizedJenis] += (int) $mitraRow['total'];
}

$mitraRows = [];
foreach ($jenisMitraOptions as $jenisOption) {
  $mitraRows[] = [
    'jenis_mitra' => $jenisOption,
    'total' => $mitraCounts[$jenisOption] ?? 0
  ];
}

$yearSummaryQuery = mysqli_query($conn, "SELECT tahun, COUNT(*) as total FROM kolaborasi WHERE tahun IS NOT NULL AND tahun != '' GROUP BY tahun ORDER BY tahun DESC LIMIT 4");
$yearSummaryRows = [];
while ($yearRow = mysqli_fetch_assoc($yearSummaryQuery)) {
  $yearSummaryRows[] = $yearRow;
}
?>

<div class="hero-card panel-card p-2 p-lg-3 mb-3">
  <div class="row align-items-center g-2">
    <div class="col-lg-7">
      <span class="badge rounded-pill text-bg-light text-primary mb-1 compact-copy">Dashboard Ringkas</span>
      <h2 class="mb-1 compact-copy-lg">Statistik Dan Monitoring Data Kolaborasi</h2>
    </div>
    <div class="col-lg-5">
      <div class="row g-1">
        <div class="col-6">
          <div class="bg-white bg-opacity-10 rounded-4 p-2 border border-light border-opacity-10">
            <small class="text-white-50 d-block mb-1 compact-copy">Total Data</small>
            <h3 class="mb-0 compact-number"><?= $total ?></h3>
          </div>
        </div>
        <div class="col-6">
          <div class="bg-white bg-opacity-10 rounded-4 p-2 border border-light border-opacity-10">
            <small class="text-white-50 d-block mb-1 compact-copy">Total Mitra</small>
            <h3 class="mb-0 compact-number"><?= $mitra ?></h3>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-1 mb-2">
  <div class="col-md-6 col-xl-3">
    <div class="panel-card stat-card stat-card-inline">
      <div class="stat-icon" style="background: rgba(11,35,71,0.1); color: #0b2347;">
        <i class="bi bi-collection"></i>
      </div>
      <div class="stat-card-inline-body">
        <h4><?= $total ?></h4>
        <p>Total kolaborasi tercatat</p>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="panel-card stat-card stat-card-inline">
      <div class="stat-icon" style="background: rgba(31,79,140,0.14); color: #1f4f8c;">
        <i class="bi bi-check2-circle"></i>
      </div>
      <div class="stat-card-inline-body">
        <h4><?= $aktif ?></h4>
        <p>Kolaborasi aktif</p>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="panel-card stat-card stat-card-inline">
      <div class="stat-icon" style="background: rgba(215,59,54,0.12); color: #d73b36;">
        <i class="bi bi-flag"></i>
      </div>
      <div class="stat-card-inline-body">
        <h4><?= $selesai ?></h4>
        <p>Kolaborasi selesai</p>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="panel-card stat-card stat-card-inline">
      <div class="stat-icon" style="background: rgba(31,79,140,0.12); color: #1f4f8c;">
        <i class="bi bi-buildings"></i>
      </div>
      <div class="stat-card-inline-body">
        <h4><?= $mitra ?></h4>
        <p>Mitra yang terlibat</p>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-4">
    <div class="panel-card p-3 p-lg-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h3 class="section-title">Grafik Status Kolaborasi</h3>
        </div>
      </div>
      <div class="mx-auto" style="max-width: 132px;">
        <canvas id="chartKolaborasi" height="72"></canvas>
      </div>
      <div class="d-grid gap-2 mt-2">
        <div class="border rounded-4 p-2">
          <strong>Tahun data terbaru</strong>
          <p class="section-subtitle mb-0"><?= e($tahunTerbaru ?: '-'); ?></p>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="panel-card p-3 p-lg-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h3 class="section-title">Sebaran Jenis Mitra</h3>
        </div>
        <span class="badge rounded-pill text-bg-light text-primary"><?= count($jenisMitraOptions); ?> Kategori</span>
      </div>
      <div class="d-grid gap-3">
        <?php foreach ($mitraRows as $item): ?>
          <?php $percentage = $total > 0 ? round(($item['total'] / $total) * 100) : 0; ?>
          <div>
            <div class="d-flex justify-content-between mb-1">
              <strong class="compact-copy"><?= e($item['jenis_mitra']); ?></strong>
              <span class="section-subtitle compact-copy"><?= $item['total']; ?> data</span>
            </div>
            <div class="progress" style="height: 10px; border-radius: 999px;">
              <div class="progress-bar" role="progressbar" style="width: <?= $percentage; ?>%; background: linear-gradient(90deg, #0b2347, #1f4f8c);" aria-valuenow="<?= $percentage; ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="panel-card p-3 p-lg-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h3 class="section-title">Arsip Tahunan</h3>
        </div>
        <span class="badge rounded-pill text-bg-light text-primary">4 Tahun</span>
      </div>
      <div class="d-grid gap-3 h-100">
        <div class="border rounded-4 p-2">
          <strong class="compact-copy">Mitra terbaru</strong>
          <p class="section-subtitle mb-0 compact-copy"><?= e($proyekTerbaru['mitra'] ?? '-'); ?></p>
        </div>
        <div class="border rounded-4 p-2">
          <strong>Arsip tahunan</strong>
          <?php if ($yearSummaryRows): ?>
            <div class="d-grid gap-2 mt-2">
              <?php foreach ($yearSummaryRows as $yearItem): ?>
                <div class="d-flex justify-content-between">
                  <span class="compact-copy"><?= e($yearItem['tahun']); ?></span>
                  <span class="section-subtitle compact-copy"><?= e($yearItem['total']); ?> proyek</span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="section-subtitle mb-0">Belum ada arsip tahunan yang tercatat.</p>
          <?php endif; ?>
        </div>
        <a href="kolaborasi.php" class="btn btn-primary">
          <i class="bi bi-arrow-right-circle me-2"></i>
          Kelola Data Kolaborasi
        </a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('chartKolaborasi');

new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Aktif', 'Selesai'],
        datasets: [{
            data: [<?= $aktif ?>, <?= $selesai ?>],
            backgroundColor: [
                'rgba(31, 79, 140, 0.88)',
                'rgba(215, 59, 54, 0.82)'
            ],
            borderWidth: 0
        }]
    },
    options: {
        cutout: '80%',
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    boxWidth: 8,
                    boxHeight: 8,
                    padding: 8,
                    font: {
                        size: 9
                    }
                }
            }
        }
    }
});
</script>

<?php include '../layout/footer.php'; ?>
