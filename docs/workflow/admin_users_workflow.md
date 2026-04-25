# Sentosaku Academy — Workflow Admin Users

## 1. Tujuan modul

- Mendefinisikan alur kerja modul admin users secara implementatif untuk kebutuhan operasional internal Sentosaku Academy.
- Menjadi acuan engineering, product, QA, dan ops dalam membangun manajemen user yang aman, dapat diaudit, dan konsisten.
- Menetapkan batasan aksi admin terhadap data user, status akun, recovery akses, dan histori aktivitas terkait.
- Memastikan perubahan sensitif pada user tidak merusak histori payment, token, attempt, report, dan jejak audit.

## 2. Scope MVP

- List user peserta dan admin internal.
- Search user berdasarkan keyword yang relevan.
- Filter user berdasarkan status, role, dan atribut operasional minimum.
- Lihat detail user.
- Ubah status user sesuai permission.
- Lihat histori token, payment, attempt, dan report yang terkait user.
- Reset password admin internal sesuai SOP recovery.
- Soft delete atau deactivation untuk kasus tertentu, bukan hard delete operasional.

## 3. Role dan permission terkait

### Superadmin

- Dapat melihat seluruh user dan detail lengkapnya.
- Dapat mengubah status user dan admin sesuai kebijakan.
- Dapat mengubah role admin lain sesuai kebutuhan operasional.
- Dapat melakukan reset password admin internal sesuai SOP.
- Dapat melihat audit log penuh.

### Admin operasional

- Dapat melihat list user dan detail user sesuai scope izin.
- Dapat melakukan aksi operasional non-sensitif sesuai permission granular.
- Tidak boleh mengubah role admin lain.
- Tidak boleh melakukan eskalasi role terhadap akunnya sendiri.
- Tidak boleh melakukan perubahan sensitif di luar izin yang diberikan.

### Permission minimum yang disarankan

- `users.read`
- `users.read_detail`
- `users.status_update`
- `users.role_update`
- `users.password_reset`
- `users.audit_read`
- `payments.read`
- `tokens.read`
- `attempts.read`
- `reports.read`

### Aturan akses penting

- Setiap endpoint admin wajib memeriksa autentikasi dan permission per aksi.
- Aksi sensitif wajib dibatasi per role dan tidak cukup hanya berdasarkan visibilitas menu.
- Admin operasional tidak boleh menaikkan role miliknya sendiri atau mengubah permission dirinya sendiri.
- Jika diperlukan alur approval di masa depan, MVP tetap harus menyimpan jejak actor, target, before, dan after.

## 4. Daftar data user yang ditampilkan

### Data minimum di halaman list

- `user_id`
- nama lengkap
- email
- nomor telepon opsional jika tersedia
- role user
- status user
- source registrasi atau tipe akun jika ada
- total token aktif atau saldo token ringkas
- jumlah payment sukses ringkas
- tanggal registrasi
- last login opsional

### Data minimum di halaman detail

- identitas dasar user
- status akun
- role dan permission relevan jika user adalah admin internal
- metadata registrasi
- histori perubahan status ringkas
- ringkasan payment
- ringkasan token
- ringkasan attempt
- ringkasan report
- audit trail perubahan sensitif terkait user

### Catatan implementasi

- Data list harus cukup untuk tindakan operasional cepat tanpa membuka detail setiap user.
- Data detail boleh ditampilkan bertahap dengan tab atau section agar query tetap efisien.
- Untuk data historis yang besar, gunakan pagination per tab histori.

## 5. Workflow list, search, filter

### Tujuan

- Memudahkan admin menemukan user yang relevan dengan cepat dan aman.

### Flow utama

1. Admin membuka modul user.
2. Sistem memverifikasi permission `users.read`.
3. Sistem menampilkan daftar user default dengan pagination.
4. Admin mengisi keyword pencarian seperti nama, email, atau `user_id`.
5. Admin memilih filter yang tersedia, misalnya status, role, tipe akun, atau rentang tanggal registrasi.
6. Sistem menjalankan query dengan parameter yang tervalidasi.
7. Sistem menampilkan hasil list beserta total data dan state filter aktif.
8. Admin dapat membuka detail user dari hasil list.

### Filter MVP yang disarankan

- status user
- role user
- tipe akun admin atau peserta jika dibedakan
- tanggal registrasi
- memiliki payment atau belum opsional
- memiliki token aktif atau tidak opsional

### Validasi dan aturan

- Keyword search harus dibatasi panjang minimum dan maksimum yang wajar.
- Sort field harus whitelist agar aman dari query yang tidak valid.
- Pagination wajib konsisten dan deterministic.
- Jika tidak ada hasil, sistem menampilkan empty state yang jelas tanpa menganggap error.

## 6. Workflow detail user

### Tujuan

- Memberikan konteks operasional lengkap sebelum admin melakukan tindakan terhadap user.

### Flow utama

1. Admin memilih satu user dari halaman list.
2. Sistem memverifikasi permission `users.read_detail`.
3. Sistem memuat profil user dan ringkasan data terkait.
4. Sistem menampilkan tab atau section untuk profil, token, payment, attempt, report, dan audit.
5. Sistem hanya menampilkan aksi yang boleh dilakukan sesuai role admin yang sedang login.

### Data yang perlu ditonjolkan

- status akun saat ini
- role saat ini
- indikator akun admin atau peserta
- histori status terbaru
- payment terakhir dan status penting
- saldo token saat ini
- attempt terbaru dan status attempt penting
- report yang tersedia

### Aturan penting

- Detail user tidak boleh menjadi pintu belakang untuk bypass permission modul lain.
- Jika data berasal dari modul lain, tampilkan read-only summary dengan link ke modul asal bila diperlukan.
- Histori penting tetap harus terbaca walau akun sudah nonaktif atau soft deleted.

## 7. Workflow perubahan status user

### Tujuan

- Mengontrol lifecycle akun user secara aman tanpa menghapus histori penting.

### Flow utama

1. Admin membuka detail user.
2. Admin memilih aksi perubahan status.
3. Sistem memverifikasi permission `users.status_update`.
4. Sistem memeriksa apakah actor berwenang mengubah target user tersebut.
5. Sistem menampilkan konfirmasi berisi status sebelum, status sesudah, dan alasan perubahan.
6. Admin mengonfirmasi aksi.
7. Sistem menyimpan status baru.
8. Sistem membuat audit log lengkap dengan before dan after.
9. Sistem menampilkan hasil perubahan dan histori status terbaru.

### Aturan implementasi

- Soft delete lebih diutamakan daripada hard delete.
- Hard delete tidak disarankan untuk akun yang sudah memiliki histori payment, token, attempt, report, atau audit log.
- Perubahan status wajib diaudit.
- Perubahan sensitif wajib menyimpan alasan.
- Perubahan status terhadap akun sendiri harus dibatasi sesuai kebijakan, terutama untuk admin internal.
- Admin operasional tidak boleh mengubah role atau status yang menghasilkan eskalasi akses pada akunnya sendiri.

### Contoh penggunaan

- `ACTIVE` menjadi `SUSPENDED` untuk pelanggaran kebijakan.
- `ACTIVE` menjadi `INACTIVE` untuk akun admin yang tidak lagi bertugas.
- `INACTIVE` menjadi `ACTIVE` setelah verifikasi selesai.
- `ACTIVE` menjadi `DELETED_SOFT` untuk kebutuhan retensi tanpa menghilangkan histori.

## 8. Workflow reset password/admin recovery policy

### Tujuan

- Menangani pemulihan akses admin internal secara aman dan terkontrol.

### Scope MVP

- Reset password admin internal oleh actor yang berwenang.
- Bukan menampilkan password lama.
- Bukan mengubah password tanpa jejak audit.

### Flow utama

1. Superadmin atau actor berwenang membuka detail admin target.
2. Actor memilih aksi reset password.
3. Sistem memverifikasi permission `users.password_reset`.
4. Sistem meminta alasan recovery atau referensi tiket internal.
5. Sistem menghasilkan mekanisme reset yang aman, misalnya link reset sekali pakai dengan masa berlaku terbatas.
6. Sistem mengirimkan instruksi reset ke email terdaftar atau kanal resmi yang disetujui SOP.
7. Sistem mencatat audit log bahwa reset dimicu oleh actor tertentu terhadap target tertentu.
8. Setelah password direset oleh target, sistem dapat mengakhiri session lama jika kebijakan mengharuskan.

### Policy penting

- Password lama tidak boleh pernah dapat dibaca admin.
- Reset password harus bersifat time-bound dan one-time use.
- Aksi recovery wajib diaudit walau isi password tidak pernah disimpan di log.
- Jika akun dalam status `SUSPENDED` atau `LOCKED`, kebijakan reset harus mengikuti SOP yang lebih ketat.
- Untuk admin internal, perubahan recovery email atau identitas pemilik akun harus dianggap perubahan sensitif dan diaudit dengan before/after.

## 9. Workflow melihat histori token, payment, attempt, report

### Tujuan

- Memastikan admin dapat memahami kondisi user secara menyeluruh sebelum mengambil tindakan.

### Flow utama

1. Admin membuka detail user.
2. Admin memilih tab histori yang diinginkan.
3. Sistem memverifikasi permission terkait modul asal data.
4. Sistem menampilkan histori dengan pagination dan urutan waktu yang jelas.
5. Admin dapat membuka record tertentu untuk melihat detail lanjutan bila diizinkan.

### Data minimum per histori

#### Histori token

- `token_transaction_id`
- tipe transaksi token
- jumlah token
- saldo sebelum opsional jika tersedia
- saldo sesudah opsional jika tersedia
- referensi sumber transaksi
- timestamp

#### Histori payment

- `payment_id`
- invoice atau reference number
- nominal
- status payment
- metode payment
- timestamp

#### Histori attempt

- `attempt_id`
- test terkait
- status attempt
- skor atau hasil ringkas jika ada
- waktu mulai
- waktu submit atau selesai

#### Histori report

- `report_id`
- jenis report
- status ketersediaan
- waktu generate atau publish

### Aturan implementasi

- Histori harus read-only dari halaman user kecuali actor memang punya izin aksi di modul asal.
- Perubahan pada entitas asal tidak boleh menghilangkan referensi histori user.
- Jika data sangat besar, gunakan lazy loading atau pagination per tab.

## 10. Audit log wajib

### Aksi yang wajib diaudit

- perubahan status user
- perubahan role user atau admin
- reset password admin internal
- perubahan identitas sensitif seperti email admin, recovery contact, atau status akses
- soft delete user
- reaktivasi akun

### Data audit minimum

- `actor_id`
- `actor_role`
- `target_user_id`
- jenis aksi
- alasan atau reference ticket jika relevan
- nilai before
- nilai after
- timestamp
- IP address atau metadata request jika tersedia

### Aturan audit

- Semua perubahan sensitif harus menyimpan before dan after.
- Status changes must be audited dalam implementasi backend, bukan hanya UI event.
- Audit log tidak boleh mudah diubah atau dihapus oleh admin operasional.
- Jika aksi gagal setelah validasi tertentu, event kegagalan penting dapat dicatat sebagai security or operational log.

## 11. Status dan enum user

### Status user yang disarankan

- `ACTIVE`
- `INACTIVE`
- `SUSPENDED`
- `LOCKED`
- `PENDING_VERIFICATION` opsional
- `DELETED_SOFT`

### Enum role minimum yang disarankan

- `SUPERADMIN`
- `ADMIN_OPERASIONAL`
- `MENTOR` opsional
- `HR_OPS` opsional
- `LEARNER` atau `CANDIDATE` untuk akun non-admin jika satu tabel dipakai bersama

### Catatan implementasi

- Pisahkan dengan jelas antara status akun dan role akun.
- Jangan menggunakan role untuk menyiratkan lifecycle status.
- Jika soft delete diterapkan, gunakan flag atau status eksplisit yang tetap menjaga integritas relasi data historis.

## 12. Edge cases dan validasi

- Email harus unik dan tervalidasi formatnya.
- User yang tidak ditemukan harus menghasilkan respons `404` atau state setara yang jelas.
- Admin tanpa permission harus menerima `403` atau state otorisasi yang setara.
- Admin operasional tidak boleh mengeskalasi role miliknya sendiri.
- Admin operasional tidak boleh menurunkan atau menonaktifkan superadmin lain kecuali diizinkan eksplisit oleh kebijakan yang lebih tinggi.
- Akun dengan histori payment, token, attempt, atau report tidak boleh di-hard delete dalam operasi normal.
- Perubahan status ke `ACTIVE` dari kondisi tertentu dapat memerlukan validasi tambahan, misalnya verifikasi identitas atau penyelesaian investigasi.
- Reset password untuk akun yang email-nya tidak valid atau tidak terverifikasi harus mengikuti SOP manual yang tercatat.
- Jika dua admin mengubah status user yang sama secara bersamaan, gunakan concurrency control yang jelas agar perubahan terakhir tidak menimpa tanpa jejak.
- Semua input alasan untuk aksi sensitif harus divalidasi panjang minimum dan maksimum.

## 13. Checklist implementasi

- Sediakan endpoint list user dengan pagination, search, sort, dan filter yang tervalidasi.
- Sediakan endpoint detail user yang memuat ringkasan profil dan tab histori.
- Terapkan permission granular minimal `users.read`, `users.read_detail`, `users.status_update`, `users.role_update`, dan `users.password_reset`.
- Terapkan pembatasan self-escalation untuk admin operasional.
- Simpan perubahan status user melalui service layer yang juga membuat audit log.
- Simpan before dan after untuk setiap perubahan sensitif.
- Gunakan soft delete atau deactivation untuk akun yang memiliki histori.
- Pastikan reset password memakai mekanisme token yang aman dan kedaluwarsa.
- Pastikan histori token, payment, attempt, dan report dapat dibaca tanpa merusak performa.
- Tambahkan pengujian untuk authorization, audit logging, self-escalation block, dan status transition utama.

## 14. Kesimpulan

- Modul admin users MVP harus berfokus pada visibilitas operasional, kontrol akses yang ketat, dan auditability yang kuat.
- List, detail, perubahan status, dan recovery akses harus dibangun dengan prinsip minimum privilege dan before/after logging untuk perubahan sensitif.
- Soft delete lebih tepat daripada hard delete agar histori bisnis tetap utuh.
- Dengan workflow ini, tim dapat mengimplementasikan manajemen user admin panel secara aman, konsisten, dan siap dikembangkan pada fase berikutnya.
