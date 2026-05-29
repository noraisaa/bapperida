<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['login'])) {
    header("Location: ../login.html");
    exit;
}

include '../config/koneksi.php';
include '../config/kolaborasi_helper.php';

ensureKolaborasiColumns($conn);

function buildAdminFilterQuery($conn) {
    $keyword = trim($_GET['cari'] ?? '');
    $statusFilter = trim($_GET['status'] ?? '');
    $tahunFilter = trim($_GET['tahun'] ?? '');
    $jenisMitraFilter = trim($_GET['jenis_mitra'] ?? '');

    $conditions = [];

    if ($keyword !== '') {
        $safeKeyword = mysqli_real_escape_string($conn, $keyword);
        $conditions[] = "(nama_proyek LIKE '%$safeKeyword%' OR mitra LIKE '%$safeKeyword%' OR jenis_mitra LIKE '%$safeKeyword%' OR deskripsi LIKE '%$safeKeyword%')";
    }

    if ($statusFilter !== '') {
        $safeStatus = mysqli_real_escape_string($conn, $statusFilter);
        $conditions[] = "status = '$safeStatus'";
    }

    if ($tahunFilter !== '') {
        $safeTahun = mysqli_real_escape_string($conn, $tahunFilter);
        $conditions[] = "tahun = '$safeTahun'";
    }

    if ($jenisMitraFilter !== '') {
        $safeJenisMitra = mysqli_real_escape_string($conn, $jenisMitraFilter);
        $conditions[] = "jenis_mitra = '$safeJenisMitra'";
    }

    return [
        'keyword' => $keyword,
        'statusFilter' => $statusFilter,
        'tahunFilter' => $tahunFilter,
        'jenisMitraFilter' => $jenisMitraFilter,
        'whereSql' => $conditions ? 'WHERE ' . implode(' AND ', $conditions) : ''
    ];
}

$jenisMitraOptions = getJenisMitraOptions();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama'] ?? ''));
    $jenisMitra = mysqli_real_escape_string($conn, normalizeJenisMitra($_POST['jenis_mitra'] ?? ''));
    $mitra = mysqli_real_escape_string($conn, trim($_POST['mitra'] ?? ''));
    $deskripsi = mysqli_real_escape_string($conn, trim($_POST['deskripsi'] ?? ''));
    $tahunInput = trim($_POST['tahun'] ?? '');
    $tahunSelesaiInput = trim($_POST['tahun_selesai'] ?? '');
    $status = mysqli_real_escape_string($conn, trim($_POST['status'] ?? ''));

    $tahun = mysqli_real_escape_string($conn, $tahunInput);
    $tanggalSelesaiSql = $tahunSelesaiInput !== '' ? "'" . mysqli_real_escape_string($conn, $tahunSelesaiInput . '-12-31') . "'" : "NULL";

    if ($action === 'create') {
        $fotoPath = uploadKolaborasiPhoto($_FILES['foto'] ?? null, '');
        $fotoSql = $fotoPath !== '' ? "'" . mysqli_real_escape_string($conn, $fotoPath) . "'" : "NULL";

        mysqli_query($conn, "INSERT INTO kolaborasi (nama_proyek, jenis_mitra, mitra, deskripsi, foto, tahun, tanggal_mulai, tanggal_selesai, status) VALUES ('$nama', '$jenisMitra', '$mitra', '$deskripsi', $fotoSql, '$tahun', NULL, $tanggalSelesaiSql, '$status')");
        header("Location: kolaborasi.php?msg=Data berhasil ditambahkan");
        exit;
    }

    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $oldFoto = trim($_POST['foto_lama'] ?? '');
        $fotoPath = uploadKolaborasiPhoto($_FILES['foto'] ?? null, $oldFoto);
        $fotoSql = $fotoPath !== '' ? "'" . mysqli_real_escape_string($conn, $fotoPath) . "'" : "NULL";

        mysqli_query($conn, "UPDATE kolaborasi SET nama_proyek='$nama', jenis_mitra='$jenisMitra', mitra='$mitra', deskripsi='$deskripsi', foto=$fotoSql, tahun='$tahun', tanggal_mulai=NULL, tanggal_selesai=$tanggalSelesaiSql, status='$status' WHERE id='$id'");
        header("Location: kolaborasi.php?msg=Data berhasil diperbarui");
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $deleteQuery = mysqli_query($conn, "SELECT foto FROM kolaborasi WHERE id='$id'");
        $deleteData = mysqli_fetch_assoc($deleteQuery);

        if ($deleteData && !empty($deleteData['foto'])) {
            deleteKolaborasiPhoto($deleteData['foto']);
        }

        mysqli_query($conn, "DELETE FROM kolaborasi WHERE id='$id'");
        header("Location: kolaborasi.php?msg=Data berhasil dihapus");
        exit;
    }
}

$filters = buildAdminFilterQuery($conn);
$keyword = $filters['keyword'];
$statusFilter = $filters['statusFilter'];
$tahunFilter = $filters['tahunFilter'];
$jenisMitraFilter = $filters['jenisMitraFilter'];
$whereSql = $filters['whereSql'];

$result = mysqli_query($conn, "SELECT * FROM kolaborasi $whereSql ORDER BY tahun DESC, id DESC");
$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
    $row['jenis_mitra'] = normalizeJenisMitra($row['jenis_mitra'] ?? '');
    $rows[] = $row;
}

$statTotal = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kolaborasi"))['total'];
$statAktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kolaborasi WHERE status='Aktif'"))['total'];
$statSelesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kolaborasi WHERE status='Selesai'"))['total'];
$statTampil = count($rows);

$tahunResult = mysqli_query($conn, "SELECT DISTINCT tahun FROM kolaborasi WHERE tahun IS NOT NULL AND tahun != '' ORDER BY tahun DESC");
$tahunList = [];
while ($tahunRow = mysqli_fetch_assoc($tahunResult)) {
    $tahunList[] = $tahunRow['tahun'];
}

$baseQuery = $_GET;
unset($baseQuery['export'], $baseQuery['msg']);
$exportQuery = http_build_query($baseQuery);
$excelUrl = 'kolaborasi.php?export=excel' . ($exportQuery ? '&' . $exportQuery : '');
$pdfUrl = 'kolaborasi.php?export=pdf' . ($exportQuery ? '&' . $exportQuery : '');

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=data-kolaborasi.xls");

    echo "No\tProyek\tJenis Mitra\tNama Mitra\tDeskripsi\tTahun\tTahun Selesai\tStatus\tFoto\n";
    foreach ($rows as $index => $row) {
        echo ($index + 1) . "\t" .
            str_replace("\t", ' ', $row['nama_proyek']) . "\t" .
            str_replace("\t", ' ', $row['jenis_mitra']) . "\t" .
            str_replace("\t", ' ', $row['mitra']) . "\t" .
            str_replace("\t", ' ', (string) ($row['deskripsi'] ?? '')) . "\t" .
            str_replace("\t", ' ', $row['tahun']) . "\t" .
            str_replace("\t", ' ', formatYearOnly($row['tanggal_selesai'] ?? '')) . "\t" .
            str_replace("\t", ' ', $row['status']) . "\t" .
            str_replace("\t", ' ', (string) ($row['foto'] ?? '')) . "\n";
    }
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
      <meta charset="UTF-8">
      <title>Export PDF Kolaborasi</title>
      <style>
        body { font-family: Arial, sans-serif; padding: 28px; color: #163154; }
        h2 { margin-bottom: 4px; }
        p { color: #5d6e89; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #cfd7e3; padding: 8px; font-size: 11px; text-align: left; vertical-align: top; }
        th { background: #edf3fb; }
        .meta { margin-top: 10px; font-size: 12px; }
        .actions { margin-top: 20px; }
        .btn { display: inline-block; padding: 10px 14px; background: #0a2a57; color: white; text-decoration: none; border-radius: 8px; }
        @media print { .actions { display: none; } body { padding: 0; } }
      </style>
    </head>
    <body onload="window.print()">
      <h2>Data Kolaborasi BAPPERIDA</h2>
      <p>Hasil export berdasarkan filter yang sedang aktif.</p>
      <div class="meta">
        <strong>Pencarian:</strong> <?= e($keyword ?: 'Semua data'); ?> |
        <strong>Jenis Mitra:</strong> <?= e($jenisMitraFilter ?: 'Semua'); ?> |
        <strong>Status:</strong> <?= e($statusFilter ?: 'Semua'); ?> |
        <strong>Tahun:</strong> <?= e($tahunFilter ?: 'Semua'); ?>
      </div>
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>Proyek</th>
            <th>Jenis Mitra</th>
            <th>Nama Mitra</th>
            <th>Deskripsi</th>
            <th>Tahun</th>
            <th>Tahun Selesai</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($rows): ?>
            <?php foreach ($rows as $index => $row): ?>
              <tr>
                <td><?= $index + 1; ?></td>
                <td><?= e($row['nama_proyek']); ?></td>
                <td><?= e($row['jenis_mitra']); ?></td>
                <td><?= e($row['mitra']); ?></td>
                <td><?= e($row['deskripsi'] ?? '-'); ?></td>
                <td><?= e($row['tahun']); ?></td>
                <td><?= e(formatYearOnly($row['tanggal_selesai'] ?? '')); ?></td>
                <td><?= e($row['status']); ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="8">Tidak ada data.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
      <div class="actions">
        <a href="kolaborasi.php" class="btn">Kembali ke halaman admin</a>
      </div>
    </body>
    </html>
    <?php
    exit;
}

include '../layout/header.php';
include '../layout/sidebar.php';
?>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4">
    <i class="bi bi-check-circle-fill me-2"></i>
    <?= e($_GET['msg']); ?>
  </div>
<?php endif; ?>

<div class="hero-card panel-card p-2 p-lg-3 mb-3">
  <div class="row g-2 align-items-center">
    <div class="col-lg-7">
      <span class="badge rounded-pill text-bg-light text-primary mb-1 compact-copy">Data Kolaborasi</span>
      <h2 class="mb-0 compact-copy-lg">Data admin sekarang langsung terhubung ke dashboard visitor.</h2>
    </div>
    <div class="col-lg-5">
      <div class="hero-compact-tools">
        <div class="hero-compact-meta bg-white bg-opacity-10 rounded-4 p-2 border border-light border-opacity-10">
          <small class="text-white-50 d-block mb-1 compact-copy">Data tampil sesuai filter</small>
          <h3 class="mb-0 compact-number"><?= $statTampil; ?> data</h3>
        </div>
        <div class="hero-compact-actions">
          <button class="btn btn-light flex-fill py-2 compact-copy" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-circle me-2"></i>Tambah Data
          </button>
          <a href="<?= e($excelUrl); ?>" class="btn btn-outline-light flex-fill py-2 compact-copy">
            <i class="bi bi-file-earmark-excel me-2"></i>Excel
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-2 mb-3">
  <div class="col-md-6 col-xl-3">
    <div class="panel-card stat-card stat-card-inline">
      <div class="stat-icon" style="background: rgba(11,35,71,0.1); color: #0b2347;">
        <i class="bi bi-collection"></i>
      </div>
      <div class="stat-card-inline-body">
        <h4><?= $statTotal; ?></h4>
        <p>Total seluruh kolaborasi</p>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="panel-card stat-card stat-card-inline">
      <div class="stat-icon" style="background: rgba(31,79,140,0.14); color: #1f4f8c;">
        <i class="bi bi-play-circle"></i>
      </div>
      <div class="stat-card-inline-body">
        <h4><?= $statAktif; ?></h4>
        <p>Status aktif</p>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="panel-card stat-card stat-card-inline">
      <div class="stat-icon" style="background: rgba(215,59,54,0.12); color: #d73b36;">
        <i class="bi bi-check2-square"></i>
      </div>
      <div class="stat-card-inline-body">
        <h4><?= $statSelesai; ?></h4>
        <p>Status selesai</p>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="panel-card stat-card stat-card-inline">
      <div class="stat-icon" style="background: rgba(31,79,140,0.12); color: #1f4f8c;">
        <i class="bi bi-image"></i>
      </div>
      <div class="stat-card-inline-body">
        <h4><?= $statTampil; ?></h4>
        <p>Siap tampil di visitor</p>
      </div>
    </div>
  </div>
</div>

<div class="panel-card p-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
      <h3 class="section-title compact-copy">Daftar Kolaborasi</h3>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="<?= e($pdfUrl); ?>" target="_blank" class="btn btn-outline-primary compact-copy">
        <i class="bi bi-file-earmark-pdf me-2"></i>Export PDF
      </a>
      <a href="<?= e($excelUrl); ?>" class="btn btn-outline-primary compact-copy">
        <i class="bi bi-file-earmark-excel me-2"></i>Export Excel
      </a>
      <button class="btn btn-primary compact-copy" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-circle me-2"></i>Tambah Data
      </button>
    </div>
  </div>

  <form method="GET" action="kolaborasi.php" class="mb-3">
    <div class="row g-3">
      <div class="col-lg-4">
        <label class="form-label compact-copy">Cari proyek, mitra, atau deskripsi</label>
        <input type="text" name="cari" class="form-control compact-copy" placeholder="Contoh: digitalisasi, bandung, kelurahan" value="<?= e($keyword); ?>">
      </div>
      <div class="col-lg-2">
        <label class="form-label compact-copy">Jenis Mitra</label>
        <select name="jenis_mitra" class="form-select compact-copy">
          <option value="" <?= $jenisMitraFilter === '' ? 'selected' : ''; ?> disabled hidden>Pilih jenis mitra</option>
          <?php foreach ($jenisMitraOptions as $option): ?>
            <option value="<?= e($option); ?>" <?= $jenisMitraFilter === $option ? 'selected' : ''; ?>><?= e($option); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-lg-2">
        <label class="form-label compact-copy">Tahun</label>
        <select name="tahun" class="form-select compact-copy">
          <option value="" <?= $tahunFilter === '' ? 'selected' : ''; ?> disabled hidden>Pilih tahun</option>
          <?php foreach ($tahunList as $tahunItem): ?>
            <option value="<?= e($tahunItem); ?>" <?= $tahunFilter === (string) $tahunItem ? 'selected' : ''; ?>><?= e($tahunItem); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-lg-2">
        <label class="form-label compact-copy">Status</label>
        <select name="status" class="form-select compact-copy">
          <option value="" <?= $statusFilter === '' ? 'selected' : ''; ?> disabled hidden>Pilih status</option>
          <option value="Aktif" <?= $statusFilter === 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
          <option value="Selesai" <?= $statusFilter === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
        </select>
      </div>
      <div class="col-lg-2 d-flex align-items-end gap-2">
        <button type="submit" class="btn btn-primary" aria-label="Filter data" title="Filter data">
          <i class="bi bi-funnel"></i>
        </button>
        <a href="kolaborasi.php" class="btn btn-light border" aria-label="Reset filter" title="Reset filter">
          <i class="bi bi-arrow-counterclockwise"></i>
        </a>
      </div>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>No</th>
          <th>Foto</th>
          <th>Nama Proyek</th>
          <th>Jenis Mitra</th>
          <th>Nama Mitra</th>
          <th>Deskripsi</th>
          <th>Tahun</th>
          <th>Selesai</th>
          <th>Status</th>
          <th class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows): ?>
          <?php foreach ($rows as $index => $data): ?>
            <tr>
              <td class="compact-copy"><?= $index + 1; ?></td>
              <td>
                <?php if (!empty($data['foto'])): ?>
                  <img src="../<?= e($data['foto']); ?>" alt="<?= e($data['nama_proyek']); ?>" style="width:72px;height:56px;object-fit:cover;border-radius:14px;">
                <?php else: ?>
                  <div class="d-flex align-items-center justify-content-center rounded-4" style="width:72px;height:56px;background:#edf3fb;color:#6c7a92;">
                    <i class="bi bi-image"></i>
                  </div>
                <?php endif; ?>
              </td>
              <td class="compact-copy"><strong><?= e($data['nama_proyek']); ?></strong></td>
              <td class="compact-copy"><?= e($data['jenis_mitra']); ?></td>
              <td class="compact-copy"><?= e($data['mitra']); ?></td>
              <td class="compact-copy"><?= e(excerptText($data['deskripsi'] ?? '-', 90)); ?></td>
              <td class="compact-copy"><?= e($data['tahun']); ?></td>
              <td class="compact-copy"><?= e(formatYearOnly($data['tanggal_selesai'] ?? '')); ?></td>
              <td>
                <span class="badge rounded-pill compact-copy <?= ($data['status'] ?? '') === 'Aktif' ? 'badge-soft-success' : 'badge-soft-secondary'; ?>">
                  <?= e($data['status']); ?>
                </span>
              </td>
              <td class="text-center">
                <div class="d-inline-flex gap-2">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-primary table-action-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#modalEdit"
                    data-id="<?= (int) $data['id']; ?>"
                    data-nama="<?= e($data['nama_proyek']); ?>"
                    data-jenis-mitra="<?= e($data['jenis_mitra']); ?>"
                    data-mitra="<?= e($data['mitra']); ?>"
                    data-deskripsi="<?= e($data['deskripsi'] ?? ''); ?>"
                    data-foto-lama="<?= e($data['foto'] ?? ''); ?>"
                    data-tahun="<?= e($data['tahun']); ?>"
                    data-tanggal-selesai="<?= e($data['tanggal_selesai'] ?? ''); ?>"
                    data-status="<?= e($data['status']); ?>"
                  >
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm btn-danger table-action-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#modalHapus"
                    data-id="<?= (int) $data['id']; ?>"
                    data-nama="<?= e($data['nama_proyek']); ?>"
                  >
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="10" class="empty-state">
              <i class="bi bi-inboxes fs-1 d-block mb-3"></i>
              Belum ada data yang sesuai dengan filter.
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Data Kolaborasi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="create">
          <div class="mb-3">
            <label class="form-label">Nama Proyek</label>
            <input type="text" name="nama" class="form-control" required>
          </div>
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label">Jenis Mitra</label>
              <select name="jenis_mitra" class="form-select" required>
                <?php foreach ($jenisMitraOptions as $option): ?>
                  <option value="<?= e($option); ?>"><?= e($option); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-7">
              <label class="form-label">Nama Mitra</label>
              <input type="text" name="mitra" class="form-control" required>
            </div>
          </div>
          <div class="mt-3">
            <label class="form-label">Deskripsi Proyek</label>
            <textarea name="deskripsi" class="form-control" rows="4" placeholder="Opsional: jelaskan ringkasan proyek kolaborasi agar bisa tampil di dashboard visitor."></textarea>
          </div>
          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label">Foto Proyek</label>
              <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>
            <div class="col-md-3">
              <label class="form-label">Tahun</label>
              <input type="text" name="tahun" class="form-control tahun-otomatis" placeholder="2026" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Status</label>
              <select name="status" class="form-select" required>
                <option value="Aktif">Aktif</option>
                <option value="Selesai">Selesai</option>
              </select>
            </div>
          </div>
          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label">Tahun Selesai</label>
              <input type="number" name="tahun_selesai" class="form-control" placeholder="2028" min="2000" max="2100">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Data</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Data Kolaborasi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" id="editId">
          <input type="hidden" name="foto_lama" id="editFotoLama">
          <div class="mb-3">
            <label class="form-label">Nama Proyek</label>
            <input type="text" name="nama" id="editNama" class="form-control" required>
          </div>
          <div class="row g-3">
            <div class="col-md-5">
              <label class="form-label">Jenis Mitra</label>
              <select name="jenis_mitra" id="editJenisMitra" class="form-select" required>
                <?php foreach ($jenisMitraOptions as $option): ?>
                  <option value="<?= e($option); ?>"><?= e($option); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-7">
              <label class="form-label">Nama Mitra</label>
              <input type="text" name="mitra" id="editMitra" class="form-control" required>
            </div>
          </div>
          <div class="mt-3">
            <label class="form-label">Deskripsi Proyek</label>
            <textarea name="deskripsi" id="editDeskripsi" class="form-control" rows="4"></textarea>
          </div>
          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label">Ganti Foto Proyek</label>
              <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
              <small class="text-muted" id="editFotoInfo">Biarkan kosong jika foto tidak diganti.</small>
            </div>
            <div class="col-md-3">
              <label class="form-label">Tahun</label>
              <input type="text" name="tahun" id="editTahun" class="form-control tahun-otomatis" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Status</label>
              <select name="status" id="editStatus" class="form-select" required>
                <option value="Aktif">Aktif</option>
                <option value="Selesai">Selesai</option>
              </select>
            </div>
          </div>
          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label">Tahun Selesai</label>
              <input type="number" name="tahun_selesai" id="editTahunSelesai" class="form-control" placeholder="2028" min="2000" max="2100">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Update Data</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Konfirmasi Hapus</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" id="deleteId">
          <p class="mb-0">Data <strong id="deleteNama"></strong> akan dihapus. Lanjutkan?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger">Hapus Data</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const deleteModal = document.getElementById('modalHapus');
const editModalElement = document.getElementById('modalEdit');

if (editModalElement) {
  editModalElement.addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    if (!button) return;

    document.getElementById('editId').value = button.getAttribute('data-id') || '';
    document.getElementById('editNama').value = button.getAttribute('data-nama') || '';
    document.getElementById('editJenisMitra').value = button.getAttribute('data-jenis-mitra') || 'Universitas';
    document.getElementById('editMitra').value = button.getAttribute('data-mitra') || '';
    document.getElementById('editDeskripsi').value = button.getAttribute('data-deskripsi') || '';
    document.getElementById('editFotoLama').value = button.getAttribute('data-foto-lama') || '';
    document.getElementById('editTahun').value = button.getAttribute('data-tahun') || '';
    const tanggalSelesai = button.getAttribute('data-tanggal-selesai') || '';
    document.getElementById('editTahunSelesai').value = tanggalSelesai ? tanggalSelesai.slice(0, 4) : '';
    document.getElementById('editStatus').value = button.getAttribute('data-status') || 'Aktif';
    document.getElementById('editFotoInfo').textContent = button.getAttribute('data-foto-lama')
      ? 'Biarkan kosong jika foto lama tetap dipakai.'
      : 'Belum ada foto. Upload file jika ingin menambahkan.';
  });
}

if (deleteModal) {
  deleteModal.addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    document.getElementById('deleteId').value = button.getAttribute('data-id');
    document.getElementById('deleteNama').textContent = button.getAttribute('data-nama');
  });
}

</script>

<?php include '../layout/footer.php'; ?>
