# Sentosaku Academy — Flow Sistem MVP

## 1. Tujuan Flow Sistem

Flow sistem ini menjelaskan alur utama aplikasi Sentosaku Academy dari sisi user, token, test, scoring, report, dan upsell layanan HR.

Core flow:

```text
User daftar
↓
User beli token
↓
User mengerjakan simulasi test
↓
Sistem menyimpan jawaban + timer
↓
Sistem menghitung skor
↓
User melihat hasil basic
↓
User unlock AI report
↓
User download report / booking HR session
```

---

## 2. Role Pengguna

### 2.1 Guest
User yang belum login.

Akses:
- Landing page
- Lihat paket token
- Lihat contoh report
- Register / login

---

### 2.2 Registered User
User yang sudah punya akun.

Akses:
- Dashboard
- Beli token
- Mulai test
- Lihat history test
- Unlock report
- Download report
- Booking sesi HR

---

### 2.3 Admin
Pengelola platform.

Akses:
- Kelola user
- Kelola soal
- Kelola kategori test
- Kelola paket token
- Kelola transaksi
- Lihat attempt user
- Export data
- Kelola booking HR

---

### 2.4 HR / Mentor
Pihak yang menangani sesi konsultasi.

Akses:
- Lihat jadwal konsultasi
- Lihat ringkasan hasil user
- Update status sesi
- Memberi catatan konsultasi

---

## 3. Flow Utama User

## 3.1 Flow Register & Login

```text
User buka website
↓
Klik daftar
↓
Input nama, email, password
↓
Verifikasi akun opsional
↓
Login
↓
Masuk dashboard
```

Output:
- Akun user aktif
- User dapat mengakses dashboard

---

## 3.2 Flow Beli Token

```text
User buka halaman paket token
↓
Pilih paket token
↓
Sistem membuat invoice/payment request
↓
User membayar via payment gateway
↓
Payment gateway mengirim callback
↓
Sistem validasi pembayaran
↓
Token masuk ke saldo user
```

Status payment:

```text
pending
paid
failed
expired
cancelled
```

Status token transaction:

```text
credit = token masuk
debit = token terpakai
refund = token dikembalikan
```

---

## 3.3 Flow Mulai Test

```text
User pilih jenis test
↓
Sistem cek saldo token
↓
Jika token cukup:
    kurangi token / lock token
    buat attempt
    set started_at
    set expired_at
    status = in_progress
↓
User masuk halaman test
```

Data attempt:

```text
attempt_id
user_id
test_id
started_at
expired_at
status = in_progress
```

Catatan:
- Token sebaiknya dikurangi saat attempt dimulai.
- Jika attempt gagal dibuat, token tidak boleh berkurang.
- Gunakan transaction database agar aman.

---

## 3.4 Flow Menjawab Soal

```text
User memilih jawaban
↓
Jawaban disimpan ke localStorage
↓
Autosave batch ke backend setiap 2–5 detik
↓
Backend menyimpan progress jawaban
↓
Status UI menampilkan “Tersimpan”
```

Status sinkronisasi UI:

```text
Menyimpan...
Tersimpan
Offline - jawaban aman sementara
Gagal sync - mencoba ulang
```

---

## 3.5 Flow Timer

```text
Backend menentukan expired_at
↓
Frontend menampilkan countdown berdasarkan expired_at
↓
Jika waktu habis:
    frontend auto-submit
    backend validasi expired_at
```

Rule:

```text
submit_time <= expired_at + grace_period
```

Rekomendasi grace period:

```text
10–30 detik
```

---

## 3.6 Flow Submit Test

```text
User klik selesai
atau timer habis
↓
Frontend mengirim semua jawaban terakhir
↓
Backend validasi attempt
↓
Backend validasi waktu
↓
Backend simpan final answer
↓
Backend hitung skor
↓
Status attempt = submitted
↓
User diarahkan ke halaman hasil basic
```

Rule penting:
- Attempt yang sudah `submitted` tidak boleh submit ulang.
- Attempt yang sudah `expired` tidak boleh dilanjutkan.
- Backend tetap menjadi sumber kebenaran waktu.

---

## 3.7 Flow Jika Browser / Laptop Bermasalah

### Reload Browser

```text
User membuka ulang halaman test
↓
Sistem cek attempt aktif
↓
Ambil expired_at dari backend
↓
Ambil jawaban terakhir dari backend
↓
Gabungkan dengan localStorage jika lebih baru
↓
User lanjut jika belum expired
```

---

### Laptop Mati

```text
User login kembali
↓
Sistem cek attempt in_progress
↓
Jika current_time < expired_at:
    user lanjut test
Jika current_time >= expired_at:
    sistem submit jawaban terakhir yang tersimpan
```

---

### Internet Putus

```text
Jawaban tetap disimpan localStorage
↓
User tetap bisa mengerjakan
↓
Saat online kembali:
    sistem sync jawaban ke backend
```

---

## 3.8 Flow Hasil Basic

Setelah submit:

```text
Sistem tampilkan hasil basic
```

Isi hasil basic:
- Total skor
- Jumlah benar
- Jumlah salah
- Waktu pengerjaan
- Kategori nilai sederhana
- Rekomendasi umum

Contoh:

```text
Skor: 78/100
Akurasi: 82%
Kecepatan: Baik
Status: Perlu latihan numerik
```

---

## 3.9 Flow Unlock AI Report

```text
User klik Unlock AI Report
↓
Sistem cek token user
↓
Jika token cukup:
    kurangi token
    generate AI report
    simpan report
    tampilkan report
Jika token tidak cukup:
    arahkan ke pembelian token
```

AI report berisi:
- Strength
- Weakness
- Pattern pengerjaan
- Analisa kesiapan kerja
- Rekomendasi latihan
- Summary gaya kerja
- Saran untuk tahap interview

Catatan:
- AI report dibuat on-demand, bukan otomatis untuk semua user.
- Ini menjaga biaya API dan performa server.

---

## 3.10 Flow Download PDF Report

```text
User membuka report
↓
Klik download PDF
↓
Jika PDF belum ada:
    generate PDF
    simpan file
Jika PDF sudah ada:
    download file yang tersimpan
```

Catatan:
- PDF jangan di-generate ulang setiap klik.
- Simpan path file PDF di database.

---

## 3.11 Flow Booking HR Session

```text
User melihat hasil report
↓
User klik konsultasi HR
↓
Pilih jadwal / isi form kebutuhan
↓
Melakukan pembayaran
↓
Admin/HR menerima booking
↓
Sesi dilakukan
↓
HR mengisi catatan sesi
```

Status booking:

```text
pending_payment
paid
scheduled
completed
cancelled
```

---

## 4. Flow Admin

## 4.1 Kelola Soal

```text
Admin login
↓
Pilih menu question bank
↓
Tambah/edit soal
↓
Set kategori, difficulty, opsi jawaban, kunci jawaban
↓
Publish soal
```

Data soal:
- Kategori
- Level kesulitan
- Pertanyaan
- Pilihan jawaban
- Kunci jawaban
- Pembahasan opsional

---

## 4.2 Kelola Test

```text
Admin membuat test
↓
Set nama test
↓
Set durasi
↓
Set jumlah soal
↓
Set biaya token
↓
Pilih kategori soal
↓
Publish test
```

---

## 4.3 Kelola Transaksi

```text
Admin melihat daftar pembayaran
↓
Cek status payment
↓
Jika callback gagal:
    admin bisa validasi manual
↓
Token dapat disesuaikan jika perlu
```

---

## 4.4 Kelola Report & Export

```text
Admin pilih data attempt
↓
Filter berdasarkan user/test/tanggal
↓
Export Excel/CSV
```

Data export:
- User
- Test
- Skor
- Durasi
- Tanggal test
- Status attempt
- Token usage

---

## 5. Flow Revenue

## 5.1 Revenue Token

```text
User beli token
↓
Token masuk wallet
↓
Token digunakan untuk test / report
```

Contoh penggunaan token:
- Full test: 1 token
- AI report: 2 token
- Premium test: 3 token

---

## 5.2 Revenue HR Session

```text
User melihat hasil
↓
User merasa butuh bimbingan
↓
Booking HR session
↓
Payment langsung
```

HR session sebaiknya tidak memakai token agar pricing lebih fleksibel.

---

## 6. Flow Sistem Ringkas

```text
Landing Page
↓
Register / Login
↓
Dashboard
↓
Beli Token
↓
Pilih Test
↓
Start Attempt
↓
Kerjakan Test
↓
Autosave Jawaban
↓
Timer Validasi
↓
Submit
↓
Scoring
↓
Basic Result
↓
Unlock AI Report
↓
Download PDF
↓
Upsell HR Session
```

---

## 7. Prioritas MVP

Wajib ada:
- Register/login
- Token wallet
- Payment callback
- Start attempt
- Timer server-based
- Autosave jawaban
- Submit test
- Scoring basic
- Unlock report
- Admin question bank
- Admin transaction view

Tidak wajib di versi awal:
- Leaderboard
- WebSocket
- Mobile app
- Subscription
- Proctoring kamera
- AI kompleks multi-agent
