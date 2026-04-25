# Sentosaku Academy — Arsitektur Aplikasi MVP

## 1. Tujuan Arsitektur

Arsitektur MVP dibuat untuk kondisi awal:

```text
- Menggunakan hosting + domain
- Target awal ±20 user bersamaan
- Fokus user berbayar
- Sistem harus stabil
- Tidak menggunakan arsitektur terlalu kompleks
```

Prinsip utama:

```text
Simple first, reliable first, scalable later.
```

---

## 2. Rekomendasi Tech Stack MVP

## 2.1 Backend

Rekomendasi:

```text
Laravel 10 / Laravel 11
PHP 8.2+
```

Alasan:
- Cocok untuk shared hosting/cPanel
- Cepat untuk MVP
- Mudah membuat auth, admin panel, payment, report
- Ekosistem package kuat
- Bisa berkembang ke VPS nanti

---

## 2.2 Frontend

Rekomendasi MVP:

```text
Laravel Blade + Tailwind CSS + DaisyUI
```

Alasan:
- Deploy mudah di hosting
- Tidak perlu stack frontend terpisah untuk admin MVP
- Ringan
- Cocok untuk dashboard, halaman test, dan admin panel kustom

Catatan admin UI:
- DaisyUI dipakai sebagai layer komponen/styling di atas Tailwind CSS untuk mempercepat implementasi admin berbasis Blade.

Catatan:
- Jangan gunakan Next.js SSR dulu jika hosting masih shared hosting.
- React/Vue boleh nanti setelah validasi market.

---

## 2.3 Database

Rekomendasi:

```text
MySQL / MariaDB
```

Alasan:
- Umum tersedia di hosting
- Cocok untuk Laravel
- Cukup untuk MVP
- Mudah backup dan restore

---

## 2.4 Admin Panel

Rekomendasi:

```text
Custom admin panel dengan Laravel Blade + Tailwind CSS + DaisyUI
```

Fungsi:
- Kelola soal
- Kelola test
- Kelola user
- Kelola token
- Kelola transaksi
- Lihat hasil attempt
- Export data

Catatan implementasi:
- Pendekatan saat ini adalah membangun panel admin kustom agar struktur menu, permission gating, audit flow, dan UX operasional dapat diatur lebih spesifik sesuai kebutuhan produk.
- Fondasi autentikasi dan session admin menggunakan Laravel Breeze, sedangkan role/permission menggunakan Spatie Laravel Permission.
- Filament tetap bisa dipandang sebagai referensi historis/opsi alternatif, tetapi bukan jalur implementasi admin yang dipilih untuk MVP ini.

---

## 2.5 Payment Gateway

Rekomendasi Indonesia:

```text
Midtrans / Xendit
```

Flow:
- Create payment
- User bayar
- Callback/webhook masuk
- Sistem validasi
- Token masuk wallet user

---

## 2.6 AI Report

Opsi MVP:

```text
OpenAI API / Gemini API / Rule-based first
```

Rekomendasi:
- Mulai dengan rule-based + template.
- AI dipakai hanya saat user unlock report.
- Jangan auto-generate report untuk semua attempt.

---

## 2.7 Export Report

Rekomendasi:

```text
DOMPDF / Laravel PDF
Laravel Excel
```

Fungsi:
- Export report user ke PDF
- Export data admin ke Excel/CSV

---

## 2.8 Queue / Background Job

Untuk shared hosting:

```text
Database queue / synchronous job ringan
```

Jika hosting mendukung cron:

```text
Laravel Scheduler
```

Jangan gunakan dulu:
- Redis wajib
- RabbitMQ
- Kafka
- Microservice queue

---

## 3. Arsitektur High Level

```text
User Browser
↓
Laravel App
├── Landing Page
├── Auth
├── Dashboard User
├── Token Wallet
├── Test Engine
├── Scoring Engine
├── AI Report Generator
├── PDF Export
├── Payment Callback
└── Admin Panel
↓
MySQL Database
↓
External Services
├── Payment Gateway
└── AI Provider
```

---

## 4. Modul Aplikasi

## 4.1 Auth Module

Fungsi:
- Register
- Login
- Logout
- Forgot password
- Fondasi auth dan session middleware memakai Laravel Breeze
- Role dan permission user/admin/hr dikelola melalui Spatie Laravel Permission

Tabel terkait:
- users
- password_reset_tokens
- sessions
- roles
- permissions
- model_has_roles
- role_has_permissions

---

## 4.2 Token Wallet Module

Fungsi:
- Menyimpan saldo token user
- Mencatat token masuk
- Mencatat token keluar
- Mencegah saldo minus

Tabel terkait:
- token_wallets
- token_transactions
- token_packages

Rule:
```text
Semua perubahan token wajib dicatat di token_transactions.
Saldo token tidak boleh diubah tanpa log transaksi.
```

---

## 4.3 Payment Module

Fungsi:
- Membuat invoice/payment
- Menyimpan status pembayaran
- Menerima callback gateway
- Menambah token jika pembayaran sukses

Tabel terkait:
- payments
- token_packages
- token_transactions

Status payment:
```text
pending
paid
failed
expired
cancelled
```

---

## 4.4 Test Management Module

Fungsi:
- Kelola test
- Kelola kategori soal
- Kelola soal
- Kelola opsi jawaban
- Kelola scoring rule

Tabel terkait:
- tests
- test_categories
- questions
- question_options
- test_questions

---

## 4.5 Attempt Module

Fungsi:
- Membuat attempt saat user mulai test
- Menyimpan started_at dan expired_at
- Menyimpan status pengerjaan
- Mengatur submit

Tabel terkait:
- test_attempts
- attempt_answers

Status attempt:
```text
in_progress
submitted
expired
cancelled
```

---

## 4.6 Autosave Module

Fungsi:
- Menyimpan jawaban sementara dari frontend
- Update jawaban secara batch
- Menjadi backup saat reload/crash

Tabel terkait:
- attempt_answers

Data penting:
```text
attempt_id
question_id
selected_option_id
answer_text
is_flagged
answered_at
synced_at
```

---

## 4.7 Scoring Module

Fungsi:
- Menghitung skor saat submit
- Menghitung jumlah benar/salah
- Menghitung kategori performa
- Menyimpan summary hasil

Tabel terkait:
- test_results
- test_attempts
- attempt_answers

---

## 4.8 AI Report Module

Fungsi:
- Generate insight ketika user unlock report
- Menyimpan report
- Membuat summary readable
- Menjadi dasar PDF report

Tabel terkait:
- reports
- ai_report_logs

Catatan:
```text
AI report dibuat on-demand untuk menghemat biaya API.
```

---

## 4.9 HR Session Module

Fungsi:
- Booking sesi HR
- Payment sesi HR
- Jadwal konsultasi
- Catatan hasil konsultasi

Tabel terkait:
- hr_sessions
- hr_session_notes
- payments

---

## 5. Database Design MVP

## 5.1 users

```text
id
name
email
password
phone
remember_token
status
created_at
updated_at
```

Catatan:
- Role dan permission tidak disimpan di kolom `users.role`, tetapi melalui relasi tabel Spatie Laravel Permission.

---

## 5.2 token_wallets

```text
id
user_id
balance
created_at
updated_at
```

---

## 5.3 token_packages

```text
id
name
token_amount
price
bonus_token
status
created_at
updated_at
```

---

## 5.4 token_transactions

```text
id
user_id
type
amount
balance_before
balance_after
reference_type
reference_id
description
created_at
```

Type:

```text
credit
debit
refund
adjustment
```

---

## 5.5 payments

```text
id
user_id
payment_code
gateway
gateway_reference
payment_type
amount
status
paid_at
expired_at
raw_callback
created_at
updated_at
```

payment_type:

```text
token_purchase
hr_session
```

---

## 5.6 tests

```text
id
name
slug
description
duration_minutes
token_cost
total_questions
status
created_at
updated_at
```

---

## 5.7 test_categories

```text
id
name
description
created_at
updated_at
```

---

## 5.8 questions

```text
id
category_id
question_text
question_type
difficulty
explanation
status
created_at
updated_at
```

question_type:

```text
multiple_choice
essay
scale
```

---

## 5.9 question_options

```text
id
question_id
option_label
option_text
is_correct
score_value
created_at
updated_at
```

---

## 5.10 test_questions

```text
id
test_id
question_id
order_number
created_at
updated_at
```

---

## 5.11 test_attempts

```text
id
user_id
test_id
attempt_code
status
started_at
expired_at
submitted_at
duration_seconds
score_total
correct_count
wrong_count
unanswered_count
token_cost
created_at
updated_at
```

Status:

```text
in_progress
submitted
expired
cancelled
```

---

## 5.12 attempt_answers

```text
id
attempt_id
question_id
selected_option_id
answer_text
is_correct
score
is_flagged
answered_at
synced_at
created_at
updated_at
```

---

## 5.13 test_results

```text
id
attempt_id
user_id
test_id
score_total
score_percentage
accuracy_percentage
speed_score
basic_summary
created_at
updated_at
```

---

## 5.14 reports

```text
id
user_id
attempt_id
report_type
status
token_cost
ai_summary
strengths
weaknesses
recommendations
pdf_path
generated_at
created_at
updated_at
```

report_type:

```text
basic
ai
hr
```

---

## 5.15 ai_report_logs

```text
id
report_id
provider
prompt
response
token_usage
cost_estimate
status
created_at
updated_at
```

---

## 5.16 hr_sessions

```text
id
user_id
attempt_id
payment_id
session_code
scheduled_at
status
price
meeting_link
created_at
updated_at
```

Status:

```text
pending_payment
paid
scheduled
completed
cancelled
```

---

## 5.17 hr_session_notes

```text
id
hr_session_id
mentor_id
notes
recommendations
created_at
updated_at
```

---

## 6. Relasi Database Utama

```text
users
  ├── token_wallets
  ├── token_transactions
  ├── payments
  ├── test_attempts
  ├── reports
  └── hr_sessions

tests
  ├── test_questions
  └── test_attempts

questions
  ├── question_options
  └── attempt_answers

test_attempts
  ├── attempt_answers
  ├── test_results
  └── reports
```

---

## 7. Endpoint MVP

## 7.1 Auth

```text
GET  /login
POST /login
GET  /register
POST /register
POST /logout
```

---

## 7.2 Token & Payment

```text
GET  /tokens
POST /payments/token
POST /payments/callback
GET  /payments/{id}
```

---

## 7.3 Test

```text
GET  /tests
GET  /tests/{slug}
POST /tests/{id}/start
GET  /attempts/{attempt_id}
POST /attempts/{attempt_id}/save-progress
POST /attempts/{attempt_id}/submit
GET  /attempts/{attempt_id}/result
```

---

## 7.4 Report

```text
POST /attempts/{attempt_id}/unlock-report
GET  /reports/{report_id}
GET  /reports/{report_id}/download
```

---

## 7.5 HR Session

```text
GET  /hr-sessions
POST /hr-sessions
GET  /hr-sessions/{id}
```

---

## 7.6 Admin

```text
GET /admin
CRUD /admin/tests
CRUD /admin/questions
CRUD /admin/token-packages
GET  /admin/payments
GET  /admin/attempts
GET  /admin/reports
GET  /admin/exports
```

---

## 8. Performa untuk 20 User Bersamaan

Dengan stack ini, 20 user bersamaan aman jika:

```text
- Tidak submit jawaban per klik
- Autosave pakai batch/debounce
- Timer tidak realtime ke server
- AI report dibuat on-demand
- PDF dibuat sekali lalu disimpan
- Query database diberi index
```

Index penting:
```text
users.email
payments.payment_code
payments.status
test_attempts.user_id
test_attempts.status
test_attempts.expired_at
attempt_answers.attempt_id
attempt_answers.question_id
reports.attempt_id
```

---

## 9. Deployment MVP di Hosting

Struktur umum:

```text
public_html/
  index.php
  assets/

laravel_app/
  app/
  bootstrap/
  config/
  database/
  resources/
  routes/
  storage/
  vendor/
```

Catatan:
- Arahkan document root ke folder `public`.
- Jika hosting tidak bisa set document root, pisahkan file public Laravel dengan hati-hati.
- File `.env` jangan berada di public access.
- Aktifkan SSL.
- Set permission storage dan cache.

---

## 10. Security Basic

Wajib:
```text
- Password hash bcrypt/argon
- CSRF protection
- Validasi semua input
- Payment callback signature validation
- Rate limit login
- Attempt ownership check
- Jangan percaya timer frontend
- Jangan expose API key AI/payment
- Backup database rutin
```

---

## 11. Roadmap Scaling

## Stage 1 — MVP Shared Hosting

```text
Laravel + Blade + Tailwind CSS + DaisyUI + MySQL
```

Cocok untuk:
```text
0–20 user bersamaan
```

---

## Stage 2 — VPS

```text
Laravel + Nginx + PHP-FPM + MySQL
Queue worker
Redis optional
```

Cocok untuk:
```text
50–300 user bersamaan
```

---

## Stage 3 — Scale

```text
Separate frontend
API backend
Queue worker
Redis
Object storage
Monitoring
```

Cocok untuk:
```text
300+ user bersamaan
```

---

## 12. Stack Final MVP

```text
Backend       : Laravel 10/11
Frontend      : Blade + Tailwind CSS + DaisyUI
Database      : MySQL/MariaDB
Admin Panel   : Custom Laravel Blade admin + Tailwind CSS + DaisyUI
Payment       : Midtrans/Xendit
AI            : OpenAI/Gemini API or rule-based first
PDF           : DOMPDF / Laravel PDF
Export        : Laravel Excel
Hosting       : Shared hosting/cPanel first
Queue         : Database queue / cron if available
```

---

## 13. Prinsip Final

```text
Jangan over-engineering.
Jangan microservice dulu.
Jangan realtime berat dulu.
Jangan subscription dulu.

Fokus:
- Token jalan
- Test stabil
- Jawaban aman
- Timer adil
- Scoring valid
- Report bisa dijual
```
