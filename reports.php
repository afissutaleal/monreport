<?php
// reports.php - Halaman Database dinonaktifkan dan dialihkan ke Menu Pelaporan
require_once __DIR__ . '/includes/auth.php';
requireAuth();

header("Location: verification.php");
exit;
