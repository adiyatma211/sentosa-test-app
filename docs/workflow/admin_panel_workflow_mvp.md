# Sentosaku Academy — Admin Panel Workflow MVP

## 1. Tujuan dokumen

- Mendefinisikan alur kerja admin panel untuk MVP Sentosaku Academy secara implementatif, terstruktur, dan mudah diturunkan ke backlog engineering.
- Membatasi cakupan hanya pada kebutuhan operasional admin internal, bukan fitur learner/candidate.
- Menetapkan standar kontrol akses, keamanan, auditability, dan integritas data sejak tahap awal implementasi.
- Menjadi referensi tunggal untuk tim product, engineering, QA, dan ops dalam membangun panel admin.

## 2. Prinsip admin panel

- Admin panel harus berorientasi operasi internal yang aman, sederhana, dan dapat diaudit.
- Semua aksi penting wajib dapat ditelusuri: siapa melakukan apa, kapan, pada data apa, dan nilai sebelum/sesudah.
- Default akses harus minimum privilege.
- Semua mutasi data finansial, token, publikasi test, dan perubahan status penting harus memiliki jejak audit.
- Admin panel MVP harus mengutamakan kestabilan operasional daripada fleksibilitas yang berlebihan.
- Setiap workflow harus memiliki status yang eksplisit, tidak bergantung pada interpretasi manual.
- Data historis attempt, score, result, dan transaksi tidak boleh rusak oleh perubahan admin di masa depan.

## 3. Role dan akses admin

### Superadmin

- Akses penuh ke seluruh modul admin.
- Dapat mengelola role admin lain.
- Dapat melakukan tindakan sensitif berikut:
  - manual mark as paid
  - manual token adjustment
  - pembatalan transaksi tertentu sesuai SOP
  - akses penuh audit log
  - pengaturan publish/unpublish test yang kritikal
- Manual mark as paid harus dibatasi hanya untuk superadmin.

### Admin operasional

- Fokus pada operasional harian.
- Dapat melihat dashboard, user, package, payment, kategori, bank soal, test, attempt, report, dan export sesuai scope.
- Tidak boleh melakukan manual mark as paid.
- Tidak boleh mengubah role admin lain.
- Dapat melakukan aksi non-finansial yang relevan sesuai izin granular.

### Mentor/HR opsional

- Role opsional untuk tahap lanjutan atau tenant tertentu.
- Akses dibatasi pada data peserta, hasil, report, dan sesi HR yang relevan.
- Tidak memiliki akses ke payment, token package master, atau audit log penuh kecuali diberikan secara eksplisit.

### Prinsip akses minimum

- Setiap endpoint admin wajib memeriksa autentikasi dan role/permission.
- Permission disarankan berbasis aksi, misalnya:
  - `users.read`
  - `users.write`
  - `payments.read`
  - `payments.manual_mark_paid`
  - `tokens.adjust`
  - `questions.publish`
  - `reports.export`
  - `audit_logs.read`

## 4. Workflow login admin

### Tujuan

- Memastikan hanya admin terotorisasi yang dapat mengakses panel.

### Flow utama

1. Admin membuka halaman login admin.
2. Admin memasukkan email/username dan password.
3. Sistem memvalidasi kredensial.
4. Jika valid, sistem memeriksa status akun admin.
5. Jika akun aktif, sistem membuat session atau token auth admin.
6. Sistem mencatat login success ke audit log atau auth log.
7. Admin diarahkan ke dashboard sesuai role.

### Validasi dan keamanan

- Hanya akun dengan status `ACTIVE` yang boleh login.
- Password wajib di-hash kuat.
- Rate limit login wajib diterapkan.
- Lock sementara setelah sejumlah percobaan gagal.
- Session admin harus memiliki expiry dan mekanisme logout.
- Login gagal juga harus tercatat minimal untuk monitoring keamanan.
- Jika tersedia, 2FA dapat disiapkan sebagai enhancement P1/P2.

### Status terkait

- `ACTIVE`
- `INACTIVE`
- `SUSPENDED`
- `LOCKED`

## 5. Workflow dashboard admin

### Tujuan

- Memberikan ringkasan operasional harian dan indikator masalah yang perlu ditindaklanjuti.

### Komponen minimum MVP

- Ringkasan total user.
- Ringkasan total pembayaran dengan status penting.
- Ringkasan token package aktif.
- Jumlah test published.
- Jumlah attempt berjalan, selesai, dan bermasalah.
- Shortcut ke modul operasional utama.

### Flow

1. Admin login dan masuk ke dashboard.
2. Sistem memuat widget sesuai role.
3. Sistem hanya menampilkan data yang boleh diakses role tersebut.
4. Admin memilih widget untuk drill-down ke modul detail.

### Catatan implementasi

- Semua angka dashboard sebaiknya berasal dari query agregasi yang konsisten.
- Gunakan filter tanggal yang jelas jika metrik bersifat periodik.
- Dashboard bukan sumber edit data; tindakan perubahan tetap dilakukan di modul masing-masing.

## 6. Workflow manajemen user

### Tujuan

- Mengelola data user peserta dan akun admin secara aman.

### Scope MVP

- List user.
- Search dan filter.
- Lihat detail user.
- Ubah status user tertentu.
- Reset password admin internal sesuai SOP bila diperlukan.

### Flow list dan detail

1. Admin membuka modul user.
2. Sistem menampilkan daftar user dengan filter status, role, dan keyword.
3. Admin memilih user.
4. Sistem menampilkan profil, histori pembelian, token balance, attempt, dan report terkait.

### Flow perubahan status

1. Admin memilih aksi perubahan status.
2. Sistem memeriksa permission.
3. Sistem menampilkan konfirmasi.
4. Sistem menyimpan status baru.
5. Sistem membuat audit log berisi before/after.

### Aturan penting

- Email unik dan tidak boleh bentrok.
- Role admin tidak boleh diubah oleh admin operasional jika bukan kewenangannya.
- Perubahan sensitif seperti suspend user/admin wajib diaudit.
- Soft delete lebih aman dibanding hard delete untuk akun yang sudah punya histori transaksi/attempt.

## 7. Workflow manajemen token package

### Tujuan

- Mengelola produk token yang dapat dibeli user.

### Entitas minimum

- Nama package.
- Jumlah token.
- Harga.
- Status aktif/nonaktif.
- Deskripsi singkat.

### Flow CRUD dasar

1. Admin membuka modul token package.
2. Admin membuat atau mengubah package.
3. Sistem memvalidasi field wajib.
4. Sistem menyimpan data.
5. Sistem membuat audit log untuk create/update/status change.

### Aturan implementasi

- Package nonaktif tidak boleh dibeli baru, tetapi histori transaksi lama tetap valid.
- Perubahan harga package tidak boleh mengubah histori payment lama.
- Jika package dipakai pada transaksi lama, simpan snapshot item transaksi saat checkout.

### Status package

- `ACTIVE`
- `INACTIVE`
- `ARCHIVED` opsional jika dibutuhkan

## 8. Workflow payment dan callback

### Tujuan

- Mengelola pembayaran user dan memastikan callback gateway diproses aman.

### Flow pembayaran standar

1. User membuat order token package.
2. Sistem membuat record payment berstatus awal.
3. User diarahkan ke payment gateway.
4. Gateway mengirim callback/webhook ke backend.
5. Sistem memverifikasi signature dan validitas payload.
6. Sistem mencocokkan payment dengan order internal.
7. Sistem memperbarui status payment.
8. Jika pembayaran sukses, sistem menambahkan token melalui transaksi token yang terkontrol.
9. Sistem mencatat audit log dan event penting.

### Flow review payment di admin

1. Admin membuka modul payment.
2. Admin melihat daftar payment berdasarkan status.
3. Admin membuka detail payment untuk melihat user, package, nominal, reference, callback history, dan token effect.

### Aturan keamanan dan audit

- Callback wajib idempotent.
- Signature verification wajib.
- Jangan percaya payload tanpa verifikasi sumber.
- Payment sukses yang memengaruhi token harus menghasilkan catatan transaksi yang jelas.
- Manual mark as paid harus dibatasi hanya untuk superadmin.
- Saat manual mark as paid dilakukan, sistem wajib:
  - meminta alasan
  - mencatat actor
  - menyimpan before/after status payment
  - membuat token transaction bila token memang dikreditkan
  - membuat audit log lengkap

### Status payment yang disarankan

- `PENDING`
- `WAITING_PAYMENT`
- `PAID`
- `FAILED`
- `EXPIRED`
- `CANCELLED`
- `REFUNDED` opsional

## 9. Workflow adjustment token manual dengan audit log

### Tujuan

- Menangani koreksi token secara manual dalam kasus terbatas dan terkontrol.

### Prinsip utama

- Manual token adjustment adalah aksi sensitif.
- Semua manual token adjustments harus membuat `token_transactions` dan `audit_logs`.
- Tidak boleh ada perubahan saldo token langsung tanpa pencatatan transaksi.

### Flow

1. Superadmin membuka detail user atau modul token adjustment.
2. Superadmin memilih tipe adjustment: tambah atau kurangi token.
3. Superadmin mengisi jumlah token, alasan, dan referensi kasus/tiket.
4. Sistem memvalidasi permission dan input.
5. Sistem membuat `token_transactions`.
6. Sistem memperbarui saldo token user berdasarkan ledger atau mekanisme konsisten lain.
7. Sistem membuat `audit_logs` dengan detail lengkap.
8. Sistem menampilkan hasil adjustment.

### Data audit minimum

- actor id
- target user id
- jenis adjustment
- jumlah token
- saldo sebelum
- saldo sesudah
- alasan
- reference id atau nomor tiket
- timestamp

### Aturan tambahan

- Pengurangan token tidak boleh membuat saldo invalid kecuali sistem memang mendukung negative balance secara eksplisit.
- Alasan wajib, tidak boleh kosong.
- Disarankan ada approval SOP di level bisnis walau MVP dapat tetap single-actor oleh superadmin.

## 10. Workflow manajemen kategori test

### Tujuan

- Mengelola pengelompokan test agar navigasi dan reporting rapi.

### Scope MVP

- Buat kategori.
- Ubah nama/deskripsi.
- Aktif/nonaktif kategori.
- List kategori.

### Flow

1. Admin membuka modul kategori test.
2. Admin membuat atau mengubah kategori.
3. Sistem memvalidasi nama unik sesuai kebutuhan.
4. Sistem menyimpan perubahan dan membuat audit log.

### Aturan implementasi

- Kategori nonaktif tidak boleh dipakai untuk test baru jika aturan bisnis menghendaki.
- Test lama yang sudah terkait kategori harus tetap terbaca historis.

## 11. Workflow manajemen bank soal

### Tujuan

- Mengelola kumpulan soal secara aman tanpa merusak histori pengerjaan.

### Scope MVP

- Buat soal.
- Edit draft soal.
- Review internal.
- Publish soal untuk dipakai test.
- Nonaktifkan soal bila perlu.

### Struktur minimum soal

- kategori
- tipe soal
- pertanyaan
- opsi jawaban jika relevan
- kunci jawaban atau rubrik skor
- tingkat kesulitan opsional
- status publish

### Flow pembuatan soal

1. Admin membuka bank soal.
2. Admin membuat soal baru sebagai draft.
3. Sistem memvalidasi field wajib.
4. Admin menyimpan draft.
5. Admin berwenang melakukan publish saat soal siap.

### Aturan kritikal histori

- Editing published questions tidak boleh merusak historical attempts.
- Cara yang disarankan:
  - gunakan versioning soal, atau
  - lakukan clone-as-new-version saat edit setelah publish, atau
  - simpan snapshot question content pada test/attempt ketika test dimulai
- Jangan overwrite isi soal published yang sudah dipakai attempt historis tanpa strategi immutability.

### Status soal

- `DRAFT`
- `IN_REVIEW` opsional
- `PUBLISHED`
- `INACTIVE`
- `ARCHIVED` opsional

## 12. Workflow manajemen test

### Tujuan

- Menyusun test dari bank soal dan mengontrol lifecycle test.

### Scope MVP

- Buat test.
- Tentukan metadata test.
- Pilih soal.
- Atur durasi dan aturan submit.
- Publish/unpublish sesuai policy.

### Data minimum test

- nama test
- kategori
- deskripsi
- daftar soal atau rule pengambilan soal
- durasi
- passing score jika ada
- status publish

### Flow

1. Admin membuat draft test.
2. Admin memilih kategori dan soal.
3. Sistem memvalidasi komposisi test.
4. Admin menyimpan draft.
5. Admin melakukan publish jika siap digunakan.

### Aturan penting

- Test published yang sudah digunakan attempt sebaiknya immutable untuk elemen kritikal.
- Jika perlu revisi besar, buat versi test baru.
- Publish/unpublish harus tercatat di audit log.
- Perubahan scoring rule setelah ada attempt berjalan harus dibatasi ketat.

### Status test

- `DRAFT`
- `PUBLISHED`
- `UNPUBLISHED`
- `INACTIVE`
- `ARCHIVED` opsional

## 13. Workflow monitoring attempt dan result

### Tujuan

- Memantau progress pengerjaan test dan hasil akhirnya.

### Scope MVP

- List attempt.
- Filter per test, user, status, tanggal.
- Lihat detail result.
- Lihat score, waktu mulai, waktu submit, dan status akhir.

### Flow monitoring

1. Admin membuka modul attempt/result.
2. Sistem menampilkan daftar attempt.
3. Admin memfilter attempt tertentu.
4. Admin membuka detail untuk melihat jawaban, score, durasi, dan metadata penting.

### Aturan integritas nilai

- Admin tidak boleh mengubah final attempt scores tanpa audit yang sangat ketat.
- Pada MVP, disarankan tidak menyediakan fitur edit score manual kecuali benar-benar dibutuhkan.
- Jika suatu hari fitur koreksi manual diperlukan, wajib ada:
  - role sangat terbatas
  - alasan wajib
  - before/after score
  - actor dan timestamp
  - referensi kasus
  - audit log lengkap

### Status attempt yang disarankan

- `NOT_STARTED`
- `IN_PROGRESS`
- `SUBMITTED`
- `AUTO_SUBMITTED`
- `GRADED`
- `EXPIRED`
- `INVALIDATED` hanya untuk kasus khusus dan wajib audit

## 14. Workflow report/AI report/PDF

### Tujuan

- Menyediakan hasil yang dapat dibaca admin dan siap dibagikan sesuai izin.

### Scope MVP

- Lihat report hasil user.
- Generate AI report bila fitur tersedia.
- Generate PDF report.
- Download report sesuai permission.

### Flow report standar

1. Admin membuka detail result atau report.
2. Sistem menampilkan data score dan insight yang tersedia.
3. Admin dapat memicu generate AI report jika belum tersedia.
4. Sistem menyimpan hasil generate beserta timestamp.
5. Admin dapat mengunduh PDF jika report siap.

### Catatan implementasi

- AI report harus menyimpan versi prompt/template atau metadata generator jika memungkinkan.
- PDF sebaiknya dihasilkan dari snapshot data result, bukan query bebas yang dapat berubah.
- Akses report sensitif perlu dibatasi sesuai role.
- Semua aktivitas generate/re-generate penting sebaiknya tercatat.

## 15. Workflow HR session opsional tahap 2

### Tujuan

- Menampung proses lanjutan setelah test untuk kebutuhan HR atau mentor.

### Scope tahap 2

- Penjadwalan sesi HR/interview.
- Penugasan mentor/HR.
- Update outcome sesi.
- Catatan follow-up.

### Flow ringkas

1. Admin/HR membuka profil peserta yang lolos tahap tertentu.
2. Sistem membuat atau menjadwalkan sesi.
3. Mentor/HR mengisi outcome dan catatan.
4. Sistem menyimpan histori sesi dan audit log.

### Status sesi yang disarankan

- `SCHEDULED`
- `COMPLETED`
- `RESCHEDULED`
- `CANCELLED`
- `NO_SHOW`

## 16. Workflow export data

### Tujuan

- Memungkinkan data operasional diunduh untuk analisis atau pelaporan.

### Scope MVP

- Export user.
- Export payment.
- Export attempt/result.
- Export report ringkas.

### Flow

1. Admin membuka modul terkait.
2. Admin menerapkan filter.
3. Admin menekan tombol export.
4. Sistem memvalidasi permission dan batas data.
5. Sistem membuat file export.
6. Sistem mencatat aktivitas export di audit log.

### Aturan keamanan

- Export harus mengikuti permission role.
- Untuk data besar, gunakan job async bila perlu.
- File export sensitif sebaiknya memiliki masa berlaku akses terbatas.
- Aktivitas export perlu dicatat karena menyangkut data sensitif.

## 17. Audit log wajib

### Prinsip

- Audit log adalah komponen wajib, bukan tambahan.
- Semua aksi sensitif admin harus menghasilkan audit log.

### Aksi minimum yang wajib diaudit

- login admin sukses/gagal penting
- create/update/delete soft-delete data master penting
- perubahan role dan status admin
- publish/unpublish test
- perubahan bank soal published atau pembuatan versi baru
- manual mark as paid
- manual token adjustment
- perubahan status payment
- export data
- generate/re-generate report sensitif
- perubahan status attempt/result tertentu

### Field audit log minimum

- `actor_id`
- `actor_role`
- `action`
- `entity_type`
- `entity_id`
- `before_data` bila relevan
- `after_data` bila relevan
- `reason` untuk aksi manual sensitif
- `ip_address` bila tersedia
- `user_agent` bila tersedia
- `created_at`

### Aturan implementasi

- Audit log tidak boleh mudah diubah oleh admin biasa.
- Sebaiknya append-only.
- Tampilan audit log untuk admin operasional dapat dibatasi, sedangkan superadmin melihat penuh.

## 18. Status dan enum standar

### User/Admin

- `ACTIVE`
- `INACTIVE`
- `SUSPENDED`
- `LOCKED`

### Token package

- `ACTIVE`
- `INACTIVE`
- `ARCHIVED`

### Payment

- `PENDING`
- `WAITING_PAYMENT`
- `PAID`
- `FAILED`
- `EXPIRED`
- `CANCELLED`
- `REFUNDED`

### Question

- `DRAFT`
- `IN_REVIEW`
- `PUBLISHED`
- `INACTIVE`
- `ARCHIVED`

### Test

- `DRAFT`
- `PUBLISHED`
- `UNPUBLISHED`
- `INACTIVE`
- `ARCHIVED`

### Attempt

- `NOT_STARTED`
- `IN_PROGRESS`
- `SUBMITTED`
- `AUTO_SUBMITTED`
- `GRADED`
- `EXPIRED`
- `INVALIDATED`

### HR session

- `SCHEDULED`
- `COMPLETED`
- `RESCHEDULED`
- `CANCELLED`
- `NO_SHOW`

## 19. Prioritas implementasi admin: P0, P1, P2

### P0

- login admin dan session management
- role dasar dan permission minimal
- dashboard ringkas
- manajemen user dasar
- manajemen token package
- payment list/detail dan callback handling
- manual mark as paid oleh superadmin
- manual token adjustment dengan `token_transactions` dan `audit_logs`
- kategori test
- bank soal dasar dengan proteksi histori
- test management dasar
- monitoring attempt/result
- audit log minimum

### P1

- PDF report
- AI report dasar
- export data terkontrol
- filter dan search lebih kaya
- approval SOP operasional non-teknis

### P2

- HR session
- 2FA admin
- workflow approval berlapis untuk aksi sensitif
- asynchronous export/report pipeline yang lebih matang
- observability dan security analytics lebih lanjut

## 20. Checklist implementasi

- [ ] Halaman login admin terpisah dari user biasa.
- [ ] Password admin di-hash dan login diberi rate limit.
- [ ] Session/token admin memiliki expiry dan logout.
- [ ] Middleware role/permission diterapkan di seluruh endpoint admin.
- [ ] Dashboard hanya menampilkan data sesuai izin.
- [ ] User management memiliki list, filter, detail, dan update status.
- [ ] Token package memiliki create, update, active/inactive, dan audit log.
- [ ] Payment callback memverifikasi signature dan idempotent.
- [ ] Manual mark as paid dibatasi hanya untuk superadmin.
- [ ] Manual mark as paid mewajibkan alasan dan audit log.
- [ ] Semua manual token adjustments membuat `token_transactions` dan `audit_logs`.
- [ ] Kategori test memiliki CRUD dasar dan status.
- [ ] Bank soal mendukung draft/publish dan tidak merusak histori attempt.
- [ ] Editing published questions tidak memecahkan historical attempts.
- [ ] Test published yang sudah dipakai dijaga agar tidak merusak result historis.
- [ ] Attempt dan result dapat dimonitor dengan filter yang cukup.
- [ ] Admin tidak dapat mengubah final attempt scores tanpa audit yang sangat ketat.
- [ ] Export data tercatat di audit log.
- [ ] Audit log append-only atau minimal sulit dimanipulasi.
- [ ] Enum status dibuat konsisten di backend dan frontend.

## 21. Kesimpulan

- Admin panel MVP Sentosaku Academy harus berfokus pada kontrol operasional inti: user, token package, payment, soal, test, attempt, report, dan audit.
- Keamanan dan auditability adalah fondasi utama, terutama untuk payment, token, publikasi konten test, dan hasil attempt.
- Manual mark as paid hanya boleh dilakukan oleh superadmin.
- Semua manual token adjustments wajib menghasilkan `token_transactions` dan `audit_logs`.
- Final score attempt tidak boleh diubah sembarangan, dan perubahan soal published tidak boleh merusak histori pengerjaan.
- Dengan struktur workflow ini, implementasi admin MVP dapat dilakukan bertahap namun tetap menjaga integritas data sejak awal.
