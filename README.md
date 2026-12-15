# Contoh Login with Google (PHP + shadcn/ui + Geist)

Projek contoh lengkap untuk menunjukkan cara melaksanakan **Login with Google (OAuth 2.0 Authorization Code Flow)** menggunakan PHP tanpa sebarang kebergantungan Composer, direka dengan gaya **shadcn/ui (Zinc)** dan font **Geist** / **Geist Mono**.

## Ciri-ciri Utama
- **OAuth 2.0 Authorization Code Flow** sebenar dengan perlindungan CSRF (`state`).
- **Demo Mode** terbina dalam — boleh terus lihat paparan profil sebelum setup Google Cloud Console.
- **Halaman Profil Lengkap** — memaparkan gambar profil (`picture`), nama penuh (`name`), `given_name`, `family_name`, emel, status `email_verified`, Google Subject ID (`sub`), locale, dan **Raw JSON Payload**.
- **Reka bentuk shadcn/ui + Font Geist** lengkap dengan **Light / Dark Mode**.

## Cara Guna di XAMPP
1. Pastikan **Apache** sedang berjalan dalam XAMPP Control Panel.
2. Buka di pelayar:
   ```
   http://localhost/google-login/
   ```
3. Klik **Cuba Demo Mode** untuk preview segera, atau ikut langkah di bawah untuk mengaktifkan Google Login sebenar.

## Cara Setup Google OAuth 2.0 (Google Cloud Console)
1. Buka [Google Cloud Console — Credentials](https://console.cloud.google.com/apis/credentials).
2. Cipta projek baru (jika belum ada) dan lengkapkan **OAuth consent screen** (pilih *External*, tambah emel anda di bahagian *Test users*).
3. Klik **Create Credentials → OAuth client ID → Web application**.
4. Masukkan:
   - **Authorized JavaScript origins**: `http://localhost`
   - **Authorized redirect URIs**: `http://localhost/google-login/callback.php`
5. Salin fail `.env.example` kepada `.env` dan isi kredensial anda:
   ```env
   GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=GOCSPX-your-client-secret
   GOOGLE_REDIRECT_URI=http://localhost/google-login/callback.php
   ```
6. Muat semula `http://localhost/google-login/` dan klik **Continue with Google**.

## Struktur Fail
- `index.php` — Halaman log masuk + panduan setup & rajah aliran OAuth 2.0.
- `auth.php` — Menjana CSRF `state` dan redirect pengguna ke Google.
- `callback.php` — Mengesahkan `state`, menukar `code` kepada `access_token`, dan mengambil profil pengguna.
- `profile.php` — Halaman profil selepas log masuk.
- `demo-login.php` — Simulasi sesi profil untuk preview tanpa setup.
- `logout.php` — Memadam sesi dan log keluar.
- `config.php` — Pembaca fail `.env` & konfigurasi OAuth.
- `assets/shadcn.css` & `assets/app.js` — Gaya shadcn/ui (Zinc), tema gelap/cerah, tabs, dan butang copy.
