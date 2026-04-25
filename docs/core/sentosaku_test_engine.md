# 🧠 Sentosaku Academy — Test Engine Best Practice (MVP)

## Core Principle
> **Jawaban tidak boleh hilang, waktu tidak boleh dimanipulasi**

---

## ⚙️ Arsitektur Sistem

Frontend (Browser)
- localStorage → backup cepat
- Timer UI (countdown)

Backend (Laravel)
- Database → sumber data utama
- expired_at → sumber kebenaran waktu

---

## 🔑 Mekanisme Utama

### 1. Start Test (Server Authority)

Backend membuat:
- attempt_id
- started_at
- duration_limit
- expired_at
- status = in_progress

Frontend hanya menampilkan countdown dari expired_at

---

### 2. Penyimpanan Jawaban (Double Layer)

Layer 1 — Lokal (WAJIB)
- Simpan ke localStorage setiap pilih jawaban

Layer 2 — Backend (WAJIB)
- Autosave setiap 2–5 detik (batch)

Tujuan:
- localStorage → cepat & tahan offline
- backend → aman jika device crash / mati

---

### 3. Timer (Server is King)

expired_at = waktu absolut

Frontend:
- hanya tampilan countdown

Backend:
- validasi submit

Rule:
submit <= expired_at + grace_period (10–30 detik)

---

### 4. Submit (Manual + Auto)

Manual:
- User klik selesai → submit

Auto:
- Timer habis → auto-submit

Jika gagal:
- Retry sampai berhasil

---

### 5. Recovery System

Reload / Crash:
- Login kembali
- Ambil attempt
- Jika belum habis → lanjut
- Jika habis → submit otomatis

Internet putus:
- Jawaban tetap di localStorage
- Sync saat online

Ganti device:
- Ambil data dari backend

---

## 🚨 Status

- in_progress
- submitted
- expired

Rules:
- expired → tidak bisa lanjut
- submitted → tidak bisa submit ulang

---

## 💡 UX Indicator

- ✓ Tersimpan
- Menyimpan...
- Offline - jawaban aman
- Gagal sync - retry
- Waktu habis - test dikunci

---

## ❌ Hindari

- Simpan hanya di akhir
- Timer frontend saja
- Submit per soal
- Auto AI semua user
- Tidak ada recovery

---

## ✅ Checklist MVP

- Start attempt dari server
- expired_at sebagai acuan
- localStorage backup
- autosave backend
- auto-submit
- retry submit
- recovery system
- status jelas

---

## 🧩 Ringkasan

Jawaban:
localStorage + backend

Timer:
expired_at server

Submit:
manual + auto

Recovery:
lanjut jika belum expired

Goal:
0 data loss + fair timing
