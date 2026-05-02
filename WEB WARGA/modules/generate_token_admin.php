<?php
session_start();
require_once '../src/functions_token.php';

// Hanya admin yang bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ?module=dashboard');
    exit;
}

$token = '';
$error = '';
$userId = '';
$module = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_POST['userId'] ?? '';
    $module = $_POST['module'] ?? '';
    if ($userId && ($module === 'kas_rt004' || $module === 'kas_rt007')) {
        $token = generateToken($userId, $module);
    } else {
        $error = 'User ID dan tipe module harus diisi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Token Kas (Admin)</title>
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
            padding: 20px;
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
            max-width: 480px;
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

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3D5FD3;
            background: #f8f9ff;
            box-shadow: 0 0 0 3px rgba(61, 95, 211, 0.1);
        }

        .form-group input::placeholder {
            color: #bbb;
        }

        .form-group select {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%233D5FD3' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 20px;
            padding-right: 40px;
            cursor: pointer;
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

        /* Success Result Card */
        .result-card {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.1) 100%);
            border: 2px solid #10b981;
            border-radius: 16px;
            padding: 24px;
            margin-top: 28px;
            animation: slideUp 0.5s ease-out;
        }

        .result-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .result-icon {
            font-size: 32px;
        }

        .result-title {
            font-size: 16px;
            font-weight: 700;
            color: #059669;
        }

        .result-item {
            background: white;
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .result-item:last-child {
            margin-bottom: 0;
        }

        .result-label {
            font-size: 12px;
            font-weight: 700;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .result-value {
            font-size: 14px;
            font-weight: 700;
            color: #1a1a1a;
            font-family: 'Courier New', monospace;
            word-break: break-all;
        }

        .token-display {
            background: linear-gradient(135deg, #3D5FD3 0%, #2E4CB8 100%);
            color: white;
            padding: 20px 16px !important;
            border-radius: 12px !important;
            text-align: center;
            margin-top: 16px !important;
            margin-bottom: 0 !important;
        }

        .token-display .result-label {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 8px;
        }

        .token-display .result-value {
            color: white;
            font-size: 24px;
            letter-spacing: 2px;
        }

        .copy-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-left: 8px;
        }

        .copy-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .copy-btn-token {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.4);
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .copy-btn-token:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.6);
            transform: scale(1.05);
        }

        .copy-btn-token:active {
            transform: scale(0.98);
        }

        .btn-back {
            display: inline-block;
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
            flex: 1;
            text-align: center;
        }

        .btn-back:last-child {
            margin-right: 0;
        }

        .btn-back:hover {
            background: rgba(61, 95, 211, 0.2);
        }

        .btn-actions {
            display: flex;
            gap: 8px;
            margin-top: 24px;
        }

        .error-clipboard {
            background: #fee;
            color: #c33;
            border-left: 4px solid #c33;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            margin-top: 12px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

            .form-group input,
            .form-group select {
                padding: 12px 14px;
                font-size: 14px;
            }

            .btn-submit {
                padding: 12px 14px;
                font-size: 14px;
            }

            .result-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .token-display {
                padding: 16px 14px !important;
            }

            .token-display .result-value {
                font-size: 18px;
            }

            .copy-btn-token {
                width: 100%;
                margin-top: 12px;
                padding: 12px 14px;
                font-size: 13px;
            }

            .token-display > div > div:last-child {
                flex-direction: column;
                width: 100%;
            }

            .token-display > div > div:last-child > .result-value,
            .token-display > div > div:last-child > .copy-btn-token {
                width: 100%;
            }
        }

        /* Tablet / Large devices */
        @media (min-width: 768px) {
            .card {
                padding: 40px 32px;
            }

            .card-title {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <div class="card-icon">🔑</div>
                <h1 class="card-title">Generate Token Kas (Admin)</h1>
                <p class="card-subtitle">Buat token akses untuk warga RT</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-message">
                    ⚠️ <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (empty($token)): ?>
                <form method="POST">
                    <div class="form-group">
                        <label for="userId">User ID</label>
                        <input 
                            type="text" 
                            id="userId"
                            name="userId" 
                            placeholder="Masukkan User ID"
                            value="<?= htmlspecialchars($_POST['userId'] ?? '') ?>"
                            required
                            inputmode="numeric"
                        >
                    </div>

                    <div class="form-group">
                        <label for="module">Pilih Module Kas</label>
                        <select id="module" name="module" required>
                            <option value="">-- Pilih Module --</option>
                            <option value="kas_rt004" <?= ($_POST['module'] ?? '') === 'kas_rt004' ? 'selected' : '' ?>>📊 Kas RT 004</option>
                            <option value="kas_rt007" <?= ($_POST['module'] ?? '') === 'kas_rt007' ? 'selected' : '' ?>>📊 Kas RT 007</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-submit">🔓 Generate Token</button>
                </form>

                <div class="btn-actions">
                    <a href="../index.php?module=dashboard" class="btn-back" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">🏠 Kembali ke Dashboard</a>
                </div>

                <div class="info-text">
                    Token akan berlaku selama 60 menit setelah dibuat
                </div>
            <?php else: ?>
                <div class="result-card">
                    <div class="result-header">
                        <div class="result-icon">✅</div>
                        <div class="result-title">Token Berhasil Dibuat!</div>
                    </div>

                    <div class="result-item">
                        <div class="result-label">👤 User ID</div>
                        <div class="result-value"><?= htmlspecialchars($userId) ?></div>
                    </div>

                    <div class="result-item">
                        <div class="result-label">📊 Module</div>
                        <div class="result-value">
                            <?= $module === 'kas_rt004' ? 'Kas RT 004' : 'Kas RT 007' ?>
                        </div>
                    </div>

                    <div class="result-item token-display">
                        <div style="width: 100%;">
                            <div class="result-label">🔐 Token Akses</div>
                            <div style="display: flex; align-items: center; justify-content: center; gap: 12px; margin-top: 8px;">
                                <div class="result-value" id="tokenValue"><?= htmlspecialchars($token) ?></div>
                                <button type="button" class="copy-btn-token" onclick="copyToClipboard('<?= htmlspecialchars($token) ?>', this)">
                                    📋 Copy
                                </button>
                            </div>
                        </div>
                    </div>

                    <div style="text-align: center; margin-top: 16px; font-size: 12px; color: #666;">
                        ⏰ Berlaku hingga 60 menit ke depan
                    </div>

                    <div id="errorClipboard" class="error-clipboard" style="display: none;">
                        ⚠️ Clipboard tidak tersedia di browser Anda. Silakan pilih dan salin token secara manual dari atas.
                    </div>
                </div>

                <div class="btn-actions">
                    <button onclick="window.location.reload()" class="btn-back">🔄 Buat Token Baru</button>
                    <a href="../index.php?module=dashboard" class="btn-back" style="margin-right: 0; background: rgba(59, 130, 246, 0.1); color: #3b82f6;">🏠 Kembali ke Dashboard</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function copyToClipboard(text, btn) {
            // Modern API
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    if (btn) {
                        const originalText = btn.textContent;
                        btn.textContent = '✅ Tersalin!';
                        btn.style.background = 'rgba(34, 197, 94, 0.4)';
                        
                        // Hide error if shown
                        const errorDiv = document.getElementById('errorClipboard');
                        if (errorDiv) errorDiv.style.display = 'none';
                        
                        setTimeout(() => {
                            btn.textContent = originalText;
                            btn.style.background = '';
                        }, 2000);
                    }
                }).catch(() => {
                    fallbackCopy(text, btn);
                });
            } else {
                fallbackCopy(text, btn);
            }
        }

        function fallbackCopy(text, btn) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            try {
                document.execCommand('copy');
                if (btn) {
                    const originalText = btn.textContent;
                    btn.textContent = '✅ Tersalin!';
                    btn.style.background = 'rgba(34, 197, 94, 0.4)';
                    
                    // Hide error if shown
                    const errorDiv = document.getElementById('errorClipboard');
                    if (errorDiv) errorDiv.style.display = 'none';
                    
                    setTimeout(() => {
                        btn.textContent = originalText;
                        btn.style.background = '';
                    }, 2000);
                }
            } catch (err) {
                // Show error message instead of alert
                const errorDiv = document.getElementById('errorClipboard');
                if (errorDiv) {
                    errorDiv.style.display = 'block';
                }
            }
            document.body.removeChild(textarea);
        }
    </script>
</body>
</html>
