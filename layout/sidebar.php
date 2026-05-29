<div class="admin-shell">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <div class="sidebar-brand-main">
        <div class="sidebar-logo">
          <img src="../assets/img/logo-bandung.png" alt="Logo Kota Bandung">
        </div>
        <div>
          <span class="eyebrow">
            <i class="bi bi-building"></i>
            Panel Admin
          </span>
          <h4>BAPPERIDA</h4>
        </div>
      </div>
    </div>

    <p class="sidebar-menu-label">Menu Utama</p>
    <nav class="sidebar-nav">
      <a href="../admin/dashboard.php" class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
        <i class="bi bi-grid"></i>
        <span>Dashboard</span>
      </a>
      <a href="../admin/kolaborasi.php" class="sidebar-link <?= $currentPage === 'kolaborasi.php' ? 'active' : '' ?>">
        <i class="bi bi-folder2-open"></i>
        <span>Data Kolaborasi</span>
      </a>
      <a href="../auth/logout.php" class="sidebar-link">
        <i class="bi bi-box-arrow-left"></i>
        <span>Logout</span>
      </a>
    </nav>

    <div class="sidebar-footer">
      <small>Status Sistem</small>
      <strong>Aktif dan siap digunakan</strong>
      <div class="topbar-badge">
        <i class="bi bi-shield-check"></i>
        Admin Terverifikasi
      </div>
    </div>
  </aside>

  <main class="content">
    <div class="topbar">
      <div>
        <h1>Manajemen Kolaborasi BAPPERIDA</h1>
      </div>
      <div class="topbar-badge" id="wibClock">
        <i class="bi bi-clock-history"></i>
        <span>Memuat WIB...</span>
      </div>
    </div>
    <script>
      (function () {
        const clock = document.getElementById('wibClock');
        if (!clock) return;

        function updateWibClock() {
          const now = new Date();
          const formatter = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
          });

          clock.querySelector('span').textContent = formatter.format(now) + ' WIB';
        }

        updateWibClock();
        setInterval(updateWibClock, 1000);
      })();
    </script>
