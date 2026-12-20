# SI-PEKA Application Tier (PHP REST API)

Backend REST API berbasis **PHP 8.1+** dengan arsitektur **Service & Data Access Object (DAO)** untuk aplikasi desktop **SI-PEKA (Sistem Pengelolaan Kompetisi Esports dan Kas)** — Tugas Besar Pemrograman Berorientasi Objek (PBO) 2026, Politeknik Negeri Indramayu.

---

## 📂 Struktur Folder Proyek

```text
si-peka-application-tier/
├── public/
│   └── index.php          # Entry point & daftar routing REST API
├── src/
│   ├── Core/
│   │   ├── Auth.php       # Validasi hak akses khusus modul Kas (akses_kas = TRUE)
│   │   ├── Database.php   # Koneksi Singleton PDO MySQL dari .env
│   │   ├── Response.php   # Standar format output JSON seragam
│   │   └── Router.php     # Pemetaan URL & HTTP Method (GET, POST, PUT, DELETE)
│   ├── Dao/
│   │   └── BaseDao.php    # Kelas induk query database (CRUD dasar)
│   ├── Service/
│   │   └── BaseService.php# Kelas induk logika bisnis & trigger WebSocket
│   └── Controller/
│       └── AuthController.php # Penanganan request HTTP & validasi input
├── .env.example           # Template konfigurasi database & WebSocket
├── .gitignore             # Mengabaikan folder vendor/ dan file .env lokal
├── composer.json          # Daftar library & konfigurasi PSR-4 Autoload (App\ -> src/)
└── composer.lock          # Pengunci versi library Composer
