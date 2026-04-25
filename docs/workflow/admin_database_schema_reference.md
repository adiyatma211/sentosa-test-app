# Sentosaku Academy — Admin Database Schema Reference

## 1. Tujuan dokumen

- Menjadi referensi schema database admin Sentosaku Academy yang implementatif, konsisten, dan aman untuk backend, frontend admin, QA, dan operasional.
- Menetapkan struktur entitas inti, relasi utama, aturan mutasi data, dan guardrail historis agar data admin dapat diaudit end-to-end.
- Menjaga agar perubahan pada area sensitif seperti akses admin, payment, token, question bank, test, result, export, dan audit tidak merusak histori.
- Menekankan bahwa seluruh aksi manual sensitif harus dapat ditelusuri melalui actor, target, reason, before, after, timestamp, dan reference kasus bila ada.

## 2. Prinsip desain schema admin

- Prioritaskan auditability, historical safety, dan traceability di atas kemudahan mutasi langsung.
- Bedakan record mutable dan immutable secara eksplisit.
- Record mutable dipakai untuk state operasional saat ini, misalnya `users`, tabel role/permission Spatie, `token_packages`, atau draft entity.
- Record immutable dipakai untuk ledger, snapshot, callback log, versi published, hasil final, dan audit trail, misalnya `token_transactions`, `payment_callbacks`, `question_versions`, `test_versions`, `result_snapshots`, dan `audit_logs`.
- Entitas yang pernah memengaruhi transaksi, scoring, report, atau jejak audit tidak boleh dihapus keras pada operasi normal.
- Perubahan sensitif tidak boleh overwrite histori. Gunakan versioning, snapshot, atau append-only record.
- Aksi manual sensitif seperti `manual mark as paid`, reset password admin, token adjustment, koreksi result, dan download export sensitif wajib memiliki record audit yang lengkap.
- Gunakan `created_at`, `created_by`, `updated_at`, `updated_by` pada entitas mutable, dan `created_at` plus actor fields pada entitas append-only.
- Gunakan soft delete atau status lifecycle untuk data operasional yang perlu dipensiunkan tanpa menghilangkan histori.
- Final state harus dilindungi oleh rule transisi yang eksplisit dan validasi backend.

## 3. Daftar entitas inti admin

- `users`
- `roles`
- `permissions`
- `model_has_roles`
- `model_has_permissions`
- `role_has_permissions`
- `user_status_histories`
- `password_reset_requests`
- `token_packages`
- `token_package_price_histories` opsional bila histori harga ingin dipisah
- `payments`
- `payment_callbacks`
- `payment_status_histories`
- `token_transactions`
- `token_adjustment_requests` opsional bila aksi manual dipisah dari ledger
- `question_roots`
- `question_versions`
- `question_version_options`
- `question_status_histories`
- `tests`
- `test_versions`
- `test_version_questions`
- `test_status_histories`
- `attempts`
- `attempt_answers`
- `results`
- `result_score_details`
- `reports`
- `report_artifacts`
- `export_requests`
- `export_files`
- `audit_logs`

## 4. Schema reference for admins/users access control

### Tujuan

- Memisahkan identitas user, status akun, role admin, permission, dan histori aksi akses secara aman dengan fondasi Laravel Breeze untuk auth/session dan Spatie Laravel Permission untuk role/permission.

### Tabel minimum yang disarankan

#### `users`

- `id`
- `email` unik
- `full_name`
- `phone` opsional
- `password`
- `remember_token`
- `status` misalnya `ACTIVE`, `INACTIVE`, `SUSPENDED`, `LOCKED`, `DELETED_SOFT`
- `last_login_at` opsional
- `created_at`
- `created_by` opsional untuk provisioning admin
- `updated_at`
- `updated_by`

#### `roles`

- `id`
- `name` unik dan stabil
- `guard_name`
- `created_at`
- `updated_at`

#### `permissions`

- `id`
- `name` unik dengan format `module.action`
- `guard_name`
- `created_at`
- `updated_at`

#### `model_has_roles`

- `role_id`
- `model_type`
- `model_id`

#### `model_has_permissions`

- `permission_id`
- `model_type`
- `model_id`

#### `role_has_permissions`

- `permission_id`
- `role_id`

#### `user_status_histories`

- `id`
- `user_id`
- `before_status`
- `after_status`
- `reason`
- `reference_type` opsional
- `reference_id` opsional
- `changed_by`
- `created_at`

#### `password_reset_requests`

- `id`
- `user_id`
- `token_hash`
- `requested_by` nullable untuk self-service
- `request_source`
- `expires_at`
- `used_at` opsional
- `status`
- `created_at`

### Aturan desain

- `users` adalah record mutable untuk state akun saat ini.
- `user_status_histories` dan `password_reset_requests` bersifat append-only.
- Perubahan role admin sebaiknya masuk audit log dengan `before_data` dan `after_data`, walau assignment role disimpan melalui relasi Spatie.
- Hindari kolom `users.role_type` atau tabel role kustom terpisah bila fondasi saat ini sudah memakai Spatie Laravel Permission.
- Password reset tidak boleh menyimpan token mentah; simpan `token_hash` dan metadata expiry.
- Larang self-escalation di level service dan catat percobaan yang ditolak pada `audit_logs`.

## 5. Schema reference for token packages and token transactions

### `token_packages`

- `id`
- `code` unik
- `name`
- `description` opsional
- `token_amount`
- `bonus_token_amount` default `0`
- `price_amount`
- `currency_code`
- `status` misalnya `DRAFT`, `ACTIVE`, `INACTIVE`, `ARCHIVED`
- `is_active_for_purchase`
- `display_order` opsional
- `created_at`
- `created_by`
- `updated_at`
- `updated_by`

### `token_package_price_histories` opsional

- `id`
- `token_package_id`
- `before_price_amount`
- `after_price_amount`
- `currency_code`
- `reason`
- `changed_by`
- `created_at`

### `token_transactions`

- `id`
- `user_id`
- `transaction_type` misalnya `CREDIT_PURCHASE`, `DEBIT_TEST`, `DEBIT_REPORT`, `ADJUSTMENT_MANUAL`, `REVERSAL`
- `amount`
- `balance_before`
- `balance_after`
- `source_type` misalnya `PAYMENT`, `ATTEMPT`, `REPORT`, `ADMIN_ACTION`
- `source_id`
- `package_id` opsional
- `package_name_snapshot` opsional
- `token_amount_snapshot` opsional
- `price_amount_snapshot` opsional
- `currency_snapshot` opsional
- `idempotency_key` opsional tapi sangat disarankan
- `description` opsional
- `reason` wajib untuk adjustment manual
- `created_by` nullable untuk proses sistem
- `created_at`

### Aturan desain

- `token_packages` mutable, tetapi transaksi lama wajib memakai snapshot harga dan kuantitas token saat sumber transaksi tercipta.
- `token_transactions` adalah ledger append-only dan tidak boleh diedit atau dihapus dalam operasi normal.
- Saldo token user sebaiknya dihitung dari ledger atau dari tabel ringkasan yang direkonsiliasi, bukan dari mutasi bebas tanpa jejak.
- Semua adjustment manual harus menghasilkan record `token_transactions` baru, bukan update angka saldo secara langsung.
- Aksi manual sensitif pada token harus menyimpan `reason`, `created_by`, dan reference kasus yang dapat ditelusuri di audit.

## 6. Schema reference for payments and payment callbacks/logs

### `payments`

- `id`
- `order_id` unik
- `invoice_no` opsional namun disarankan unik
- `user_id`
- `package_id` opsional
- `package_code_snapshot`
- `package_name_snapshot`
- `token_amount_snapshot`
- `price_amount_snapshot`
- `currency_snapshot`
- `gateway_provider`
- `payment_channel`
- `external_reference` opsional
- `amount_due`
- `amount_paid` opsional
- `status` misalnya `PENDING`, `WAITING_CALLBACK`, `PAID`, `FAILED`, `EXPIRED`, `CANCELLED`, `REFUNDED`
- `paid_at` opsional
- `expired_at` opsional
- `manual_action_flag` default `false`
- `manual_action_reason` opsional
- `manual_action_by` opsional
- `created_at`
- `updated_at`

### `payment_callbacks`

- `id`
- `payment_id`
- `provider_event_id` opsional namun sebaiknya unik per provider
- `provider_name`
- `event_type`
- `signature_verification_status`
- `http_status_received` opsional
- `payload_raw` atau `payload_json`
- `payload_hash`
- `is_duplicate_event`
- `processed_at` opsional
- `processing_result`
- `created_at`

### `payment_status_histories`

- `id`
- `payment_id`
- `before_status`
- `after_status`
- `change_source` misalnya `CALLBACK`, `MANUAL_ADMIN`, `SYSTEM_RECONCILIATION`
- `reason`
- `changed_by` nullable untuk sistem
- `reference_id` opsional
- `created_at`

### Aturan desain

- `payments` mutable untuk state operasional terakhir, tetapi snapshot order harus disimpan langsung di record payment.
- `payment_callbacks` append-only untuk kebutuhan forensik dan idempotency.
- Callback ulang tidak boleh menggandakan efek token; gunakan `provider_event_id` atau fingerprint unik.
- Saat status final sukses diterapkan, pembuatan `token_transactions` harus terjadi dalam boundary transaksi yang konsisten.
- `manual mark as paid` wajib mengisi `manual_action_flag`, `manual_action_reason`, `manual_action_by`, histori status, dan audit log.
- Payload callback mentah boleh disimpan untuk investigasi, tetapi aksesnya harus dibatasi karena mengandung data sensitif.

## 7. Schema reference for question bank and question versioning

### Strategi entitas

- Gunakan identitas logis terpisah dari versi konten.
- `question_roots` menyimpan identitas soal lintas versi.
- `question_versions` menyimpan konten versioned yang dapat dipublish dan dipertahankan untuk histori.

### `question_roots`

- `id`
- `question_code` unik dan stabil
- `category_id`
- `current_version_id` opsional
- `status` ringkas level root bila dibutuhkan
- `created_at`
- `created_by`
- `updated_at`
- `updated_by`

### `question_versions`

- `id`
- `question_root_id`
- `version_no`
- `question_type`
- `question_text`
- `answer_key`
- `scoring_rule`
- `difficulty_level` opsional
- `status` misalnya `DRAFT`, `PUBLISHED`, `UNPUBLISHED`, `INACTIVE`, `ARCHIVED`
- `is_latest_version`
- `published_at` opsional
- `published_by` opsional
- `created_at`
- `created_by`
- `updated_at`
- `updated_by`
- unique constraint pada `question_root_id + version_no`

### `question_version_options`

- `id`
- `question_version_id`
- `option_key`
- `option_text`
- `order_no`
- `is_active`

### `question_status_histories`

- `id`
- `question_version_id`
- `before_status`
- `after_status`
- `reason`
- `changed_by`
- `created_at`

### Aturan desain

- Draft version boleh mutable in-place selama belum pernah published.
- Version yang sudah `PUBLISHED` harus diperlakukan immutable untuk konten inti seperti `question_text`, `options`, `answer_key`, dan `scoring_rule`.
- Revisi atas soal published harus membuat `question_versions` baru.
- `answer_key` dan `scoring_rule` adalah field sensitif dan semua perubahannya wajib diaudit.
- Attempt dan test version harus mereferensikan `question_version_id`, bukan hanya root question, agar histori tetap aman.
- Jika diperlukan immutability lebih ketat, simpan juga snapshot soal pada `attempt_answers` atau `test_version_questions`.

## 8. Schema reference for test management and test versioning

### Strategi entitas

- Pisahkan test sebagai identitas logis dengan versi test yang merepresentasikan konfigurasi yang dipakai peserta.
- Perubahan signifikan pada test published tidak boleh overwrite versi lama.

### `tests`

- `id`
- `test_code` unik dan stabil
- `title`
- `category_id` opsional
- `status` ringkas level root bila dipakai
- `current_version_id` opsional
- `created_at`
- `created_by`
- `updated_at`
- `updated_by`

### `test_versions`

- `id`
- `test_id`
- `version_no`
- `title_snapshot`
- `description`
- `duration_minutes`
- `scoring_rule`
- `passing_score` opsional
- `total_questions`
- `status` misalnya `DRAFT`, `PUBLISHED`, `UNPUBLISHED`, `INACTIVE`, `ARCHIVED`
- `is_latest_version`
- `published_at` opsional
- `published_by` opsional
- `created_at`
- `created_by`
- `updated_at`
- `updated_by`
- unique constraint pada `test_id + version_no`

### `test_version_questions`

- `id`
- `test_version_id`
- `question_version_id`
- `order_no`
- `section_name` opsional
- `question_weight` opsional
- `question_text_snapshot` opsional
- `answer_key_snapshot` opsional bila scoring offline membutuhkan snapshot penuh
- unique constraint pada `test_version_id + order_no`

### `test_status_histories`

- `id`
- `test_version_id`
- `before_status`
- `after_status`
- `reason`
- `changed_by`
- `created_at`

### Aturan desain

- Draft test version dapat diedit in-place selama belum pernah published dan belum dipakai attempt.
- Test version published harus immutable untuk field inti seperti durasi, scoring rule, dan komposisi soal.
- Revisi signifikan seperti perubahan soal, urutan soal, atau scoring rule harus membuat versi baru.
- `test_version_questions` sebaiknya mengunci `question_version_id` tertentu agar komposisi test historis dapat direkonstruksi secara presisi.
- Jika test version sudah dipakai attempt, jangan pernah memutasi relasi soal secara diam-diam.

## 9. Schema reference for attempts, results, reports

### `attempts`

- `id`
- `user_id`
- `test_id`
- `test_version_id`
- `status` misalnya `NOT_STARTED`, `IN_PROGRESS`, `SUBMITTED`, `AUTO_SUBMITTED`, `EXPIRED`, `INVALIDATED`
- `started_at`
- `submitted_at` opsional
- `auto_submitted_at` opsional
- `duration_seconds`
- `source_submit_type` opsional
- `invalidated_reason` opsional
- `created_at`
- `updated_at`

### `attempt_answers`

- `id`
- `attempt_id`
- `question_version_id`
- `question_order_no`
- `answer_payload`
- `question_text_snapshot` opsional namun disarankan
- `options_snapshot` opsional
- `answer_key_snapshot` opsional untuk kebutuhan grading historis yang ketat
- `answered_at` opsional
- unique constraint pada `attempt_id + question_order_no`

### `results`

- `id`
- `attempt_id` unik
- `user_id`
- `test_id`
- `test_version_id`
- `status` misalnya `PENDING_GRADING`, `PROCESSING`, `FINAL`, `CORRECTED`, `INVALIDATED`
- `final_score`
- `passing_status` opsional
- `scoring_version`
- `graded_at` opsional
- `corrected_at` opsional
- `corrected_by` opsional
- `correction_reason` opsional
- `created_at`
- `updated_at`

### `result_score_details`

- `id`
- `result_id`
- `dimension_code` atau `section_code`
- `score_value`
- `max_score`
- `calculation_snapshot`
- `created_at`

### `reports`

- `id`
- `result_id`
- `report_type` misalnya `AI`, `PDF`
- `status` misalnya `QUEUED`, `PROCESSING`, `COMPLETED`, `FAILED`, `CANCELLED`, `EXPIRED`
- `generator_version`
- `template_version` opsional
- `requested_by` nullable untuk sistem
- `requested_at`
- `completed_at` opsional
- `failed_reason` opsional
- `created_at`
- `updated_at`

### `report_artifacts`

- `id`
- `report_id`
- `artifact_type` misalnya `PDF_FILE`, `AI_SUMMARY_JSON`
- `storage_key`
- `file_checksum` opsional
- `file_version`
- `result_snapshot_hash` opsional
- `expires_at` opsional
- `created_at`

### Aturan desain

- `attempts` mutable hanya selama proses pengerjaan; setelah final state, mutasi harus sangat terbatas dan diaudit.
- `attempt_answers` sebaiknya diperlakukan immutable setelah attempt final.
- `results` bersifat semi-mutable: status dapat bergerak dari proses ke final, tetapi koreksi final harus melalui workflow sensitif dan tetap mempertahankan histori.
- Bila koreksi result diizinkan, simpan before dan after di `audit_logs`, serta jangan hapus jejak nilai lama.
- `reports` dan `report_artifacts` harus berbasis snapshot result yang stabil, bukan query dinamis yang berubah mengikuti master data terbaru.
- Regenerate PDF sebaiknya membuat artifact baru atau record report baru, bukan menimpa file lama tanpa histori.

## 10. Schema reference for exports and audit logs

### `export_requests`

- `id`
- `requested_by`
- `export_type`
- `sensitivity_level` misalnya `LOW`, `MEDIUM`, `HIGH`
- `filter_payload`
- `column_profile_code`
- `reason` wajib untuk request sensitif
- `status` misalnya `REQUESTED`, `QUEUED`, `PROCESSING`, `COMPLETED`, `FAILED`, `EXPIRED`, `CANCELLED`
- `estimated_rows` opsional
- `requested_at`
- `completed_at` opsional
- `failed_reason` opsional
- `created_at`
- `updated_at`

### `export_files`

- `id`
- `export_request_id`
- `storage_key`
- `file_name`
- `file_format`
- `file_size_bytes`
- `file_checksum` opsional
- `download_count`
- `expires_at`
- `last_downloaded_at` opsional
- `created_at`

### `audit_logs`

- `id`
- `actor_id` nullable untuk sistem
- `actor_role` opsional
- `action`
- `module_name`
- `target_type`
- `target_id`
- `reference_type` opsional
- `reference_id` opsional
- `status` misalnya `SUCCESS`, `DENIED`, `FAILED`
- `reason` opsional namun wajib untuk aksi sensitif manual
- `before_data` opsional
- `after_data` opsional
- `metadata_json` opsional
- `ip_address` opsional
- `user_agent` opsional
- `created_at`

### Aturan desain

- `export_requests`, `export_files`, dan `audit_logs` harus append-friendly dan tidak boleh menjadi tempat overwrite histori.
- Download file export sensitif harus memunculkan event audit terpisah dari request export.
- `audit_logs` harus cukup kaya untuk melacak siapa melakukan apa, kepada siapa, kapan, dari mana, dan perubahan apa yang terjadi.
- Upaya yang ditolak seperti self-escalation atau akses data sensitif tanpa izin tetap perlu tercatat.
- Jika payload audit sangat besar, simpan versi tersanitasi di log utama dan payload mentah di storage aman terpisah bila benar-benar dibutuhkan.

## 11. Relasi utama antar entitas

- `users` 1:N `user_status_histories`
- `roles` N:N `permissions` melalui `role_has_permissions`
- `users` N:N `roles` melalui `model_has_roles`
- `users` N:N `permissions` melalui `model_has_permissions` bila direct permission dipakai
- `users` 1:N `password_reset_requests`
- `users` 1:N `payments`
- `payments` 1:N `payment_callbacks`
- `payments` 1:N `payment_status_histories`
- `users` 1:N `token_transactions`
- `token_packages` 1:N `payments`
- `token_packages` 1:N `token_transactions` opsional via snapshot plus foreign key
- `question_roots` 1:N `question_versions`
- `question_versions` 1:N `question_version_options`
- `tests` 1:N `test_versions`
- `test_versions` 1:N `test_version_questions`
- `question_versions` 1:N `test_version_questions`
- `users` 1:N `attempts`
- `test_versions` 1:N `attempts`
- `attempts` 1:N `attempt_answers`
- `attempts` 1:1 `results`
- `results` 1:N `result_score_details`
- `results` 1:N `reports`
- `reports` 1:N `report_artifacts`
- `users` 1:N `export_requests`
- `export_requests` 1:N `export_files`
- `users` 1:N `audit_logs` melalui `actor_id`

### Catatan relasi

- Untuk historical safety, foreign key penting tetap dijaga, tetapi snapshot tetap wajib untuk data yang dapat berubah di masa depan.
- Jangan mengandalkan join ke entitas mutable sebagai satu-satunya cara membaca histori finansial, scoring, atau report.
- Bila suatu entitas dapat diarsipkan atau dinonaktifkan, relasi historis harus tetap valid dan dapat dibaca.

## 12. Indexing dan performance notes

- Tambahkan index unik pada identifier bisnis seperti `users.email`, `token_packages.code`, `payments.order_id`, `tests.test_code`, dan `question_roots.question_code`.
- Tambahkan composite index untuk query admin paling sering, misalnya `payments(status, created_at)`, `payments(user_id, created_at)`, `token_transactions(user_id, created_at)`, `attempts(user_id, started_at)`, `reports(status, created_at)`, dan `audit_logs(module_name, created_at)`.
- Tambahkan index pada foreign key yang dipakai untuk detail view dan histori, seperti `payment_callbacks(payment_id, created_at)` dan `test_version_questions(test_version_id, order_no)`.
- Tambahkan index pada field pencarian operasional seperti `external_reference`, `provider_event_id`, `reference_id`, dan `target_id` bila sering dipakai investigasi.
- Untuk `audit_logs` dan `payment_callbacks`, pertimbangkan partisi berbasis waktu saat volume mulai besar.
- Gunakan pagination deterministic pada list admin dan hindari query list yang menghitung agregat berat secara real-time tanpa kebutuhan.
- Bila menggunakan denormalized summary seperti saldo token aktif atau total question count, pastikan sumber aslinya tetap ledger atau tabel versioned yang dapat direkonsiliasi.

## 13. Data integrity rules

- Final state seperti payment `PAID`, result `FINAL`, atau report `COMPLETED` tidak boleh diturunkan ke state yang konflik tanpa workflow koreksi eksplisit.
- Payment sukses tidak boleh menghasilkan token credit lebih dari sekali untuk efek bisnis yang sama.
- `token_transactions` tidak boleh diupdate in-place untuk mengubah histori ledger.
- Soal atau test yang pernah published dan dipakai operasional tidak boleh dihapus keras.
- Perubahan `answer_key`, `scoring_rule`, komposisi soal test, harga package, role admin, dan status user sensitif wajib diaudit.
- Semua aksi manual sensitif wajib menyimpan `reason` dan actor yang jelas.
- Snapshot pada payment, attempt, result, report, dan export harus dianggap source of truth historis.
- Koreksi result atau manual financial action harus append-only secara semantik: boleh membuat record baru, histori status, atau audit tambahan, tetapi tidak boleh menghapus jejak lama.
- Unique constraint dan idempotency key harus dipakai pada area rawan duplikasi seperti callback provider, token credit, dan job export.
- Foreign key yang mengarah ke entitas historis tidak boleh rusak oleh archive atau soft delete.

## 14. Checklist implementasi schema

- Definisikan enum status lintas entitas secara eksplisit dan konsisten dengan workflow admin.
- Tandai tabel mana yang mutable, append-only, versioned, dan snapshot-based.
- Tambahkan `created_at`, `updated_at`, actor fields, dan reason fields pada seluruh entitas yang relevan.
- Terapkan unique constraint untuk identifier bisnis dan idempotency area kritikal.
- Siapkan tabel histori status untuk user, payment, question version, dan test version.
- Terapkan versioning untuk soal dan test yang sudah pernah published.
- Simpan snapshot package pada payment dan snapshot versi test atau soal pada attempt serta report.
- Pastikan ledger token berjalan melalui `token_transactions`, bukan saldo bebas tanpa jejak.
- Pastikan callback payment, manual mark as paid, reset password admin, token adjustment, koreksi result, request export, dan download export sensitif semuanya tercatat di `audit_logs`.
- Tambahkan index untuk list admin, investigasi audit, dan relasi histori dengan volume tinggi.
- Hindari hard delete untuk entitas yang sudah memiliki relasi finansial, scoring, report, atau audit.
- Uji skenario historis: perubahan harga package, revisi soal published, revisi test published, callback duplikat, regenerate PDF, dan koreksi result.

## 15. Kesimpulan

- Schema admin Sentosaku Academy harus dirancang dengan orientasi audit, histori, dan keamanan mutasi, bukan sekadar CRUD biasa.
- Pemisahan tegas antara record mutable, immutable, versioned, dan snapshot-based adalah fondasi utama agar data operasional tetap aman di masa depan.
- Area finansial, akses admin, scoring, dan export sensitif membutuhkan traceability penuh untuk semua aksi manual maupun otomatis.
- Dengan schema yang mengutamakan ledger, versioning, snapshot, dan audit trail, admin panel dapat berkembang tanpa mengorbankan integritas data historis.
