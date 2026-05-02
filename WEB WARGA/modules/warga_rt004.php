<?php

$db_file = __DIR__ . '/../config/warga_rt004.json';
$warga_list = [];
$edit_data = null;
$error_msg = '';

$is_writable = is_writable(dirname(__FILE__) . '/../');
$is_readonly = isset($_SESSION['warga_mode']) && $_SESSION['warga_mode'];

// Additional check: if user is RT 007, make read-only for this module
$userRole = $_SESSION['role'] ?? null;
$userRt = $_SESSION['rt'] ?? null;
if ($userRole === 'rt' && $userRt === '007') {
    $is_readonly = true;
}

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
    // Clear any previous output (HTML/template) so the download is clean
    while (ob_get_level()) {
        ob_end_clean();
    }

    // Export data as CSV compatible with Excel
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    if (!$output) {
        return;
    }

    // Ensure Excel reads UTF-8 correctly
    fprintf($output, "\xEF\xBB\xBF");

    // Header row
    fputcsv($output, [
        'ID',
        'Nomor Blok',
        'Nama',
        'No Telepon',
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
        // Export phone as an Excel formula to keep all digits and avoid scientific notation
        $phone = trim((string)($row['no_telepon'] ?? ''));
        if ($phone !== '') {
            $phone = '="' . str_replace('"', '""', $phone) . '"';
        }

        fputcsv($output, [
            $row['id'] ?? '',
            $row['nomor_blok'] ?? '',
            $row['nama'] ?? '',
            $phone,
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

if ($is_ajax && $_SERVER['REQUEST_METHOD'] === 'POST') {
    while (ob_get_level()) {
        ob_end_clean();
    }
}

if (isset($_GET['delete'])) {
    if ($is_readonly) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Mode read-only: Tidak bisa menghapus data']);
        exit;
    }
    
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
            header("Location: ?module=warga_rt004");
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
    if ($is_readonly) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Mode read-only: Tidak bisa menambah/edit data']);
        exit;
    }
    
    $nomor_blok = trim($_POST['nomor_blok'] ?? '');
    $nama = trim($_POST['nama'] ?? '');

    // force uppercase for blok and nama
    $nomor_blok = mb_strtoupper($nomor_blok, 'UTF-8');
    $nama = mb_strtoupper($nama, 'UTF-8');

    $no_telepon = trim($_POST['no_telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $pekerjaan = trim($_POST['pekerjaan'] ?? '');
    $jenis_kelamin = trim($_POST['jenis_kelamin'] ?? '');
    $status_rumah = trim($_POST['status_rumah'] ?? '');
    $pilihan_agama = trim($_POST['pilihan_agama'] ?? '');
    $anak_laki_laki = intval($_POST['anak_laki_laki'] ?? 0);
    $anak_perempuan = intval($_POST['anak_perempuan'] ?? 0);
    $ada_istri = isset($_POST['ada_istri']) ? 1 : 0;
    
    if (!$alamat) {
        $alamat = '-';
    }
    
    if (!$nomor_blok || !$nama || !$no_telepon) {
        $error_msg = 'Nomor Blok, Nama, dan Nomor Telepon harus diisi!';
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error_msg]);
            exit;
        }
    } else {
        $id = isset($_POST['id']) && $_POST['id'] ? intval($_POST['id']) : null;
        
        try {
            if ($id) {
                // Update
                foreach ($warga_list as &$w) {
                    if ($w['id'] == $id) {
                        $w['nomor_blok'] = $nomor_blok;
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
                    'nomor_blok' => $nomor_blok,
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
                header("Location: ?module=warga_rt004");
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
    $blok_cmp = strcasecmp($a['nomor_blok'], $b['nomor_blok']);
    if ($blok_cmp !== 0) {
        return $blok_cmp;
    }
    return strcasecmp($a['nama'], $b['nama']);
});

// Export to CSV for admin users
if (isset($_GET['export'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        $filename = 'warga_rt004_export_' . date('Ymd_His') . '.csv';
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
    <h1>Data Warga RT 004</h1>
    <p>Kelola data penduduk RT 004</p>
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
        <a href="?module=warga_rt004&export=1" class="btn-action" style="padding: 10px 16px; background: #10b981; color: white; border-radius: 10px; text-decoration: none; font-weight: 700;">📥 Export ke Excel</a>
    </div>
<?php endif; ?>

<div class="tab-container">
    <div class="tab-buttons">
        <?php if (!$is_readonly): ?>
        <button class="tab-btn <?php echo $active_tab === 'form' ? 'active' : ''; ?>" onclick="switchTab('form', this)">➕ Input Data</button>
        <?php endif; ?>
        <button class="tab-btn <?php echo $active_tab === 'data' ? 'active' : ''; ?>" onclick="switchTab('data', this)">📋 Daftar Warga</button>
    </div>
</div>

<div id="form-tab" class="tab-content <?php echo $active_tab === 'form' && !$is_readonly ? 'active' : ''; ?>">
    <div class="tab-content-wrapper">
        <div class="form-card">
            <h2><?php echo $edit_data ? 'Edit Data' : 'Tambah Data'; ?></h2>
            <form method="POST" id="wargaForm" onsubmit="handleFormSubmit(event)">
                <input type="hidden" name="_ajax" value="1">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label data-icon="🏘️">Nomor Blok Rumah</label>
                    <input type="text" name="nomor_blok" required value="<?php echo $edit_data['nomor_blok'] ?? ''; ?>" placeholder="Contoh: A1, B5, C10" oninput="this.value = this.value.toUpperCase()">
                </div>
                
                <div class="form-group">
                    <label data-icon="👤">Nama Kepala Keluarga</label>
                    <input type="text" name="nama" required value="<?php echo $edit_data['nama'] ?? ''; ?>" placeholder="Nama" oninput="this.value = this.value.toUpperCase()">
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
                    <label data-icon="📊">Status Rumah</label>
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
                    <textarea name="alamat" placeholder="Alamat lengkap" style="display:none;"><?php echo $edit_data['alamat'] ?? ''; ?></textarea>
                </div>
                
                <div class="form-buttons">
                    <button type="submit" class="btn-submit"><?php echo $edit_data ? 'Update' : 'Simpan'; ?></button>
                    <?php if ($edit_data): ?>
                        <a href="?module=warga_rt004" style="flex: 1; text-decoration: none;">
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
            <h2>Daftar Warga RT 004</h2>
            
            <?php if (empty($warga_list)): ?>
                <div class="empty-data">
                    <p>Belum ada data warga</p>
                </div>
            <?php else: ?>
                <div class="search-bar-container">
                    <input type="text" id="searchInput" class="search-bar" placeholder="🔍 Cari nama atau alamat..." oninput="filterWarga()">
                </div>
                
                <div class="data-grid" id="wargaGrid">
                    <?php foreach ($warga_list as $w): ?>
                        <div class="warga-card warga-card-clickable" data-id="<?php echo $w['id']; ?>" data-nama="<?php echo strtolower(htmlspecialchars($w['nama'])); ?>" data-alamat="<?php echo strtolower(htmlspecialchars($w['alamat'])); ?>" onclick="openWargaDetail(<?php echo $w['id']; ?>)">
                            <div class="warga-card-header">
                                <div class="warga-card-blok">🏘️ <?php echo htmlspecialchars($w['nomor_blok'] ?? '-'); ?></div>
                                <div class="warga-card-name"><?php echo htmlspecialchars($w['nama']); ?></div>
                                <div class="warga-card-phone"><?php echo htmlspecialchars($w['no_telepon']); ?></div>
                            </div>
                            
                            <div class="warga-card-body">
                                <div class="warga-card-info">
                                    <strong>Status Rumah</strong>
                                    <span class="value"><?php echo htmlspecialchars($w['status_rumah'] ?? '-'); ?></span>
                                </div>
                                <div class="warga-card-info">
                                    <strong>Agama</strong>
                                    <span class="value"><?php echo htmlspecialchars($w['pilihan_agama'] ?? '-'); ?></span>
                                </div>
                            </div>
                            
                            <div class="warga-card-footer">
                                <button type="button" class="btn-action btn-view" onclick="openWargaDetail(<?php echo $w['id']; ?>); event.stopPropagation();">Detail</button>
                                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $w['no_telepon']); ?>" target="_blank" class="btn-action btn-whatsapp" onclick="event.stopPropagation();">Chat</a>
                                <?php if (!$is_readonly): ?>
                                <a href="?module=warga_rt004&edit=<?php echo $w['id']; ?>&tab=form" class="btn-action btn-edit" onclick="event.stopPropagation();">Edit</a>
                                <a href="?module=warga_rt004&delete=<?php echo $w['id']; ?>" class="btn-action btn-delete" onclick="event.stopPropagation(); handleDelete(event, <?php echo $w['id']; ?>)">Hapus</a>
                                <?php else: ?>
                                <span class="btn-action" style="background: #f0f0f0; color: #999; cursor: not-allowed;">Edit</span>
                                <span class="btn-action" style="background: #f0f0f0; color: #999; cursor: not-allowed;">Hapus</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Detail Modal -->
                <div class="modal-overlay" id="detailModal">
                    <div class="modal-content" style="max-width: 380px;">
                        <div class="modal-icon">👤</div>
                        <div class="modal-title" id="detailName">Detail Warga</div>
                        <div class="modal-message" id="detailBlock"></div>
                        <div id="detailFields" style="text-align:left; margin-top: 12px; gap: 10px; display: grid;"></div>
                        <div class="modal-buttons" style="margin-top: 16px;">
                            <button class="modal-btn modal-btn-secondary" onclick="closeDetailModal()">Tutup</button>
                        </div>
                    </div>
                </div>

                <script>
                    const wargaData = <?php echo json_encode(array_values($warga_list), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;

                    function findWargaById(id) {
                        return wargaData.find(w => w.id == id);
                    }

                    function openWargaDetail(id) {
                        const warga = findWargaById(id);
                        if (!warga) return;

                        const detailName = document.getElementById('detailName');
                        const detailBlock = document.getElementById('detailBlock');
                        const detailFields = document.getElementById('detailFields');

                        detailName.textContent = warga.nama || 'Detail Warga';
                        detailBlock.textContent = warga.nomor_blok ? 'Blok: ' + warga.nomor_blok : '';

                        const fields = [
                            ['Nomor WA', warga.no_telepon],
                            ['Alamat', warga.alamat],
                            ['Jenis Kelamin', warga.jenis_kelamin],
                            ['Status Rumah', warga.status_rumah],
                            ['Agama', warga.pilihan_agama],
                            ['Pekerjaan', warga.pekerjaan],
                            ['Anak Laki-laki', warga.anak_laki_laki],
                            ['Anak Perempuan', warga.anak_perempuan],
                            ['Ada Istri', warga.ada_istri ? 'Ya' : 'Tidak'],
                            ['Tanggal Dibuat', warga.tanggal_dibuat]
                        ];

                        detailFields.innerHTML = '';
                        fields.forEach(([label, value]) => {
                            if (value === null || value === undefined || value === '') return;
                            const row = document.createElement('div');
                            row.style.display = 'flex';
                            row.style.justifyContent = 'space-between';
                            row.style.gap = '8px';
                            row.style.padding = '6px 0';

                            const labelEl = document.createElement('div');
                            labelEl.style.fontWeight = '700';
                            labelEl.style.fontSize = '13px';
                            labelEl.textContent = label;

                            const valueEl = document.createElement('div');
                            valueEl.style.textAlign = 'right';
                            valueEl.style.fontSize = '13px';
                            valueEl.style.color = '#444';
                            valueEl.textContent = value;

                            row.appendChild(labelEl);
                            row.appendChild(valueEl);
                            detailFields.appendChild(row);
                        });

                        document.getElementById('detailModal').classList.add('show');
                    }

                    function closeDetailModal() {
                        document.getElementById('detailModal').classList.remove('show');
                    }

                    document.addEventListener('click', function(event) {
                        const modal = document.getElementById('detailModal');
                        if (event.target === modal) {
                            closeDetailModal();
                        }
                    });
                </script>
                
                <div class="no-results" id="noResults" style="display: none;">
                    <p>😔 Tidak ada warga yang cocok dengan pencarian</p>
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
        
        const url = '?module=warga_rt004&tab=' + tabName;
        window.history.replaceState({tab: tabName}, '', url);
    }
    
    function handleFormSubmit(event) {
        event.preventDefault();
        
        const form = document.getElementById('wargaForm');
        // force uppercase for consistency
        if (form.nomor_blok) form.nomor_blok.value = form.nomor_blok.value.toUpperCase();
        if (form.nama) form.nama.value = form.nama.value.toUpperCase();
        
        const formData = new FormData(form);
        
        fetch('?module=warga_rt004', {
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
                    window.location.href = '?module=warga_rt004&tab=data';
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
    
    function handleDelete(event, id) {
        event.preventDefault();
        
        pendingDeleteId = id;
        const confirmModal = document.getElementById('confirmModal');
        confirmModal.classList.add('show');
    }
    
    function filterWarga() {
        const searchInput = document.getElementById('searchInput');
        const keyword = searchInput.value.toLowerCase().trim();
        const wargaCards = document.querySelectorAll('.warga-card');
        const wargaGrid = document.getElementById('wargaGrid');
        const noResults = document.getElementById('noResults');
        let visibleCount = 0;
        
        wargaCards.forEach(card => {
            const nama = card.getAttribute('data-nama') || '';
            const alamat = card.getAttribute('data-alamat') || '';
            
            if (nama.includes(keyword) || alamat.includes(keyword)) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });
        
        if (visibleCount === 0 && keyword.length > 0) {
            noResults.style.display = 'flex';
            wargaGrid.style.display = 'grid';
        } else if (visibleCount === 0 && keyword.length === 0) {
            noResults.style.display = 'none';
            wargaGrid.style.display = 'grid';
        } else {
            noResults.style.display = 'none';
            wargaGrid.style.display = 'grid';
        }
    }
</script>
