# Checklist Implementasi Admin Export & Audit

## Tujuan Modul

- [ ] Menyediakan workflow request export dan pembacaan audit log yang aman serta dapat ditelusuri end-to-end.
- [ ] Mengontrol akses ke data sensitif melalui whitelist kolom, klasifikasi sensitivitas, dan permission backend.
- [ ] Memastikan semua aksi penting admin dapat dicari, difilter, dan diinvestigasi dengan cepat.

## Dependency Singkat

- [ ] Bergantung pada `permission matrix`, `audit log` dasar, dan modul sumber data seperti users, payments, attempts, serta reports.
- [ ] Memerlukan job async untuk generate export dan mekanisme file download yang terproteksi.
- [ ] Mengikuti guardrail append-only audit dan policy retention file export.

## Checklist Backend

- [ ] Sediakan endpoint request export dengan validasi tipe export, filter, rentang waktu, dan scope actor.
- [ ] Klasifikasikan export ke level sensitivitas `LOW`, `MEDIUM`, dan `HIGH`.
- [ ] Terapkan whitelist kolom eksplisit per tipe export.
- [ ] Proses export besar secara async dengan status `REQUESTED`, `QUEUED`, `PROCESSING`, `COMPLETED`, `FAILED`, `EXPIRED` bila diperlukan.
- [ ] Simpan metadata request, hasil generate, ukuran file, checksum opsional, dan expiry file.
- [ ] Sediakan endpoint download dengan URL time-bound atau endpoint streaming terproteksi.
- [ ] Catat audit untuk request export, generate selesai/gagal, download file, dan akses audit sensitif.
- [ ] Sediakan endpoint audit log list/detail dengan filter actor, action, target, modul, waktu, result, dan `reference_id`.
- [ ] Pastikan audit log append-only dan event sensitif dapat ditelusuri lintas modul.

## Checklist Frontend Admin

- [ ] Buat halaman request export dengan pilihan tipe export, filter yang diizinkan, dan alasan bila diperlukan.
- [ ] Buat halaman riwayat export dengan status, sensitivitas, requested at, completed at, dan aksi download.
- [ ] Tampilkan status export yang jelas untuk `PROCESSING`, `FAILED`, `COMPLETED`, dan file yang sudah expired.
- [ ] Buat halaman audit log dengan search, filter, pagination, dan detail event.
- [ ] Tampilkan payload audit yang sudah disanitasi dan bedakan event sensitif sesuai permission.
- [ ] Tampilkan tracing ringkas dari aksi sensitif seperti export high sensitivity, download sensitif, reset password, atau manual mark as paid.

## Checklist Database/Schema Jika Relevan

- [ ] Gunakan `export_requests` untuk metadata request, actor, parameter sanitasi, alasan, status, dan sensitivitas.
- [ ] Gunakan `export_files` untuk path aman, ukuran file, checksum opsional, expiry, dan status retensi.
- [ ] Pastikan `audit_logs` mendukung `actor`, `action`, `target_type`, `target_id`, `result`, `reference_id`, `before`, dan `after`.
- [ ] Tambahkan index pada status export, actor, waktu request, action audit, target, dan reference untuk query investigasi.
- [ ] Pastikan file export tidak disimpan di lokasi publik tanpa kontrol akses.

## Checklist Permission/Policy

- [ ] Terapkan permission minimum: `exports.request`, `exports.read`, `exports.download`, `exports.read_all`, `exports.download_sensitive`, `audit_logs.read`, `audit_logs.read_sensitive`, `audit_logs.trace_sensitive_actions`.
- [ ] Pastikan actor hanya melihat request export miliknya sendiri kecuali memiliki `exports.read_all`.
- [ ] Wajibkan permission tambahan untuk export dan download sensitif.
- [ ] Wajibkan alasan export untuk data medium/high sensitivity sesuai policy.
- [ ] Pastikan detail audit sensitif hanya terbuka untuk role yang berwenang.

## Checklist QA/Testing

- [ ] Uji request export dengan filter valid, filter berlebihan, dan actor tanpa scope yang cukup.
- [ ] Uji generate async sukses, gagal, retry bila ada, dan expiry file download.
- [ ] Uji bahwa whitelist kolom dan masking data sensitif benar-benar diterapkan.
- [ ] Uji download file untuk owner, actor tanpa izin, dan kasus file expired.
- [ ] Uji list/detail audit log dengan filter actor, action, target, modul, dan reference id.
- [ ] Uji tracing aksi sensitif lintas modul agar event tetap tersambung melalui `reference_id` atau relasi setara.

## Checklist Done Criteria

- [ ] Export dapat diminta, diproses, dan diunduh secara aman dengan jejak audit penuh.
- [ ] Data sensitif hanya bisa diexport atau dibaca oleh actor yang berwenang.
- [ ] Audit log cukup kaya untuk investigasi operasional dan keamanan.
- [ ] Event sensitif lintas modul dapat ditelusuri secara konsisten.
- [ ] Retention dan proteksi file export berjalan sesuai policy minimum MVP.
