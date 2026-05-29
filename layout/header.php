<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['login'])){
    header("Location: ../login.html");
    exit;
}

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<!DOCTYPE html>
<html>
<head>
  <title>Admin Panel BAPPERIDA</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <style>
    :root {
      --primary: #0b2347;
      --primary-soft: #1f4f8c;
      --accent: #d73b36;
      --accent-soft: #f6efea;
      --surface: #ffffff;
      --surface-alt: #f8f5f0;
      --border: #dbe3ee;
      --text-main: #12365d;
      --text-soft: #60738f;
      --success-soft: #e7f0fb;
      --shadow: 0 18px 45px rgba(11, 35, 71, 0.08);
    }

    * {
      box-sizing: border-box;
    }

    body {
      background:
        radial-gradient(circle at top left, rgba(215, 59, 54, 0.08), transparent 22%),
        linear-gradient(180deg, #fcfbf8 0%, #f5f1ec 100%);
      color: var(--text-main);
      font-family: 'Poppins', sans-serif;
      min-height: 100vh;
    }

    a {
      text-decoration: none;
    }

    html,
    body {
      overflow-x: hidden;
    }

    .admin-shell {
      min-height: 100vh;
      overflow-x: hidden;
    }

    .sidebar {
      width: 240px;
      height: 100vh;
      position: fixed;
      inset: 0 auto 0 0;
      background:
        linear-gradient(180deg, rgba(255,255,255,0.08), rgba(255,255,255,0) 22%),
        linear-gradient(180deg, var(--primary) 0%, #08182f 100%);
      color: white;
      padding: 20px 16px;
      overflow-y: auto;
      box-shadow: 18px 0 40px rgba(18, 55, 42, 0.15);
    }

    .sidebar-brand {
      padding: 4px 6px 16px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.12);
      margin-bottom: 16px;
    }

    .sidebar-brand-main {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .sidebar-logo {
      width: 44px;
      height: 54px;
      border-radius: 14px;
      padding: 3px;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.14);
      flex-shrink: 0;
    }

    .sidebar-logo img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      display: block;
    }

    .sidebar-brand .eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 0.68rem;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: rgba(255, 255, 255, 0.75);
      margin-bottom: 6px;
    }

    .sidebar-brand h4 {
      margin: 0;
      font-size: 1.1rem;
      font-weight: 700;
    }

    .sidebar-brand p {
      margin: 6px 0 0;
      font-size: 0.84rem;
      color: rgba(255, 255, 255, 0.72);
      line-height: 1.6;
    }

    .sidebar-menu-label {
      margin: 0 0 8px;
      padding: 0 6px;
      font-size: 0.66rem;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: rgba(255, 255, 255, 0.55);
    }

    .sidebar-nav {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .sidebar-link {
      display: flex;
      align-items: center;
      gap: 10px;
      color: rgba(255, 255, 255, 0.88);
      padding: 10px 11px;
      border-radius: 12px;
      transition: all 0.2s ease;
      font-weight: 500;
      border: 1px solid transparent;
    }

    .sidebar-link:hover,
    .sidebar-link.active {
      color: #fff;
      background: rgba(255, 255, 255, 0.12);
      border-color: rgba(255, 255, 255, 0.1);
      transform: translateX(2px);
    }

    .sidebar-link i {
      font-size: 0.88rem;
    }

    .sidebar-footer {
      margin-top: 18px;
      padding: 12px;
      background: rgba(255, 255, 255, 0.08);
      border-radius: 14px;
      border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .sidebar-footer small {
      color: rgba(255, 255, 255, 0.72);
      display: block;
      margin-bottom: 4px;
    }

    .sidebar-footer strong {
      display: block;
      margin-bottom: 10px;
    }

    .content {
      margin-left: 240px;
      width: calc(100% - 240px);
      max-width: calc(100% - 240px);
      min-width: 0;
      padding: 18px;
      overflow-x: hidden;
    }

    .topbar {
      background: rgba(255, 255, 255, 0.88);
      border: 1px solid rgba(219, 228, 240, 0.9);
      backdrop-filter: blur(10px);
      border-radius: 14px;
      padding: 10px 14px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      margin-bottom: 14px;
      box-shadow: var(--shadow);
    }

    .topbar h1 {
      font-size: 0.76rem;
      margin: 0;
      font-weight: 700;
    }

    .topbar p {
      margin: 4px 0 0;
      color: var(--text-soft);
      font-size: 0.92rem;
    }

    .topbar-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 9px;
      border-radius: 999px;
      background: #eef3fb;
      color: var(--primary-soft);
      font-weight: 600;
      font-size: 0.76rem;
    }

    .panel-card,
    .card {
      background: var(--surface);
      border-radius: 16px;
      border: 1px solid rgba(219, 228, 240, 0.95);
      box-shadow: var(--shadow);
    }

    .hero-card {
      background:
        linear-gradient(135deg, rgba(11, 35, 71, 0.98), rgba(31, 79, 140, 0.92)),
        url('https://www.transparenttextures.com/patterns/cartographer.png');
      color: #fff;
      overflow: hidden;
      position: relative;
    }

    .hero-card h2 {
      font-size: clamp(1.28rem, 2vw, 1.75rem);
      line-height: 1.2;
      margin-bottom: 8px;
    }

    .hero-card p {
      font-size: 0.92rem;
      line-height: 1.55;
    }

    .hero-card::after {
      content: "";
      position: absolute;
      width: 220px;
      height: 220px;
      right: -70px;
      top: -60px;
      background: radial-gradient(circle, rgba(215, 59, 54, 0.22), transparent 68%);
    }

    .stat-card {
      padding: 10px 12px;
      height: 100%;
    }

    .stat-icon {
      width: 32px;
      height: 32px;
      border-radius: 10px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 0.82rem;
      margin-bottom: 12px;
    }

    .stat-card h3,
    .stat-card h4 {
      margin: 0;
      font-size: 0.98rem;
      font-weight: 700;
    }

    .stat-card p,
    .section-subtitle {
      margin: 5px 0 0;
      color: var(--text-soft);
      font-size: 0.76rem;
    }

    .stat-card-inline {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .stat-card-inline .stat-icon {
      margin-bottom: 0;
      flex-shrink: 0;
    }

    .stat-card-inline-body {
      display: flex;
      align-items: baseline;
      gap: 6px;
      flex-wrap: nowrap;
      min-width: 0;
      flex: 1;
    }

    .stat-card-inline-body h4,
    .stat-card-inline-body p {
      margin: 0;
    }

    .stat-card-inline-body p {
      line-height: 1.3;
      flex: 1;
    }

    .hero-compact-tools {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .hero-compact-meta {
      min-width: 140px;
      max-width: 160px;
    }

    .hero-compact-actions {
      display: flex;
      gap: 8px;
      flex: 1;
    }

    .section-title {
      margin: 0;
      font-size: 0.76rem;
      font-weight: 700;
    }

    .compact-copy {
      font-size: 0.76rem !important;
    }

    .compact-copy-lg {
      font-size: 0.72rem !important;
      line-height: 1.2;
    }

    .compact-number {
      font-size: 0.76rem !important;
      line-height: 1.1;
    }

    .table thead th {
      background: #eef3e8;
      color: var(--text-main);
      border-bottom-width: 1px;
      white-space: nowrap;
      font-size: 0.76rem;
    }

    .table > :not(caption) > * > * {
      padding: 0.7rem 0.65rem;
      border-color: #ebf0f6;
      vertical-align: middle;
      font-size: 0.76rem;
    }

    .badge-soft-success {
      background: var(--success-soft);
      color: var(--primary-soft);
      border: 1px solid rgba(31, 79, 140, 0.14);
    }

    .badge-soft-secondary {
      background: #fbefee;
      color: var(--accent);
      border: 1px solid rgba(215, 59, 54, 0.12);
    }

    .table .badge.rounded-pill {
      padding: 0.34rem 0.56rem;
      font-size: 0.76rem;
      font-weight: 600;
      line-height: 1;
    }

    .table-action-btn {
      width: 38px;
      height: 38px;
      padding: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 12px;
      font-size: 0.82rem;
    }

    .btn {
      border-radius: 10px;
      font-weight: 500;
      padding: 0.55rem 0.85rem;
    }

    .btn-primary {
      background: var(--primary);
      border-color: var(--primary);
    }

    .btn-primary:hover,
    .btn-primary:focus {
      background: var(--primary-soft);
      border-color: var(--primary-soft);
    }

    .btn-outline-primary {
      color: var(--primary);
      border-color: rgba(11, 35, 71, 0.22);
    }

    .btn-outline-primary:hover {
      background: var(--primary);
      border-color: var(--primary);
    }

    .btn-danger {
      background: #c83f3f;
      border-color: #c83f3f;
    }

    .btn-light {
      background: #fff;
      border-color: #dce5d6;
    }

    .form-control,
    .form-select {
      border-radius: 12px;
      border-color: #d6dfcf;
      padding: 0.68rem 0.82rem;
      color: var(--text-main);
      font-size: 0.76rem;
    }

    .form-control:focus,
    .form-select:focus {
      border-color: rgba(18, 55, 42, 0.35);
      box-shadow: 0 0 0 0.2rem rgba(18, 55, 42, 0.12);
    }

    .modal-content {
      border: 0;
      border-radius: 18px;
      overflow: hidden;
      box-shadow: 0 30px 70px rgba(7, 25, 49, 0.2);
    }

    .modal-header {
      background: linear-gradient(135deg, #12372a, #436850);
      color: #fff;
      border-bottom: 0;
      padding: 0.95rem 1.2rem;
    }

    .modal-header .btn-close {
      filter: invert(1);
    }

    .modal-body,
    .modal-footer {
      padding: 1.15rem;
    }

    .filter-grid {
      display: grid;
      grid-template-columns: 2fr 1fr 1fr auto;
      gap: 14px;
    }

    .empty-state {
      padding: 40px 20px;
      text-align: center;
      color: var(--text-soft);
    }

    @media (max-width: 991.98px) {
      .sidebar {
        position: static;
        width: 100%;
        height: auto;
        padding: 18px 15px;
      }

      .content {
        margin-left: 0;
        width: 100%;
        max-width: 100%;
        padding: 14px;
      }

      .admin-shell {
        display: block;
      }

      .topbar {
        flex-direction: column;
        align-items: flex-start;
        padding: 14px 16px;
      }

      .topbar-badge {
        width: 100%;
        justify-content: center;
      }

      .filter-grid {
        grid-template-columns: 1fr;
      }

      .stat-card-inline-body {
        gap: 8px;
      }

      .hero-compact-tools {
        flex-direction: column;
        align-items: stretch;
      }

      .hero-compact-meta {
        max-width: 100%;
      }

      .hero-compact-actions {
        width: 100%;
      }

      .panel-card,
      .card,
      .modal-content {
        border-radius: 20px;
      }

      .stat-card {
        padding: 18px;
      }

      .table-responsive {
        border-radius: 18px;
      }

      .btn-group-mobile,
      .d-flex.flex-wrap.gap-2,
      .d-flex.flex-wrap.justify-content-between {
        gap: 10px !important;
      }
    }

    @media (max-width: 575.98px) {
      .content {
        padding: 12px;
      }

      .topbar h1 {
        font-size: 1.1rem;
      }

      .topbar p,
      .section-subtitle,
      .stat-card p {
        font-size: 0.88rem;
      }

      .btn,
      .form-control,
      .form-select {
        font-size: 0.92rem;
      }

      .btn {
        width: 100%;
        justify-content: center;
      }

      .topbar,
      .panel-card,
      .card {
        border-radius: 18px;
      }

      .hero-card {
        border-radius: 20px;
      }

      .sidebar-footer,
      .sidebar-link {
        border-radius: 14px;
      }

      .table > :not(caption) > * > * {
        padding: 0.8rem 0.7rem;
      }

      .sidebar-link {
        padding: 11px 12px;
      }

      .modal-body,
      .modal-footer {
        padding: 1rem;
      }
    }

    @media print {
      .sidebar,
      .topbar,
      .btn,
      .modal,
      form,
      .no-print {
        display: none !important;
      }

      .content {
        margin: 0;
        padding: 0;
      }

      .panel-card,
      .card {
        box-shadow: none;
        border: 1px solid #cfd7e3;
      }
    }
  </style>
</head>
<body>
