# Sentosaku Academy — Admin API Contract Reference

## 1. Tujuan dokumen

- Mendefinisikan kontrak API admin yang implementatif, konsisten, dan mudah diturunkan ke backend, frontend admin, dan QA.
- Menjadi referensi turunan dari workflow admin, permission matrix, dan route matrix untuk seluruh modul admin MVP.
- Menetapkan pola request, response, authorization, validation, dan audit agar perilaku endpoint admin seragam.
- Memastikan backend authorization, audit trail, dan integritas data historis menjadi syarat utama implementasi.

## 2. Prinsip kontrak API admin

- Semua endpoint admin menggunakan prefix `/api/admin`.
- Semua endpoint admin non-publik wajib memerlukan autentikasi admin yang valid.
- Backend authorization bersifat mandatory; visibilitas menu atau guard frontend tidak pernah cukup.
- Pisahkan endpoint `read`, `write`, dan `sensitive` agar audit dan permission tetap jelas.
- Aksi sensitif wajib menyimpan `actor`, `reason`, `target`, `before`, `after`, dan `timestamp`.
- Resource historis seperti payment, token transaction, attempt, result, dan report tidak boleh rusak oleh mutasi admin.
- Endpoint list wajib memakai whitelist filter, sort, dan field export.
- Endpoint callback pihak ketiga tidak boleh dianggap endpoint admin interaktif walau berada pada backend yang sama.

## 3. Standar request/response admin

### Header minimum

- Untuk implementasi admin saat ini, gunakan session cookie dan middleware auth Laravel Breeze sebagai jalur utama autentikasi admin.
- `X-CSRF-TOKEN` atau mekanisme CSRF Laravel wajib ada untuk request state-changing pada flow session-based.
- `Authorization: Bearer <admin_access_token>` hanya relevan bila nanti ditambahkan jalur token-based terpisah.
- `Content-Type: application/json` untuk request body JSON.
- `X-Request-Id` disarankan untuk tracing lintas service.
- `X-Admin-Reason` opsional pada level transport, tetapi `reason` tetap lebih aman diwajibkan di body untuk aksi sensitif.

### Query parameter minimum

- Pagination list disarankan memakai `page`, `per_page`, `sort_by`, `sort_order`.
- Filter hanya boleh menerima field yang di-whitelist.
- Rentang tanggal harus eksplisit dan konsisten timezone.

### Response envelope yang disarankan

```json
{
  "success": true,
  "message": "Payment detail loaded",
  "data": {},
  "meta": {
    "request_id": "req_01HXYZ...",
    "timestamp": "2026-04-24T20:08:36+07:00"
  },
  "errors": null
}
```

### Catatan envelope

- `success` wajib boolean.
- `message` ringkas dan aman untuk UI admin.
- `data` memuat payload utama atau `null` jika tidak ada.
- `meta` dipakai untuk pagination, request tracing, atau informasi job async.
- `errors` bernilai `null` saat sukses dan array/object terstruktur saat gagal.

### Response list yang disarankan

```json
{
  "success": true,
  "message": "Users loaded",
  "data": [
    {
      "user_id": "usr_123",
      "name": "Budi Santoso",
      "status": "ACTIVE"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 20,
    "total": 120,
    "total_pages": 6,
    "request_id": "req_01HXYZ...",
    "timestamp": "2026-04-24T20:08:36+07:00"
  },
  "errors": null
}
```

## 4. Auth and authorization contract

### Endpoint minimum

| Method | Path | Purpose | Permission | Catatan penting |
| --- | --- | --- | --- | --- |
| `POST` | `/api/admin/auth/login` | Login admin | Publik | Mengikuti fondasi Laravel Breeze, rate limit, lock sementara, audit login sukses dan gagal |
| `GET` | `/api/admin/auth/me` | Bootstrap actor admin aktif | Authenticated admin | Kembalikan profil, roles, permissions, dan scope minimum dari session aktif |
| `POST` | `/api/admin/auth/logout` | Logout admin | Authenticated admin | Invalidate session Laravel dan rotasi token session bila relevan |
| `POST` | `/api/admin/auth/change-password` | Ubah password akun sendiri | Authenticated admin | Verifikasi password lama atau step-up auth |
| `POST` | `/api/admin/auth/refresh` | Refresh access token | Authenticated admin | Hanya jika model token dipakai |

### Kontrak authorization

- `GET /api/admin/auth/me` sebaiknya mengembalikan `admin_id`, `name`, `email`, `roles`, `permissions`, dan status akun.
- Session auth admin saat ini sebaiknya mengikuti guard dan middleware Laravel Breeze, sedangkan role/permission berasal dari Spatie Laravel Permission.
- Permission harus dievaluasi di backend per endpoint dan per aksi.
- Aksi self-escalation wajib ditolak, termasuk perubahan role atau permission akun sendiri.
- Route superadmin-only wajib ditegakkan eksplisit di backend, bukan hanya di UI.

## 5. API contract for dashboard

| Method | Path | Purpose | Permission | Catatan payload penting |
| --- | --- | --- | --- | --- |
| `GET` | `/api/admin/dashboard/summary` | Mengambil KPI operasional utama | `dashboard.read` | Data harus sesuai scope role |
| `GET` | `/api/admin/dashboard/alerts` | Mengambil alert operasional | `dashboard.read` | Jangan bocorkan alert sensitif ke role tanpa izin |
| `GET` | `/api/admin/dashboard/widgets` | Memuat widget dan shortcut sesuai role | `dashboard.read` | Backend memfilter widget aktif |

### Struktur `summary` minimum

- `total_users`
- `payments_pending`
- `payments_paid_today`
- `active_token_packages`
- `published_tests`
- `attempts_in_progress`
- `attempts_problematic`

## 6. API contract for users

| Method | Path | Purpose | Permission | Catatan payload penting |
| --- | --- | --- | --- | --- |
| `GET` | `/api/admin/users` | List user dengan search, filter, sort, pagination | `users.read` | Whitelist `status`, `role`, `registered_from`, `sort_by` |
| `GET` | `/api/admin/users/{userId}` | Detail user | `users.read_detail` | Ringkasan payment, token, attempt, report bersifat read-only |
| `POST` | `/api/admin/users` | Create user atau admin internal | `users.write` | Pembuatan admin baru sebaiknya superadmin-only |
| `PATCH` | `/api/admin/users/{userId}` | Update profil operasional | `users.write` | Pisahkan dari perubahan role dan status sensitif |
| `PATCH` | `/api/admin/users/{userId}/status` | Ubah status akun | `users.status_update` | Wajib `status` baru dan `reason` untuk status sensitif |
| `PATCH` | `/api/admin/users/{userId}/role` | Ubah role admin internal | `users.role_update` | Superadmin-only, self-update dilarang |
| `POST` | `/api/admin/users/{userId}/reset-password` | Trigger reset password admin internal | `users.password_reset` | Superadmin-only, wajib `reason` atau tiket |
| `GET` | `/api/admin/users/{userId}/audit` | Lihat audit perubahan user | `users.audit_read` | Batasi field sensitif sesuai role |

### Payload sensitif minimum

- Perubahan status: `status`, `reason`, `reference_case` opsional.
- Perubahan role: `role`, `reason`, `reference_case` opsional.
- Reset password: `reason`, `delivery_channel` opsional, `reference_case`.

### Aturan penting

- Email harus unik.
- Hard delete tidak disarankan untuk user yang sudah punya histori.
- Detail user tidak boleh menjadi pintu belakang untuk bypass permission modul lain.

## 7. API contract for token packages

| Method | Path | Purpose | Permission | Catatan payload penting |
| --- | --- | --- | --- | --- |
| `GET` | `/api/admin/token-packages` | List token package | `token_packages.read` | Filter `status`, `is_active_for_purchase`, `keyword` |
| `GET` | `/api/admin/token-packages/{packageId}` | Detail package | `token_packages.read_detail` | Tampilkan metadata harga aktif dan histori audit ringkas |
| `POST` | `/api/admin/token-packages` | Create package baru | `token_packages.create` | `code`, `name`, `token_amount`, `price_amount`, `price_currency`, `status` |
| `PATCH` | `/api/admin/token-packages/{packageId}` | Update metadata package | `token_packages.update` | Edit umum dipisah dari update harga sensitif |
| `PATCH` | `/api/admin/token-packages/{packageId}/price` | Update harga aktif | `token_packages.price_update` | Wajib `price_amount`, opsional `reason` |
| `PATCH` | `/api/admin/token-packages/{packageId}/status` | Activate atau deactivate package | `token_packages.status_update` | Wajib `status`, `reason` bila SOP mewajibkan |
| `POST` | `/api/admin/token-packages/{packageId}/archive` | Archive package | `token_packages.archive` | Simpan `actor`, `reason`, audit lengkap |

### Aturan penting

- Package nonaktif tidak boleh dijual baru.
- Snapshot transaksi lama tidak boleh berubah saat harga atau token package diubah.
- Jika perubahan bisnis terlalu besar, lebih aman membuat package baru daripada overwrite package lama.

## 8. API contract for payments

| Method | Path | Purpose | Permission | Catatan payload penting |
| --- | --- | --- | --- | --- |
| `GET` | `/api/admin/payments` | List payment | `payments.read` | Filter `status`, `provider`, `date_range`, `keyword` |
| `GET` | `/api/admin/payments/{paymentId}` | Detail payment | `payments.detail.read` atau `payments.read_detail` | Tampilkan snapshot transaksi, callback history ringkas, token effect |
| `POST` | `/api/admin/payments/{paymentId}/verify` | Recheck atau verify status internal | `payments.verify` | Tidak menggantikan webhook gateway |
| `GET` | `/api/admin/payments/{paymentId}/callback-history` | Lihat histori callback | `payments.callback_history.read` atau `payments.read_detail` | Payload mentah harus disanitasi |
| `POST` | `/api/admin/payments/{paymentId}/manual-mark-paid` | Tandai payment paid secara manual | `payments.manual_mark_paid` | Superadmin-only, wajib `reason`, `reference_case`, audit lengkap |
| `POST` | `/api/admin/payments/{paymentId}/cancel` | Batalkan payment sesuai SOP | `payments.cancel` | Wajib alasan jika berdampak finansial |

### Payload aksi sensitif minimum

```json
{
  "reason": "Bukti transfer manual sudah diverifikasi finance",
  "reference_case": "FIN-2026-041",
  "notes": "Token belum pernah dikreditkan sebelumnya"
}
```

### Aturan penting

- Callback gateway harus signature-verified dan idempotent.
- `manual mark as paid` wajib melalui transaksi database yang juga membuat token transaction bila perlu.
- Token credit tidak boleh dilakukan dengan update saldo langsung tanpa ledger.

## 9. API contract for question bank

| Method | Path | Purpose | Permission | Catatan payload penting |
| --- | --- | --- | --- | --- |
| `GET` | `/api/admin/question-bank/categories` | List kategori | `question_bank.read` atau `questions.read` | Dipakai sebagai lookup |
| `POST` | `/api/admin/question-bank/categories` | Create kategori | `question_bank.write` atau `questions.write` | Nama kategori harus valid dan unik sesuai scope |
| `GET` | `/api/admin/question-bank/questions` | List soal | `questions.read` | Filter `status`, `category_id`, `question_type`, `keyword` |
| `GET` | `/api/admin/question-bank/questions/{questionId}` | Detail soal | `questions.read_detail` | Dapat memuat versi, metadata publish, dan histori ringkas |
| `POST` | `/api/admin/question-bank/questions` | Create draft soal | `questions.create` atau `question_bank.write` | Wajib `category_id`, `question_type`, `question_text`, schema jawaban |
| `PATCH` | `/api/admin/question-bank/questions/{questionId}` | Update soal | `questions.update` | Soal published sebaiknya versioned, bukan overwrite |
| `POST` | `/api/admin/question-bank/questions/{questionId}/publish` | Publish soal | `questions.publish` | Validasi answer key dan kelengkapan draft |
| `POST` | `/api/admin/question-bank/questions/{questionId}/unpublish` | Unpublish soal | `questions.unpublish` | Wajib cek relasi ke test published |
| `POST` | `/api/admin/question-bank/questions/{questionId}/archive` | Archive atau nonaktifkan soal | `questions.archive` | Tidak boleh merusak histori attempt |

### Aturan penting

- `answer_key` dan `scoring_rule` adalah field sensitif.
- Perubahan answer key pada soal published wajib dianggap sensitif dan sebaiknya membuat versi baru.
- Soal yang pernah dipakai attempt tidak boleh dihapus keras.

## 10. API contract for test management

| Method | Path | Purpose | Permission | Catatan payload penting |
| --- | --- | --- | --- | --- |
| `GET` | `/api/admin/tests` | List test | `tests.read` | Filter `status`, `category`, `publish_state`, `keyword` |
| `GET` | `/api/admin/tests/{testId}` | Detail test | `tests.read_detail` | Tampilkan metadata, assignment soal, versi, audit ringkas |
| `POST` | `/api/admin/tests` | Create draft test | `tests.create` atau `tests.write` | `title`, `test_code`, `duration_minutes`, `scoring_rule` |
| `PATCH` | `/api/admin/tests/{testId}` | Update draft test | `tests.update` atau `tests.write` | Perubahan scoring rule wajib diaudit |
| `POST` | `/api/admin/tests/{testId}/assign-questions` | Assign soal ke draft test | `tests.questions.assign` | Payload berisi daftar `question_version_id`, `order_no`, `section_name` opsional |
| `POST` | `/api/admin/tests/{testId}/publish` | Publish test | `tests.publish` | Validasi draft lengkap dan daftar soal valid |
| `POST` | `/api/admin/tests/{testId}/unpublish` | Unpublish test | `tests.unpublish` | Wajib alasan dan validasi bahwa policy mengizinkan |
| `POST` | `/api/admin/tests/{testId}/clone` | Clone test | `tests.write` | Disarankan untuk revisi aman |
| `POST` | `/api/admin/tests/{testId}/deactivate` | Nonaktifkan test | `tests.deactivate` | Menjaga histori tetap utuh |

### Contoh payload assign questions

```json
{
  "items": [
    {
      "question_version_id": "qv_001",
      "order_no": 1,
      "section_name": "Logika"
    }
  ]
}
```

### Aturan penting

- Test published yang sudah dipakai attempt tidak boleh dimutasi sembarangan.
- Revisi signifikan wajib memakai versioning atau clone.
- Publish atau unpublish adalah aksi yang wajib diaudit penuh.

## 11. API contract for attempts/results/reports

| Method | Path | Purpose | Permission | Catatan payload penting |
| --- | --- | --- | --- | --- |
| `GET` | `/api/admin/attempts` | List attempt | `attempts.read` | Filter `status`, `test_id`, `date_range`, `keyword` |
| `GET` | `/api/admin/attempts/{attemptId}` | Detail attempt | `attempts.read_detail` | Hanya read-only terhadap histori peserta |
| `POST` | `/api/admin/attempts/{attemptId}/force-submit` | Force submit attempt bermasalah | `attempts.force_submit` | Sensitif, wajib `reason`, `reference_case`, audit penuh |
| `GET` | `/api/admin/results` | List result | `results.read` | Filter `status`, `test_id`, `graded_range` |
| `GET` | `/api/admin/results/{resultId}` | Detail result | `results.read_detail` | Tampilkan `final_score`, score breakdown, scoring version |
| `POST` | `/api/admin/results/{resultId}/recalculate` | Recalculate result | `results.recalculate` | Sensitif, jangan overwrite histori tanpa jejak |
| `GET` | `/api/admin/reports` | List report AI dan PDF | `reports.read` | Filter `report_type`, `status`, `date_range` |
| `GET` | `/api/admin/reports/{reportId}` | Detail report | `reports.read_detail` | PDF harus terkait snapshot result |
| `POST` | `/api/admin/reports/generate` | Trigger generate report | `reports.generate` atau `reports.regenerate_pdf` | Sebaiknya async |
| `POST` | `/api/admin/reports/{reportId}/retry` | Retry report gagal | `reports.retry_failed_job` | Simpan actor dan alasan retry bila relevan |

### Aturan penting

- Final score tidak boleh editable langsung dari UI umum.
- Koreksi sensitif, jika diaktifkan, wajib menyimpan `before`, `after`, `actor`, `reason`, dan `reference_case`.
- Attempt historis tidak boleh rusak walau test atau bank soal sudah berubah.

## 12. API contract for exports and audit logs

| Method | Path | Purpose | Permission | Catatan payload penting |
| --- | --- | --- | --- | --- |
| `GET` | `/api/admin/exports` | List export request | `exports.read` atau `exports.read_all` | Actor hanya boleh lihat miliknya kecuali punya izin global |
| `POST` | `/api/admin/exports` | Request export baru | `exports.request` | Wajib validasi permission modul sumber dan sensitivitas data |
| `GET` | `/api/admin/exports/{exportRequestId}` | Detail export request | `exports.read` | Tampilkan status job, file metadata, expiry |
| `POST` | `/api/admin/exports/{exportRequestId}/download` | Download export | `exports.download` | `exports.download_sensitive` untuk file sensitif |
| `GET` | `/api/admin/audit-logs` | List audit log | `audit_logs.read` | Filter `actor`, `action`, `target_type`, `target_id`, `date_range` |
| `GET` | `/api/admin/audit-logs/{auditLogId}` | Detail event audit | `audit_logs.read` | Payload sensitif harus disanitasi |
| `GET` | `/api/admin/audit-logs/trace` | Trace aksi sensitif lintas modul | `audit_logs.trace_sensitive_actions` | Superadmin-only untuk investigasi sensitif |

### Payload request export minimum

```json
{
  "type": "payments",
  "sensitivity": "MEDIUM",
  "filters": {
    "status": ["PAID"],
    "date_from": "2026-04-01",
    "date_to": "2026-04-24"
  },
  "reason": "Rekonsiliasi bulanan finance"
}
```

### Aturan penting

- Export sensitif wajib meminta `reason`.
- Download file sensitif wajib dicatat terpisah dari request export.
- Audit log bersifat append-only dan tidak boleh diubah admin operasional.

## 13. Error contract and validation format

### Response error yang disarankan

```json
{
  "success": false,
  "message": "Validation failed",
  "data": null,
  "meta": {
    "request_id": "req_01HXYZ...",
    "timestamp": "2026-04-24T20:08:36+07:00"
  },
  "errors": {
    "code": "VALIDATION_ERROR",
    "fields": {
      "reason": ["Reason wajib diisi untuk aksi sensitif"],
      "status": ["Status transition tidak valid"]
    }
  }
}
```

### Mapping status code minimum

- `400 Bad Request` untuk payload format salah atau query parameter tidak valid secara struktur.
- `401 Unauthorized` untuk session atau token admin tidak valid.
- `403 Forbidden` untuk actor yang terautentikasi tetapi tidak memiliki permission.
- `404 Not Found` untuk resource tidak ditemukan atau masking resource sensitif bila diperlukan.
- `409 Conflict` untuk transisi state yang tidak valid, misalnya publish test yang belum lengkap.
- `422 Unprocessable Entity` untuk validasi bisnis atau field gagal.
- `429 Too Many Requests` untuk login dan aksi sensitif berisiko tinggi.
- `500 Internal Server Error` untuk kegagalan tak terduga tanpa membocorkan detail internal.

### Format validasi

- `errors.code` wajib stabil dan mudah dipetakan di frontend.
- `errors.fields` memuat error per field bila ada.
- Untuk aksi write atau sensitive, `meta.request_id` sangat disarankan selalu ada.

## 14. Security notes

- Semua endpoint `/api/admin/*` non-publik wajib dilindungi middleware autentikasi admin.
- Fondasi implementasi saat ini mengutamakan session-based auth Laravel Breeze untuk admin panel Blade kustom, bukan token API sebagai default.
- Semua endpoint wajib memeriksa status akun admin seperti `ACTIVE` sebelum mengizinkan akses.
- Role dan permission harus dibaca dari Spatie Laravel Permission, bukan dari kolom role kustom yang berdiri sendiri.
- Backend authorization mandatory untuk semua read, detail, write, export, dan sensitive action.
- Rate limit wajib pada login, reset password, manual mark as paid, force submit, dan download export sensitif.
- Aksi sensitif sebaiknya memakai step-up authentication atau konfirmasi ulang password.
- Payload callback payment harus diverifikasi signature dan dicek idempotency-nya.
- File export tidak boleh berada di lokasi publik tanpa kontrol akses.
- Audit log untuk aksi sensitif harus mencatat percobaan gagal maupun sukses bila policy keamanan mengharuskan.

## 15. Checklist implementasi API

- Gunakan namespace tetap `/api/admin`.
- Terapkan response envelope admin yang konsisten pada semua endpoint.
- Definisikan registry permission berbasis aksi per modul dan sinkronkan ke permission Spatie.
- Gunakan middleware/session Laravel Breeze sebagai fondasi autentikasi admin untuk flow Blade kustom.
- Pastikan backend authorization diterapkan pada setiap endpoint, termasuk endpoint detail dan export.
- Pisahkan endpoint `read`, `write`, dan `sensitive`; jangan gunakan handler generik yang terlalu permisif.
- Wajibkan `reason` untuk `manual mark as paid`, perubahan role, reset password admin, force submit, export sensitif, dan recalculation sensitif.
- Simpan audit `actor`, `target`, `action`, `before`, `after`, `reason`, `reference_case`, dan `timestamp` untuk aksi sensitif.
- Lindungi self-escalation: actor tidak boleh mengubah role atau permission dirinya sendiri.
- Jaga integritas histori payment, token transaction, attempt, result, report, dan audit log.
- Gunakan whitelist pada filter, sort, field export, dan field selectable lainnya.
- Terapkan idempotency untuk callback payment dan aksi manual yang berpotensi dipanggil ulang.
- Siapkan test authorization minimal untuk superadmin, admin operasional, dan actor tanpa izin.

## 16. Kesimpulan

- Kontrak API admin Sentosaku Academy harus mengikuti workflow operasional, minimum privilege, dan auditability sebagai fondasi implementasi.
- Konsistensi endpoint, permission, response envelope, dan error format akan mempercepat backend, frontend admin, dan QA bekerja pada acuan yang sama.
- Backend authorization wajib menjadi source of truth untuk seluruh modul admin.
- Aksi sensitif seperti perubahan role, reset password admin, manual mark as paid, export sensitif, dan koreksi hasil wajib memiliki `actor`, `reason`, dan audit lengkap.
