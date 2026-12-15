<?php
// active_officers.php - Terintegrasi ke Diskusi Tim & Personil Balmon
require_once __DIR__ . '/includes/auth.php';
requireAuth();

header("Location: diskusi_tim.php?tab=personil");
exit;
