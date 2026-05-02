<?php
// modules/login.php - Login Module untuk Admin dan RT

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $error_message = '';
    
    // Validasi input
    if (empty($username) || empty($password)) {
        $error_message = '⚠️ Username dan password harus diisi!';
    } else {
        // Baca users.json
        $users_file = __DIR__ . '/../config/users.json';
        if (file_exists($users_file)) {
            $users_data = json_decode(file_get_contents($users_file), true);
            
            // Cari user berdasarkan username
            $user_found = null;
            foreach ($users_data as $user) {
                if ($user['username'] === $username) {
                    $user_found = $user;
                    break;
                }
            }
            
            if ($user_found) {
                // Validasi password (gunakan password_verify untuk production)
                // Default password: 'password123'
                if (password_verify($password, $user_found['password'])) {
                    // Login berhasil
                    $_SESSION['user_id'] = $user_found['id'];
                    $_SESSION['username'] = $user_found['username'];
                    $_SESSION['nama'] = $user_found['nama'];
                    $_SESSION['role'] = $user_found['role'];
                    $_SESSION['rt'] = $user_found['rt'] ?? null;
                    $_SESSION['login_time'] = time();
                    
                    // Redirect ke dashboard
                    header('Location: ?module=dashboard');
                    exit;
                } else {
                    $error_message = '❌ Password salah!';
                }
            } else {
                $error_message = '❌ Username tidak ditemukan!';
            }
        } else {
            $error_message = '❌ Database user tidak ditemukan!';
        }
    }
}
?>

<div class="login-container">
    <div class="login-content">
        <div class="login-card">
            <div class="login-header">
                <h1>🔐 Login Admin/RT</h1>
                <p>Halaman Login Dashboard Warga</p>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="username">📝 Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="Masukkan username"
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">🔑 Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit" name="login" class="btn-login">Login</button>
            </form>

            <div class="login-divider">ATAU</div>
            
            <a href="?warga_mode=1" class="btn-warga">👁️ Lihat sebagai Warga (Read-Only)</a>
            
            <a href="?" class="btn-back">← Kembali ke Dashboard</a>
        </div>
    </div>
</div>

<style>
    .login-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 20px;
    }

    .login-content {
        width: 100%;
        max-width: 400px;
    }

    .login-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        padding: 40px 30px;
        animation: slideInUp 0.5s ease-out;
    }

    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .login-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .login-header h1 {
        font-size: 28px;
        color: #333;
        margin-bottom: 10px;
    }

    .login-header p {
        color: #666;
        font-size: 14px;
    }

    .alert {
        padding: 12px 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
    }

    .alert-danger {
        background: #fee;
        color: #c00;
        border-left: 4px solid #c00;
    }

    .login-form {
        margin-bottom: 20px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: #333;
        font-weight: 500;
        font-size: 14px;
    }

    .form-group input {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s ease;
    }

    .form-group input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .btn-login {
        width: 100%;
        padding: 12px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .btn-login:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
    }

    .btn-login:active {
        transform: translateY(0);
    }

    .login-footer {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 12px;
    }

    .login-footer p {
        margin: 0 0 10px 0;
        font-weight: 600;
        color: #333;
    }

    .demo-creds {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .demo-creds li {
        padding: 5px 0;
        color: #666;
    }

    .demo-creds strong {
        color: #333;
    }

    .btn-back {
        display: block;
        text-align: center;
        padding: 10px;
        color: #667eea;
        text-decoration: none;
        font-size: 14px;
        border-radius: 8px;
        border: 2px solid #667eea;
        transition: all 0.3s ease;
    }

    .btn-back:hover {
        background: #667eea;
        color: white;
    }
    
    .login-divider {
        text-align: center;
        margin: 20px 0;
        color: #999;
        font-size: 12px;
        font-weight: 600;
        position: relative;
    }
    
    .login-divider::before,
    .login-divider::after {
        content: '';
        position: absolute;
        top: 50%;
        width: 40%;
        height: 1px;
        background: #ddd;
    }
    
    .login-divider::before {
        left: 0;
    }
    
    .login-divider::after {
        right: 0;
    }
    
    .btn-warga {
        width: 100%;
        padding: 12px;
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        text-decoration: none;
        display: block;
        text-align: center;
        margin-bottom: 10px;
    }
    
    .btn-warga:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(16, 185, 129, 0.4);
    }
    
    .btn-warga:active {
        transform: translateY(0);
    }
</style>
