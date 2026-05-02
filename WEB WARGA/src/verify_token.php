<?php
session_start();
require_once '../src/functions_token.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $module = $_GET['module'] ?? '';
    $userId = verifyToken($token, $module);
    if ($userId && ($module === 'kas_rt004' || $module === 'kas_rt007')) {
        $_SESSION['kas_access'] = $module;
        $_SESSION['userId'] = $userId;
        header('Location: ../index.php?module=' . $module);
        exit;
    } else {
        $error = 'Token salah atau sudah expired.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Token Kas</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            height: 100%;
            width: 100%;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
        }

        /* Background */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('../assets/BG_WEB.png') no-repeat center;
            background-size: cover;
            background-position: center;
            z-index: -2;
        }

        /* Overlay untuk meningkatkan readability */
        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(2px);
            z-index: -1;
        }

        .container {
            width: 100%;
            max-width: 420px;
            padding: 20px;
            z-index: 1;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 32px 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            animation: slideUp 0.4s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .card-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }

        .card-title {
            font-size: 24px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .card-subtitle {
            font-size: 13px;
            color: #666;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #333;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 2px;
            text-align: center;
            transition: all 0.3s ease;
            font-family: 'Courier New', monospace;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3D5FD3;
            background: #f8f9ff;
            box-shadow: 0 0 0 3px rgba(61, 95, 211, 0.1);
        }

        .form-group input::placeholder {
            color: #bbb;
            letter-spacing: normal;
        }

        .error-message {
            background: #fee;
            color: #c33;
            border-left: 4px solid #c33;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 20px;
            animation: shake 0.4s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .btn-submit {
            width: 100%;
            padding: 14px 16px;
            background: linear-gradient(135deg, #3D5FD3 0%, #2E4CB8 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(61, 95, 211, 0.3);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(61, 95, 211, 0.4);
        }

        .btn-submit:active {
            transform: translateY(0);
            box-shadow: 0 4px 12px rgba(61, 95, 211, 0.3);
        }

        .btn-back {
            display: inline-block;
            margin-top: 16px;
            padding: 10px 14px;
            background: rgba(61, 95, 211, 0.1);
            color: #3D5FD3;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            text-align: center;
        }

        .btn-back:hover {
            background: rgba(61, 95, 211, 0.2);
        }

        .info-text {
            text-align: center;
            font-size: 12px;
            color: #999;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
        }

        /* Mobile adjustments */
        @media (max-width: 480px) {
            .card {
                padding: 24px 18px;
                border-radius: 20px;
            }

            .card-title {
                font-size: 20px;
            }

            .card-icon {
                font-size: 40px;
            }

            .form-group input {
                padding: 12px 14px;
                font-size: 14px;
            }

            .btn-submit {
                padding: 12px 14px;
                font-size: 14px;
            }
        }

        /* Request Token Section */
        .request-token-section {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #e8e8e8;
        }

        .request-label {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            color: #666;
            margin-bottom: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .admin-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .btn-admin {
            padding: 12px 16px;
            border: none;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
        }

        .btn-admin:active {
            transform: translateY(0);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .btn-admin.novan {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .btn-admin.asfa {
            background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
        }

        /* Tablet / Large devices */
        @media (min-width: 768px) {
            .card {
                padding: 40px 32px;
            }

            .card-title {
                font-size: 28px;
            }

            .admin-buttons {
                gap: 14px;
            }

            .btn-admin {
                padding: 13px 18px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <div class="card-icon">🔐</div>
                <h1 class="card-title">Verifikasi Token Kas</h1>
                <p class="card-subtitle">Masukkan token untuk akses kas RT Anda</p>
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    ⚠️ <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <div class="form-group">
                    <label for="token">Token Akses</label>
                    <input 
                        type="text" 
                        id="token"
                        name="token" 
                        maxlength="6" 
                        placeholder="━━━━━━"
                        required
                        autocomplete="off"
                        inputmode="numeric"
                    >
                </div>

                <button type="submit" class="btn-submit">🔓 Verifikasi Token</button>
            </form>

            <div class="request-token-section">
                <div class="request-label">Request Token:</div>
                <div class="admin-buttons">
                    <a href="https://wa.me/6289513070295" class="btn-admin novan">
                        👤Admin Novan
                    </a>
                    <a href="https://wa.me/6289531439707" class="btn-admin asfa">
                        👤Admin Azfa
                    </a>
                </div>
            </div>

            <a href="../index.php" class="btn-back">← Kembali ke Beranda</a>

            <div class="info-text">
                Token hanya berlaku untuk 60 menit setelah dibuat dan Sskali pakai. Pastikan Anda memasukkan token yang benar untuk mengakses kas RT Anda.
            </div>
        </div>
    </div>
</body>
</html>
