# KaHejo — Platform Pelacakan & Edukasi Jejak Karbon

**KaHejo** adalah aplikasi web berbasis **Laravel 13** yang dirancang untuk membantu individu dan perusahaan menghitung, memantau, serta mengurangi jejak karbon mereka, dilengkapi dengan fitur edukasi lingkungan, sistem poin, pencapaian (*achievements*), dan penukaran hadiah (*rewards*).

🌐 **Live Demo**: [https://kahejo.vercel.app](https://kahejo.vercel.app)

---

## Fitur Utama

### Untuk Pengguna (User)
- **Autentikasi & Profil**: Registrasi, login, pengelolaan profil, unggah foto profil, dan pembaruan kata sandi.
- **Kalkulator Jejak Karbon Individu (`/carbon`)**: Menghitung estimasi emisi karbon pribadi berdasarkan faktor emisi yang tersedia serta melihat riwayat perhitungan.
- **Konsumsi Energi Perusahaan (`/company`)**: Menghitung dan memantau konsumsi energi serta jejak karbon tingkat perusahaan beserta riwayatnya.
- **Edukasi & Artikel (`/education`)**: Membaca artikel edukasi seputar lingkungan dan keberlanjutan, serta membuat artikel baru.
- **Pencapaian & Poin (`/achievements`)**: Mengumpulkan poin dari aktivitas dan membuka pencapaian (*achievements*) sesuai target poin.
- **Penukaran Hadiah (`/rewards`)**: Menukarkan poin yang terkumpul dengan berbagai hadiah yang tersedia (termasuk manajemen stok dan riwayat klaim).
- **FAQ (`/faqs`)**: Halaman pertanyaan yang sering diajukan.

### Untuk Admin (`/admin`)
- **Dashboard Admin**: Ringkasan statistik dan manajemen sistem.
- **Manajemen Pengguna**: Melihat daftar pengguna terdaftar.
- **Manajemen Faktor Emisi**: CRUD data faktor emisi untuk perhitungan karbon.
- **Manajemen Hadiah & Riwayat Klaim**: CRUD data *rewards*, stok, dan memantau riwayat penukaran hadiah.
- **Manajemen Pencapaian**: CRUD data *achievements* dan memantau pencapaian pengguna.
- **Manajemen FAQ**: CRUD daftar pertanyaan dan jawaban FAQ.

---

## Teknologi yang Digunakan

- **Backend**: PHP `^8.3`, Laravel Framework `^13.0`
- **Autentikasi**: Laravel Fortify, Laravel Sanctum, Laravel Breeze
- **Frontend**: Blade Templates, Tailwind CSS, Alpine.js, Vite
- **Database**: MySQL / PostgreSQL / SQLite (konfigurasi melalui `.env`)
- **Deployment**: Siap untuk **Vercel** (`vercel.json`) maupun **Render** (`render.yaml`, `Dockerfile`)

---

## Struktur Direktori Penting

```text
kahejo/
├── api/                     # Entrypoint serverless untuk Vercel
├── app/
│   ├── Http/Controllers/    # Controller untuk User & Admin
│   └── Models/              # Model Eloquent (User, CarbonFootprint, Reward, dll.)
├── config/                  # Konfigurasi aplikasi & database
├── database/
│   └── migrations/          # Skema tabel database
├── resources/
│   └── views/               # Tampilan Blade (user, admin, auth, dll.)
├── routes/
│   └── web.php              # Definisi rute web aplikasi
├── composer.json            # Dependensi PHP
└── package.json             # Dependensi Node.js / Vite
```

---

## Instalasi & Menjalankan Secara Lokal

1. **Clone repository**
   ```bash
   git clone <url-repository-anda>
   cd kahejo
   ```

2. **Install dependensi PHP & Node.js**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi Environment**
   Salin file `.env.example` menjadi `.env`, lalu sesuaikan konfigurasi database dan aplikasi:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Migrasi Database**
   ```bash
   php artisan migrate
   ```
   *(Opsional)* Buat *symbolic link* untuk penyimpanan file (seperti foto profil):
   ```bash
   php artisan storage:link
   ```

5. **Jalankan Server Pengembangan**
   Anda dapat menjalankan server Laravel dan Vite secara bersamaan menggunakan script `dev` dari Composer:
   ```bash
   composer run dev
   ```
   Atau jalankan secara terpisah:
   ```bash
   php artisan serve
   npm run dev
   ```

---

## Pengujian (Testing)

Jalankan *feature test* dengan PHPUnit (menggunakan SQLite `:memory:`):
```bash
php artisan test
```

---

## Deployment

Project ini sudah dilengkapi konfigurasi untuk deployment ke cloud:
- **Vercel + Neon PostgreSQL**: Menggunakan konfigurasi `vercel.json` dan entrypoint `api/index.php`.
- **Render**: Menggunakan konfigurasi `render.yaml` dan `Dockerfile`.
