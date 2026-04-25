# Checklist Implementasi Admin Payments

## Tujuan Modul

- [ ] Menyediakan monitoring payment admin yang aman, jelas, dan dapat diaudit.
- [ ] Memastikan callback gateway diproses idempotent dan token credit hanya terjadi melalui ledger terkontrol.
- [ ] Membatasi aksi `manual mark as paid` ke jalur koreksi yang sangat ketat.

## Dependency Singkat

- [ ] Bergantung pada `permission matrix`, `audit log`, `token packages`, `users`, dan `token_transactions`.
- [ ] Memerlukan integrasi callback gateway, verifikasi signature, dan boundary transaksi database yang konsisten.
- [ ] Mengikuti guardrail finansial dari workflow admin panel dan permission matrix.

## Checklist Backend

- [ ] Sediakan endpoint list payment dengan search, filter status, channel, gateway, tanggal, dan reference.
- [ ] Sediakan endpoint detail payment dengan snapshot package/order, callback history, token effect, dan audit terkait.
- [ ] Implementasikan processor callback yang memverifikasi signature, source, dan payload wajib.
- [ ] Terapkan idempotency memakai `provider_event_id` atau fingerprint callback unik.
- [ ] Pastikan update status payment dan pembuatan `token_transactions` berada dalam transaksi database yang sama atau konsisten.
- [ ] Tandai anomali seperti `PAID` tanpa token transaction.
- [ ] Implementasikan `manual mark as paid` dengan alasan wajib, validasi final state, dan audit lengkap.
- [ ] Pastikan token credit tidak pernah dilakukan lewat update saldo langsung.

## Checklist Frontend Admin

- [ ] Buat halaman list payment dengan kolom status, nominal, user, package, provider, reference, dan waktu.
- [ ] Buat filter cepat untuk status payment, tanggal, provider, channel, dan keyword reference.
- [ ] Buat halaman detail payment dengan blok ringkasan, callback history, token effect, dan audit trail.
- [ ] Tampilkan badge anomali operasional bila status payment dan token effect tidak sinkron.
- [ ] Sembunyikan aksi `manual mark as paid` untuk actor tanpa permission, namun tetap andalkan backend enforcement.
- [ ] Tambahkan form konfirmasi `manual mark as paid` dengan alasan wajib dan ringkasan risiko.

## Checklist Database/Schema Jika Relevan

- [ ] Pastikan tabel `payments` menyimpan snapshot package, amount, provider, reference, status, dan metadata manual action.
- [ ] Gunakan `payment_callbacks` append-only untuk histori webhook dan forensik.
- [ ] Gunakan `payment_status_histories` untuk jejak transisi status.
- [ ] Pastikan `token_transactions` memiliki `source_type`, `source_id`, dan `idempotency_key` yang dapat ditelusuri.
- [ ] Tambahkan unique constraint untuk event callback unik dan index untuk status/reference/query operasional.

## Checklist Permission/Policy

- [ ] Terapkan permission minimum: `payments.read`, `payments.detail.read`, `payments.callback_history.read`, `payments.manual_mark_paid`.
- [ ] Pastikan `payments.manual_mark_paid` hanya dimiliki `superadmin`.
- [ ] Batasi akses payload callback mentah dan external reference sensitif sesuai role.
- [ ] Wajibkan alasan dan audit lengkap untuk semua tindakan manual finansial.
- [ ] Tolak state transition yang menurunkan final state secara tidak sah.

## Checklist QA/Testing

- [ ] Uji list dan filter payment dengan dataset campuran status dan provider.
- [ ] Uji callback valid, callback duplikat, signature invalid, dan payment tidak ditemukan.
- [ ] Uji bahwa callback ulang tidak menggandakan token credit.
- [ ] Uji `manual mark as paid` pada state valid, state konflik, dan actor tanpa izin.
- [ ] Uji kasus anomali `PAID` tanpa token transaction agar terdeteksi di backend dan UI.
- [ ] Uji audit trail untuk callback, manual action, dan perubahan status payment.

## Checklist Done Criteria

- [ ] Admin dapat meninjau payment dan callback history secara utuh dari UI.
- [ ] Payment sukses selalu memiliki token effect yang terkontrol dan dapat ditelusuri.
- [ ] Callback berjalan idempotent dan aman dari duplikasi efek finansial.
- [ ] `Manual mark as paid` hanya tersedia pada jalur superadmin dengan audit lengkap.
- [ ] Kasus anomali payment dapat ditemukan cepat untuk tindak lanjut operasional.
