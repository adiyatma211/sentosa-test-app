# Sentosaku Academy — Admin Permission Matrix

## 1. Tujuan dokumen

- Mendefinisikan matriks permission admin Sentosaku Academy secara implementatif, konsisten, dan mudah diturunkan ke desain backend, frontend, dan QA.
- Menjadi acuan tunggal untuk pemisahan akses antar role admin minimum pada MVP.
- Menetapkan guardrail untuk aksi sensitif agar operasional tetap aman, dapat diaudit, dan tidak membuka jalur eskalasi akses.
- Memastikan kontrol akses selalu berbasis aksi backend, bukan hanya visibilitas menu di admin panel.

## 2. Prinsip desain permission

- Permission wajib berbasis aksi, bukan hanya nama halaman atau modul.
- Setiap modul minimal membedakan aksi `read`, `write`, `publish`, `export`, dan `sensitive` bila relevan.
- Default akses adalah minimum privilege; role hanya menerima permission yang benar-benar dibutuhkan untuk tugasnya.
- Implementasi role dan permission admin pada jalur saat ini menggunakan Spatie Laravel Permission agar mapping policy, middleware, dan seeding tetap konsisten.
- Endpoint backend wajib memverifikasi autentikasi, status akun admin, dan permission per aksi.
- Aksi sensitif wajib memiliki audit log lengkap dengan `actor`, `target`, `action`, `reason`, `before`, `after`, dan timestamp.
- Permission UI hanya bersifat presentasi; source of truth tetap pemeriksaan backend.
- Self-escalation wajib dilarang, termasuk perubahan role, permission, status istimewa, atau bypass guardrail pada akun sendiri.

## 3. Role minimum: superadmin, admin operasional, mentor/hr opsional

### Superadmin

- Memiliki cakupan penuh lintas modul admin.
- Dapat menjalankan aksi sensitif yang dibatasi, termasuk `payments.manual_mark_paid` dan `tokens.adjust`.
- Dapat mengelola role admin lain, tetapi tetap tidak boleh menghapus guardrail self-protection.

### Admin operasional

- Fokus pada operasional harian, review data, update non-sensitif, dan tindak lanjut kasus rutin.
- Dapat memiliki permission granular lintas modul sesuai kebutuhan kerja.
- Tidak boleh memiliki permission sensitif finansial atau eskalasi akses kecuali ada kebutuhan eksplisit yang sangat terbatas.

### Mentor/HR opsional

- Role opsional untuk akses terbatas ke peserta, hasil, report, dan data HR yang relevan.
- Tidak memiliki akses payment, token adjustment, user admin management, atau audit sensitif secara default.
- Cocok untuk tenant atau fase produk yang membutuhkan pemisahan akses hasil asesmen dari operasional umum.

### Ringkasan role minimum

| Role | Fokus utama | Akses sensitif default |
| --- | --- | --- |
| `superadmin` | Kontrol penuh dan koreksi operasional kritikal | Ya |
| `admin_operasional` | Operasional harian dan monitoring | Tidak |
| `mentor_hr` | Review peserta, hasil, dan report terbatas | Tidak |

Catatan implementasi role:
- Role minimum di atas direkomendasikan dibuat sebagai role Spatie dan di-seed sejak phase foundation.
- Permission `module.action` dipetakan ke role melalui relasi `role_has_permissions`, bukan hardcode di UI.

## 4. Permission grouping by module

### Konvensi penamaan

- Gunakan format `module.action` agar mudah dipetakan ke endpoint dan policy backend.
- Pisahkan aksi baca detail dari mutasi bila dibutuhkan, misalnya `users.read` dan `users.read_detail`.
- Gunakan suffix aksi yang eksplisit untuk area sensitif, misalnya `payments.manual_mark_paid`, `tokens.adjust`, atau `audit_logs.read_sensitive`.

### Kelompok permission minimum

| Modul | Read | Write | Publish | Export | Sensitive |
| --- | --- | --- | --- | --- | --- |
| Users | `users.read`, `users.read_detail` | `users.status_update`, `users.password_reset`, `users.role_update` | - | `users.export` opsional | `users.role_update`, `users.password_reset`, `users.audit_read` |
| Payments | `payments.read`, `payments.detail.read`, `payments.callback_history.read` | - | - | `payments.export` | `payments.manual_mark_paid` |
| Tokens | `tokens.read`, `token_transactions.read` | `tokens.adjust` | - | `tokens.export` | `tokens.adjust` |
| Token Packages | `token_packages.read`, `token_packages.read_detail` | `token_packages.create`, `token_packages.update`, `token_packages.price_update`, `token_packages.status_update` | - | `token_packages.export` opsional | `token_packages.price_update`, `token_packages.archive` |
| Question Bank | `questions.read`, `questions.read_detail` | `questions.create`, `questions.update`, `questions.archive` | `questions.publish`, `questions.unpublish` | `questions.export` opsional | `questions.publish` |
| Tests | `tests.read`, `tests.read_detail` | `tests.create`, `tests.update`, `tests.status_update` | `tests.publish`, `tests.unpublish` | `tests.export` opsional | `tests.publish`, `tests.unpublish` |
| Attempts | `attempts.read`, `attempts.read_detail` | `attempts.status_update` terbatas | - | `attempts.export` | `attempts.force_submit`, `attempts.score_override` opsional |
| Reports | `reports.read`, `reports.read_detail` | `reports.regenerate` opsional | `reports.publish` opsional | `reports.export` | `reports.export_sensitive` opsional |
| Exports | `exports.read`, `exports.read_all` | `exports.request` | - | `exports.download` | `exports.download_sensitive` |
| Audit Logs | `audit_logs.read` | - | - | `audit_logs.export` opsional | `audit_logs.read_sensitive`, `audit_logs.trace_sensitive_actions` |

## 5. Permission matrix in table form where helpful

### Matrix per role

| Permission | Superadmin | Admin operasional | Mentor/HR opsional |
| --- | --- | --- | --- |
| `users.read` | Ya | Ya | Ya terbatas |
| `users.read_detail` | Ya | Ya | Ya terbatas |
| `users.status_update` | Ya | Ya terbatas | Tidak |
| `users.password_reset` | Ya | Tidak | Tidak |
| `users.role_update` | Ya | Tidak | Tidak |
| `payments.read` | Ya | Ya | Tidak |
| `payments.detail.read` | Ya | Ya | Tidak |
| `payments.callback_history.read` | Ya | Ya | Tidak |
| `payments.manual_mark_paid` | Ya | Tidak | Tidak |
| `tokens.read` | Ya | Ya | Tidak |
| `token_transactions.read` | Ya | Ya | Tidak |
| `tokens.adjust` | Ya | Tidak | Tidak |
| `token_packages.read` | Ya | Ya | Tidak |
| `token_packages.update` | Ya | Ya terbatas | Tidak |
| `token_packages.price_update` | Ya | Tidak | Tidak |
| `questions.read` | Ya | Ya | Ya terbatas |
| `questions.create` | Ya | Ya terbatas | Tidak |
| `questions.update` | Ya | Ya terbatas | Tidak |
| `questions.publish` | Ya | Tidak atau sangat terbatas | Tidak |
| `tests.read` | Ya | Ya | Ya terbatas |
| `tests.create` | Ya | Ya terbatas | Tidak |
| `tests.update` | Ya | Ya terbatas | Tidak |
| `tests.publish` | Ya | Tidak atau sangat terbatas | Tidak |
| `attempts.read` | Ya | Ya | Ya terbatas |
| `attempts.export` | Ya | Ya terbatas | Ya terbatas |
| `reports.read` | Ya | Ya | Ya |
| `reports.export` | Ya | Ya terbatas | Ya terbatas |
| `exports.request` | Ya | Ya terbatas | Ya terbatas |
| `exports.download` | Ya | Ya terbatas | Ya terbatas |
| `exports.download_sensitive` | Ya | Tidak | Tidak |
| `audit_logs.read` | Ya | Ya terbatas | Tidak |
| `audit_logs.read_sensitive` | Ya | Tidak | Tidak |
| `audit_logs.trace_sensitive_actions` | Ya | Tidak | Tidak |

### Catatan implementasi matrix

- Label `Ya terbatas` berarti permission dapat diberikan, tetapi harus dibatasi per modul, per data scope, atau per tenant bila relevan.
- Jika suatu aksi tidak dibutuhkan pada MVP, lebih aman tidak memberikan permission sama sekali daripada memberi akses read-write generik.
- Permission sensitif harus dipisahkan dari permission operasional umum walau masih berada dalam modul yang sama.

## 6. Sensitive permissions and guardrails

### Permission sensitif minimum

- `payments.manual_mark_paid`
- `tokens.adjust`
- `users.role_update`
- `users.password_reset`
- `questions.publish`
- `tests.publish`
- `exports.download_sensitive`
- `audit_logs.read_sensitive`
- `audit_logs.trace_sensitive_actions`

### Guardrail wajib

- `manual mark as paid` wajib dianggap aksi finansial sensitif dan hanya boleh dijalankan `superadmin`.
- `token adjustment` manual wajib dianggap aksi sensitif dan hanya boleh dijalankan `superadmin` melalui ledger atau transaction record yang terkontrol.
- Aksi sensitif wajib meminta alasan atau referensi tiket internal.
- Aksi sensitif wajib menyimpan `before` dan `after` yang jelas.
- Aksi sensitif sebaiknya memerlukan konfirmasi eksplisit di UI, tetapi kontrol utama tetap di backend.
- Export sensitif wajib memeriksa permission tambahan dan masa berlaku file download.
- Audit log bersifat append-only dan tidak boleh dapat diubah oleh admin operasional.

### Daftar guardrail per aksi sensitif

| Aksi sensitif | Guardrail minimum |
| --- | --- |
| `payments.manual_mark_paid` | Hanya `superadmin`, wajib alasan, validasi state payment, idempotent, audit lengkap |
| `tokens.adjust` | Hanya `superadmin`, tidak boleh update saldo langsung tanpa ledger, wajib alasan, audit lengkap |
| `users.role_update` | Tidak boleh pada akun sendiri, tidak boleh menurunkan proteksi superadmin terakhir, audit lengkap |
| `users.password_reset` | Tidak menampilkan password lama, gunakan reset flow aman, audit lengkap |
| `questions.publish` / `tests.publish` | Validasi draft lengkap, simpan actor dan versi, audit publish/unpublish |
| `exports.download_sensitive` | URL time-bound, audit download, cek ownership/scope |

## 7. Role escalation and self-protection rules

- Self-escalation wajib dilarang total.
- Admin tidak boleh mengubah role dirinya sendiri.
- Admin tidak boleh menambah permission sensitif ke dirinya sendiri.
- Admin tidak boleh menonaktifkan guardrail yang melindungi akun sendiri.
- Admin tidak boleh menurunkan status akunnya ke state yang mem-bypass audit atau approval.
- Admin operasional tidak boleh mengubah role admin lain.
- Jika sistem memakai granular permission assignment, actor tidak boleh memberi permission yang tidak ia miliki atau yang berada di luar scope delegasinya.
- Sistem harus mencegah penghapusan atau penurunan akses pada `superadmin` terakhir yang aktif.
- Semua percobaan self-escalation atau perubahan terlarang harus dicatat sebagai audit event yang ditolak.

### Rule evaluasi target

| Rule | Keputusan |
| --- | --- |
| Actor mengubah role akun sendiri | Tolak |
| Actor menambah permission sensitif ke akun sendiri | Tolak |
| Admin operasional mengubah role admin lain | Tolak |
| Superadmin mengubah role admin lain sesuai policy | Izinkan bila valid |
| Penghapusan proteksi pada superadmin terakhir aktif | Tolak |

## 8. Backend enforcement notes

- Terapkan permission check di layer backend per endpoint dan per aksi, bukan hanya di middleware role global.
- Gunakan trait dan relasi dari Spatie Laravel Permission untuk membaca role/permission actor secara konsisten di policy dan middleware.
- Gunakan policy yang memeriksa `actor`, `action`, `resource`, dan `target` bila aksi menyentuh entitas tertentu.
- Pisahkan pemeriksaan `read`, `write`, `publish`, `export`, dan `sensitive` agar endpoint tidak memakai permission generik seperti `admin.full_access`.
- Validasi self-protection harus dilakukan di backend walau UI sudah menyembunyikan tombolnya.
- Untuk aksi finansial, gunakan transaksi database yang konsisten dan idempotent.
- `manual mark as paid` dan `tokens.adjust` harus berjalan melalui ledger atau record mutasi terkontrol, bukan update field saldo atau status secara diam-diam.
- Audit log harus mencatat hasil sukses maupun penolakan akses untuk aksi penting.
- Export sensitif harus memakai whitelist kolom dan sanitasi field.
- Jika ada cache permission, invalidasi harus terjadi segera setelah perubahan role atau permission berhasil disimpan.
- Endpoint list dan detail tetap harus membatasi field yang dikembalikan sesuai permission, bukan hanya membatasi akses halaman.

## 9. Checklist implementasi

- Definisikan enum atau registry permission berbasis aksi dengan format `module.action`.
- Petakan permission ke role minimum: `superadmin`, `admin_operasional`, dan `mentor_hr` bila dipakai.
- Seed role dan permission melalui Spatie Laravel Permission pada phase foundation agar environment dev, staging, dan production konsisten.
- Pisahkan permission sensitif dari permission operasional umum.
- Implementasikan middleware autentikasi admin dan policy authorization per endpoint.
- Tambahkan rule backend untuk melarang self-escalation dan perubahan role pada akun sendiri.
- Tambahkan proteksi `superadmin` terakhir aktif agar tidak dapat didowngrade atau dinonaktifkan.
- Pastikan `manual mark as paid` hanya tersedia untuk `superadmin` dan wajib alasan.
- Pastikan `tokens.adjust` hanya tersedia untuk `superadmin` dan wajib ledger plus audit lengkap.
- Tambahkan audit log `before/after` untuk seluruh aksi sensitif dan perubahan state penting.
- Batasi export sensitif dengan permission terpisah, sanitasi kolom, dan URL download time-bound.
- Pastikan test authorization mencakup kasus allow, deny, self-action, dan cross-role.
- Sinkronkan visibilitas menu frontend dengan permission backend tanpa menjadikan frontend sebagai source of truth.

## 10. Kesimpulan

- Permission admin Sentosaku Academy harus berbasis aksi, minimum privilege, dan ditegakkan penuh di backend.
- Pemisahan jelas antara `read`, `write`, `publish`, `export`, dan `sensitive` mengurangi risiko akses berlebihan.
- `manual mark as paid`, `token adjustment`, dan perubahan role admin adalah area paling sensitif yang wajib dibatasi ketat.
- Larangan self-escalation dan rule self-protection harus menjadi kebijakan inti, bukan tambahan opsional.
