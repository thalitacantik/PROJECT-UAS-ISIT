# Dataset SEWA

| Berkas | Isi | Sumber | Lisensi |
| --- | --- | --- | --- |
| `spam_sms.csv` | 5.572 SMS (dataset utama proyek). Kolom `v1` = `ham`/`spam`, `v2` = teks | SMS Spam Collection (UCI / Kaggle "SMS Spam Collection Dataset") | CC BY 4.0 |

Dipakai oleh `ml/train.py` untuk melatih model v0.2.

## Mengganti atau menambah dataset

1. Taruh berkas CSV baru di folder ini. Jika ukurannya di bawah 50 MB, commit seperti biasa. Jika lebih, tambahkan namanya ke `.gitignore` dan tulis link unduhannya di sini.
2. Sesuaikan `DATA` dan nama kolom di `ml/train.py`, naikkan `VERSION` (mis. `v0.3`), lalu jalankan `python ml/train.py`.
3. Commit `ml/sewa_model.json` dan `ml/metrics.json` yang baru; dashboard otomatis menampilkan angka terbaru.

Jangan pernah memasukkan pesan pengguna sungguhan ke folder ini.
