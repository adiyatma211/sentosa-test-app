# Checklist Implementasi Admin Foundation

## Tujuan Modul

- [ ] Menyediakan fondasi admin panel yang aman sebelum modul operasional dibuka.
- [ ] Menegakkan autentikasi admin berbasis Laravel Breeze, session security, permission registry Spatie, dan audit log dasar.
- [ ] Memastikan backend menjadi source of truth untuk akses, status akun, dan guardrail sensitif.

## Dependency Singkat

- [ ] Mengacu pada `admin auth`, `permission matrix`, `audit log`, dan `entity status reference`.
- [ ] Menjadi prasyarat untuk modul users, payments, question bank, test management, attempts, export, dan audit tracing.
- [ ] Membutuhkan keputusan role minimum Spatie: `superadmin`, `admin_operasional`, dan role opsional bila benar-benar diperlukan.

## Checklist Backend

- [ ] Pasang Laravel Breeze sebagai scaffolding auth admin dan sesuaikan flow login/logout untuk area admin.
- [ ] Sediakan endpoint atau route login admin, logout, dan validasi session admin.
- [ ] Terapkan password hashing kuat, rate limit login, dan temporary lock untuk percobaan gagal berulang.
- [ ] Validasi status akun admin sebelum login: `ACTIVE`, `INACTIVE`, `SUSPENDED`, `LOCKED`.
- [ ] Pasang Spatie Laravel Permission untuk role/permission admin.
- [ ] Definisikan registry permission berbasis aksi dengan format `module.action` dan sinkronkan ke permission Spatie.
- [ ] Implementasikan policy backend untuk autentikasi, permission check, dan self-protection rules.
- [ ] Tolak self-escalation, perubahan role akun sendiri, dan downgrade `superadmin` terakhir aktif.
- [ ] Tulis audit event dasar untuk login sukses, login gagal, logout, access denied, dan aksi sensitif.
- [ ] Standarkan payload audit: `actor`, `action`, `target_type`, `target_id`, `reason`, `before`, `after`, `result`, `timestamp`, `reference_id`.
- [ ] Siapkan status reference lintas entitas agar transisi state tidak ambigu di modul lanjutan.

## Checklist Frontend Admin

- [ ] Buat halaman login admin dengan error state yang jelas dan aman.
- [ ] Tetapkan pendekatan frontend admin: custom Laravel Blade + Tailwind CSS + DaisyUI.
- [ ] Tambahkan route guard untuk halaman admin berdasarkan session Laravel Breeze dan status login.
- [ ] Terapkan menu gating berbasis permission tanpa menjadikan frontend sebagai sumber otorisasi.
- [ ] Tampilkan state akun tidak aktif/terkunci/suspended secara eksplisit saat login ditolak.
- [ ] Siapkan layout admin dasar, shell navigasi, dan fallback unauthorized/forbidden page.
- [ ] Bangun shell admin awal dengan komponen DaisyUI untuk sidebar, topbar, breadcrumb, card summary, form, table, modal, dan alert.
- [ ] Standarkan tema, token spacing, dan pola komponen DaisyUI agar halaman admin konsisten sejak phase foundation.
- [ ] Pastikan session expiry dan logout paksa tercermin jelas di UI.

## Checklist Database/Schema Jika Relevan

- [ ] Pastikan tabel `users` mendukung `status`, `password`, `remember_token`, `last_login_at`, dan audit metadata.
- [ ] Gunakan tabel bawaan Spatie Laravel Permission: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, dan `role_has_permissions`.
- [ ] Siapkan tabel append-only untuk `audit_logs`.
- [ ] Siapkan tabel `user_status_histories` untuk histori perubahan status akun.
- [ ] Siapkan `password_reset_requests` dengan `token_hash`, expiry, dan status.
- [ ] Tambahkan index/constraint untuk email unik, relasi role-permission Spatie, dan query audit minimum.

## Checklist Permission/Policy

- [ ] Petakan permission minimum per modul dan per role sebelum membuka route admin.
- [ ] Pastikan semua endpoint admin memeriksa auth, status akun, dan permission per aksi.
- [ ] Pastikan middleware auth/session Laravel Breeze dan policy Spatie terpasang konsisten pada route admin.
- [ ] Catat percobaan akses terlarang sebagai audit event yang ditolak.
- [ ] Pisahkan permission sensitif dari permission operasional umum.
- [ ] Tetapkan policy alasan wajib untuk aksi sensitif yang akan dipakai modul lanjutan.

## Checklist QA/Testing

- [ ] Uji login sukses, login gagal, akun terkunci, akun suspended, dan logout.
- [ ] Uji permission allow/deny untuk endpoint inti admin.
- [ ] Uji self-escalation, perubahan role akun sendiri, dan proteksi `superadmin` terakhir aktif.
- [ ] Uji penulisan audit log untuk login, access denied, dan perubahan status admin.
- [ ] Uji route guard frontend, unauthorized page, dan session expiry flow.
- [ ] Uji shell/layout admin Blade + DaisyUI pada viewport desktop dan mobile agar navigasi dasar tetap usable.

## Checklist Done Criteria

- [ ] Admin dapat login dan logout secara aman dengan session yang valid.
- [ ] Permission backend aktif dan menolak akses yang tidak berwenang.
- [ ] Laravel Breeze menjadi fondasi auth/session admin dan Spatie Laravel Permission menjadi fondasi role/permission admin.
- [ ] Audit log dasar tersimpan konsisten untuk auth dan aksi sensitif.
- [ ] Guardrail self-protection berjalan di backend, bukan hanya di UI.
- [ ] Shell admin dasar berbasis Blade + Tailwind CSS + DaisyUI siap dipakai sebagai fondasi modul berikutnya.
- [ ] Fondasi ini cukup stabil untuk menjadi base implementasi semua modul admin berikutnya.
