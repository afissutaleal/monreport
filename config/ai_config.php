<?php
// config/ai_config.php
// Konfigurasi Opsional Gemini API untuk Fitur Tanya AI Tutor PFR.
// Isi GEMINI_API_KEY di bawah (atau set environment variable GEMINI_API_KEY)
// untuk mengaktifkan jawaban generatif Gemini AI. Jika kosong, sistem otomatis
// menggunakan Asisten Pengetahuan Lokal (Offline).

if (!defined('GEMINI_API_KEY')) {
    define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
}

if (!defined('GEMINI_MODEL')) {
    define('GEMINI_MODEL', getenv('GEMINI_MODEL') ?: 'gemini-2.5-flash');
}
