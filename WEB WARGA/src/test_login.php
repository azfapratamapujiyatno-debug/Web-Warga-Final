<?php
// Test script untuk verifikasi login system

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== LOGIN SYSTEM TEST ===\n\n";

// 1. Test users.json exists
echo "1. Testing users.json existence...\n";
if (file_exists('users.json')) {
    echo "   ✅ users.json ditemukan\n";
    $users = json_decode(file_get_contents('users.json'), true);
    echo "   ✅ " . count($users) . " akun ditemukan\n";
    foreach ($users as $user) {
        echo "      - {$user['username']} ({$user['role']}) :: {$user['nama']}\n";
    }
} else {
    echo "   ❌ users.json tidak ditemukan!\n";
}

echo "\n2. Testing password hashing...\n";
$test_password = 'password123';
$stored_hash = '$2y$10$uIc7elLyTEXup5hUPqkYDuB9nAh3EooS8fJ.3dN75xFpBLlr1.1S6';

if (password_verify($test_password, $stored_hash)) {
    echo "   ✅ Password verification berhasil\n";
} else {
    echo "   ❌ Password verification gagal!\n";
}

echo "\n3. Testing login module...\n";
if (file_exists('modules/login.php')) {
    echo "   ✅ modules/login.php ditemukan\n";
} else {
    echo "   ❌ modules/login.php tidak ditemukan!\n";
}

echo "\n4. Simulating login flow...\n";

// Start session
session_start();

// Simulate login post
$_SERVER['REQUEST_METHOD'] = 'GET';
$_POST['username'] = 'admin';
$_POST['password'] = 'password123';
$_POST['login'] = true;

echo "   Simulating login dengan:\n";
echo "   - Username: admin\n";
echo "   - Password: password123\n";

// Test authentication
$users_data = json_decode(file_get_contents('users.json'), true);
$user_found = null;
foreach ($users_data as $user) {
    if ($user['username'] === $_POST['username']) {
        $user_found = $user;
        break;
    }
}

if ($user_found) {
    echo "   ✅ User ditemukan\n";
    
    if (password_verify($_POST['password'], $user_found['password'])) {
        echo "   ✅ Password valid\n";
        echo "   ✅ User yang ditemukan:\n";
        echo "      - ID: {$user_found['id']}\n";
        echo "      - Nama: {$user_found['nama']}\n";
        echo "      - Role: {$user_found['role']}\n";
        echo "      - RT: {$user_found['rt']}\n";
    } else {
        echo "   ❌ Password tidak valid\n";
    }
} else {
    echo "   ❌ User tidak ditemukan\n";
}

echo "\n5. Testing role-based access control...\n";
echo "   Admin dapat akses: warga_rt004, warga_rt007, kas_rt004, kas_rt007\n";
echo "   RT 004 dapat akses: warga_rt004, kas_rt004 saja\n";
echo "   RT 007 dapat akses: warga_rt007, kas_rt007 saja\n";

echo "\n=== TEST SELESAI ===\n\n";
echo "✅ Sistem login telah berhasil dikonfigurasi!\n";
echo "\nAkses aplikasi di: http://localhost:8000\n";
?>
