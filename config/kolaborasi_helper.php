<?php

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatDateId($value) {
    if (!$value) {
        return '-';
    }

    $timestamp = strtotime((string) $value);
    if (!$timestamp) {
        return '-';
    }

    return date('d M Y', $timestamp);
}

function formatYearOnly($value) {
    if (!$value) {
        return '-';
    }

    $timestamp = strtotime((string) $value);
    if ($timestamp) {
        return date('Y', $timestamp);
    }

    if (preg_match('/^\d{4}$/', (string) $value)) {
        return (string) $value;
    }

    return '-';
}

function excerptText($value, $limit = 160) {
    $value = trim((string) $value);

    if (strlen($value) <= $limit) {
        return $value;
    }

    return rtrim(substr($value, 0, $limit)) . '...';
}

function getJenisMitraOptions() {
    return [
        'Universitas',
        'Sekolah',
        'Kelurahan',
        'Kecamatan',
        'Dinas',
        'Perusahaan'
    ];
}

function normalizeJenisMitra($value) {
    $value = trim((string) $value);

    $map = [
        'universitas' => 'Universitas',
        'sekolah' => 'Sekolah',
        'instansi pemerintah' => 'Dinas',
        'dinas' => 'Dinas',
        'kelurahan' => 'Kelurahan',
        'kecamatan' => 'Kecamatan',
        'perusahaan swasta' => 'Perusahaan',
        'perusahaan' => 'Perusahaan'
    ];

    $key = strtolower($value);
    return $map[$key] ?? $value;
}

function ensureKolaborasiColumns($conn) {
    $existingColumns = [];
    $columnsResult = mysqli_query($conn, "SHOW COLUMNS FROM kolaborasi");

    while ($column = mysqli_fetch_assoc($columnsResult)) {
        $existingColumns[] = $column['Field'];
    }

    $requiredColumns = [
        'jenis_mitra' => "ALTER TABLE kolaborasi ADD COLUMN jenis_mitra VARCHAR(100) NOT NULL DEFAULT 'Universitas' AFTER nama_proyek",
        'deskripsi' => "ALTER TABLE kolaborasi ADD COLUMN deskripsi TEXT NULL AFTER mitra",
        'foto' => "ALTER TABLE kolaborasi ADD COLUMN foto VARCHAR(255) NULL AFTER deskripsi",
        'tanggal_mulai' => "ALTER TABLE kolaborasi ADD COLUMN tanggal_mulai DATE NULL AFTER tahun",
        'tanggal_selesai' => "ALTER TABLE kolaborasi ADD COLUMN tanggal_selesai DATE NULL AFTER tanggal_mulai"
    ];

    foreach ($requiredColumns as $field => $query) {
        if (!in_array($field, $existingColumns, true)) {
            mysqli_query($conn, $query);
        }
    }
}

function ensureKolaborasiUploadDir() {
    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'kolaborasi';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    return $uploadDir;
}

function uploadKolaborasiPhoto($file, $existingPath = '') {
    if (!isset($file) || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $existingPath;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return $existingPath;
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions, true)) {
        return $existingPath;
    }

    $uploadDir = ensureKolaborasiUploadDir();
    $filename = 'kolaborasi-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
    $absolutePath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
        return $existingPath;
    }

    if ($existingPath) {
        deleteKolaborasiPhoto($existingPath);
    }

    return 'uploads/kolaborasi/' . $filename;
}

function deleteKolaborasiPhoto($relativePath) {
    $relativePath = trim((string) $relativePath);

    if ($relativePath === '') {
        return;
    }

    $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);

    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}
