<?php
$is_readonly = isset($_SESSION['warga_mode']) && $_SESSION['warga_mode'];
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$can_edit = !$is_readonly && (isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || ($_SESSION['role'] === 'rt' && ($_SESSION['rt'] ?? '') === '007')));

// Handle PDF upload/save/delete
$uploadMessage = '';
$uploadError = '';
$savedPdfUrl = null;

$uploadDir = __DIR__ . '/../uploads';
$uploadFileName = 'kas_rt007.pdf';
$uploadFilePath = $uploadDir . '/' . $uploadFileName;

if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

$isAjax = (
    isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
) || isset($_POST['ajax']);

$response = ['success' => false];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_edit) {
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        if (file_exists($uploadFilePath)) {
            @unlink($uploadFilePath);
            $response['success'] = true;
            $response['message'] = 'PDF berhasil dihapus.';
        } else {
            $response['message'] = 'Tidak ada file untuk dihapus.';
        }

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($response);
            exit;
        }
    }

    if (isset($_FILES['pdf_file'])) {
        $file = $_FILES['pdf_file'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $uploadError = 'Gagal mengunggah file. Coba lagi.';
            $response['message'] = $uploadError;
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if ($mime !== 'application/pdf') {
                $uploadError = 'Hanya file PDF yang diperbolehkan.';
                $response['message'] = $uploadError;
            } else {
                if (move_uploaded_file($file['tmp_name'], $uploadFilePath)) {
                    $uploadMessage = 'PDF berhasil disimpan.';
                    $response['success'] = true;
                    $response['message'] = $uploadMessage;
                } else {
                    $uploadError = 'Gagal menyimpan file. Periksa permission folder uploads.';
                    $response['message'] = $uploadError;
                }
            }
        }

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($response);
            exit;
        }
    }
}

$savedPdfData = null;
if (file_exists($uploadFilePath)) {
    $savedPdfData = base64_encode(file_get_contents($uploadFilePath));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kas RT 007</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { width: 100%; height: 100%; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        
        .container {
            display: flex;
            flex-direction: column;
            height: 100vh;
            background: white;
        }
        
        .header {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
        }
        
        .header h1 {
            font-size: 20px;
            font-weight: 700;
            color: #1a1a1a;
        }
        
        
        .upload-btn {
            padding: 10px 20px;
            background: #4a5fa1;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
        }
        
        .upload-btn:hover {
            background: #3a4f91;
        }
        
        .pdf-container {
            flex: 1;
            overflow: auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
            background: #f5f5f5;
        }
        
        .pdf-pages {
            display: flex;
            flex-direction: column;
            gap: 20px;
            align-items: center;
        }
        
        .pdf-page {
            background: white;
            border: 1px solid #ddd;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .pdf-page canvas {
            display: block;
            width: 100%;
            height: auto;
        }
        
        .placeholder {
            text-align: center;
            color: #999;
        }
        
        .placeholder-icon {
            font-size: 80px;
            margin-bottom: 16px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>📄 Kas RT 007</h1>
        <div>
            <?php if ($can_edit): ?>
            <form id="uploadForm" method="POST" enctype="multipart/form-data" style="display: inline-flex; align-items: center; gap: 8px;" onsubmit="return false;">
                <input type="file" name="pdf_file" id="pdfFile" accept=".pdf" style="display: none;" onchange="handleFileSelect(event)">
                <button type="button" class="upload-btn" onclick="document.getElementById('pdfFile').click()">📄 Pilih PDF</button>
                <button type="button" id="saveBtn" class="upload-btn" style="background: #10b981; display: none;" disabled>Simpan</button>
                <?php if ($can_edit && $savedPdfData): ?>
                <button type="button" id="deleteBtn" class="upload-btn" style="background: #ef4444; display: inline-block;">Hapus PDF</button>
                <?php endif; ?>
            </form>
            <?php if ($savedPdfData): ?>
            <button type="button" class="upload-btn" style="background: #0ea5e9; margin-left: 12px;" onclick="loadPdfFromData(savedPdfData)">Lihat PDF tersimpan</button>
            <?php endif; ?>

            <div id="feedback" style="margin-top:8px; font-weight:600;"></div>

            <?php if ($uploadMessage): ?>
                <div style="margin-top:8px; color:#047857; font-weight:600;">✅ <?php echo htmlspecialchars($uploadMessage); ?></div>
            <?php endif; ?>
            <?php if ($uploadError): ?>
                <div style="margin-top:8px; color:#b91c1c; font-weight:600;">❌ <?php echo htmlspecialchars($uploadError); ?></div>
            <?php endif; ?>
            <?php else: ?>
            <span style="color: #999; font-size: 12px;">👁️ Mode Lihat Saja</span>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="pdf-container">
        <div id="pdfPages" class="pdf-pages"></div>
        <div id="placeholder" class="placeholder">
            <div class="placeholder-icon">📄</div>
            <div>Upload file PDF untuk melihat dokumen</div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
    if (typeof pdfjsLib !== 'undefined') {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }
    
    let pdfDoc = null;
    let scale = 1.5;

    const savedPdfData = <?php echo json_encode($savedPdfData); ?>;
    const isAdmin = <?php echo json_encode($is_admin); ?>;
    let selectedFile = null;

    function renderAllPages() {
        const container = document.getElementById('pdfPages');
        container.innerHTML = '';

        for (let pageNum = 1; pageNum <= pdfDoc.numPages; pageNum++) {
            const pageDiv = document.createElement('div');
            pageDiv.className = 'pdf-page';

            const canvas = document.createElement('canvas');

            pdfDoc.getPage(pageNum).then(function(page) {
                const viewport = page.getViewport({ scale: scale });
                const ctx = canvas.getContext('2d');

                canvas.width = viewport.width;
                canvas.height = viewport.height;

                return page.render({
                    canvasContext: ctx,
                    viewport: viewport
                }).promise;
            });

            pageDiv.appendChild(canvas);
            container.appendChild(pageDiv);
        }
    }

    function loadPdfFromArrayBuffer(arrayBuffer) {
        if (typeof pdfjsLib === 'undefined') {
            alert('PDF.js belum siap');
            return;
        }

        pdfjsLib.getDocument(arrayBuffer).promise.then(function(pdf) {
            pdfDoc = pdf;
            scale = 1.5;

            document.getElementById('placeholder').style.display = 'none';
            renderAllPages();
        }).catch(function(error) {
            alert('Error: ' + error.message);
        });
    }

    function base64ToArrayBuffer(base64) {
        const binary = atob(base64);
        const len = binary.length;
        const buffer = new Uint8Array(len);
        for (let i = 0; i < len; i++) {
            buffer[i] = binary.charCodeAt(i);
        }
        return buffer.buffer;
    }

    function loadPdfFromData(base64Data) {
        if (!base64Data) return;
        if (typeof pdfjsLib === 'undefined') {
            alert('PDF.js belum siap');
            return;
        }

        const buffer = base64ToArrayBuffer(base64Data);
        pdfjsLib.getDocument({ data: buffer }).promise.then(function(pdf) {
            pdfDoc = pdf;
            scale = 1.5;

            document.getElementById('placeholder').style.display = 'none';
            renderAllPages();
        }).catch(function(error) {
            console.error('Error loading saved PDF:', error);
        });
    }

    function showFeedback(message, isError = false) {
        const feedback = document.getElementById('feedback');
        if (!feedback) return;
        feedback.textContent = message;
        feedback.style.color = isError ? '#b91c1c' : '#047857';
    }

    function updateDeleteButton(visible) {
        const deleteBtn = document.getElementById('deleteBtn');
        if (!deleteBtn) return;
        deleteBtn.style.display = visible ? 'inline-block' : 'none';
    }

    function uploadPdf() {
        if (!selectedFile) return;

        const formData = new FormData();
        formData.append('pdf_file', selectedFile);
        formData.append('ajax', '1');

        fetch(window.location.href, {
            method: 'POST',
            body: formData,
        })
            .then((res) => res.json())
            .then((data) => {
                if (data.success) {
                    showFeedback(data.message || 'PDF berhasil disimpan.');
                    // Tetap gunakan preview yang sudah dimuat; tidak memaksa navigasi/download ulang.
                    if (isAdmin) {
                        updateDeleteButton(true);
                    }
                } else {
                    showFeedback(data.message || 'Gagal menyimpan PDF.', true);
                }
            })
            .catch((err) => {
                showFeedback('Gagal menyimpan PDF: ' + err.message, true);
            });
    }

    function deletePdf() {
        if (!confirm('Yakin ingin menghapus file PDF yang tersimpan?')) return;

        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('ajax', '1');

        fetch(window.location.href, {
            method: 'POST',
            body: formData,
        })
            .then((res) => res.json())
            .then((data) => {
                if (data.success) {
                    showFeedback(data.message || 'PDF berhasil dihapus.');
                    document.getElementById('pdfPages').innerHTML = '';
                    document.getElementById('placeholder').style.display = 'block';
                    updateDeleteButton(false);
                } else {
                    showFeedback(data.message || 'Gagal menghapus PDF.', true);
                }
            })
            .catch((err) => {
                showFeedback('Gagal menghapus PDF: ' + err.message, true);
            });
    }

    function handleFileSelect(event) {
        const file = event.target.files[0];
        if (!file) return;

        selectedFile = file;

        const reader = new FileReader();
        reader.onload = function(e) {
            loadPdfFromArrayBuffer(e.target.result);

            const saveBtn = document.getElementById('saveBtn');
            if (saveBtn) {
                saveBtn.style.display = 'inline-block';
                saveBtn.disabled = false;
            }
        };
        reader.readAsArrayBuffer(file);
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (savedPdfData) {
            loadPdfFromData(savedPdfData);
        }

        const saveBtn = document.getElementById('saveBtn');
        if (saveBtn) {
            saveBtn.addEventListener('click', uploadPdf);
        }

        const deleteBtn = document.getElementById('deleteBtn');
        if (deleteBtn) {
            deleteBtn.addEventListener('click', deletePdf);
        }
    });
</script>

</body>
</html>
