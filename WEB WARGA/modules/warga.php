<?php

$db_file = __DIR__ . '/../config/warga.json';
$warga_list = [];
$edit_data = null;
$error_msg = '';


$is_writable = is_writable(dirname(__FILE__) . '/../');


function loadData() {
    global $db_file;
    if (file_exists($db_file)) {
        $json = file_get_contents($db_file);
        return json_decode($json, true) ?? [];
    }
    return [];
}

function saveData($data) {
    global $db_file, $is_writable;
    if (!$is_writable) {
        throw new Exception('Folder tidak memiliki permission write. Hubungi hosting provider.');
    }
    $result = file_put_contents($db_file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    if ($result === false) {
        throw new Exception('Gagal menyimpan data. Cek permission folder.');
    }
}


function getNextId($data) {
    if (empty($data)) return 1;
    return max(array_column($data, 'id')) + 1;
}

function exportToCsv(array $data, string $filename) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    if (!$output) {
        return;
    }

    // Ensure Excel reads UTF-8 correctly
    fprintf($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'ID',
        'Nama',
        'No Telepon',
        'Alamat',
        'Pekerjaan',
        'Jenis Kelamin',
        'Status Rumah',
        'Agama',
        'Anak Laki-laki',
        'Anak Perempuan',
        'Ada Istri',
        'Tanggal Dibuat'
    ]);

    foreach ($data as $row) {
        fputcsv($output, [
            $row['id'] ?? '',
            $row['nama'] ?? '',
            $row['no_telepon'] ?? '',
            $row['alamat'] ?? '',
            $row['pekerjaan'] ?? '',
            $row['jenis_kelamin'] ?? '',
            $row['status_rumah'] ?? '',
            $row['pilihan_agama'] ?? '',
            $row['anak_laki_laki'] ?? 0,
            $row['anak_perempuan'] ?? 0,
            isset($row['ada_istri']) ? ($row['ada_istri'] ? 'Ya' : 'Tidak') : '',
            $row['tanggal_dibuat'] ?? ''
        ]);
    }

    fclose($output);
    exit;
}

$warga_list = loadData();

$is_ajax = (
    isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
) || isset($_POST['_ajax']) || isset($_GET['_ajax']);

if ($is_ajax) {
    while (ob_get_level()) {
        ob_end_clean();
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $warga_list = array_filter($warga_list, function($item) use ($id) {
        return $item['id'] != $id;
    });
    try {
        saveData($warga_list);
        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'type' => 'deleted']);
            exit;
        } else {
            $_SESSION['warga_success'] = 'deleted';
            header("Location: ?module=warga");
            exit;
        }
    } catch (Exception $e) {
        $error_msg = $e->getMessage();
        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $error_msg]);
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $no_telepon = trim($_POST['no_telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $pekerjaan = trim($_POST['pekerjaan'] ?? '');
    $jenis_kelamin = trim($_POST['jenis_kelamin'] ?? '');
    $status_rumah = trim($_POST['status_rumah'] ?? '');
    $pilihan_agama = trim($_POST['pilihan_agama'] ?? '');
    $anak_laki_laki = intval($_POST['anak_laki_laki'] ?? 0);
    $anak_perempuan = intval($_POST['anak_perempuan'] ?? 0);
    $ada_istri = isset($_POST['ada_istri']) ? 1 : 0;
    
    if (!$nama || !$no_telepon || !$alamat) {
        $error_msg = 'Nama, Nomor Telepon, dan Alamat harus diisi!';
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error_msg]);
            exit;
        }
    } else {
        $id = isset($_POST['id']) && $_POST['id'] ? intval($_POST['id']) : null;
        
        try {
            if ($id) {
                foreach ($warga_list as &$w) {
                    if ($w['id'] == $id) {
                        $w['nama'] = $nama;
                        $w['no_telepon'] = $no_telepon;
                        $w['alamat'] = $alamat;
                        $w['pekerjaan'] = $pekerjaan;
                        $w['jenis_kelamin'] = $jenis_kelamin;
                        $w['status_rumah'] = $status_rumah;
                        $w['pilihan_agama'] = $pilihan_agama;
                        $w['anak_laki_laki'] = $anak_laki_laki;
                        $w['anak_perempuan'] = $anak_perempuan;
                        $w['ada_istri'] = $ada_istri;
                        break;
                    }
                }
                $type = 'updated';
            } else {
                $warga_list[] = [
                    'id' => getNextId($warga_list),
                    'nama' => $nama,
                    'no_telepon' => $no_telepon,
                    'alamat' => $alamat,
                    'pekerjaan' => $pekerjaan,
                    'jenis_kelamin' => $jenis_kelamin,
                    'status_rumah' => $status_rumah,
                    'pilihan_agama' => $pilihan_agama,
                    'anak_laki_laki' => $anak_laki_laki,
                    'anak_perempuan' => $anak_perempuan,
                    'ada_istri' => $ada_istri,
                    'tanggal_dibuat' => date('Y-m-d H:i:s')
                ];
                $type = 'added';
            }
            
            saveData($warga_list);
            
            $warga_list = loadData();
            
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'type' => $type]);
                exit;
            } else {
                $_SESSION['warga_success'] = $type;
                header("Location: ?module=warga");
                exit;
            }
        } catch (Exception $e) {
            $error_msg = $e->getMessage();
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $error_msg]);
                exit;
            }
        }
    }
}


if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    foreach ($warga_list as $w) {
        if ($w['id'] == $id) {
            $edit_data = $w;
            break;
        }
    }
}

usort($warga_list, function($a, $b) {
    return strtotime($b['tanggal_dibuat'] ?? '2000-01-01') - strtotime($a['tanggal_dibuat'] ?? '2000-01-01');
});

// Export to CSV for admin users
if (isset($_GET['export'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        $filename = 'warga_export_' . date('Ymd_His') . '.csv';
        exportToCsv($warga_list, $filename);
    }
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'data';
if ($edit_data) {
    $active_tab = 'form';
}
?>

<div class="module-title">
    <h1>Data Warga</h1>
    <p>Kelola data penduduk dengan mudah</p>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px;">
    <div class="stats-card">
        <div class="number"><?php $laki = count(array_filter($warga_list, function($w) { return $w['jenis_kelamin'] === 'Laki-laki'; })) + array_reduce($warga_list, function($sum, $w) { return $sum + ($w['anak_laki_laki'] ?? 0); }, 0); echo $laki; ?></div>
        <div class="label">Laki-laki</div>
    </div>
    <div class="stats-card">
        <div class="number"><?php $perempuan = count(array_filter($warga_list, function($w) { return $w['jenis_kelamin'] === 'Perempuan'; })) + array_reduce($warga_list, function($sum, $w) { return $sum + ($w['anak_perempuan'] ?? 0); }, 0) + array_reduce($warga_list, function($sum, $w) { return $sum + ($w['ada_istri'] ?? 0); }, 0); echo $perempuan; ?></div>
        <div class="label">Perempuan</div>
    </div>
    <div class="stats-card">
        <div class="number"><?php echo $laki + $perempuan; ?></div>
        <div class="label">Total Warga</div>
    </div>
</div>

<?php if ($error_msg): ?>
    <div class="error-message">
        <strong>⚠️</strong> <?php echo htmlspecialchars($error_msg); ?>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <div style="margin: 16px 16px 0; text-align: right;">
        <a href="?module=warga&export=1" class="btn-action" style="padding: 10px 16px; background: #10b981; color: white; border-radius: 10px; text-decoration: none; font-weight: 700;">📥 Export ke Excel</a>
    </div>
<?php endif; ?>

<div class="tab-container">
    <div class="tab-buttons">
        <button class="tab-btn <?php echo $active_tab === 'form' ? 'active' : ''; ?>" onclick="switchTab('form', this)">➕ Input Data</button>
        <button class="tab-btn <?php echo $active_tab === 'data' ? 'active' : ''; ?>" onclick="switchTab('data', this)">📋 Daftar Warga</button>
    </div>
</div>

<div id="form-tab" class="tab-content <?php echo $active_tab === 'form' ? 'active' : ''; ?>">
    <div class="tab-content-wrapper">
        <div class="form-card">
            <h2><?php echo $edit_data ? 'Edit Data' : 'Tambah Data'; ?></h2>
            <form method="POST" id="wargaForm" onsubmit="handleFormSubmit(event)">
                <input type="hidden" name="_ajax" value="1">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label data-icon="👤">Nama Lengkap</label>
                    <input type="text" name="nama" required value="<?php echo $edit_data['nama'] ?? ''; ?>" placeholder="Nama">
                </div>
                
                <div class="form-group">
                    <label data-icon="👥">Jenis Kelamin</label>
                    <select name="jenis_kelamin">
                        <option value="">Pilih</option>
                        <option value="Laki-laki" <?php echo ($edit_data['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'selected' : ''; ?>>Laki-laki</option>
                        <option value="Perempuan" <?php echo ($edit_data['jenis_kelamin'] ?? '') === 'Perempuan' ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label data-icon="💍">Ada Istri</label>
                    <select name="ada_istri">
                        <option value="0" <?php echo ($edit_data['ada_istri'] ?? 0) == 0 ? 'selected' : ''; ?>>Tidak</option>
                        <option value="1" <?php echo ($edit_data['ada_istri'] ?? 0) == 1 ? 'selected' : ''; ?>>Ya</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label data-icon="👦">Anak Laki-laki</label>
                    <input type="number" name="anak_laki_laki" value="<?php echo $edit_data['anak_laki_laki'] ?? 0; ?>" placeholder="Jumlah" min="0">
                </div>
                
                <div class="form-group">
                    <label data-icon="👧">Anak Perempuan</label>
                    <input type="number" name="anak_perempuan" value="<?php echo $edit_data['anak_perempuan'] ?? 0; ?>" placeholder="Jumlah" min="0">
                </div>
                
                <div class="form-group">
                    <label data-icon="✝️">Agama</label>
                    <select name="pilihan_agama">
                        <option value="">Pilih</option>
                        <option value="Islam" <?php echo ($edit_data['pilihan_agama'] ?? '') === 'Islam' ? 'selected' : ''; ?>>Islam</option>
                        <option value="Kristen" <?php echo ($edit_data['pilihan_agama'] ?? '') === 'Kristen' ? 'selected' : ''; ?>>Kristen</option>
                        <option value="Katholik" <?php echo ($edit_data['pilihan_agama'] ?? '') === 'Katholik' ? 'selected' : ''; ?>>Katholik</option>
                        <option value="Hindu" <?php echo ($edit_data['pilihan_agama'] ?? '') === 'Hindu' ? 'selected' : ''; ?>>Hindu</option>
                        <option value="Buddha" <?php echo ($edit_data['pilihan_agama'] ?? '') === 'Buddha' ? 'selected' : ''; ?>>Buddha</option>
                        <option value="Konghucu" <?php echo ($edit_data['pilihan_agama'] ?? '') === 'Konghucu' ? 'selected' : ''; ?>>Konghucu</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label data-icon="🏠">Status Rumah</label>
                    <select name="status_rumah">
                        <option value="">Pilih</option>
                        <option value="Milik Sendiri" <?php echo ($edit_data['status_rumah'] ?? '') === 'Milik Sendiri' ? 'selected' : ''; ?>>Milik Sendiri</option>
                        <option value="Sewa" <?php echo ($edit_data['status_rumah'] ?? '') === 'Sewa' ? 'selected' : ''; ?>>Sewa</option>
                        <option value="Menumpang" <?php echo ($edit_data['status_rumah'] ?? '') === 'Menumpang' ? 'selected' : ''; ?>>Menumpang</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label data-icon="💼">Pekerjaan</label>
                    <input type="text" name="pekerjaan" value="<?php echo $edit_data['pekerjaan'] ?? ''; ?>" placeholder="Pekerjaan">
                </div>
                
                <div class="form-group">
                    <label data-icon="💬">Nomor WhatsApp</label>
                    <input type="tel" name="no_telepon" required value="<?php echo $edit_data['no_telepon'] ?? ''; ?>" placeholder="62812345678">
                </div>
                
                <div class="form-group">
                    <label data-icon="📍">Alamat</label>
                    <textarea name="alamat" required placeholder="Alamat lengkap"><?php echo $edit_data['alamat'] ?? ''; ?></textarea>
                </div>
                
                <div class="form-buttons">
                    <button type="submit" class="btn-submit"><?php echo $edit_data ? 'Update' : 'Simpan'; ?></button>
                    <?php if ($edit_data): ?>
                        <a href="?module=warga" style="flex: 1; text-decoration: none;">
                            <button type="button" class="btn-reset" style="width: 100%;">Batal</button>
                        </a>
                    <?php else: ?>
                        <button type="reset" class="btn-reset">Reset</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="data-tab" class="tab-content <?php echo $active_tab === 'data' ? 'active' : ''; ?>">
    <div class="tab-content-wrapper">
        <div class="data-card">
            <h2>Daftar Warga</h2>
            
            <?php if (empty($warga_list)): ?>
                <div class="empty-data">
                    <p>Belum ada data warga</p>
                </div>
            <?php else: ?>
                <div class="data-grid">
                    <?php foreach ($warga_list as $w): ?>
                        <div class="warga-card">
                            <div class="warga-card-header">
                                <div class="warga-card-name"><?php echo htmlspecialchars($w['nama']); ?></div>
                                <div class="warga-card-phone"><?php echo htmlspecialchars($w['no_telepon']); ?></div>
                            </div>
                            
                            <div class="warga-card-body">
                                <div class="warga-card-info">
                                    <strong>Alamat</strong>
                                    <?php echo htmlspecialchars($w['alamat']); ?>
                                </div>
                                
                                <?php if ($w['jenis_kelamin']): ?>
                                    <div class="warga-card-info">
                                        <strong>Jenis Kelamin</strong>
                                        <span class="value"><?php echo htmlspecialchars($w['jenis_kelamin']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($w['ada_istri']): ?>
                                    <div class="warga-card-info">
                                        <strong>Ada Istri</strong>
                                        <span class="value">Ya</span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($w['anak_laki_laki'] > 0): ?>
                                    <div class="warga-card-info">
                                        <strong>Anak Laki-laki</strong>
                                        <span class="value"><?php echo $w['anak_laki_laki']; ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($w['anak_perempuan'] > 0): ?>
                                    <div class="warga-card-info">
                                        <strong>Anak Perempuan</strong>
                                        <span class="value"><?php echo $w['anak_perempuan']; ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($w['pilihan_agama']): ?>
                                    <div class="warga-card-info">
                                        <strong>Agama</strong>
                                        <span class="value"><?php echo htmlspecialchars($w['pilihan_agama']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($w['status_rumah']): ?>
                                    <div class="warga-card-info">
                                        <strong>Status Rumah</strong>
                                        <span class="value"><?php echo htmlspecialchars($w['status_rumah']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($w['pekerjaan']): ?>
                                    <div class="warga-card-info">
                                        <strong>Pekerjaan</strong>
                                        <span class="value"><?php echo htmlspecialchars($w['pekerjaan']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="warga-card-footer">
                                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $w['no_telepon']); ?>" target="_blank" class="btn-action btn-whatsapp">Chat</a>
                                <a href="?module=warga&edit=<?php echo $w['id']; ?>&tab=form" class="btn-action btn-edit">Edit</a>
                                <a href="?module=warga&delete=<?php echo $w['id']; ?>" class="btn-action btn-delete" onclick="handleDelete(event, <?php echo $w['id']; ?>)">Hapus</a>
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
        document.getElementById('form-tab').classList.remove('active');
        document.getElementById('data-tab').classList.remove('active');
        
        document.querySelectorAll('.tab-btn').forEach(b => {
            b.classList.remove('active');
        });
        
        document.getElementById(tabName + '-tab').classList.add('active');
        
        if (btn) btn.classList.add('active');
        
        window.history.replaceState(null, null, '?module=warga&tab=' + tabName);
    }
    
    function handleFormSubmit(event) {
        event.preventDefault();
        
        const form = document.getElementById('wargaForm');
        const formData = new FormData(form);
        
        fetch('?module=warga', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                showModal(data.type);
                form.reset();
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                alert('Error: ' + (data.message || 'Gagal menyimpan data'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat menyimpan data: ' + error.message);
        });
    }
    
    let pendingDeleteId = null;
    
    function handleDelete(event, id) {
        event.preventDefault();
        
        pendingDeleteId = id;
        const confirmModal = document.getElementById('confirmModal');
        confirmModal.classList.add('show');
    }
    
    function proceedDelete() {
        if (!pendingDeleteId) return;
        
        const confirmModal = document.getElementById('confirmModal');
        confirmModal.classList.remove('show');
        
        fetch('?module=warga&delete=' + pendingDeleteId, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showModal(data.type);
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat menghapus data: ' + error.message);
        });
        
        pendingDeleteId = null;
    }
    
    function cancelDelete() {
        const confirmModal = document.getElementById('confirmModal');
        confirmModal.classList.remove('show');
        pendingDeleteId = null;
    }
    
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
</script>
