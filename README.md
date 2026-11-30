# SEWA: Chatbot Deteksi Dini Pesan Penipuan WhatsApp

Proyek UTS Inovasi Sistem Informasi dan Teknologi, Kelompok 11, Program Studi Sistem Informasi, Universitas Airlangga.

SEWA memberi pendapat kedua untuk pesan WhatsApp yang mencurigakan: tingkat risiko (LOW, MEDIUM, HIGH), alasan penilaian, dan saran tindakan. Tampilan website dan balasan bot memakai bahasa Inggris. Repo ini berisi aplikasi Laravel yang bisa dijalankan di laptop (localhost):

| Alamat | Isi |
| --- | --- |
| `/` | Landing page + simulasi penilaian di browser |
| `/privacy` | Penjelasan privasi dan hak data (`/privasi` dialihkan ke sini) |
| `/chat` | Simulator chat WhatsApp: persetujuan, analisis, tangkapan layar, berkas .apk, DELETE, HELP, batas laju |
| `/admin` | Dashboard pengelola (login contoh: `admin@sewa.test` / `sewa12345`) |

## Menjalankan di laptop

Butuh **PHP 8.3+**, **Composer**, dan **Git**. Cara paling mudah: pasang [Laravel Herd](https://herd.laravel.com) (Windows/Mac), yang sudah berisi PHP dan Composer. Node.js dan MySQL **tidak** diperlukan (database memakai SQLite).

```bash
git clone https://github.com/thalitacantik/PROJECT-UAS-ISIT.git
cd PROJECT-UAS-ISIT
composer setup        # install paket, buat .env, buat database, isi data contoh
php artisan serve
```

Buka http://127.0.0.1:8000. Hentikan server dengan `Ctrl + C`.

Jika `composer setup` gagal, jalankan satu per satu:

```bash
composer install
cp .env.example .env          # Windows CMD: copy .env.example .env
php artisan key:generate
php artisan migrate --seed    # jawab "yes" bila ditanya membuat database
```

Perintah lain yang berguna:

| Perintah | Kegunaan |
| --- | --- |
| `php artisan test` | Menjalankan 12 tes otomatis |
| `php artisan migrate` | Menerapkan tabel baru setelah `git pull` |
| `php artisan migrate:fresh --seed` | Mengulang database dan data contoh dari nol (wajib sekali setelah pindah ke versi bahasa Inggris, karena nama tingkat dan indikator berubah) |

## Cara kerja penilaian

Sesuai laporan bagian 2.4:

- **A** = jumlah bobot indikator yang cocok (Tabel 2), maksimal 1,0. Aturan ada di `config/sewa.php`.
- **P** = probabilitas model machine learning.
- **S = 0,8P + 0,2A** bila model dipakai (bawaan), atau **S = A** bila model dimatikan. Secara bawaan skor akhir tidak pernah di bawah A (`SEWA_RULE_FLOOR=true`), supaya pola Tabel 2 tetap terdeteksi; set `false` untuk rumus murni.
- Indikator kritis (OTP, APK) menaikkan skor minimal ke **0,50**.
- **LOW** < 0,35 ≤ **MEDIUM** < 0,70 ≤ **HIGH**. Ambang dan bobot bisa diubah dari dashboard tanpa menyentuh kode.

Privasi: isi pesan tidak pernah disimpan. Nomor pengguna diganti ID tersamar (HMAC-SHA256), dan nomor, email, rekening di isi pesan diganti token sebelum dianalisis. Database hanya berisi metadata anonim (waktu, tingkat, indikator, versi model).

## Model machine learning

`ml/train.py` melatih model dari `dataset/spam_sms.csv` (SMS Spam Collection, 5.572 SMS), membandingkan Regresi Logistik, Linear SVM, dan Complement Naive Bayes, lalu mengekspor Regresi Logistik ke `ml/sewa_model.json`. Laravel membaca berkas itu langsung, jadi Python tidak perlu berjalan saat aplikasi dipakai.

```bash
pip install -r ml/requirements.txt
python ml/train.py
```

Hasil pada 1.029 data uji (setelah membuang duplikat): Regresi Logistik presisi 0,98, recall 0,97, F1 0,97, di atas target 0,90. Model **aktif secara bawaan** dan bisa dimatikan di dashboard (Aturan & ambang).

Opsional: `uvicorn ml.service:app --port 8001` lalu isi `SEWA_MODEL_URL=http://127.0.0.1:8001/score` di `.env` untuk memakai layanan FastAPI.

## Peta kode

| Lokasi | Isi |
| --- | --- |
| `config/sewa.php` | Indikator, bobot, ambang, saran, batas laju |
| `app/Services/RiskScorer.php` | Penilai risiko |
| `app/Services/MessageMasker.php` | Penyamaran data pribadi |
| `app/Services/UserHasher.php` | ID tersamar pengguna (HMAC) |
| `app/Services/ModelScorer.php` | Titik sambung model ML |
| `app/Services/ConversationService.php` | Alur chat (persetujuan, DELETE/HAPUS, HELP/BANTUAN, .apk, batas laju) |
| `app/Http/Controllers/` | Controller halaman, simulator, webhook WhatsApp, dashboard |
| `resources/views/` | Tampilan Blade |
| `public/css/sewa.css`, `public/js/` | Gaya dan skrip (simulasi, chat, dashboard) |
| `database/` | Migrasi tabel dan seeder data ilustrasi |
| `ml/`, `dataset/` | Pelatihan model dan dataset |
| `tests/` | Tes otomatis |

## Alur kerja tim

- `main`: versi stabil untuk demo. Diubah hanya lewat Pull Request dari `develop`.
- `develop`: gabungan fitur yang sudah ditinjau.
- `fitur/<nama>-<fitur>`: satu branch per fitur, lalu Pull Request ke `develop` dan minta satu teman meninjau.

```bash
git checkout develop && git pull
git checkout -b fitur/nama-fitur
# ... ubah kode ...
git add . && git commit -m "Jelaskan perubahan"
git push -u origin fitur/nama-fitur
```

## WhatsApp sungguhan (nanti)

`/webhook/whatsapp` sudah memverifikasi token dan tanda tangan WhatsApp Cloud API serta memakai alur yang sama dengan simulator. Untuk memakainya perlu akun Meta Business, nomor uji, `WHATSAPP_VERIFY_TOKEN` dan `WHATSAPP_APP_SECRET` di `.env`, alamat publik (mis. ngrok), dan pengiriman balasan lewat Graph API (bagian `TODO` di `WhatsAppWebhookController`).

Angka di dashboard adalah data ilustrasi dari seeder, bukan data pengguna sungguhan.
