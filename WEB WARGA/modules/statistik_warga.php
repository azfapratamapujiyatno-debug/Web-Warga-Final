<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Load data warga dari kedua RT
$warga_rt004 = [];
$warga_rt007 = [];
$warga_all = [];

if (file_exists(__DIR__ . '/../config/warga_rt004.json')) {
    $data = json_decode(file_get_contents(__DIR__ . '/../config/warga_rt004.json'), true) ?? [];
    $warga_rt004 = array_map(function($item) {
        $item['rt'] = '004';
        return $item;
    }, $data);
    $warga_all = array_merge($warga_all, $warga_rt004);
}

if (file_exists(__DIR__ . '/../config/warga_rt007.json')) {
    $data = json_decode(file_get_contents(__DIR__ . '/../config/warga_rt007.json'), true) ?? [];
    $warga_rt007 = array_map(function($item) {
        $item['rt'] = '007';
        return $item;
    }, $data);
    $warga_all = array_merge($warga_all, $warga_rt007);
}

// Function untuk hitung statistik
function hitungStatistik($data_warga) {
    $stats = [
        'total_warga' => 0,
        'total_laki_laki' => 0,
        'total_perempuan' => 0,
        'agama' => [],
        'pekerjaan' => [],
        'status_rumah' => [],
        'jenis_kelamin' => ['Laki-laki' => 0, 'Perempuan' => 0],
        'total_anak' => 0,
        'total_keluarga' => 0,
    ];

    foreach ($data_warga as $warga) {
        // Total warga
        $stats['total_warga']++;
        $stats['total_keluarga']++;

        // Jenis kelamin
        if (isset($warga['jenis_kelamin'])) {
            if ($warga['jenis_kelamin'] === 'Laki-laki') {
                $stats['total_laki_laki']++;
                $stats['jenis_kelamin']['Laki-laki']++;
            } else {
                $stats['total_perempuan']++;
                $stats['jenis_kelamin']['Perempuan']++;
            }
        }

        // Agama
        $agama = $warga['pilihan_agama'] ?? 'Tidak diisi';
        $stats['agama'][$agama] = ($stats['agama'][$agama] ?? 0) + 1;

        // Pekerjaan
        $pekerjaan = $warga['pekerjaan'] ?? 'Tidak bekerja';
        $stats['pekerjaan'][$pekerjaan] = ($stats['pekerjaan'][$pekerjaan] ?? 0) + 1;

        // Status rumah
        $status = $warga['status_rumah'] ?? 'Tidak diisi';
        $stats['status_rumah'][$status] = ($stats['status_rumah'][$status] ?? 0) + 1;

        // Anak
        $stats['total_anak'] += ($warga['anak_laki_laki'] ?? 0) + ($warga['anak_perempuan'] ?? 0);

        // Istri
        if ($warga['ada_istri'] ?? false) {
            $stats['total_perempuan']++;
            $stats['jenis_kelamin']['Perempuan']++;
        }
    }

    return $stats;
}

$rt_filter = isset($_GET['rt']) ? $_GET['rt'] : 'semua';
$data_untuk_statistik = $warga_all;

if ($rt_filter === '004') {
    $data_untuk_statistik = $warga_rt004;
} elseif ($rt_filter === '007') {
    $data_untuk_statistik = $warga_rt007;
}

$stats = hitungStatistik($data_untuk_statistik);

// Prepare data untuk chart
$chart_agama = [];
$chart_pekerjaan = [];
$chart_status = [];

foreach ($stats['agama'] as $name => $count) {
    $chart_agama[] = ['name' => $name, 'value' => $count];
}

foreach ($stats['pekerjaan'] as $name => $count) {
    if ($count > 0) {
        $chart_pekerjaan[] = ['name' => $name, 'value' => $count];
    }
}
usort($chart_pekerjaan, function($a, $b) { return $b['value'] - $a['value']; });
$chart_pekerjaan = array_slice($chart_pekerjaan, 0, 8);

foreach ($stats['status_rumah'] as $name => $count) {
    $chart_status[] = ['name' => $name, 'value' => $count];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistik Kependudukan - Data Warga</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>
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
            padding: 20px;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }

        /* Header */
        .stats-header {
            background: linear-gradient(135deg, #3D5FD3 0%, #2E4CB8 100%);
            color: white;
            padding: 32px 24px;
            border-radius: 20px;
            margin-bottom: 32px;
            box-shadow: 0 8px 24px rgba(61, 95, 211, 0.15);
        }

        .stats-header h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .stats-header p {
            font-size: 15px;
            opacity: 0.95;
            margin-bottom: 20px;
        }

        /* Filter buttons */
        .filter-group {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 10px 18px;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-2px);
        }

        .filter-btn.active {
            background: rgba(255, 255, 255, 0.4);
        }

        /* KPI Cards */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 32px;
        }

        .kpi-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
            border: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }

        .kpi-card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            transform: translateY(-4px);
        }

        .kpi-icon {
            font-size: 32px;
            margin-bottom: 12px;
        }

        .kpi-label {
            font-size: 12px;
            color: #999;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .kpi-value {
            font-size: 32px;
            font-weight: 700;
            color: #1a1a1a;
            line-height: 1;
        }

        .kpi-secondary {
            font-size: 12px;
            color: #666;
            margin-top: 8px;
            font-weight: 500;
        }

        /* Chart Grid */
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .chart-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
            border: 1px solid #f0f0f0;
        }

        .chart-title {
            font-size: 16px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f0f0f0;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 12px;
        }

        /* Single column chart */
        .chart-full {
            grid-column: 1 / -1;
        }

        .chart-full .chart-container {
            height: 350px;
        }

        /* Chart legend */
        .chart-legend {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            font-size: 12px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .legend-color {
            width: 12px;
            height: 12px;
            border-radius: 3px;
        }

        /* Summary */
        .summary-card {
            background: linear-gradient(135deg, rgba(61, 95, 211, 0.1) 0%, rgba(46, 76, 184, 0.1) 100%);
            border: 1px solid rgba(61, 95, 211, 0.2);
            border-radius: 16px;
            padding: 24px;
        }

        .summary-title {
            font-size: 16px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 16px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
        }

        .summary-item {
            background: white;
            padding: 16px;
            border-radius: 12px;
            border-left: 4px solid #3D5FD3;
            transition: all 0.3s ease;
        }

        .summary-item:hover {
            box-shadow: 0 4px 12px rgba(61, 95, 211, 0.1);
            transform: translateY(-2px);
        }

        .summary-label {
            font-size: 11px;
            color: #999;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 6px;
            letter-spacing: 0.3px;
        }

        .summary-description {
            font-size: 12px;
            color: #666;
            margin-bottom: 8px;
            line-height: 1.4;
        }

        .summary-value {
            font-size: 20px;
            font-weight: 700;
            color: #1a1a1a;
        }

        .summary-subtitle {
            font-size: 11px;
            color: #999;
            margin-top: 4px;
        }

        /* Back button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 16px;
            background: white;
            color: #3D5FD3;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 24px;
        }

        .back-btn:hover {
            background: #f8f9fa;
            border-color: #3D5FD3;
            transform: translateX(-4px);
        }

        /* Mobile */
        @media (max-width: 1024px) {
            .chart-grid {
                grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            }

            .chart-container {
                height: 280px;
            }

            .chart-full .chart-container {
                height: 320px;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 12px;
            }

            .container {
                padding: 0;
            }

            .stats-header {
                padding: 20px 16px;
                border-radius: 16px;
                margin-bottom: 24px;
            }

            .stats-header h1 {
                font-size: 22px;
                margin-bottom: 8px;
            }

            .stats-header p {
                font-size: 14px;
                margin-bottom: 16px;
            }

            .filter-group {
                flex-wrap: wrap;
                gap: 6px;
                margin-top: 12px;
            }

            .filter-btn {
                flex: 1 1 calc(50% - 3px);
                padding: 10px 12px;
                font-size: 12px;
                min-height: 40px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .kpi-grid {
                grid-template-columns: 1fr 1fr;
                gap: 14px;
                margin-bottom: 24px;
            }

            .kpi-card {
                padding: 18px;
                border-radius: 14px;
            }

            .kpi-card:nth-child(5) {
                grid-column: 1 / -1;
            }

            .kpi-icon {
                font-size: 28px;
                margin-bottom: 10px;
            }

            .kpi-label {
                font-size: 11px;
                margin-bottom: 6px;
            }

            .kpi-value {
                font-size: 28px;
            }

            .kpi-secondary {
                font-size: 11px;
                margin-top: 6px;
            }

            .chart-grid {
                grid-template-columns: 1fr;
                gap: 16px;
                margin-bottom: 24px;
            }

            .chart-card {
                padding: 16px;
                border-radius: 14px;
            }

            .chart-title {
                font-size: 14px;
                margin-bottom: 16px;
                padding-bottom: 10px;
            }

            .chart-container {
                height: 240px;
                margin-bottom: 8px;
            }

            .chart-full .chart-container {
                height: 280px;
            }

            .summary-card {
                border-radius: 14px;
                padding: 18px;
            }

            .summary-title {
                font-size: 15px;
                margin-bottom: 14px;
            }

            .summary-grid {
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }

            .summary-item {
                padding: 14px;
                border-left-width: 3px;
            }

            .summary-label {
                font-size: 10px;
                margin-bottom: 4px;
            }

            .summary-value {
                font-size: 18px;
            }

            .back-btn {
                padding: 10px 14px;
                font-size: 12px;
                margin-bottom: 16px;
                border-radius: 10px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 8px;
            }

            .container {
                padding: 0;
            }

            .stats-header {
                padding: 16px 14px;
                border-radius: 14px;
                margin-bottom: 16px;
                box-shadow: 0 4px 12px rgba(61, 95, 211, 0.1);
            }

            .stats-header h1 {
                font-size: 20px;
                font-weight: 700;
                margin-bottom: 6px;
            }

            .stats-header p {
                font-size: 12px;
                opacity: 0.9;
                margin-bottom: 12px;
            }

            .filter-group {
                display: flex;
                flex-direction: column;
                gap: 8px;
                margin-top: 12px;
            }

            .filter-btn {
                width: 100%;
                padding: 11px 12px;
                font-size: 12px;
                font-weight: 700;
                border-radius: 10px;
                min-height: 42px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .kpi-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 12px;
                margin-bottom: 20px;
            }

            .kpi-card {
                padding: 16px 14px;
                border-radius: 12px;
                background: white;
                border: 1px solid #f0f0f0;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            }

            .kpi-card:hover {
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
                transform: translateY(-2px);
            }

            .kpi-icon {
                font-size: 32px;
                margin-bottom: 8px;
            }

            .kpi-label {
                font-size: 10px;
                color: #999;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.4px;
                margin-bottom: 6px;
            }

            .kpi-value {
                font-size: 26px;
                font-weight: 700;
                color: #1a1a1a;
            }

            .kpi-secondary {
                font-size: 10px;
                color: #666;
                margin-top: 4px;
                font-weight: 500;
            }

            .chart-grid {
                grid-template-columns: 1fr;
                gap: 14px;
                margin-bottom: 20px;
            }

            .chart-card {
                padding: 14px;
                border-radius: 12px;
                background: white;
                border: 1px solid #f0f0f0;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            }

            .chart-title {
                font-size: 13px;
                font-weight: 700;
                color: #1a1a1a;
                margin-bottom: 12px;
                padding-bottom: 8px;
                border-bottom: 1px solid #f0f0f0;
            }

            .chart-container {
                position: relative;
                height: 200px;
                margin-bottom: 6px;
            }

            .chart-full .chart-container {
                height: 240px;
            }

            .summary-card {
                background: linear-gradient(135deg, rgba(61, 95, 211, 0.08) 0%, rgba(46, 76, 184, 0.08) 100%);
                border: 1px solid rgba(61, 95, 211, 0.15);
                border-radius: 12px;
                padding: 16px 14px;
            }

            .summary-title {
                font-size: 13px;
                font-weight: 700;
                color: #1a1a1a;
                margin-bottom: 12px;
            }

            .summary-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .summary-item {
                background: white;
                padding: 12px 10px;
                border-radius: 10px;
                border-left: 3px solid #3D5FD3;
            }

            .summary-label {
                font-size: 9px;
                color: #999;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.3px;
                margin-bottom: 4px;
            }

            .summary-description {
                font-size: 10px;
                color: #999;
                margin-bottom: 5px;
                line-height: 1.3;
            }

            .summary-value {
                font-size: 16px;
                font-weight: 700;
                color: #1a1a1a;
            }

            .summary-subtitle {
                font-size: 8px;
                color: #bbb;
                margin-top: 2px;
            }

            .back-btn {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 9px 12px;
                font-size: 11px;
                font-weight: 700;
                background: white;
                color: #3D5FD3;
                border: 1px solid #e0e0e0;
                border-radius: 8px;
                text-decoration: none;
                cursor: pointer;
                transition: all 0.2s ease;
                margin-bottom: 12px;
            }

            .back-btn:hover {
                background: #f8f9fa;
                border-color: #3D5FD3;
                transform: translateX(-2px);
            }

            /* Optimize legend for mobile */
            .chart-legend {
                grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
                gap: 8px;
                font-size: 11px;
            }

            .legend-item {
                gap: 6px;
            }

            .legend-color {
                width: 10px;
                height: 10px;
            }
        }

        @media (max-width: 360px) {
            .stats-header {
                padding: 14px 12px;
            }

            .stats-header h1 {
                font-size: 18px;
            }

            .kpi-icon {
                font-size: 28px;
            }

            .kpi-value {
                font-size: 24px;
            }

            .chart-container {
                height: 180px;
            }

            .chart-full .chart-container {
                height: 220px;
            }

            .summary-grid {
                grid-template-columns: 1fr;
                gap: 8px;
            }

            .summary-description {
                font-size: 9px;
            }

            .summary-subtitle {
                font-size: 7px;
            }

            .filter-btn {
                padding: 9px 10px;
                font-size: 11px;
            }
        }

        /* Touch-friendly interactions */
        @media (hover: none) and (pointer: coarse) {
            .filter-btn,
            .back-btn,
            button {
                min-height: 44px;
                padding: 12px 14px;
            }

            .kpi-card,
            .chart-card,
            .summary-item {
                border-radius: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="stats-header">
            <h1>📊 Statistik Kependudukan</h1>
            <p>Analisis demografis lengkap penduduk RT</p>

            <div class="filter-group" style="margin-top: 16px;">
                <a href="?module=statistik_warga&rt=semua" class="filter-btn <?= $rt_filter === 'semua' ? 'active' : '' ?>">
                    📈 Semua RT
                </a>
                <a href="?module=statistik_warga&rt=004" class="filter-btn <?= $rt_filter === '004' ? 'active' : '' ?>">
                    🏘️ RT 004
                </a>
                <a href="?module=statistik_warga&rt=007" class="filter-btn <?= $rt_filter === '007' ? 'active' : '' ?>">
                    🏘️ RT 007
                </a>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon">👥</div>
                <div class="kpi-label">Total Warga</div>
                <div class="kpi-value"><?= $stats['total_warga'] ?></div>
                <div class="kpi-secondary">Termasuk anak-anak</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon">👨</div>
                <div class="kpi-label">Laki-laki</div>
                <div class="kpi-value"><?= $stats['total_laki_laki'] ?></div>
                <div class="kpi-secondary"><?= $stats['total_warga'] > 0 ? round(($stats['total_laki_laki'] / $stats['total_warga']) * 100, 1) : 0 ?>%</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon">👩</div>
                <div class="kpi-label">Perempuan</div>
                <div class="kpi-value"><?= $stats['total_perempuan'] ?></div>
                <div class="kpi-secondary"><?= $stats['total_warga'] > 0 ? round(($stats['total_perempuan'] / $stats['total_warga']) * 100, 1) : 0 ?>%</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon">👶</div>
                <div class="kpi-label">Total Anak</div>
                <div class="kpi-value"><?= $stats['total_anak'] ?></div>
                <div class="kpi-secondary"><?= $stats['total_keluarga'] > 0 ? round(($stats['total_anak'] / $stats['total_keluarga']), 1) : 0 ?> per keluarga</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon">🏠</div>
                <div class="kpi-label">Total Keluarga</div>
                <div class="kpi-value"><?= $stats['total_keluarga'] ?></div>
                <div class="kpi-secondary">Kepala keluarga terdaftar</div>
            </div>
        </div>

        <!-- Charts -->
        <div class="chart-grid">
            <!-- Jenis Kelamin -->
            <div class="chart-card">
                <div class="chart-title">📊 Distribusi Jenis Kelamin</div>
                <div class="chart-container">
                    <canvas id="chartGender"></canvas>
                </div>
            </div>

            <!-- Status Rumah -->
            <div class="chart-card">
                <div class="chart-title">🏡 Status Kepemilikan Rumah</div>
                <div class="chart-container">
                    <canvas id="chartStatus"></canvas>
                </div>
            </div>

            <!-- Agama -->
            <div class="chart-card">
                <div class="chart-title">🕌 Distribusi Agama</div>
                <div class="chart-container">
                    <canvas id="chartAgama"></canvas>
                </div>
            </div>

            <!-- Pekerjaan - Full Width -->
            <div class="chart-card chart-full">
                <div class="chart-title">💼 Top 8 Jenis Pekerjaan</div>
                <div class="chart-container">
                    <canvas id="chartPekerjaan"></canvas>
                </div>
            </div>
        </div>

        <!-- Summary -->
        <div class="summary-card">
            <div class="summary-title">📋 Info Ringkasan Cepat</div>
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="summary-label">📍 Data Mencakup</div>
                    <div class="summary-description">Area yang sedang ditampilkan</div>
                    <div class="summary-value"><?= $rt_filter === 'semua' ? 'Semua RT' : 'RT ' . $rt_filter ?></div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">👥 Jumlah Kepala Keluarga</div>
                    <div class="summary-description">Keluarga terdaftar di sistem</div>
                    <div class="summary-value"><?= count($data_untuk_statistik) ?></div>
                    <div class="summary-subtitle">Total keluarga tercatat</div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">⚖️ Perbandingan L : P</div>
                    <div class="summary-description">Jumlah laki-laki dibanding perempuan</div>
                    <div class="summary-value">1 : <?= $stats['total_laki_laki'] > 0 ? round($stats['total_perempuan'] / $stats['total_laki_laki'], 2) : '0' ?></div>
                    <div class="summary-subtitle"><?= $stats['total_laki_laki'] ?> vs <?= $stats['total_perempuan'] ?> orang</div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">👶 Rata-rata Anak per Keluarga</div>
                    <div class="summary-description">Berapa anak dalam satu keluarga</div>
                    <div class="summary-value"><?= $stats['total_keluarga'] > 0 ? round($stats['total_anak'] / $stats['total_keluarga'], 2) : '0' ?></div>
                    <div class="summary-subtitle">Total <?= $stats['total_anak'] ?> anak dari <?= $stats['total_keluarga'] ?> keluarga</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Optimize Chart.js for mobile
        const isMobile = window.innerWidth < 768;
        const isSmallPhone = window.innerWidth < 480;

        const chartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: isMobile ? 'bottom' : 'bottom',
                    labels: {
                        font: {
                            size: isSmallPhone ? 10 : 12,
                            weight: 'bold'
                        },
                        padding: isSmallPhone ? 8 : 16,
                        usePointStyle: true
                    }
                }
            }
        };

        // Chart Jenis Kelamin
        new Chart(document.getElementById('chartGender'), {
            type: 'doughnut',
            data: {
                labels: ['Laki-laki', 'Perempuan'],
                datasets: [{
                    data: [<?= $stats['jenis_kelamin']['Laki-laki'] ?>, <?= $stats['jenis_kelamin']['Perempuan'] ?>],
                    backgroundColor: ['#3D5FD3', '#f59e0b'],
                    borderColor: ['#2E4CB8', '#d97706'],
                    borderWidth: 2
                }]
            },
            options: {
                ...chartOptions,
                plugins: {
                    ...chartOptions.plugins,
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: isSmallPhone ? 10 : 12,
                                weight: 'bold'
                            },
                            padding: isSmallPhone ? 8 : 16,
                            callback: function(label, ctx) {
                                return label;
                            }
                        }
                    }
                }
            }
        });

        // Chart Status Rumah
        new Chart(document.getElementById('chartStatus'), {
            type: 'pie',
            data: {
                labels: <?= json_encode(array_column($chart_status, 'name')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($chart_status, 'value')) ?>,
                    backgroundColor: ['#3D5FD3', '#2E4CB8', '#10b981', '#06b6d4', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899'],
                    borderColor: 'white',
                    borderWidth: 2
                }]
            },
            options: chartOptions
        });

        // Chart Agama
        new Chart(document.getElementById('chartAgama'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($chart_agama, 'name')) ?>,
                datasets: [{
                    label: 'Jumlah',
                    data: <?= json_encode(array_column($chart_agama, 'value')) ?>,
                    backgroundColor: '#06b6d4',
                    borderColor: '#0891b2',
                    borderWidth: 2,
                    borderRadius: 8,
                    hoverBackgroundColor: '#0891b2'
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            font: {
                                size: isSmallPhone ? 10 : 12
                            }
                        }
                    },
                    y: {
                        ticks: {
                            font: {
                                size: isSmallPhone ? 10 : 12
                            }
                        }
                    }
                }
            }
        });

        // Chart Pekerjaan
        new Chart(document.getElementById('chartPekerjaan'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($chart_pekerjaan, 'name')) ?>,
                datasets: [{
                    label: 'Jumlah',
                    data: <?= json_encode(array_column($chart_pekerjaan, 'value')) ?>,
                    backgroundColor: '#10b981',
                    borderColor: '#059669',
                    borderWidth: 2,
                    borderRadius: 8,
                    hoverBackgroundColor: '#059669'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            font: {
                                size: isSmallPhone ? 10 : 12
                            }
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: isSmallPhone ? 9 : 11
                            },
                            maxRotation: isSmallPhone ? 45 : 0,
                            minRotation: 0
                        }
                    }
                }
            }
        });

        // Handle window resize
        window.addEventListener('resize', function() {
            // Charts will automatically resize
        });
    </script>
</body>
</html>
