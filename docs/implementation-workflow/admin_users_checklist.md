# Checklist Implementasi Admin Users

## Tujuan Modul

- [x] Menyediakan workflow operasional untuk melihat, mencari, memfilter, dan meninjau detail user.
- [x] Mengelola perubahan status user dan recovery akses admin internal secara aman.
- [ ] Menjaga histori payment, token, attempt, report, dan audit tetap utuh saat ada perubahan user.

## Dependency Singkat

- [x] Bergantung pada `admin auth`, `permission matrix`, dan `audit log` dasar.
- [ ] Perlu integrasi ringkasan ke modul payment, token, attempts, dan reports untuk halaman detail user.
- [ ] Mengikuti guardrail self-protection untuk akun admin internal.

## Checklist Backend

- [x] Sediakan endpoint list user dengan pagination, search, filter, dan sorting yang whitelist.
- [x] Sediakan endpoint detail user beserta summary payment, token, attempt, report, dan audit ringkas.
- [x] Validasi perubahan status user melalui state transition yang eksplisit.
- [x] Implementasikan reset password admin internal dengan link/token sekali pakai yang time-bound.
- [x] Pastikan perubahan sensitif menyimpan `reason`, `before`, `after`, `actor`, dan timestamp.
- [ ] Gunakan soft delete/deactivation untuk akun yang sudah punya histori operasional.
- [x] Cegah admin operasional mengubah role admin lain atau akun dirinya sendiri di luar policy.

## Checklist Frontend Admin

- [x] Buat halaman list user dengan filter status, role, keyword, dan rentang tanggal bila relevan.
- [x] Buat halaman detail user dengan section profil, token, payment, attempt, report, dan audit ringkas.
- [x] Tampilkan hanya aksi yang diizinkan sesuai permission actor.
- [x] Tambahkan modal konfirmasi untuk perubahan status dengan alasan wajib pada aksi sensitif.
- [x] Sediakan flow reset password admin internal yang tidak pernah menampilkan password lama.
- [ ] Tangani empty state, loading state, dan forbidden state dengan jelas.

## Checklist Database/Schema Jika Relevan

- [ ] Pastikan `users` menyimpan email unik, status, role, dan metadata login.
- [x] Gunakan `user_status_histories` untuk histori perubahan status.
- [ ] Gunakan `password_reset_requests` untuk flow reset yang aman.
- [ ] Pastikan relasi read-only ke payment, token transaction, attempts, dan reports dapat di-query efisien.
- [ ] Tambahkan index untuk email, status, role, dan tanggal registrasi bila dibutuhkan list besar.

## Checklist Permission/Policy

- [x] Terapkan permission minimum: `users.read`, `users.read_detail`, `users.status_update`, `users.role_update`, `users.password_reset`.
- [x] Pastikan `users.role_update` hanya untuk `superadmin` atau actor yang benar-benar berwenang.
- [x] Larang self-escalation dan perubahan role akun sendiri.
- [x] Batasi reset password admin internal ke role yang memiliki SOP recovery resmi.
- [x] Audit seluruh perubahan status, role, dan reset password.

## Checklist QA/Testing

- [x] Uji list user dengan kombinasi search, filter, pagination, dan sorting.
- [x] Uji detail user untuk user biasa dan admin internal.
- [x] Uji perubahan status valid dan transisi yang harus ditolak.
- [ ] Uji reset password time-bound, one-time use, dan invalid token case.
- [ ] Uji bahwa akun dengan histori tidak bisa di-hard delete dari workflow normal.
- [x] Uji visibilitas tombol frontend sinkron dengan permission backend.

## Checklist Done Criteria

- [x] Admin dapat menemukan user dengan cepat dari list dan filter yang stabil.
- [x] Detail user menampilkan konteks operasional tanpa membuka celah bypass permission modul lain.
- [x] Perubahan status dan reset password berjalan aman serta tercatat di audit log.
- [x] Guardrail self-protection tetap berlaku untuk akun admin internal.
- [ ] Histori lintas modul tetap aman setelah mutasi user.
