<?php
// lib/check_session.php - Logic Verifikasi Sesi dan Pemuatan Data User

// Pastikan base_url, logout, protect, $db, $model, dan $config sudah didefinisikan di mainconfig.php

if (!isset($_SESSION['user_id']) || !isset($_SESSION['x_uniqueid'])) {
    $_SESSION['result'] = ['response' => 'error', 'msg' => 'Otentikasi Dibutuhkan, silahkan login untuk melanjutkan.'];
    exit(header("Location: " . base_url('auth/login')));
}
try {
    $user_id = protect($_SESSION['user_id']);
    $session_uniqueid = protect($_SESSION['x_uniqueid']);

    // 2. Query Database: SELECT * untuk memastikan semua kolom terambil
    $check_user = $model->db_query($db, "*", "users", "id = '{$user_id}' AND x_uniqueid = '{$session_uniqueid}'");

    if ($check_user['count'] !== 1) {
        logout();
        $_SESSION['result'] = ['response' => 'error', 'msg' => 'Otentikasi Dibutuhkan, Sesi tidak ditemukan.'];
        exit(header("Location: " . base_url('auth/login')));
    } 
    
    // Ambil data user
    $user_data = $check_user['rows'];

    // 4. Cek Status Akun
    if ($user_data['status'] == 'Inactive') {
        logout();
        $_SESSION['result'] = ['response' => 'error', 'msg' => 'Akun Anda dinonaktifkan.'];
        exit(header("Location: " . base_url('auth/login')));
    } elseif ($user_data['status'] == 'Unverified') {
        logout();
        $_SESSION['result'] = ['response' => 'error', 'msg' => 'Akun Anda belum diverifikasi.'];
        exit(header("Location: " . base_url('auth/login')));
    }

    // 5. LANGKAH KRITIS: Set variabel global $login
    // Semua data user, kini ada di $login
    $login = $user_data; 
    
} catch (Exception $e) {
    logout();
    $_SESSION['result'] = ['response' => 'error', 'msg' => 'Sesi tidak valid atau kedaluwarsa.'];
    exit(header("Location: " . base_url('auth/login')));
}
// Jika sampai baris ini, sesi valid dan $login sudah terisi.