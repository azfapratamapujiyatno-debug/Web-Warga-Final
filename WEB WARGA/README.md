# 📱 Data Warga - Petunjuk Deployment

## 📁 Struktur File

```
WEB WARGA/
├── index.php              # Dashboard utama (entry point)
├── .htaccess              # Konfigurasi keamanan
├── README.md              # File ini
├── modules/
│   └── warga.php          # Module Data Warga
├── assets/
│   └── illustration.svg   # Background illustration
├── warga.json             # Database (dibuat otomatis)
```

## ✅ Cara Deploy ke Hosting

### Step 1: Upload File
1. Masuk ke File Manager hosting Anda
2. Upload folder dan file ke public_html:
   - ✅ `index.php` (dashboard)
   - ✅ `.htaccess` (keamanan)
   - ✅ `modules/` (folder dengan warga.php)
   - ✅ `assets/` (folder dengan illustration.svg)
3. **JANGAN upload `warga.json`** - akan dibuat otomatis

### Step 2: Set Permission Folder
1. Di File Manager, klik kanan pada folder tempat upload
2. Pilih "Change Permissions" atau "Edit Permission"
3. Set ke **755** atau **775** agar bisa menyimpan file

### Step 3: Akses Aplikasi
- Buka di browser: `https://domain.com/` 
- Aplikasi siap digunakan!
- File `warga.json` akan dibuat otomatis saat pertama kali submit data

## 🎯 Fitur Aplikasi

### Dashboard
- Tampilan utama dengan menu module
- Background illustration di kanan (subtle & responsive)
- Siap untuk menambah modul/fitur baru

### Module Data Warga
- Tambah data warga baru
- Edit data existing
- Hapus data
- Lihat daftar warga dalam format card
- Hubungi via WhatsApp langsung

### Design
- Mirip aplikasi Dana (modern & minimalis)
- Warna biru gradient (#3D5FD3 - #2E4CB8)
- Background illustration di bagian kanan (opacity 0.15)
- Mobile-friendly (responsive)

## 🔧 Jika Ada Error

**Error: "Folder tidak memiliki permission write"**
- Solusi: Hubungi hosting provider untuk set permission folder ke 755 atau 775

**File tidak ditemukan**
- Pastikan folder `modules/` berisi `warga.php`
- Struktur folder harus benar

## 🔐 Keamanan
- File `.htaccess` melindungi akses langsung ke `warga.json`
- Data tidak bisa diakses orang lain via direct URL
- Hanya bisa diakses melalui aplikasi PHP

## 💡 Tips Menambah Module Baru

1. Buat file di folder `modules/` contoh: `modules/laporan.php`
2. Di `index.php`, tambah kondisi baru:
```php
} elseif ($current_module === 'laporan') {
    include 'modules/laporan.php';
}
```
3. Tambah card di dashboard untuk link ke module baru

## 💾 Backup Data

- File `warga.json` adalah database Anda
- Backup file ini secara berkala via FTP/File Manager
- Jangan hapus file ini!

---
**Pertanyaan?** Hubungi support hosting Anda untuk bantuan permission folder.

