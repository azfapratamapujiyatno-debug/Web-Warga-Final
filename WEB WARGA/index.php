<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
session_start();
ob_start(); 

//najo washere

if (isset($_GET['warga_mode']) && $_GET['warga_mode'] == 1) {
    $_SESSION['warga_mode'] = true;
    $_SESSION['is_readonly'] = true;
    header('Location: ?module=dashboard');
    exit;
}

if (isset($_GET['exit_warga'])) {
    unset($_SESSION['warga_mode']);
    unset($_SESSION['is_readonly']);
    session_destroy();
    header('Location: ?module=dashboard');
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ?module=dashboard');
    exit;
}

// Modules yang memerlukan login
$protected_modules = ['warga_rt004', 'warga_rt007', 'kas_rt004', 'kas_rt007'];

$current_module = isset($_GET['module']) ? $_GET['module'] : 'dashboard';

// Cek authentication untuk modules yang dilindungi
if (in_array($current_module, $protected_modules)) {
    if (!isset($_SESSION['user_id']) && !isset($_SESSION['warga_mode'])) {
        $current_module = 'login';
    }
}

// Block access for RT users to other RT modules
$userRole = $_SESSION['role'] ?? null;
$userRt = $_SESSION['rt'] ?? null;

if ($current_module === 'kas_rt004') {
    // Only admin or RT 004 can access
    // Jika warga_mode aktif, cek token OTT
    if (isset($_SESSION['warga_mode'])) {
        if (!isset($_SESSION['kas_access']) || $_SESSION['kas_access'] !== 'kas_rt004') {
            header('Location: src/verify_token.php?module=kas_rt004');
            exit;
        }
        // Jika sudah akses kas_rt007, tolak akses ke kas_rt004
        if ($_SESSION['kas_access'] === 'kas_rt007') {
            $current_module = 'dashboard';
        }
    } else if (!($userRole === 'admin' || ($userRole === 'rt' && $userRt === '004'))) {
        $current_module = 'dashboard';
    }
}

if ($current_module === 'kas_rt007') {
    // Only admin or RT 007 can access
    // Jika warga_mode aktif, cek token OTT
    if (isset($_SESSION['warga_mode'])) {
        if (!isset($_SESSION['kas_access']) || $_SESSION['kas_access'] !== 'kas_rt007') {
            header('Location: src/verify_token.php?module=kas_rt007');
            exit;
        }
        // Jika sudah akses kas_rt004, tolak akses ke kas_rt007
        if ($_SESSION['kas_access'] === 'kas_rt004') {
            $current_module = 'dashboard';
        }
    } else if (!($userRole === 'admin' || ($userRole === 'rt' && $userRt === '007'))) {
        $current_module = 'dashboard';
    }
}
// Klasifikasi warga agar hanya bisa akses kas salah satu RT saja
// Hapus pembatasan warga, user warga bisa akses semua module tanpa terkecuali

if (($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['delete']) || isset($_GET['edit'])) && $current_module !== 'dashboard') {
    ob_end_clean();
    ob_start();
    
    if ($current_module === 'warga_rt004') {
        include 'modules/warga_rt004.php';
    } elseif ($current_module === 'warga_rt007') {
        include 'modules/warga_rt007.php';
    } elseif ($current_module === 'event') {
        include 'modules/event.php';
    } elseif ($current_module === 'kas_rt007') {
        include 'modules/kas_rt007.php';
    } elseif ($current_module === 'kas_rt004') {
        include 'modules/kas_rt004.php';
    }

}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ucfirst($current_module); ?> - Data Warga</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f8f9fa;
            min-height: 100vh;
            padding-bottom: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        
        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: url('assets/BG_WEB.png') no-repeat center;
            background-size: cover;
            background-position: center;
            opacity: 1;
            pointer-events: none;
            z-index: -1;
        }
        
        .container {
            max-width: 500px;
            margin: 0 auto;
            width: 100%;
            position: relative;
            z-index: 1;
        }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, #3D5FD3 0%, #2E4CB8 100%);
            padding: 24px 20px;
            color: white;
            border-radius: 0 0 20px 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(61, 95, 211, 0.15);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }
        
        .header-title h1 {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 4px;
            letter-spacing: -0.5px;
        }
        
        .header-title p {
            font-size: 13px;
            opacity: 0.9;
            font-weight: 500;
        }
        
        .header-user {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        
        .user-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .btn-logout {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-block;
            white-space: nowrap;
        }
        
        .btn-logout:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
        }

        /* Landing action buttons (login / lihat sebagai warga) */
        .landing-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
            margin: 20px 0;
        }

        .landing-btn {
            flex: 1 1 240px;
            text-align: center;
            padding: 14px 18px;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.12);
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .landing-btn.primary {
            background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%);
            color: white;
        }

        .landing-btn.secondary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .landing-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 22px rgba(0, 0, 0, 0.16);
        }

        /* Navigation Back Button */
        .nav-back {
            display: none;
            padding: 12px 20px;
            background: white;
            border-bottom: 1px solid #f0f0f0;
            margin-bottom: 20px;
        }
        
        .nav-back.show {
            display: block;
        }
        
        .nav-back a {
            color: #3D5FD3;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .nav-back a:hover {
            color: #2E4CB8;
        }
        
        .content {
            display: flex;
            flex-direction: column;
            gap: 16px;
            padding: 0 16px;
        }
        
        /* Stats Card */
        .stats-card {
            background-color: #ffffff;
            background-image: none;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            text-align: center;
            outline: 2px solid #00FFFF;
            outline-offset: 2px;
            transition: all 0.3s ease;
            opacity: 1 !important;
            backdrop-filter: none;
        }
        
        .stats-card:hover {
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1), 0 0 20px rgba(0, 255, 255, 0.4);
            outline: 2px solid #FF00FF;
        }
        
        .stats-card .number {
            font-size: 32px;
            font-weight: 700;
            color: #3D5FD3;
            margin-bottom: 4px;
        }
        
        .stats-card .label {
            font-size: 13px;
            color: #666;
            font-weight: 500;
        }
        
        /* Dashboard Modules Grid */
        .modules-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 12px;
        }
        
        @media (min-width: 600px) {
            .modules-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        .module-card {
            background-color: #ffffff;
            background-image: none;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            text-decoration: none;
            color: inherit;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            outline: 2px solid #00FFFF;
            outline-offset: 2px;
            position: relative;
            opacity: 1 !important;
            backdrop-filter: none;
        }
        
        .module-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1), 0 0 20px rgba(0, 255, 255, 0.4);
            outline: 2px solid #FF00FF;
        }
        
        .module-card.locked {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .module-card.locked:hover {
            opacity: 0.6;
        }
        
        .module-lock {
            margin-top: 10px;
            padding: 6px 12px;
            background: #fee2e2;
            color: #991b1b;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .module-access {
            margin-top: 10px;
            padding: 6px 12px;
            background: #dcfce7;
            color: #15803d;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .info-card {
            background: #fffbeb;
            border: 1px solid #fcd34d;
            padding: 15px;
            border-radius: 12px;
            margin: 0 16px;
        }
        
        .Welcome-card {
            padding: 15px 20px;
            border-radius: 12px;
            margin: 0 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .module-icon {
            font-size: 40px;
            margin-bottom: 12px;
        }
        
        .module-name {
            font-weight: 700;
            color: #1a1a1a;
            font-size: 15px;
            margin-bottom: 4px;
        }
        
        .module-desc {
            font-size: 12px;
            color: #666;
        }
        
        /* Module Title */
        .module-title {
            display: none;
            color: #1a1a1a;
            margin-bottom: 20px;
        }
        
        .module-title.show {
            display: block;
        }
        
        .module-title h1 {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        
        .module-title p {
            font-size: 13px;
            color: #666;
            margin-top: 4px;
        }
        
        /* Page Header */
        .page-header {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin: 0 16px 20px 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            outline: 2px solid #00FFFF;
            outline-offset: 2px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .page-header:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08), 0 0 20px rgba(0, 255, 255, 0.4);
            outline: 2px solid #FF00FF;
        }
        
        .page-header h1 {
            color: #1a1a1a;
            font-size: 18px;
            font-weight: 700;
            margin: 0;
        }
        
        .page-header .back-btn {
            display: none;
        }
        
        /* Form Card */
        .form-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            border: 1px solid #e0e0e0;
            margin: 0 16px;
            outline: 2px solid #00FFFF;
            outline-offset: 2px;
            transition: all 0.3s ease;
        }
        
        .form-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08), 0 0 20px rgba(0, 255, 255, 0.4);
            outline: 2px solid #FF00FF;
        }
        
        .form-card h2 {
            color: #1a1a1a;
            margin-bottom: 20px;
            font-size: 16px;
            font-weight: 700;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-group:last-of-type {
            margin-bottom: 24px;
        }
        
        label {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
            color: #1a1a1a;
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 0.3px;
            padding: 6px 0;
        }
        
        label::before {
            content: attr(data-icon);
            font-size: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: #e3e8f5;
            border-radius: 10px;
            flex-shrink: 0;
            border: 2px solid #d0d8f0;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #d0d0d0;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            background: white;
            transition: all 0.2s ease;
            outline: 1px solid transparent;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: 2px solid #3D5FD3;
            outline-offset: 1px;
            border-color: #3D5FD3;
            box-shadow: 0 0 0 3px rgba(61, 95, 211, 0.15);
        }
        
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-buttons {
            display: flex;
            gap: 10px;
        }
        
        button {
            flex: 1;
            padding: 13px 16px;
            border: 2px solid transparent;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            font-size: 14px;
            letter-spacing: 0.3px;
            transition: all 0.2s ease;
            outline: 1px solid transparent;
        }
        
        button:focus {
            outline: 2px solid rgba(61, 95, 211, 0.5);
            outline-offset: 2px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #3D5FD3 0%, #2E4CB8 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(61, 95, 211, 0.2);
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(61, 95, 211, 0.3);
        }
        
        .btn-reset {
            background: #f0f2f7;
            color: #333;
        }
        
        .btn-reset:hover {
            background: #e8ecf5;
        }
        
        /* Data Card */
        .data-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            border: 1px solid #e0e0e0;
            margin: 0 16px;
            outline: 2px solid #00FFFF;
            outline-offset: 2px;
            transition: all 0.3s ease;
        }
        
        .data-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08), 0 0 20px rgba(0, 255, 255, 0.4);
            outline: 2px solid #FF00FF;
        }
        
        .data-card h2 {
            color: #1a1a1a;
            margin-bottom: 16px;
            font-size: 16px;
            font-weight: 700;
        }
        
        .data-card > p {
            text-align: center;
            color: #000;
            margin-bottom: 20px;
            font-size: 16px;
            font-weight: 800;
            line-height: 1.6;
            letter-spacing: 0.2px;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }
        
        .search-bar-container {
            margin-bottom: 16px;
        }
        
        .search-bar {
            width: 100%;
            padding: 10px 16px;
            border: 2px solid #d0d0d0;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.2s ease;
            box-sizing: border-box;
            background: white;
            outline: 1px solid transparent;
        }
        
        .search-bar:focus {
            outline: 2px solid #3D5FD3;
            outline-offset: 1px;
            border-color: #3D5FD3;
            box-shadow: 0 0 0 3px rgba(61, 95, 211, 0.15);
        }
        
        .no-results {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            text-align: center;
            color: #999;
            min-height: 200px;
            border-radius: 12px;
            border: 2px dashed #e0e0e0;
        }
        
        .no-results p {
            font-size: 16px;
        }
        
        .data-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        
        /* Container Warga Grid */
        .container-warga {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            max-width: 1000px;
            margin: auto;
        }
        
        /* Card Warga */
        .card-warga {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .warga-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
            padding: 28px;
            border-radius: 16px;
            border: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
        }
        
        .warga-card:hover {
            background: linear-gradient(135deg, #ffffff 0%, #f0f4ff 100%);
            box-shadow: 0 12px 28px rgba(61, 95, 211, 0.15), 0 0 24px rgba(0, 255, 255, 0.15);
            transform: translateY(-4px);
        }
        
        .warga-card-header {
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .warga-card-name {
            font-weight: 700;
            color: #1a1a1a;
            font-size: 16px;
            margin-bottom: 4px;
            letter-spacing: -0.3px;
        }
        
        .warga-card-blok {
            font-size: 16px;
            color: #065F46;
            font-weight: 800;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }
        
        .warga-card-phone {
            font-size: 12px;
            color: #999;
        }
        
        .warga-card-body {
            flex: 1;
            margin-bottom: 14px;
            overflow: hidden;
        }
        
        .warga-card-info {
            font-size: 13px;
            color: #555;
            margin: 12px 0;
            line-height: 1.6;
            padding: 10px 0;
            display: grid;
            grid-template-columns: 100px 1fr;
            gap: 12px;
            align-items: flex-start;
            word-break: break-word;
            overflow: hidden;
        }
        
        .warga-card-info strong {
            color: #222;
            font-weight: 700;
            font-size: 13px;
            grid-column: 1;
            white-space: normal;
        }
        
        .warga-card-info .value {
            color: #555;
            grid-column: 2;
            font-weight: 500;
            word-break: break-word;
            max-width: 100%;
        }
        
        .warga-card-footer {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 8px;
            padding-top: 12px;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .warga-card .btn-action {
            padding: 9px 12px;
            font-size: 12px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        
        .warga-card .btn-action:hover {
            transform: scale(1.02);
        }
        
        /* Tab Navigation */
        .tab-container {
            margin-bottom: 20px;
        }
        
        .tab-buttons {
            display: flex;
            gap: 8px;
            padding: 0 16px;
            border-bottom: 2px solid #f0f0f0;
            background: white;
            margin: 0 -16px;
            padding: 0 16px;
        }
        
        .tab-btn {
            padding: 14px 20px;
            border: none;
            background: transparent;
            color: #999;
            font-weight: 700;
            cursor: pointer;
            font-size: 14px;
            letter-spacing: 0.3px;
            transition: all 0.2s ease;
            position: relative;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
        }
        
        .tab-btn.active {
            color: #3D5FD3;
            border-bottom-color: #3D5FD3;
        }
        
        .tab-btn:hover {
            color: #333;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .tab-content-wrapper {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            padding: 20px;
        }
        
        .empty-data {
            text-align: center;
            padding: 40px 20px;
            color: #999;
            font-size: 14px;
        }
        
        .error-message {
            background: #ffebee;
            color: #c62828;
            padding: 12px 16px;
            border-radius: 10px;
            margin: 0 16px 16px 16px;
            border: 1px solid #ef5350;
            font-size: 13px;
            font-weight: 600;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-10px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .btn-action {
            padding: 8px 12px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 700;
            transition: all 0.2s ease;
            letter-spacing: 0.3px;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-whatsapp {
            background: #25D366;
            color: white;
        }
        
        .btn-whatsapp:hover {
            background: #20BA5A;
        }
        
        .btn-edit {
            background: #3D5FD3;
            color: white;
        }
        
        .btn-edit:hover {
            background: #2E4CB8;
        }
        
        .btn-delete {
            background: #FF6B6B;
            color: white;
        }
        
        .btn-delete:hover {
            background: #FF5252;
        }
        
        .section-title {
            color: #1a1a1a;
            font-size: 16px;
            font-weight: 700;
            padding: 0 16px;
            margin-top: 8px;
        }
        
        /* Success Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease;
            align-items: center;
            justify-content: center;
        }
        
        .modal-overlay.show {
            display: flex;
            opacity: 1;
        }
        
        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 40px 24px;
            max-width: 320px;
            width: 90%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            transform: scale(0.8);
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .modal-overlay.show .modal-content {
            transform: scale(1);
        }
        
        .modal-icon {
            font-size: 64px;
            margin-bottom: 16px;
            animation: bounceIn 0.6s ease;
        }
        
        .modal-title {
            font-size: 20px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 8px;
        }
        
        .modal-message {
            font-size: 13px;
            color: #666;
            margin-bottom: 24px;
            line-height: 1.5;
        }
        
        .modal-buttons {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .modal-btn {
            padding: 12px 16px;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            display: block;
        }
        
        .modal-btn-primary {
            background: linear-gradient(135deg, #3D5FD3 0%, #2E4CB8 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(61, 95, 211, 0.2);
        }
        
        .modal-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(61, 95, 211, 0.3);
        }
        
        .modal-btn-secondary {
            background: #f0f2f7;
            color: #333;
        }
        
        .modal-btn-secondary:hover {
            background: #e8ecf5;
        }
        
        .modal-btn-danger {
            background: #ef5350;
            color: white;
            box-shadow: 0 4px 12px rgba(239, 83, 80, 0.2);
        }
        
        .modal-btn-danger:hover {
            background: #f44336;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(239, 83, 80, 0.3);
        }
        
        @keyframes bounceIn {
            0% {
                transform: scale(0);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }
        
        /* Copyright Footer */
        .copyright {
            position: fixed;
            bottom: 12px;
            right: 16px;
            font-size: 12px;
            color: #999;
            font-weight: 600;
            z-index: 100;
            background: rgba(255, 255, 255, 0.9);
            padding: 8px 12px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        @media (max-width: 480px) {
            .container {
                max-width: 100%;
            }
            
            body {
                padding-bottom: 10px;
            }
            
            body::after {
                background-position: center;
                background-size: cover;
            }
            
            .header {
                border-radius: 0;
                margin-bottom: 16px;
            }
            
            .header-content {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .header-user {
                width: 100%;
                justify-content: flex-start;
                gap: 8px;
            }
            
            .header h1 {
                font-size: 24px;
            }
            
            .content {
                padding: 0 12px;
                gap: 12px;
            }
            
            .form-card, .data-card {
                background: white;
                border-radius: 12px;
                padding: 20px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
                border: 1px solid #e0e0e0;
                margin: 0 12px;
                outline: 2px solid #00FFFF;
                outline-offset: 2px;
            }
            
            .form-card h2, .data-card h2 {
                margin-bottom: 16px;
                font-size: 15px;
            }
            
            .data-card > p {
                color: #000 !important;
                font-size: 15px !important;
                font-weight: 900 !important;
                opacity: 1 !important;
                text-shadow: none !important;
                background: rgba(255, 255, 255, 0.95);
                padding: 12px;
                border-radius: 8px;
                margin: 0 -8px 20px -8px;
            }
            
            .warga-card {
                padding: 22px;
            }
            
            .warga-card-info {
                grid-template-columns: 1fr;
                gap: 4px;
            }
            
            .warga-card-info strong,
            .warga-card-info .value {
                grid-column: 1;
            }
            
            button {
                padding: 12px 14px;
                font-size: 13px;
            }
            
            .data-grid {
                grid-template-columns: 1fr;
            }
            
            .tab-buttons {
                padding: 0 12px;
                margin: 0 -12px;
            }
            
            .tab-btn {
                padding: 12px 16px;
                font-size: 13px;
            }
            
            .modules-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <script>

        let pendingDeleteId = null;
        let currentModuleGlobal = '<?php echo htmlspecialchars($current_module ?? 'dashboard', ENT_QUOTES, 'UTF-8'); ?>';
        
        function showModal(type) {
            const modal = document.getElementById('successModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalMessage = document.getElementById('modalMessage');
            const modalIcon = document.getElementById('modalIcon');
            
            if (type === 'added') {
                modalIcon.textContent = '✅';
                modalTitle.textContent = 'Data Berhasil Ditambahkan!';
                modalMessage.textContent = 'Warga baru telah berhasil disimpan ke dalam sistem.';
            } else if (type === 'updated') {
                modalIcon.textContent = '✏️';
                modalTitle.textContent = 'Data Berhasil Diperbarui!';
                modalMessage.textContent = 'Data warga telah berhasil diubah dan disimpan.';
            } else if (type === 'deleted') {
                modalIcon.textContent = '🗑️';
                modalTitle.textContent = 'Data Berhasil Dihapus!';
                modalMessage.textContent = 'Data warga telah berhasil dihapus dari sistem.';
            }
            
            modal.classList.add('show');
        }
        

        function handleDelete(event, id) {
            event.preventDefault();
            pendingDeleteId = id;
            const confirmModal = document.getElementById('confirmModal');
            confirmModal.classList.add('show');
        }
        

        function cancelDelete() {
            const confirmModal = document.getElementById('confirmModal');
            confirmModal.classList.remove('show');
            pendingDeleteId = null;
        }

        
        function proceedDelete() {
            if (!pendingDeleteId) return;
            
            const confirmModal = document.getElementById('confirmModal');
            confirmModal.classList.remove('show');
            


            const validModules = ['warga_rt004', 'warga_rt007', 'warga', 'kas_rt004', 'kas_rt007', 'hotline', 'event'];
            if (!validModules.includes(currentModuleGlobal)) {
                alert('Error: Module tidak valid untuk delete');
                pendingDeleteId = null;
                return;
            }
            
          
            fetch('?module=' + encodeURIComponent(currentModuleGlobal) + '&delete=' + pendingDeleteId, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP Error: ' + response.status);
                }
                return response.text();
            })
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        showModal(data.type);
                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    } else {
                        alert('Error: ' + (data.message || 'Gagal menghapus data'));
                    }
                } catch (e) {
                    console.error('Invalid JSON response:', text);
                    alert('Error: Server returned invalid response');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan: ' + error.message);
            });
            
            pendingDeleteId = null;
        }
    </script>
</head>
<body>
    <!-- Confirmation Modal (Delete) -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal-content">
            <div class="modal-icon" id="confirmIcon">⚠️</div>
            <div class="modal-title" id="confirmTitle">Hapus Data?</div>
            <div class="modal-message" id="confirmMessage">Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.</div>
            <div class="modal-buttons">
                <button class="modal-btn modal-btn-danger" id="confirmDeleteBtn" onclick="proceedDelete()">🗑️ Ya, Hapus</button>
                <button class="modal-btn modal-btn-secondary" onclick="cancelDelete()">❌ Batal</button>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal-overlay" id="successModal">
        <div class="modal-content">
            <div class="modal-icon" id="modalIcon">✅</div>
            <div class="modal-title" id="modalTitle">Berhasil Disimpan!</div>
            <div class="modal-message" id="modalMessage">Data telah berhasil disimpan.</div>
            <div class="modal-buttons">
                <a href="" id="addNewBtn" class="modal-btn modal-btn-primary">➕ Tambah Data Baru</a>
                <a href="" id="viewListBtn" class="modal-btn modal-btn-secondary">📋 Lihat Daftar Warga</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="header">
            <div class="header-content">
                <div class="header-title">
                    <h1>Data Warga</h1>
                    <p>Sistem Manajemen Data Penduduk</p>
                </div>
                <?php if (isset($_SESSION['warga_mode'])): ?>
                <div class="header-user">
                    <span class="user-badge" style="background: rgba(16, 185, 129, 0.3); border: 1px solid rgba(16, 185, 129, 0.5);">👁️ Mode Warga (Read-Only)</span>
                    <a href="?exit_warga=true" class="btn-logout" style="background: rgba(16, 185, 129, 0.2); border-color: rgba(16, 185, 129, 0.5);">🚪 Keluar</a>
                </div>
                <?php elseif (isset($_SESSION['user_id'])): ?>
                <div class="header-user">
                    <span class="user-badge"><?php echo htmlspecialchars($_SESSION['role'] ?? 'User'); ?> • <?php echo htmlspecialchars($_SESSION['nama'] ?? ''); ?></span>
                    <a href="?logout=true" class="btn-logout">🚪 Logout</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="nav-back <?php echo ($current_module !== 'dashboard' && $current_module !== 'login') ? 'show' : ''; ?>">
            <a href="?module=dashboard">← Kembali</a>
        </div>
        
        <div class="content">
            <?php
            
            if ($current_module === 'login') {
                include 'modules/login.php';
            } elseif ($current_module === 'warga_rt004') {
                include 'modules/warga_rt004.php';
            } elseif ($current_module === 'warga_rt007') {
                include 'modules/warga_rt007.php';
            } elseif ($current_module === 'event') {
                include 'modules/event.php';
            } elseif ($current_module === 'kas_rt007') {
                include 'modules/kas_rt007.php';
            } elseif ($current_module === 'kas_rt004') {
                include 'modules/kas_rt004.php';
            } elseif ($current_module === 'hotline') {
                include 'modules/hotline.php';
            } elseif ($current_module === 'statistik_warga') {
                include 'modules/statistik_warga.php';
            } else {
              
                ?>
                <div class="stats-card" style="background: #065F46;">
                    <div class="label" style="font-size: 16px; font-weight: 700; color: white;">Graha Kartika Pratama Blok F</div>
                </div>
                
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <div style="margin: 24px 0; text-align:center;">
                        <a href="modules/generate_token_admin.php" class="landing-btn primary" style="display:inline-block;">🔑 Generate Token Kas</a>
                    </div>
                    <?php endif; ?>
                <?php if (isset($_SESSION['warga_mode'])): ?>
                <div class="Welcome-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
                    <p style="font-size: 16px; font-weight: 700; margin: 0;">👁️ Mode Warga - <strong>Lihat Saja (Read-Only)</strong></p>
                </div>
                <?php elseif (isset($_SESSION['user_id'])): ?>
                <div class="Welcome-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
                    <p style="font-size: 16px; font-weight: 700; margin: 0;">✅ Logged in as <strong><?php echo htmlspecialchars($_SESSION['nama']); ?></strong></p>
                </div>
                <?php else: ?>
                <div class="landing-actions">
                    <a href="?module=login" class="landing-btn primary">🔐 Login untuk edit</a>
                    <a href="?warga_mode=1" class="landing-btn secondary">👁️ Lihat sebagai warga (read-only)</a>
                </div>
                <?php endif; ?>
                
                <div class="modules-grid">
                    <a href="?module=warga_rt004" class="module-card <?php echo (!isset($_SESSION['user_id']) && !isset($_SESSION['warga_mode']) ? 'locked' : ''); ?>">
                        <div class="module-icon">👥</div>
                        <div class="module-name">Data Warga RT 004</div>
                        <div class="module-desc">Kelola warga RT 004</div>
                        <?php if (isset($_SESSION['warga_mode'])): ?>
                        <div class="module-access">👁️ Lihat Saja</div>
                        <?php elseif (!isset($_SESSION['user_id'])): ?>
                        <div class="module-lock">🔒 Login</div>
                        <?php elseif ($_SESSION['role'] === 'admin' || $_SESSION['rt'] === '004'): ?>
                        <div class="module-access">✅ Edit</div>
                        <?php else: ?>
                        <div class="module-access">👁️ Lihat Saja</div>
                        <?php endif; ?>
                    </a>
                    
                    <a href="?module=warga_rt007" class="module-card <?php echo (!isset($_SESSION['user_id']) && !isset($_SESSION['warga_mode']) ? 'locked' : ''); ?>">
                        <div class="module-icon">👥</div>
                        <div class="module-name">Data Warga RT 007</div>
                        <div class="module-desc">Kelola warga RT 007</div>
                        <?php if (isset($_SESSION['warga_mode'])): ?>
                        <div class="module-access">👁️ Lihat Saja</div>
                        <?php elseif (!isset($_SESSION['user_id'])): ?>
                        <div class="module-lock">🔒 Login</div>
                        <?php elseif ($_SESSION['role'] === 'admin' || $_SESSION['rt'] === '007'): ?>
                        <div class="module-access">✅ Edit</div>
                        <?php else: ?>
                        <div class="module-access">👁️ Lihat Saja</div>
                        <?php endif; ?>
                    </a>
                    
                    <a href="?module=kas_rt004" class="module-card <?php echo (!isset($_SESSION['user_id']) && !isset($_SESSION['warga_mode']) ? 'locked' : ''); ?>">
                        <div class="module-icon">💰</div>
                        <div class="module-name">Kas RT 004</div>
                        <div class="module-desc">Data keuangan RT 004</div>
                        <?php if (isset($_SESSION['warga_mode'])): ?>
                        <div class="module-access">👁️ Lihat Saja</div>
                        <?php elseif (!isset($_SESSION['user_id'])): ?>
                        <div class="module-lock">🔒 Login</div>
                        <?php elseif ($_SESSION['role'] === 'admin' || $_SESSION['rt'] === '004'): ?>
                        <div class="module-access">✅ Edit</div>
                        <?php else: ?>
                        <div class="module-lock">⛔ Terbatas</div>
                        <?php endif; ?>
                    </a>
                    
                    <a href="?module=kas_rt007" class="module-card <?php echo (!isset($_SESSION['user_id']) && !isset($_SESSION['warga_mode']) ? 'locked' : ''); ?>">
                        <div class="module-icon">💳</div>
                        <div class="module-name">Kas RT 007</div>
                        <div class="module-desc">Data keuangan RT 007</div>
                        <?php if (isset($_SESSION['warga_mode'])): ?>
                        <div class="module-access">👁️ Lihat Saja</div>
                        <?php elseif (!isset($_SESSION['user_id'])): ?>
                        <div class="module-lock">🔒 Login</div>
                        <?php elseif ($_SESSION['role'] === 'admin' || $_SESSION['rt'] === '007'): ?>
                        <div class="module-access">✅ Edit</div>
                        <?php else: ?>
                        <div class="module-lock">⛔ Terbatas</div>
                        <?php endif; ?>
                    </a>

                    <a href="?module=event" class="module-card">
                        <div class="module-icon">🎉</div>
                        <div class="module-name">Event Perumahan</div>
                        <div class="module-desc">Kelola acara & kegiatan</div>
                    </a>

                    <a href="?module=statistik_warga" class="module-card">
                        <div class="module-icon">📊</div>
                        <div class="module-name">Statistik Warga</div>
                        <div class="module-desc">Analisis demografis penduduk</div>
                    </a>
                    
                    <a href="?module=hotline" class="module-card">
                        <div class="module-icon">📞</div>
                        <div class="module-name">Hotline Penting</div>
                        <div class="module-desc">Hubungi RT & Security</div>
                    </a>
                </div>
                <?php
            }
            ?>
        </div>
    </div>

    <script>

        const currentModule = '<?php echo $current_module; ?>';
        window.currentModuleGlobal = currentModule;
        

        if (currentModule === 'warga_rt004' || currentModule === 'warga_rt007' || currentModule === 'event') {
            const addNewBtn = document.getElementById('addNewBtn');
            const viewListBtn = document.getElementById('viewListBtn');
            
            addNewBtn.href = '?module=' + currentModule + '&tab=form';
            viewListBtn.href = '?module=' + currentModule + '&tab=data';
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            <?php 
            if (isset($_SESSION['warga_success'])) {
                $success_type = $_SESSION['warga_success'];
                unset($_SESSION['warga_success']);
            ?>
                const modal = document.getElementById('successModal');
                const modalTitle = document.getElementById('modalTitle');
                const modalMessage = document.getElementById('modalMessage');
                const modalIcon = document.getElementById('modalIcon');
                
                <?php if ($success_type === 'added'): ?>
                    modalIcon.textContent = '✅';
                    modalTitle.textContent = 'Data Berhasil Ditambahkan!';
                    modalMessage.textContent = 'Warga baru telah berhasil disimpan ke dalam sistem.';
                <?php elseif ($success_type === 'updated'): ?>
                    modalIcon.textContent = '✏️';
                    modalTitle.textContent = 'Data Berhasil Diperbarui!';
                    modalMessage.textContent = 'Data warga telah berhasil diubah dan disimpan.';
                <?php elseif ($success_type === 'deleted'): ?>
                    modalIcon.textContent = '🗑️';
                    modalTitle.textContent = 'Data Berhasil Dihapus!';
                    modalMessage.textContent = 'Data warga telah berhasil dihapus dari sistem.';
                <?php endif; ?>
                
                modal.classList.add('show');
            <?php } ?>
        });

        
        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('modal-overlay')) {
                if (event.target.id === 'confirmModal') {
                    cancelDelete();
                } else if (event.target.id === 'successModal') {
                    event.target.classList.remove('show');
                }
            }
        });
    </script>

    <!-- Copyright -->
    <div class="copyright">© Copyright by Azfa & Novan</div>
</body>
</html>
