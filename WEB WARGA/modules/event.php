<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$db_file = __DIR__ . '/../config/events.json';
$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

// Inisialisasi variabel
$events = [];
$editing_id = null;
$edit_data = [];
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

function loadEventData() {
    global $db_file;
    if (file_exists($db_file)) {
        $json = file_get_contents($db_file);
        return $json ? (json_decode($json, true) ?: []) : [];
    }
    return [];
}

function saveEventData(array $data) {
    global $db_file;
    try {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if (file_put_contents($db_file, $json, LOCK_EX) === false) {
            throw new Exception('Tidak dapat menyimpan data.');
        }
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function getNextEventId() {
    $events = loadEventData();
    if (empty($events)) return 1;
    $ids = array_column($events, 'id');
    return max($ids) + 1;
}

// Load events
$events = loadEventData();

// Handle edit mode
if (isset($_GET['edit'])) {
    $editing_id = (int)$_GET['edit'];
    foreach ($events as $event) {
        if ($event['id'] === $editing_id) {
            $edit_data = $event;
            break;
        }
    }
}

if ($action === 'add' || $action === 'update') {
    $nama_event = trim($_POST['nama_event'] ?? '');
    $tanggal_event = trim($_POST['tanggal_event'] ?? '');
    $waktu_event = trim($_POST['waktu_event'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    
    if (!empty($nama_event) && !empty($tanggal_event) && !empty($waktu_event)) {
        if ($action === 'update' && isset($_POST['event_id'])) {
            $event_id = (int)$_POST['event_id'];
            $found = false;
            foreach ($events as &$event) {
                if ($event['id'] === $event_id) {
                    $event['nama_event'] = htmlspecialchars($nama_event);
                    $event['tanggal_event'] = $tanggal_event;
                    $event['waktu_event'] = $waktu_event;
                    $event['deskripsi'] = htmlspecialchars($deskripsi);
                    $event['tanggal_diubah'] = date('Y-m-d H:i:s');
                    $found = true;
                    break;
                }
            }
            if ($found) {
                saveEventData($events);
                $editing_id = null;
                $edit_data = [];
                $events = loadEventData();
            }
        } else {
            $events[] = [
                'id' => getNextEventId(),
                'nama_event' => htmlspecialchars($nama_event),
                'tanggal_event' => $tanggal_event,
                'waktu_event' => $waktu_event,
                'deskripsi' => htmlspecialchars($deskripsi),
                'tanggal_dibuat' => date('Y-m-d H:i:s')
            ];
            saveEventData($events);
            $events = loadEventData();
        }
    }
}

if ($action === 'delete' && isset($_GET['id'])) {
    $event_id = (int)$_GET['id'];
    $events = array_filter($events, function($e) use ($event_id) {
        return $e['id'] !== $event_id;
    });
    saveEventData(array_values($events));
    $events = loadEventData();
}
?>

<div class="form-section">
    <?php if ($isAdmin): ?>
    <div class="tab-buttons">
        <button class="tab-btn active" onclick="switchTab('form-event', this)">➕ Tambah Event</button>
        <button class="tab-btn" onclick="switchTab('daftar-event', this)">📋 Daftar Event</button>
    </div>

    <div id="form-event" class="tab-content" style="display: block;">
        <div class="data-card">
            <h2><?php echo $editing_id ? '✏️ Edit Event' : '➕ Tambah Event Baru'; ?></h2>
            <form method="POST">
                <input type="hidden" name="action" value="<?php echo $editing_id ? 'update' : 'add'; ?>">
                <?php if ($editing_id): ?>
                    <input type="hidden" name="event_id" value="<?php echo $editing_id; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="nama_event">Nama Event</label>
                    <input type="text" id="nama_event" name="nama_event" placeholder="Masukkan nama event..." value="<?php echo htmlspecialchars($edit_data['nama_event'] ?? ''); ?>" required>
                </div>
            
                <div class="form-group">
                    <label for="tanggal_event">Tanggal</label>
                    <input type="date" id="tanggal_event" name="tanggal_event" value="<?php echo $edit_data['tanggal_event'] ?? ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="waktu_event">Waktu</label>
                    <input type="time" id="waktu_event" name="waktu_event" value="<?php echo $edit_data['waktu_event'] ?? ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" placeholder="Jelaskan detail event..."><?php echo htmlspecialchars($edit_data['deskripsi'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-buttons">
                    <button type="submit" class="btn-submit">
                        <?php echo $editing_id ? '💾 Perbarui' : '💾 Simpan'; ?>
                    </button>
                    <?php if ($editing_id): ?>
                        <a href="?module=event" style="flex: 1;">
                            <button type="button" class="btn-reset" style="width: 100%;">🔄 Batal</button>
                        </a>
                    <?php else: ?>
                        <button type="reset" class="btn-reset">🔄 Bersihkan</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div id="daftar-event" class="tab-content" style="display: <?php echo $isAdmin ? 'none' : 'block'; ?>;">
        <div class="data-card">
            <h2>📋 Daftar Event (<?php echo count($events); ?>)</h2>
            
            <?php if (empty($events)): ?>
                <div class="empty-message">
                    <p>Belum ada event. Silakan tambahkan event baru.</p>
                </div>
            <?php else: ?>
                <div class="data-grid">
                    <?php foreach ($events as $event): ?>
                        <div class="warga-card">
                            <div class="warga-card-header">
                                <div class="warga-card-name">🎉 <?php echo htmlspecialchars($event['nama_event']); ?></div>
                            </div>
                            <div class="warga-card-body">
                                <div class="warga-card-info">
                                    <strong>📅 Tanggal:</strong>
                                    <?php echo date('d/m/Y', strtotime($event['tanggal_event'])); ?>
                                </div>
                                <div class="warga-card-info">
                                    <strong>🕐 Waktu:</strong>
                                    <?php echo htmlspecialchars($event['waktu_event']); ?>
                                </div>
                                <?php if (!empty($event['deskripsi'])): ?>
                                    <div class="warga-card-info">
                                        <strong>📝 Deskripsi:</strong>
                                        <?php echo htmlspecialchars(substr($event['deskripsi'], 0, 60)) . (strlen($event['deskripsi']) > 60 ? '...' : ''); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="warga-card-footer">
                                <?php if ($isAdmin): ?>
                                <a href="?module=event&edit=<?php echo $event['id']; ?>" class="btn-action btn-edit">✏️ Edit</a>
                                <a href="?module=event&action=delete&id=<?php echo $event['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Hapus event ini?')">🗑️ Hapus</a>
                                <?php endif; ?>
                                <button class="btn-action" style="background: #666; color: white; cursor: help;" title="Detail Event">ℹ️ Info</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function switchTab(tabName, btn) {
        const tabs = document.querySelectorAll('.tab-content');
        tabs.forEach(tab => tab.style.display = 'none');
        
        const buttons = document.querySelectorAll('.tab-btn');
        buttons.forEach(b => b.classList.remove('active'));
        
        document.getElementById(tabName).style.display = 'block';
        if (btn) {
            btn.classList.add('active');
        }
    }
</script>
