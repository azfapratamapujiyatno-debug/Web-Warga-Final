<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$db_file = __DIR__ . '/../config/hotline.json';

// Load hotline data dari JSON
function loadHotlineData() {
    global $db_file;
    if (file_exists($db_file)) {
        $json = file_get_contents($db_file);
        return json_decode($json, true) ?: getDefaultHotlines();
    }
    return getDefaultHotlines();
}

// Default hotlines (jika file tidak ada)
function getDefaultHotlines() {
    return [
        [
            'id' => 1,
            'name' => 'RT 004',
            'person' => 'Haryo',
            'phone' => '6285215835164',
            'type' => 'RT',
            'icon' => '🏘️',
            'status' => 'Ketua RT'
        ],
        [
            'id' => 2,
            'name' => 'RT 007',
            'person' => 'Ganjar',
            'phone' => '6282125693200',
            'type' => 'RT',
            'icon' => '🏘️',
            'status' => 'Ketua RT'
        ],
        [
            'id' => 3,
            'name' => 'Akbar',
            'person' => '',
            'phone' => '628984568502',
            'type' => 'Security',
            'icon' => '👮',
            'status' => 'Security'
        ],
        [
            'id' => 4,
            'name' => 'Reza',
            'person' => '',
            'phone' => '6285811524927',
            'type' => 'Security',
            'icon' => '👮',
            'status' => 'Security'
        ],
        [
            'id' => 5,
            'name' => 'Pak Dayat',
            'person' => '',
            'phone' => '6281315124150',
            'type' => 'Security',
            'icon' => '👮',
            'status' => 'Danru Security'
        ]
    ];
}

// Save hotline data ke JSON
function saveHotlineData($data) {
    global $db_file;
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    file_put_contents($db_file, $json, LOCK_EX);
}

// Get next ID
function getNextHotlineId($data) {
    if (empty($data)) return 1;
    $ids = array_column($data, 'id');
    return max($ids) + 1;
}

// Handle actions untuk admin
$userRole = $_SESSION['role'] ?? null;
$isAdmin = ($userRole === 'admin');

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $hotlines = loadHotlineData();
    
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $person = trim($_POST['person'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $type = trim($_POST['type'] ?? '');
        $status = trim($_POST['status'] ?? '');
        
        if ($name && $phone && $type) {
            $icon = $type === 'RT' ? '🏘️' : '👮';
            $hotlines[] = [
                'id' => getNextHotlineId($hotlines),
                'name' => htmlspecialchars($name),
                'person' => htmlspecialchars($person),
                'phone' => preg_replace('/\D/', '', $phone), // Remove non-digits
                'type' => htmlspecialchars($type),
                'icon' => $icon,
                'status' => htmlspecialchars($status)
            ];
            saveHotlineData($hotlines);
        }
    }
}

// Handle delete untuk admin
if ($isAdmin && isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $hotlines = loadHotlineData();
    $hotlines = array_filter($hotlines, function($h) use ($delete_id) {
        return $h['id'] !== $delete_id;
    });
    saveHotlineData(array_values($hotlines));
}

$hotline_contacts = loadHotlineData();
?>

<div class="page-header">
    <a href="?" class="back-btn">← Kembali</a>
    <h1>📞 Hotline Penting</h1>
</div>

<?php if ($isAdmin): ?>
<div class="tab-container">
    <div class="tab-buttons">
        <button class="tab-btn active" onclick="switchTab('input-hotline', this)">➕ Input Hotline</button>
        <button class="tab-btn" onclick="switchTab('daftar-hotline', this)">📋 Daftar Hotline</button>
    </div>
</div>

<!-- Tab Input Hotline -->
<div id="input-hotline" class="tab-content" style="display: block;">
    <div class="form-card">
        <h2>Tambah Hotline Baru</h2>
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            
            <div class="form-group">
                <label for="name">Nama</label>
                <input type="text" id="name" name="name" placeholder="Cth: RT 004, Akbar" required>
            </div>
            
            <div class="form-group">
                <label for="person">Nama Orang (Opsional)</label>
                <input type="text" id="person" name="person" placeholder="Cth: Haryo">
            </div>
            
            <div class="form-group">
                <label for="phone">No. WhatsApp</label>
                <input type="tel" id="phone" name="phone" placeholder="62812345678" required>
            </div>
            
            <div class="form-group">
                <label for="type">Tipe</label>
                <select id="type" name="type" required>
                    <option value="">-- Pilih Tipe --</option>
                    <option value="RT">🏘️ RT</option>
                    <option value="Security">👮 Security</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="status">Status</label>
                <input type="text" id="status" name="status" placeholder="Cth: Ketua RT, Security" required>
            </div>
            
            <div class="form-buttons">
                <button type="submit" class="btn-submit">💾 Simpan</button>
                <button type="reset" class="btn-reset">🔄 Bersihkan</button>
            </div>
        </form>
    </div>
</div>

<!-- Tab Daftar Hotline -->
<div id="daftar-hotline" class="tab-content" style="display: none;">
<?php endif; ?>

<div class="data-card">
    <p style="text-align: center; color: #666; margin-bottom: 20px; font-size: 14px;">
        Hubungi RT atau Security dengan mudah melalui WhatsApp (Jika Security tidak online atau tidak merespon, silakan datang ke pos security untuk bantuan langsung)
    </p>
    
    <div class="data-grid">
        <?php foreach ($hotline_contacts as $contact): ?>
            <div class="warga-card">
                <div class="warga-card-header">
                    <div class="warga-card-name"><?php echo $contact['icon']; ?> <?php echo htmlspecialchars($contact['name']); ?></div>
                    <?php if ($contact['person']): ?>
                        <div class="warga-card-phone"><?php echo htmlspecialchars($contact['person']); ?></div>
                    <?php endif; ?>
                </div>
                <div class="warga-card-body">
                    <div class="warga-card-info">
                        <strong>Status:</strong> <?php echo htmlspecialchars($contact['status']); ?>
                    </div>
                    <?php if ($contact['phone']): ?>
                        <div class="warga-card-info">
                            <strong>No. WA:</strong> <?php echo htmlspecialchars($contact['phone']); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($contact['phone']): ?>
                    <div class="warga-card-footer">
                        <a href="https://wa.me/<?php echo $contact['phone']; ?>" target="_blank" class="btn-action btn-whatsapp" style="<?php echo $isAdmin ? 'grid-column: 1 / 2;' : 'grid-column: 1 / -1;'; ?>">
                            💬 Chat via WhatsApp
                        </a>
                        <?php if ($isAdmin): ?>
                            <a href="?module=hotline&delete=<?php echo $contact['id']; ?>" class="btn-action btn-delete" style="grid-column: 2 / -1;" onclick="return confirm('Hapus hotline ini?')">🗑️ Hapus</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="warga-card-footer">
                        <span class="btn-action" style="grid-column: 1 / -1; opacity: 0.5; cursor: not-allowed; text-align: center;">
                            ℹ️ No number available
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($isAdmin): ?>
</div>
<?php endif; ?>

<script>
function switchTab(tabName, btn) {
    const tabs = document.querySelectorAll('.tab-content');
    tabs.forEach(tab => tab.style.display = 'none');
    
    const buttons = document.querySelectorAll('.tab-btn');
    buttons.forEach(b => b.classList.remove('active'));
    
    document.getElementById(tabName).style.display = 'block';
    if (btn) btn.classList.add('active');
}
</script>

<style>
    .data-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 16px;
        margin-top: 20px;
    }

    @media (max-width: 480px) {
        .data-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
