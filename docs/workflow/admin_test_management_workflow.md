# Sentosaku Academy — Workflow Admin Test Management

## 1. Tujuan modul

- Mendefinisikan workflow admin untuk manajemen test secara implementatif, aman, dan konsisten untuk MVP Sentosaku Academy.
- Menjamin lifecycle test dari draft sampai publish tidak merusak histori `attempt`, `result`, dan report yang sudah terbentuk.
- Menetapkan aturan minimum untuk struktur data test, assignment soal, versioning, audit log, dan status test.
- Menjadi acuan backend, frontend, QA, product, dan ops dalam membangun modul admin test management.

## 2. Scope MVP

- List test.
- Search dan filter test.
- Buat draft test.
- Edit draft test.
- Assign question ke test.
- Publish, unpublish, dan nonaktif test sesuai policy.
- Versioning untuk revisi signifikan pada test yang sudah pernah dipakai.
- Audit log untuk seluruh aksi sensitif terutama perubahan publish state dan aturan scoring.

## 3. Role dan permission terkait

### Superadmin

- Dapat melihat seluruh test dan detail lengkapnya.
- Dapat create, edit, assign question, publish, unpublish, nonaktif, dan melihat audit log penuh.
- Dapat melakukan perubahan sensitif pada struktur test, rule scoring, dan publish state dengan jejak audit lengkap.

### Admin operasional

- Dapat melihat list dan detail test.
- Dapat create draft dan edit draft jika memiliki izin write.
- Dapat assign question ke draft test jika memiliki permission terkait.
- Dapat publish atau nonaktif test hanya jika permission eksplisit diberikan.
- Tidak otomatis boleh mengubah rule scoring test yang sudah pernah dipakai.

### Permission minimum yang disarankan

- `tests.read`
- `tests.read_detail`
- `tests.write`
- `tests.questions.assign`
- `tests.publish`
- `tests.unpublish`
- `tests.deactivate`
- `tests.scoring.edit_sensitive`
- `tests.audit.read`

### Aturan akses penting

- Setiap endpoint admin wajib memeriksa autentikasi dan permission per aksi.
- Aksi sensitif wajib dibatasi di backend, bukan hanya disembunyikan dari UI.
- Perubahan publish state dan perubahan scoring rule wajib menyimpan actor, alasan, before, dan after.

## 4. Struktur data test minimum

- `id`
- `test_code` atau slug internal unik
- `root_test_id` untuk grouping versi test
- `version_no`
- `title`
- `description` opsional
- `category_id` opsional jika test dikelompokkan
- `duration_minutes`
- `total_questions`
- `scoring_rule`
- `passing_score` opsional
- `status`
- `is_latest_version`
- `published_at` opsional
- `published_by` opsional
- `unpublished_at` opsional
- `unpublished_by` opsional
- `is_active`
- `created_at`
- `created_by`
- `updated_at`
- `updated_by`

### Struktur assignment question minimum

- `test_question_id`
- `test_id`
- `question_id` atau `question_version_id`
- `order_no`
- `section_name` opsional
- `question_weight` opsional jika scoring mendukung bobot
- snapshot metadata minimum bila diperlukan untuk menjaga immutability

### Catatan implementasi

- `scoring_rule` adalah field sensitif.
- Jika test memakai bank soal berversi, relasi sebaiknya mengarah ke `question_version_id`, bukan hanya `question_id` logis.
- `total_questions` sebaiknya dapat dihitung dari assignment, tetapi boleh disimpan sebagai field denormalisasi untuk performa list.

## 5. Workflow list, search, filter test

### Tujuan

- Memudahkan admin menemukan test berdasarkan status, kode, judul, kategori, dan versi.

### Flow

1. Admin membuka modul test management.
2. Sistem memverifikasi permission `tests.read`.
3. Sistem menampilkan daftar test terbaru per `root_test_id` secara default.
4. Admin dapat melakukan search berdasarkan judul test, `test_code`, atau keyword relevan.
5. Admin dapat memfilter berdasarkan status, kategori, publish state, tanggal update, dan actor publish bila diperlukan.
6. Admin membuka detail test untuk melihat metadata, daftar soal, versi, dan histori audit ringkas.

### Aturan implementasi

- Default list sebaiknya menampilkan versi terbaru agar UI tidak penuh oleh versi lama.
- Sediakan opsi untuk melihat seluruh versi dari satu test.
- Pagination wajib stabil dan deterministic.
- Search, filter, dan sorting harus konsisten antara backend dan frontend.

## 6. Workflow create draft test

### Tujuan

- Memungkinkan admin membuat test baru dalam status draft sebelum dipublikasikan untuk peserta.

### Flow

1. Admin membuka modul test management dan memilih aksi buat test.
2. Sistem menampilkan form draft test.
3. Admin mengisi field minimum seperti judul, kode internal, durasi, category, dan rule scoring awal.
4. Sistem memvalidasi field wajib dan keunikan `test_code`.
5. Sistem menyimpan test dengan status `DRAFT`, `version_no = 1`, dan `is_latest_version = true`.
6. Sistem mencatat audit log untuk create draft.

### Validasi minimum

- `title` wajib diisi.
- `test_code` wajib unik.
- `duration_minutes` harus lebih besar dari `0`.
- `scoring_rule` wajib valid dan berasal dari enum atau schema yang didukung.
- Draft boleh dibuat tanpa assignment soal lengkap, tetapi tidak boleh dipublish bila masih belum memenuhi syarat publish.

## 7. Workflow edit draft test

### Tujuan

- Memungkinkan admin memperbaiki draft test sebelum dipublish.

### Flow

1. Admin membuka detail test berstatus `DRAFT`.
2. Admin memilih aksi edit.
3. Sistem memverifikasi permission `tests.write`.
4. Admin mengubah metadata test, konfigurasi waktu, urutan section, atau rule scoring yang masih aman diubah.
5. Sistem memvalidasi perubahan.
6. Sistem menyimpan update pada record draft yang sama.
7. Sistem mencatat audit log before/after untuk field penting.

### Aturan implementasi

- Edit langsung hanya aman untuk test yang belum pernah dipublish dan belum dipakai `attempt`.
- Jika status masih `DRAFT`, update dapat dilakukan in-place.
- Perubahan `scoring_rule` tetap harus diaudit karena sangat sensitif.

## 8. Workflow assign question ke test

### Tujuan

- Menyusun komposisi soal pada test draft secara terkontrol dan konsisten.

### Flow

1. Admin membuka detail draft test.
2. Admin memilih aksi assign question.
3. Sistem memverifikasi permission `tests.questions.assign`.
4. Sistem menampilkan daftar soal yang dapat dipilih, idealnya hanya soal berstatus `PUBLISHED` dan aktif.
5. Admin memilih soal, mengatur urutan, section, dan bobot bila relevan.
6. Sistem memvalidasi duplikasi, urutan, dan kompatibilitas tipe soal dengan rule scoring test.
7. Sistem menyimpan assignment question ke draft test.
8. Sistem memperbarui `total_questions` dan metadata turunan yang relevan.
9. Sistem mencatat audit log untuk penambahan, penghapusan, atau perubahan urutan soal.

### Aturan implementasi

- Untuk MVP, assignment ke test sebaiknya menggunakan soal yang sudah `PUBLISHED` agar kualitas konten lebih stabil.
- Jika question bank sudah berversi, simpan referensi ke versi soal yang spesifik.
- Jika test nanti dipublish, daftar soal yang dipakai harus dapat direkonstruksi secara stabil untuk kebutuhan snapshot.

## 9. Workflow publish/unpublish/nonaktif test

### Tujuan

- Mengontrol kapan test siap dipakai peserta, kapan dihentikan dari assignment baru, dan kapan dinonaktifkan tanpa menghilangkan histori.

### Flow publish

1. Admin membuka detail draft test.
2. Admin memilih aksi publish.
3. Sistem memverifikasi permission `tests.publish`.
4. Sistem memvalidasi kelengkapan test, termasuk metadata minimum, daftar soal, dan konsistensi rule scoring.
5. Sistem mengubah status menjadi `PUBLISHED`.
6. Sistem mengisi `published_at` dan `published_by`.
7. Sistem mencatat audit log publish lengkap.

### Flow unpublish

1. Admin membuka test `PUBLISHED` yang ingin dihentikan dari penggunaan baru.
2. Admin memilih aksi unpublish jika policy bisnis mengizinkan.
3. Sistem memeriksa apakah test sudah dipakai oleh `attempt`, assignment aktif, atau proses operasional lain.
4. Jika policy mengizinkan dan aman untuk alur bisnis, sistem mengubah status menjadi `UNPUBLISHED`.
5. Sistem menyimpan alasan perubahan state.
6. Sistem mencatat audit log before/after lengkap.

### Flow nonaktif

1. Admin membuka test yang tidak boleh dipakai lagi untuk assignment atau attempt baru.
2. Admin memilih aksi nonaktif.
3. Sistem memverifikasi permission `tests.deactivate`.
4. Sistem mengubah status menjadi `INACTIVE`.
5. Test tetap tersimpan untuk histori, relasi lama, dan kebutuhan audit.
6. Sistem mencatat audit log lengkap.

### Aturan penting

- Publish state change wajib diaudit seluruhnya.
- Test `INACTIVE` tidak boleh dapat dipilih untuk assignment baru.
- Test yang sudah dipakai `attempt` tidak boleh dihapus keras.
- Test yang sudah `PUBLISHED` dan sudah dipakai `attempt` tidak boleh dimutasi secara sembarangan.

## 10. Workflow versioning dan safety untuk test yang sudah dipakai attempt

### Prinsip utama

- Test yang sudah dipakai `attempt` harus diperlakukan sebagai data historis yang immutable untuk field inti.
- Revisi signifikan harus dilakukan dengan versioning, bukan overwrite langsung.
- Perubahan scoring rule setelah usage adalah aksi sangat sensitif dan tidak boleh dilakukan sembarangan.

### Revisi signifikan yang wajib membuat versi baru

- perubahan daftar soal
- perubahan urutan soal yang memengaruhi struktur evaluasi
- perubahan `scoring_rule`
- perubahan bobot soal
- perubahan passing score bila memengaruhi interpretasi hasil
- perubahan durasi yang mengubah perilaku attempt baru

### Flow versioning yang disarankan

1. Admin membuka test `PUBLISHED` atau test yang sudah pernah dipakai `attempt`.
2. Admin memilih aksi buat versi baru.
3. Sistem membuat clone metadata dan assignment soal ke record baru dengan `root_test_id` yang sama dan `version_no + 1`.
4. Versi baru disimpan sebagai `DRAFT`.
5. Admin melakukan revisi pada versi baru.
6. Setelah review selesai, admin dapat publish versi baru.
7. Versi lama tetap dipertahankan untuk referensi historis attempt dan result lama.

### Aturan safety minimum

- `attempt` harus mereferensikan `test_id` atau `test_version_id` yang spesifik.
- Jika sistem memakai snapshot, snapshot test dan question assignment sebaiknya dibentuk saat attempt dimulai atau saat test dipublish.
- Published test yang sudah dipakai attempt tidak boleh diubah in-place pada field inti.
- Jika hanya ada perubahan minor non-skor seperti typo deskripsi admin internal yang tidak memengaruhi peserta, perubahan dapat dipertimbangkan in-place, tetapi tetap diaudit.
- Re-score historis tidak boleh terjadi otomatis hanya karena versi test terbaru berubah.

## 11. Audit log wajib

### Prinsip

- Audit log adalah komponen wajib untuk seluruh mutasi test yang penting.
- Publish state change, perubahan scoring rule, dan pembuatan versi baru harus selalu tercatat.

### Aksi minimum yang wajib diaudit

- create draft test
- edit draft test
- assign question ke test
- remove question dari test
- reorder question dalam test
- publish test
- unpublish test
- nonaktif test
- pembuatan versi baru test
- perubahan `scoring_rule`
- perubahan passing score
- perubahan status test

### Field audit minimum

- `actor_id`
- `actor_role`
- `action`
- `entity_type`
- `entity_id`
- `root_test_id`
- `version_no`
- `before_data`
- `after_data`
- `reason` untuk aksi sensitif
- `created_at`
- `ip_address` bila tersedia
- `user_agent` bila tersedia

## 12. Status dan enum test

### Status test yang disarankan

- `DRAFT`
- `PUBLISHED`
- `UNPUBLISHED`
- `INACTIVE`
- `ARCHIVED` opsional untuk kebutuhan jangka panjang

### Enum state tambahan yang umum dibutuhkan

- `publish_state`: `NOT_PUBLISHED`, `PUBLISHED`, `UNPUBLISHED`
- `activation_state`: `ACTIVE`, `INACTIVE`

### Enum scoring rule minimum

- `POINT_PER_QUESTION`
- `WEIGHTED_PER_QUESTION`
- `CUSTOM_RUBRIC` opsional jika memang didukung MVP

### Catatan implementasi

- Gunakan enum yang eksplisit dan konsisten di database, backend, dan frontend.
- Hindari status ambigu yang mencampur konsep draft, publish, dan active state dalam satu field tanpa definisi jelas.

## 13. Edge cases dan validasi

- Test draft tanpa soal tidak boleh dipublish.
- Test dengan soal duplikat harus ditolak jika policy tidak mengizinkan pengulangan.
- Assignment soal nonaktif atau unpublished harus ditolak untuk publish test baru.
- Perubahan `scoring_rule` setelah test pernah dipakai `attempt` harus ditolak untuk edit in-place dan diarahkan ke versioning.
- Unpublish test yang sudah dipakai `attempt` tidak boleh menghapus akses historis ke attempt, result, atau report.
- Nonaktif test yang sedang dipakai scheduler atau assignment aktif harus melalui validasi dan warning yang jelas.
- Penghapusan hard delete untuk test yang memiliki relasi `attempt`, `result`, report, atau audit log harus dilarang.
- Perubahan urutan soal pada test yang sudah dipakai `attempt` harus dianggap revisi signifikan.
- Jika soal yang ter-assign punya versi baru, test lama tidak boleh otomatis ikut berganti ke versi soal terbaru.
- Race condition publish ganda harus dicegah dengan locking atau validasi status atomik.

## 14. Checklist implementasi

- Sediakan tabel atau model `tests` dengan field minimum dan metadata versi.
- Sediakan tabel atau model assignment seperti `test_questions`.
- Implementasikan permission check per aksi admin.
- Implementasikan list, search, filter, pagination, dan sorting yang stabil.
- Implementasikan create draft test.
- Implementasikan edit draft test.
- Implementasikan assign, remove, dan reorder question pada draft test.
- Implementasikan validasi publish test.
- Implementasikan publish, unpublish, dan nonaktif test dengan audit log lengkap.
- Implementasikan versioning untuk revisi signifikan pada test published atau yang sudah dipakai attempt.
- Pastikan attempt mereferensikan versi test yang spesifik atau snapshot yang immutable.
- Lindungi perubahan `scoring_rule` sebagai perubahan sangat sensitif.
- Sediakan tampilan histori versi dan audit ringkas di admin detail test.
- Pastikan tidak ada hard delete untuk test yang sudah memiliki relasi historis.

## 15. Kesimpulan

- Modul admin test management harus memprioritaskan keamanan perubahan, kestabilan histori, dan operasional yang mudah diaudit.
- Draft test dapat diedit langsung, tetapi test published yang sudah dipakai `attempt` tidak boleh dimutasi secara ceroboh.
- Versioning adalah mekanisme utama untuk revisi signifikan, terutama saat ada perubahan daftar soal atau scoring rule.
- Dengan audit log yang lengkap dan model versi yang jelas, sistem dapat berkembang tanpa mengorbankan integritas hasil historis.
