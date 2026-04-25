# Sentosaku Academy — Admin Route Matrix

## 1. Tujuan dokumen

- Mendefinisikan matriks route admin yang implementatif, konsisten, dan mudah diturunkan ke backend API, guard frontend, dan QA checklist.
- Menjadi acuan tunggal penamaan route, pemisahan aksi read/write/sensitive, serta kebutuhan authorization backend pada seluruh modul admin.
- Menetapkan pola URI, method, permission key, dan catatan keamanan agar perilaku endpoint admin seragam lintas modul.
- Mengurangi risiko endpoint terlalu permisif, overlap fungsi, dan bypass akses melalui route yang tidak dijaga dengan benar.

## 2. Prinsip route admin

- Semua route admin wajib berada di area terproteksi dan selalu memerlukan autentikasi admin yang valid.
- Backend authorization bersifat mandatory. Visibilitas menu atau guard frontend tidak pernah dianggap cukup.
- Route harus dipisahkan jelas antara aksi `read`, `write`, dan `sensitive`.
- Aksi `read` digunakan untuk list, detail, filter, summary, preview, dan lookup yang tidak mengubah state.
- Aksi `write` digunakan untuk create, update, publish, assign, verify, dan perubahan state operasional non-kritis.
- Aksi `sensitive` digunakan untuk perubahan finansial, perubahan role admin, reset password admin, export sensitif, audit sensitif, dan override manual yang berisiko tinggi.
- Route sensitif harus memakai permission khusus, audit log lengkap, dan dibatasi ke superadmin bila relevan.
- URI harus stabil, eksplisit, dan tidak menyembunyikan aksi kritikal di endpoint generik yang sulit diaudit.
- Endpoint callback dari pihak ketiga tidak boleh memakai route admin panel interaktif, walau tetap dapat berada di namespace backend yang sama.

## 3. Naming convention route admin

### Konvensi umum

- Gunakan prefix API: `/api/admin`.
- Gunakan noun jamak untuk resource collection, misalnya `/users`, `/payments`, `/question-bank/questions`.
- Gunakan segmen aksi eksplisit untuk operasi non-CRUD, misalnya `/:id/publish`, `/:id/reset-password`, `/:id/manual-mark-paid`.
- Gunakan kebab-case pada URI.
- Gunakan route name suggestion berbentuk dot notation agar mudah dipetakan ke logging, metrics, dan permission policy.

### Pola route name suggestion

- Read collection: `admin.<module>.index`
- Read detail: `admin.<module>.show`
- Create: `admin.<module>.store`
- Update: `admin.<module>.update`
- Status change: `admin.<module>.<action>`
- Sensitive action: `admin.<module>.<sensitive_action>`

### Konvensi permission key

- Read umum: `<module>.read`
- Read detail atau data lebih dalam bila perlu: `<module>.read_detail`
- Tulis umum: `<module>.write`
- Aksi publish atau perubahan status penting: `<module>.<action>`
- Aksi sensitif: `<module>.<sensitive_action>`

### Catatan desain

- Hindari satu permission besar seperti `admin.full_access` untuk kebutuhan operasional harian.
- Pisahkan permission per aksi agar review akses lebih mudah dan audit lebih jelas.
- Jika satu modul punya data sensitif tinggi, sediakan permission `read_sensitive` atau aksi khusus yang lebih granular.

## 4. Route matrix per modul

### 4.1 Auth

| Route name suggestion | Method | URI pattern | Purpose | Permission key | Notes |
| --- | --- | --- | --- | --- | --- |
| `admin.auth.login` | `POST` | `/api/admin/auth/login` | Login admin dan membuat session atau token admin | Publik, tanpa permission; validasi kredensial wajib | Rate limit, lock sementara, catat login sukses dan gagal |
| `admin.auth.me` | `GET` | `/api/admin/auth/me` | Mengambil profil admin yang sedang login | Authenticated admin | Dipakai untuk bootstrap panel dan evaluasi permission |
| `admin.auth.logout` | `POST` | `/api/admin/auth/logout` | Mengakhiri session admin aktif | Authenticated admin | Revoke session atau token, audit logout bila diperlukan |
| `admin.auth.refresh` | `POST` | `/api/admin/auth/refresh` | Memperpanjang akses auth bila model token dipakai | Authenticated admin | Jangan issue refresh tanpa validasi session state |
| `admin.auth.change-password` | `POST` | `/api/admin/auth/change-password` | Mengubah password akun sendiri | Authenticated admin | Wajib verifikasi password lama atau step-up auth |
| `admin.auth.2fa.challenge` | `POST` | `/api/admin/auth/2fa/challenge` | Membuat challenge 2FA jika fitur diaktifkan | Authenticated admin | Opsional P1 atau P2 |

### 4.2 Dashboard

| Route name suggestion | Method | URI pattern | Purpose | Permission key | Notes |
| --- | --- | --- | --- | --- | --- |
| `admin.dashboard.summary` | `GET` | `/api/admin/dashboard/summary` | Mengambil ringkasan KPI operasional utama | `dashboard.read` | Data harus disaring sesuai scope role |
| `admin.dashboard.alerts` | `GET` | `/api/admin/dashboard/alerts` | Mengambil daftar alert operasional yang perlu ditindaklanjuti | `dashboard.read` | Jangan bocorkan alert sensitif ke role tanpa izin |
| `admin.dashboard.widgets` | `GET` | `/api/admin/dashboard/widgets` | Memuat widget dan shortcut modul sesuai role | `dashboard.read` | Backend tetap memfilter meski frontend menyembunyikan widget |

### 4.3 Users

| Route name suggestion | Method | URI pattern | Purpose | Permission key | Notes |
| --- | --- | --- | --- | --- | --- |
| `admin.users.index` | `GET` | `/api/admin/users` | List user dengan search, filter, sort, pagination | `users.read` | Whitelist filter dan sort |
| `admin.users.show` | `GET` | `/api/admin/users/:userId` | Detail user dan ringkasan histori terkait | `users.read_detail` | Ringkasan modul lain bersifat read-only |
| `admin.users.store` | `POST` | `/api/admin/users` | Membuat akun admin internal atau user tertentu bila dibutuhkan | `users.write` | Pembuatan admin baru sebaiknya superadmin-only |
| `admin.users.update` | `PATCH` | `/api/admin/users/:userId` | Mengubah profil atau atribut operasional user | `users.write` | Pisahkan dari perubahan role atau status kritikal |
| `admin.users.status-update` | `PATCH` | `/api/admin/users/:userId/status` | Mengubah status akun user | `users.status_update` | Simpan alasan dan audit before or after |
| `admin.users.role-update` | `PATCH` | `/api/admin/users/:userId/role` | Mengubah role admin internal | `users.role_update` | Superadmin-only |
| `admin.users.password-reset` | `POST` | `/api/admin/users/:userId/reset-password` | Memicu reset password admin internal sesuai SOP | `users.password_reset` | Superadmin-only, tidak boleh menampilkan password |
| `admin.users.audit` | `GET` | `/api/admin/users/:userId/audit` | Melihat jejak perubahan sensitif pada user | `users.audit_read` | Bisa dibatasi ke superadmin atau actor tertentu |

### 4.4 Token Packages

| Route name suggestion | Method | URI pattern | Purpose | Permission key | Notes |
| --- | --- | --- | --- | --- | --- |
| `admin.token-packages.index` | `GET` | `/api/admin/token-packages` | List package token | `token_packages.read` | Tampilkan status aktif atau nonaktif |
| `admin.token-packages.show` | `GET` | `/api/admin/token-packages/:packageId` | Detail package token | `token_packages.read` | Dapat memuat ringkasan penggunaan |
| `admin.token-packages.store` | `POST` | `/api/admin/token-packages` | Membuat package token baru | `token_packages.write` | Validasi harga, token, dan status awal |
| `admin.token-packages.update` | `PATCH` | `/api/admin/token-packages/:packageId` | Mengubah metadata package | `token_packages.write` | Jangan mengubah histori transaksi lama |
| `admin.token-packages.status-update` | `PATCH` | `/api/admin/token-packages/:packageId/status` | Mengaktifkan atau menonaktifkan package | `token_packages.write` | Package nonaktif tidak boleh dijual baru |
| `admin.token-packages.archive` | `POST` | `/api/admin/token-packages/:packageId/archive` | Mengarsipkan package yang tidak lagi dipakai | `token_packages.archive` | Opsional, simpan audit |

### 4.5 Payments

| Route name suggestion | Method | URI pattern | Purpose | Permission key | Notes |
| --- | --- | --- | --- | --- | --- |
| `admin.payments.index` | `GET` | `/api/admin/payments` | List payment dengan filter status dan tanggal | `payments.read` | Rekonsiliasi operasional dan monitoring |
| `admin.payments.show` | `GET` | `/api/admin/payments/:paymentId` | Detail payment, reference, callback history, dan efek token | `payments.read_detail` | Jangan tampilkan data gateway mentah tanpa sanitasi |
| `admin.payments.verify` | `POST` | `/api/admin/payments/:paymentId/verify` | Menjalankan verifikasi internal atau recheck status | `payments.verify` | Bukan pengganti callback gateway |
| `admin.payments.manual-mark-paid` | `POST` | `/api/admin/payments/:paymentId/manual-mark-paid` | Menandai payment sebagai paid secara manual | `payments.manual_mark_paid` | Superadmin-only, sangat sensitif, wajib alasan |
| `admin.payments.cancel` | `POST` | `/api/admin/payments/:paymentId/cancel` | Membatalkan payment tertentu sesuai SOP | `payments.cancel` | Superadmin-only bila berdampak finansial |
| `admin.payments.callback-history` | `GET` | `/api/admin/payments/:paymentId/callback-history` | Melihat histori callback untuk investigasi | `payments.read_detail` | Read-only |

### 4.6 Question Bank

| Route name suggestion | Method | URI pattern | Purpose | Permission key | Notes |
| --- | --- | --- | --- | --- | --- |
| `admin.question-bank.categories.index` | `GET` | `/api/admin/question-bank/categories` | List kategori bank soal | `question_bank.read` | Dapat dipakai sebagai lookup |
| `admin.question-bank.categories.store` | `POST` | `/api/admin/question-bank/categories` | Membuat kategori baru | `question_bank.write` | Validasi nama unik sesuai scope |
| `admin.question-bank.questions.index` | `GET` | `/api/admin/question-bank/questions` | List soal dengan filter kategori, status, dan tag | `question_bank.read` | Search harus efisien dan deterministic |
| `admin.question-bank.questions.show` | `GET` | `/api/admin/question-bank/questions/:questionId` | Detail satu soal | `question_bank.read_detail` | Boleh memuat versi dan metadata |
| `admin.question-bank.questions.store` | `POST` | `/api/admin/question-bank/questions` | Membuat soal baru | `question_bank.write` | Validasi tipe soal dan answer schema |
| `admin.question-bank.questions.update` | `PATCH` | `/api/admin/question-bank/questions/:questionId` | Mengubah soal | `question_bank.write` | Jangan merusak attempt historis |
| `admin.question-bank.questions.publish` | `POST` | `/api/admin/question-bank/questions/:questionId/publish` | Menandai soal siap dipakai | `question_bank.publish` | Simpan jejak publish |
| `admin.question-bank.questions.archive` | `POST` | `/api/admin/question-bank/questions/:questionId/archive` | Mengarsipkan soal dari penggunaan baru | `question_bank.archive` | Tidak menghapus histori pemakaian |

### 4.7 Test Management

| Route name suggestion | Method | URI pattern | Purpose | Permission key | Notes |
| --- | --- | --- | --- | --- | --- |
| `admin.tests.index` | `GET` | `/api/admin/tests` | List test | `tests.read` | Filter by status, tipe, tanggal, owner |
| `admin.tests.show` | `GET` | `/api/admin/tests/:testId` | Detail test dan struktur komponennya | `tests.read_detail` | Read-only summary untuk analisis |
| `admin.tests.store` | `POST` | `/api/admin/tests` | Membuat draft test baru | `tests.write` | Simpan sebagai draft by default |
| `admin.tests.update` | `PATCH` | `/api/admin/tests/:testId` | Mengubah konfigurasi test | `tests.write` | Validasi saat masih draft atau sesuai policy |
| `admin.tests.assign-questions` | `POST` | `/api/admin/tests/:testId/assign-questions` | Menautkan soal ke test | `tests.write` | Jaga kompatibilitas struktur test |
| `admin.tests.publish` | `POST` | `/api/admin/tests/:testId/publish` | Mempublikasikan test | `tests.publish` | Untuk test kritikal dapat dibuat superadmin-only |
| `admin.tests.unpublish` | `POST` | `/api/admin/tests/:testId/unpublish` | Menarik test dari status publik | `tests.unpublish` | Sensitif bila test sudah dipakai |
| `admin.tests.clone` | `POST` | `/api/admin/tests/:testId/clone` | Menggandakan konfigurasi test | `tests.write` | Hindari edit langsung pada test published |

### 4.8 Attempts, Results, Reports

| Route name suggestion | Method | URI pattern | Purpose | Permission key | Notes |
| --- | --- | --- | --- | --- | --- |
| `admin.attempts.index` | `GET` | `/api/admin/attempts` | List attempt dengan filter status dan test | `attempts.read` | Monitoring attempt berjalan atau bermasalah |
| `admin.attempts.show` | `GET` | `/api/admin/attempts/:attemptId` | Detail attempt termasuk timeline dan metadata evaluasi | `attempts.read_detail` | Read-only terhadap histori peserta |
| `admin.attempts.force-submit` | `POST` | `/api/admin/attempts/:attemptId/force-submit` | Menutup attempt yang menggantung sesuai SOP | `attempts.force_submit` | Sensitif, audit lengkap |
| `admin.results.index` | `GET` | `/api/admin/results` | List hasil penilaian | `results.read` | Dapat dipisah dari attempt untuk query lebih ringan |
| `admin.results.show` | `GET` | `/api/admin/results/:resultId` | Detail hasil evaluasi | `results.read_detail` | Tampilkan sumber score dan status |
| `admin.results.recalculate` | `POST` | `/api/admin/results/:resultId/recalculate` | Menghitung ulang hasil bila policy mengizinkan | `results.recalculate` | Sensitif untuk integritas hasil |
| `admin.reports.index` | `GET` | `/api/admin/reports` | List report siap baca atau unduh | `reports.read` | Bisa agregat lintas user atau test |
| `admin.reports.show` | `GET` | `/api/admin/reports/:reportId` | Detail report | `reports.read_detail` | Read-only |
| `admin.reports.generate` | `POST` | `/api/admin/reports/generate` | Memicu generate report tertentu | `reports.generate` | Async bila dataset besar |

### 4.9 Export and Audit

| Route name suggestion | Method | URI pattern | Purpose | Permission key | Notes |
| --- | --- | --- | --- | --- | --- |
| `admin.exports.index` | `GET` | `/api/admin/exports` | List request export milik actor atau global sesuai izin | `exports.read` | `read_all` untuk melihat seluruh request |
| `admin.exports.store` | `POST` | `/api/admin/exports` | Membuat request export baru | `exports.request` | Verifikasi juga permission modul sumber |
| `admin.exports.show` | `GET` | `/api/admin/exports/:exportRequestId` | Detail request export dan status job | `exports.read` | Actor hanya boleh melihat miliknya kecuali punya izin global |
| `admin.exports.download` | `POST` | `/api/admin/exports/:exportRequestId/download` | Mengunduh file export yang masih valid | `exports.download` | `exports.download_sensitive` untuk file sensitif |
| `admin.audit.index` | `GET` | `/api/admin/audit-logs` | List audit log | `audit_logs.read` | Append-only, filter ketat |
| `admin.audit.show` | `GET` | `/api/admin/audit-logs/:auditLogId` | Detail event audit | `audit_logs.read` | Payload sensitif harus disanitasi |
| `admin.audit.trace` | `GET` | `/api/admin/audit-logs/trace` | Menelusuri aksi sensitif lintas modul | `audit_logs.trace_sensitive_actions` | Superadmin-only untuk kasus high sensitivity |

## 5. Mandatory modules dan pemetaan minimum

- `auth`: wajib menyediakan login, logout, profil actor aktif, dan change password akun sendiri.
- `dashboard`: wajib read-only dan hanya menampilkan data sesuai scope role.
- `users`: wajib memisahkan list/detail, perubahan status, perubahan role, dan reset password.
- `token packages`: wajib memisahkan CRUD package dari arsip atau perubahan status.
- `payments`: wajib memisahkan read, verify, callback history, dan aksi manual finansial sensitif.
- `question bank`: wajib memisahkan CRUD soal dari publish atau archive.
- `test management`: wajib memisahkan draft update, assign question, publish, unpublish, dan clone.
- `attempts/results/reports`: wajib memisahkan monitoring read-only dari aksi korektif atau recalculation.
- `export/audit`: wajib memisahkan request export, download export, read audit, dan trace aksi sensitif.

## 6. Security dan middleware rules

- Semua route `/api/admin/*` selain login wajib melalui middleware autentikasi admin.
- Semua route wajib melalui middleware authorization berbasis permission backend.
- Middleware minimum yang disarankan:
  - `adminAuth`
  - `adminActive`
  - `adminPermission:<permission_key>`
  - `rateLimit` untuk auth dan aksi sensitif
  - `requestId` atau correlation id untuk tracing
  - `auditContext` untuk actor, target, dan reference metadata
- Route sensitif harus menambahkan kontrol berikut bila memungkinkan:
  - step-up authentication atau re-entry password
  - mandatory reason field
  - stronger rate limit
  - notifikasi internal atau alert opsional
- Superadmin-only routes harus ditegakkan di backend dengan pemeriksaan role atau permission eksplisit, bukan hanya label di UI.
- Endpoint `read` tidak boleh otomatis memberi akses ke `write` hanya karena berada pada resource yang sama.
- Semua perubahan state penting harus menghasilkan audit log dengan `actor`, `target`, `action`, `before`, `after`, `reason`, dan `timestamp`.
- Endpoint yang menerima filter, sort, dan export parameter harus memakai whitelist dan sanitasi input.
- Endpoint callback payment atau webhook pihak ketiga harus memakai signature verification, idempotency check, dan tidak reuse permission admin biasa.

## 7. Error handling dan forbidden access behavior

- Gunakan respons error yang konsisten dan tidak membocorkan detail internal yang sensitif.
- `401 Unauthorized` digunakan saat token atau session admin tidak valid, kedaluwarsa, atau tidak ada.
- `403 Forbidden` digunakan saat admin terautentikasi tetapi tidak memiliki permission yang dibutuhkan.
- `404 Not Found` dapat dipakai untuk resource yang memang tidak ada. Untuk resource sensitif tertentu, boleh dipertimbangkan masking agar tidak mengonfirmasi keberadaan data ke actor yang tidak berhak.
- `422 Unprocessable Entity` digunakan untuk validasi input yang gagal.
- `409 Conflict` digunakan untuk state transition yang tidak valid, misalnya publish test yang belum memenuhi syarat.
- `429 Too Many Requests` wajib untuk login, reset password, manual mark as paid, download export sensitif, dan aksi serupa.
- Saat akses ditolak, frontend admin harus menampilkan pesan umum seperti akses tidak diizinkan tanpa membocorkan permission internal secara rinci.
- Aksi forbidden pada route sensitif tetap harus dicatat sebagai security-relevant event bila policy mengharuskan.
- Untuk aksi write atau sensitive, error response sebaiknya menyertakan `request_id` agar mudah ditelusuri di log.

## 8. Checklist implementasi

- Tetapkan namespace backend admin di `/api/admin`.
- Buat daftar permission key per modul dan per aksi sebelum implementasi handler.
- Pisahkan endpoint `read`, `write`, dan `sensitive`, jangan gabungkan dalam satu handler serbaguna.
- Tandai route superadmin-only untuk `users.role-update`, `users.password-reset`, `payments.manual-mark-paid`, `payments.cancel` tertentu, dan `audit.trace` sensitif.
- Terapkan middleware autentikasi admin pada semua route admin non-publik.
- Terapkan authorization backend mandatory pada setiap endpoint, termasuk endpoint detail dan export.
- Tambahkan audit log untuk semua perubahan status, role, payment manual, publish test, recalculation result, export request, dan download export.
- Pastikan histori payment, token, attempt, result, dan audit tidak rusak oleh update admin.
- Gunakan whitelist filter, sort, dan export columns pada endpoint list dan export.
- Siapkan response error standar untuk `401`, `403`, `404`, `409`, `422`, dan `429`.
- Tambahkan rate limit dan step-up auth pada login serta aksi sensitif.
- Uji matrix permission dengan kombinasi minimal: superadmin, admin operasional, dan actor tanpa izin.
- Pastikan frontend hanya memakai route yang benar, tetapi tetap mengandalkan backend sebagai enforcement utama.

## 9. Kesimpulan

- Route admin Sentosaku Academy harus dirancang dengan orientasi operasional, keamanan, dan auditability sejak awal implementasi.
- Pemisahan tegas antara aksi `read`, `write`, dan `sensitive` adalah syarat utama agar permission backend tetap jelas dan dapat diuji.
- Superadmin-only route harus eksplisit pada endpoint yang berdampak tinggi, terutama perubahan role admin, recovery akses admin, aksi finansial manual, dan tracing audit sensitif.
- Dengan matriks route ini, tim engineering dapat menurunkan kontrak API admin yang konsisten dengan workflow admin yang sudah didefinisikan pada dokumen modul terkait.
