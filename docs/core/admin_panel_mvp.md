# 🛠️ Sentosaku Academy — Admin Panel Management (MVP)

## 🎯 Tujuan Admin Panel
Admin panel digunakan untuk mengelola seluruh operasional platform:

- User
- Token & Payment
- Test & Soal
- Attempt & Result
- Report (AI & PDF)
- HR Session (opsional tahap 2)

---

# 📊 1. Dashboard Admin

## Fungsi:
Menampilkan ringkasan performa platform.

## Data yang ditampilkan:
Total User
Total Token Terjual
Total Revenue
Total Test Attempt
Total AI Report Unlocked
Total HR Session
Payment Pending / Failed

---

# 👤 2. Manajemen User

## Fungsi:
Mengelola data user dan aktivitasnya.

## Data yang dikelola:
Nama
Email
Status (aktif/nonaktif)
Token balance
Riwayat test
Riwayat report
Riwayat payment

## Fitur:
Search user
View detail user
Suspend / aktifkan user
Reset password manual
Adjust token manual

---

# 🪙 3. Manajemen Token

## Fungsi:
Mengelola sistem token (core bisnis).

## Data:
Paket token
Harga token
Bonus token
Status paket

## Contoh paket:
Starter    : 1 token = Rp25.000
Growth     : 3 token = Rp60.000
Serius     : 5 token = Rp90.000

---

# 💳 4. Manajemen Payment

## Fungsi:
Mengelola transaksi pembayaran.

## Data:
User
Amount
Payment gateway
Status
Timestamp

## Status:
pending
paid
failed
expired
cancelled

## Fitur:
Filter by status
Filter by date
Filter by user
View raw callback
Manual mark as paid

---

# 🧪 5. Manajemen Test

## Fungsi:
Mengelola jenis simulasi test.

## Data:
Nama test
Kategori
Durasi
Biaya token
Jumlah soal
Status publish

---

# ❓ 6. Manajemen Soal (CORE)

## Fungsi:
Mengelola bank soal.

## Data:
Kategori
Pertanyaan
Tipe soal
Pilihan jawaban
Jawaban benar
Skor
Pembahasan
Difficulty
Status

---

# 📈 7. Manajemen Attempt & Result

## Fungsi:
Monitoring hasil user.

## Data:
User
Test
Waktu mulai
Waktu selesai
Status attempt
Skor
Durasi

---

# 📄 8. Manajemen Report

## Fungsi:
Mengelola hasil analisa user.

## Data:
User
Attempt
Jenis report
Token cost
AI summary
PDF file
Generated time

---

# 🧑‍💼 9. Manajemen HR Session (Opsional)

## Fungsi:
Mengelola sesi konsultasi.

---

# 🚀 Prioritas MVP

## Wajib:
Dashboard
User Management
Token Packages
Payment Management
Test Management
Question Bank
Attempt Viewer
Report Viewer

---

# 🧩 Kesimpulan

Admin panel MVP fokus pada:
User
Token
Payment
Test
Soal
Attempt
Report
