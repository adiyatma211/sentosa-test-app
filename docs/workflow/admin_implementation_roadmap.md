# Sentosaku Academy — Admin Implementation Roadmap

## 1. Tujuan dokumen

- Mendefinisikan urutan implementasi admin panel Sentosaku Academy secara praktis, aman, dan mudah diturunkan ke backlog engineering.
- Menjadi acuan implementasi lintas backend, frontend admin, QA, dan ops agar pembangunan modul admin tidak melompat dari fondasi yang belum stabil.
- Menetapkan prioritas awal pada auth admin, permission enforcement, auditability, payment safety, dan historical safety sebelum fitur operasional yang lebih luas.
- Menjelaskan apa yang perlu dibangun lebih dulu, dependensi antar modul, dan area yang tidak perlu dibangun terlalu dini pada fase MVP.

## 2. Prinsip roadmap implementasi admin

- Bangun fondasi kontrol akses dan jejak audit lebih dulu sebelum memperluas jumlah halaman admin.
- Semua workflow sensitif harus aman di backend terlebih dahulu; visibilitas UI bukan sumber kebenaran otorisasi.
- Payment, token, dan perubahan status penting harus berjalan dengan state transition yang eksplisit dan idempotent.
- Data historis payment, token transaction, attempt, result, dan report harus dipertahankan melalui snapshot, ledger, dan append-only logs yang relevan.
- Mutasi sensitif wajib melalui jalur terkontrol dengan `actor`, `reason`, `before`, `after`, dan timestamp.
- MVP admin harus mengutamakan stabilitas operasional internal, bukan fleksibilitas konfigurasi yang terlalu luas.
- Hindari membangun otomasi kompleks, approval berlapis, dan analytics canggih sebelum workflow inti aman dan dapat diaudit.

## 3. Dependency map antar modul

### Dependency inti

- `admin auth` menjadi fondasi untuk seluruh akses admin panel.
- `permission matrix` bergantung pada fondasi `Laravel Breeze` untuk auth/session dan `Spatie Laravel Permission` untuk role/permission, lalu menjadi prasyarat semua endpoint admin.
- `audit log` bergantung pada `admin auth` dan `permission matrix`, lalu menjadi lapisan wajib untuk modul sensitif.
- `users admin management` bergantung pada `admin auth`, `permission matrix`, dan `audit log`.
- `token packages` bergantung pada `permission matrix` dan `audit log`.
- `payments` bergantung pada `token packages`, `users`, `audit log`, dan kontrol idempotency backend.
- `token transactions / ledger` bergantung pada `payments` safety rules dan menjadi prasyarat untuk manual adjustment yang aman.
- `question bank` bergantung pada `permission matrix`, `audit log`, dan status reference yang konsisten.
- `test management` bergantung pada `question bank` dan policy publish/unpublish yang aman.
- `attempts and reports` bergantung pada `test management`, historical safety, dan auditability untuk koreksi sensitif.
- `exports` bergantung pada `permission matrix`, `audit log`, dan definisi whitelist kolom per modul.

### Urutan dependensi praktis

1. Admin auth dan session security berbasis Laravel Breeze.
2. Permission registry, role minimum Spatie, dan backend authorization.
3. Audit log dasar dan event model lintas modul.
4. Entity status reference dan rule transisi state.
5. Users admin module dasar.
6. Token packages dan payment safety.
7. Question bank dan test management.
8. Attempts, reports, export, dan audit tracing yang lebih kaya.

## 4. Phase 0 foundation

### Fokus phase

- Menyelesaikan fondasi teknis yang wajib ada sebelum modul admin operasional dibuka ke pengguna internal.

### Scope implementasi

- Admin login berbasis scaffolding Laravel Breeze dengan password hash kuat, session middleware, session expiry, logout, rate limit, dan temporary lock untuk login gagal berulang.
- Status akun admin minimum: `ACTIVE`, `INACTIVE`, `SUSPENDED`, `LOCKED`.
- Permission registry berbasis aksi dengan format `module.action`, diregistrasikan sebagai permission Spatie.
- Role minimum: `superadmin`, `admin_operasional`, dan `mentor_hr` opsional bila memang dibutuhkan, direpresentasikan sebagai role Spatie.
- Backend policy enforcement untuk autentikasi, status akun, permission check, dan self-protection rules.
- Larangan self-escalation, larangan ubah role akun sendiri, dan proteksi `superadmin` terakhir aktif.
- Audit log dasar append-only untuk login, logout, access denied, dan aksi sensitif.
- Standar struktur audit event: `actor`, `action`, `target_type`, `target_id`, `reason`, `before`, `after`, `result`, `timestamp`, `reference_id`.
- Entity status reference untuk payment, package, test, attempt, dan export agar transisi state tidak ambigu.
- Skeleton admin layout, route guard, dan menu gating berbasis permission, tetapi source of truth tetap backend.
- Setup admin shell kustom berbasis Laravel Blade + Tailwind CSS + DaisyUI, termasuk sidebar, topbar, breadcrumb, state loading/error, dan komponen dasar form/table.
- Middleware foundation admin mengikuti alur session Laravel Breeze; gating role/permission mengikuti middleware atau policy yang terintegrasi dengan Spatie Laravel Permission.

### Yang tidak dibangun terlalu dini

- 2FA wajib penuh bila belum ada fondasi auth dasar yang stabil.
- Permission builder visual yang kompleks.
- Multi-tenant admin separation bila belum ada kebutuhan produk yang jelas.
- Approval workflow berlapis di dalam aplikasi.

## 5. Phase 1 core admin MVP

### Fokus phase

- Membuka workflow operasional minimum yang aman untuk menjalankan admin panel harian.

### Scope implementasi

- Dashboard admin ringkas untuk indikator operasional inti, bukan analytics kompleks.
- Modul users minimum: list, search, filter, detail, status update terbatas, dan reset password admin sesuai SOP.
- Modul token packages: create, update, status update, dan historical safety untuk harga serta snapshot item transaksi.
- Modul payments: list, detail, callback history, signature verification result, dan status payment eksplisit.
- Callback payment idempotent dengan unique event handling dan boundary transaksi yang konsisten.
- Token credit hanya melalui `token_transactions` atau ledger terkontrol, bukan update saldo langsung.
- `manual mark as paid` hanya untuk `superadmin`, wajib alasan, validasi state, dan audit lengkap.
- Modul question bank minimum: draft, update, archive terbatas, publish guardrail.
- Modul test management minimum: draft, update, publish/unpublish aman, dan validasi draft completeness.
- Menu admin dan route matrix sesuai permission matrix yang sudah didefinisikan.

### Catatan urutan kerja dalam phase

1. Users admin module.
2. Token packages.
3. Payments dan token ledger safety.
4. Question bank.
5. Test management.
6. Dashboard ringkas setelah sumber data inti stabil.

### Yang tidak dibangun terlalu dini

- Refund automation kompleks.
- Flexible pricing rules yang dinamis dan sulit diaudit.
- Bulk edit besar pada bank soal tanpa audit granular.
- Dashboard KPI yang berat dan real-time bila query operasional dasar belum stabil.

## 6. Phase 2 operational hardening

### Fokus phase

- Menguatkan observability, investigasi operasional, dan keamanan untuk penggunaan admin panel sehari-hari.

### Scope implementasi

- Audit log viewer dengan search, filter, detail event, dan tracing aksi sensitif.
- Export workflow async dengan request log, whitelist kolom, klasifikasi sensitivitas, signed URL, dan retention policy.
- Attempts dan reports admin workflow minimum untuk monitoring hasil, investigasi anomali, dan export operasional.
- Anomaly flags untuk kasus seperti `payment PAID tanpa token transaction`, callback mismatch, atau attempt dengan status tidak sinkron.
- Guardrail tambahan untuk aksi publish, unpublish, dan perubahan status yang memengaruhi peserta.
- Observability teknis: structured logs, error monitoring, dan alert minimum untuk payment callback failure atau audit write failure.
- Test coverage yang lebih dalam untuk role matrix, state transitions, dan historical integrity.

### Yang tidak dibangun terlalu dini

- Scheduled export kompleks.
- SIEM integration penuh.
- Approval chain internal multi-level.
- Mass remediation tools tanpa guardrail dan dry-run yang matang.

## 7. Phase 3 advanced ops and scale prep

### Fokus phase

- Menyiapkan panel admin untuk volume data, kebutuhan investigasi yang lebih besar, dan operasi yang lebih disiplin.

### Scope implementasi

- Job queue dan retry policy yang lebih matang untuk export, report generation, dan proses backend berat.
- Partitioning, indexing, atau archival strategy untuk audit log, payment history, dan attempts bila volume meningkat.
- Fine-grained scope restriction per admin atau per domain data bila organisasi operasional bertambah kompleks.
- Read model atau materialized summary untuk dashboard dan laporan berat.
- Soft approval atau dual control untuk aksi sangat sensitif bila kebutuhan compliance meningkat.
- Playbook operasional internal untuk insiden payment, token mismatch, dan investigasi audit lintas modul.

### Yang tetap tidak perlu dipaksakan bila belum dibutuhkan

- Rule engine permission yang sangat dinamis.
- Workflow approval finansial penuh di dalam aplikasi.
- Analytics BI-heavy di admin panel inti.
- Rekonsiliasi finansial multi-provider yang sangat kompleks sebelum volume transaksi membenarkannya.

## 8. Deliverables per phase

### Phase 0

- Admin auth endpoint dan UI login dasar berbasis Laravel Breeze.
- Session management dan login security controls berbasis middleware/session Laravel Breeze.
- Permission enum atau registry yang dipetakan ke permission Spatie.
- Backend authorization policies.
- Audit log schema dan writer dasar.
- Status reference lintas entitas.
- Route guard dan menu gating awal.
- Admin shell/layout dasar berbasis Blade + Tailwind CSS + DaisyUI.

### Phase 1

- Dashboard admin ringkas.
- Users module MVP.
- Token packages module MVP.
- Payments module MVP.
- Token transaction ledger minimum.
- Question bank module MVP.
- Test management module MVP.

### Phase 2

- Audit log viewer.
- Export module async dengan retention policy.
- Attempts and reports module minimum.
- Anomaly detection operasional dasar.
- Monitoring dan alert untuk area sensitif.

### Phase 3

- Scale readiness untuk query dan storage.
- Policy operasional lanjutan untuk aksi sensitif.
- Optimasi dashboard dan reporting.
- Hardening job processing dan investigasi lintas modul.

## 9. Suggested backlog breakdown per module

### Admin auth

- Login endpoint admin berbasis Laravel Breeze.
- Password hashing dan credential validation mengikuti scaffolding Breeze.
- Session issuance, session invalidation, dan logout.
- Login rate limiting dan account lock policy.
- Auth audit events untuk success dan failure.

### Permission and role

- Definisi role minimum sebagai role Spatie.
- Definisi permission per modul sebagai permission Spatie.
- Middleware atau policy authorization yang membaca role/permission dari Spatie.
- Self-protection dan anti self-escalation rules.
- Backend tests untuk allow dan deny cases.

### Audit log

- Audit event schema.
- Audit writer helper atau service.
- Instrumentasi aksi sensitif lintas modul.
- Audit query model untuk list dan detail.
- Sanitasi field sensitif di tampilan audit.

### Users

- List dan pagination.
- Search dan filter.
- Detail user dan admin account.
- Status update terbatas.
- Password reset flow aman untuk admin internal.

### Token packages

- CRUD dasar dengan status aktif dan nonaktif.
- Validasi harga dan jumlah token.
- Snapshot data package saat order dibuat.
- Audit untuk create, update, dan status change.

### Payments

- Payment list dan detail.
- Callback history storage.
- Signature verification.
- Idempotent callback processor.
- Manual mark as paid dengan reason wajib.
- Payment anomaly flags.

### Token ledger

- `token_transactions` schema.
- Credit dari payment sukses.
- Manual adjustment terkontrol untuk superadmin.
- Balance computation dari ledger bila desain memerlukannya.
- Historical integrity tests.

### Question bank

- Draft create dan update.
- Status workflow eksplisit.
- Archive terbatas.
- Publish validation.
- Audit untuk perubahan konten penting.

### Tests

- Draft create dan update.
- Mapping ke question bank.
- Publish dan unpublish guardrails.
- Snapshot rule yang diperlukan untuk historical safety hasil test.
- Validasi status transition.

### Attempts and reports

- List dan detail monitoring.
- Status reference dan anomaly markers.
- Report summary minimum.
- Export operasional terbatas.
- Audit untuk koreksi sensitif bila ada.

### Exports

- Request export.
- Async job generate.
- Whitelist kolom.
- Signed download URL atau gated endpoint.
- Retention dan audit download.

## 10. QA and testing strategy

- Uji backend authorization harus lebih dulu matang daripada UI visibility testing.
- Siapkan test matrix untuk role `superadmin`, `admin_operasional`, dan role terbatas lain bila dipakai.
- Tambahkan integration test untuk login, denied access, self-escalation rejection, dan proteksi `superadmin` terakhir aktif.
- Tambahkan payment tests untuk signature verification, callback idempotency, duplicate event rejection, dan token credit tunggal.
- Tambahkan historical safety tests agar perubahan package, test, atau konten admin tidak merusak histori payment, attempt, dan report lama.
- Tambahkan audit tests untuk memastikan aksi sensitif selalu menghasilkan event dengan `before` dan `after` yang benar.
- Tambahkan UI tests untuk route guard, permission-gated actions, dan tampilan state penting.
- Tambahkan regression tests untuk publish workflow, export permission, dan akses audit sensitif.
- Siapkan smoke test pasca-deploy untuk login admin, list users, list payments, dan audit write minimum.

## 11. Risks and mitigation

### Risiko: auth dan permission hanya kuat di UI

- Mitigasi: seluruh endpoint admin wajib enforce auth, status akun, dan permission di backend.

### Risiko: duplicate token credit dari callback berulang

- Mitigasi: idempotency key, unique constraint event, dan transaksi database yang konsisten.

### Risiko: histori payment atau package berubah setelah data master diedit

- Mitigasi: gunakan snapshot item transaksi dan jangan bergantung pada join data master yang mutable.

### Risiko: saldo token dimutasi langsung tanpa jejak

- Mitigasi: semua perubahan token wajib melalui ledger atau `token_transactions`.

### Risiko: aksi sensitif tidak dapat diaudit penuh

- Mitigasi: audit log append-only wajib sejak phase 0, bukan ditambahkan belakangan.

### Risiko: publish test atau bank soal merusak attempt aktif atau hasil historis

- Mitigasi: validasi status transition, snapshot versi yang dipakai, dan pisahkan data historis dari draft terbaru.

### Risiko: export membuka data berlebihan

- Mitigasi: whitelist kolom, klasifikasi sensitivitas, permission terpisah, dan file retention pendek.

## 12. Definition of done admin MVP

- Admin dapat login aman dan hanya akun aktif yang bisa mengakses panel.
- Semua endpoint admin inti sudah memeriksa permission berbasis aksi di backend.
- Self-escalation dan perubahan role terlarang pada akun sendiri ditolak sistem.
- Audit log dasar tersedia untuk login, denied access, perubahan status penting, manual mark as paid, token adjustment, publish, dan export request penting.
- Users, token packages, payments, question bank, dan test management minimum sudah dapat dipakai operasional.
- Payment callback aman, tervalidasi, idempotent, dan tidak menghasilkan token credit ganda.
- `manual mark as paid` dibatasi hanya untuk `superadmin`, wajib alasan, dan terekam penuh.
- Histori payment, token transaction, dan data hasil test lama tetap aman walau data master berubah.
- QA utama untuk auth, permission, payment safety, auditability, dan historical safety lulus.

## 13. Checklist implementasi

- Selesaikan admin auth dan session security berbasis Laravel Breeze terlebih dahulu.
- Definisikan role minimum dan permission registry berbasis aksi dengan Spatie Laravel Permission.
- Implementasikan backend authorization per endpoint dan per aksi.
- Terapkan rule anti self-escalation dan proteksi `superadmin` terakhir aktif.
- Implementasikan audit log append-only minimum sebelum modul sensitif dibuka.
- Standarkan status reference dan transisi state penting.
- Siapkan shell admin kustom, layout utama, komponen navigasi, dan pola komponen UI berbasis DaisyUI sebelum halaman modul diperbanyak.
- Bangun users module dasar.
- Bangun token packages dengan historical snapshot safety.
- Bangun payments dengan callback idempotent dan token ledger terkontrol.
- Batasi `manual mark as paid` hanya untuk `superadmin` dengan reason wajib.
- Bangun question bank dan test management setelah guardrail publish siap.
- Tambahkan audit viewer, exports, attempts, dan reports setelah core admin MVP stabil.
- Hindari membangun refund automation kompleks, approval chain, dan analytics berat terlalu awal.
- Lengkapi test coverage untuk auth, permission, audit, payment safety, dan historical safety.

## 14. Kesimpulan

- Roadmap implementasi admin Sentosaku Academy harus dimulai dari fondasi keamanan dan audit, lalu bergerak ke modul operasional inti, kemudian hardening, dan terakhir kesiapan skala.
- Urutan paling aman adalah auth, permission, audit, status model, users, payment safety, lalu modul konten dan operasional lain.
- Area paling kritis untuk dijaga sejak awal adalah minimum privilege, audit trail, payment integrity, token ledger safety, dan perlindungan histori data.
- Fitur yang tampak menarik tetapi belum mendesak, seperti approval kompleks, analytics berat, dan otomasi operasional lanjutan, sebaiknya ditunda sampai core admin MVP benar-benar stabil.
