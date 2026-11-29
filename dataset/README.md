# Dataset SEWA

| Berkas | Isi | Sumber | Lisensi |
| --- | --- | --- | --- |
| `spam_sms.csv` | 5.572 SMS berbahasa Inggris. Kolom `v1` = `ham`/`spam`, `v2` = teks | SMS Spam Collection (UCI / Kaggle "SMS Spam Collection Dataset") | CC BY 4.0 |

Dipakai oleh `ml/train.py` untuk melatih model v0.2.

## Menambah dataset Indonesia

Laporan menyebut **Spam Dataset Indonesia** (Kaggle, Apache 2.0) sebagai data utama.

1. Unduh dari Kaggle, taruh di folder ini.
2. Jika ukurannya di bawah 50 MB, commit seperti biasa. Jika lebih, tambahkan namanya ke `.gitignore` dan tulis link unduhannya di sini.
3. Sesuaikan `DATA` dan nama kolom di `ml/train.py`, ubah `VERSION` ke `v1.0`, lalu jalankan `python ml/train.py`.

Jangan pernah memasukkan pesan pengguna sungguhan ke folder ini.
