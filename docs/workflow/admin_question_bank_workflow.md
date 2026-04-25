# Sentosaku Academy — Workflow Admin Question Bank

## 1. Tujuan modul

- Mendefinisikan alur kerja manajemen bank soal admin secara implementatif untuk MVP Sentosaku Academy.
- Menjamin soal dapat dibuat, diubah, dipublikasikan, dan dinonaktifkan tanpa merusak histori attempt.
- Menetapkan standar minimum untuk status soal, versioning, audit log, dan validasi data sensitif.
- Menjadi acuan engineering, product, QA, dan ops untuk modul question bank.

## 2. Scope MVP

- List soal.
- Search dan filter soal.
- Buat draft soal.
- Edit draft soal.
- Publish soal.
- Unpublish atau nonaktif soal sesuai policy.
- Menyimpan versi atau snapshot aman untuk soal yang pernah published.
- Audit log untuk aksi sensitif terkait publish state dan perubahan konten penting.

## 3. Role dan permission terkait

### Superadmin

- Akses penuh ke seluruh modul question bank.
- Dapat create, edit, publish, unpublish, nonaktif, dan melihat audit log penuh.
- Dapat melakukan perubahan sensitif pada answer key atau scoring dengan jejak audit lengkap.

### Admin operasional

- Dapat melihat daftar soal dan detail soal.
- Dapat create draft dan edit draft jika memiliki izin write.
- Dapat publish atau nonaktif soal hanya jika permission eksplisit diberikan.
- Tidak otomatis boleh mengubah konfigurasi sensitif tanpa permission granular.

### Prinsip permission minimum

- Setiap endpoint admin wajib memeriksa autentikasi dan permission.
- Permission minimum yang disarankan:
  - `questions.read`
  - `questions.write`
  - `questions.publish`
  - `questions.unpublish`
  - `questions.deactivate`
  - `questions.audit.read`
  - `questions.answer_key.edit_sensitive`

## 4. Struktur data soal minimum

- `id`
- `question_code` atau slug internal unik
- `version_no`
- `parent_question_id` atau `root_question_id` untuk grouping versi
- `category_id`
- `question_type`
- `question_text`
- `options` jika relevan
- `answer_key` atau `scoring_rule`
- `difficulty_level` opsional
- `status`
- `is_latest_version`
- `published_at` opsional
- `published_by` opsional
- `created_at`
- `created_by`
- `updated_at`
- `updated_by`

### Catatan implementasi

- `answer_key` dan `scoring_rule` harus diperlakukan sebagai field sensitif.
- Untuk soal pilihan ganda, simpan opsi dalam struktur yang stabil dan memiliki identifier per opsi.
- Untuk soal essay atau rubric-based, simpan rubric atau rule scoring secara eksplisit, bukan implicit di kode frontend.

## 5. Workflow list, search, filter soal

### Tujuan

- Memudahkan admin menemukan soal berdasarkan status, kategori, tipe, dan versi.

### Flow

1. Admin membuka modul question bank.
2. Sistem menampilkan daftar soal terbaru per root question secara default.
3. Admin dapat melakukan search berdasarkan keyword pertanyaan, kode soal, atau kategori.
4. Admin dapat memfilter berdasarkan status, tipe soal, kategori, tingkat kesulitan, dan tanggal update.
5. Admin dapat membuka detail soal untuk melihat konten, versi aktif, histori versi, dan metadata publish.

### Catatan implementasi

- Default list sebaiknya menampilkan versi terbaru agar UI tidak penuh oleh versi lama.
- Sediakan opsi untuk melihat seluruh versi dari satu soal.
- Paginasi wajib untuk list besar.
- Search dan filter harus konsisten antara backend dan frontend.

## 6. Workflow create draft soal

### Tujuan

- Memungkinkan admin membuat soal baru sebagai draft sebelum dipakai di test.

### Flow

1. Admin membuka modul question bank dan memilih aksi buat soal.
2. Sistem menampilkan form input soal.
3. Admin mengisi kategori, tipe soal, pertanyaan, opsi jawaban jika ada, answer key atau scoring rule, serta metadata tambahan.
4. Sistem memvalidasi field wajib.
5. Sistem menyimpan soal dengan status `DRAFT` dan `version_no = 1`.
6. Sistem mencatat audit log untuk create draft.

### Validasi minimum

- `category_id` wajib valid.
- `question_type` wajib berasal dari enum yang diizinkan.
- `question_text` tidak boleh kosong.
- Opsi jawaban wajib ada untuk tipe pilihan ganda.
- `answer_key` atau `scoring_rule` wajib sesuai tipe soal.

## 7. Workflow edit draft soal

### Tujuan

- Memungkinkan admin memperbaiki draft sebelum dipublish.

### Flow

1. Admin membuka detail soal berstatus `DRAFT`.
2. Admin memilih aksi edit.
3. Sistem memeriksa permission `questions.write`.
4. Admin mengubah konten soal, opsi, answer key, scoring rule, atau metadata lain.
5. Sistem memvalidasi perubahan.
6. Sistem menyimpan update pada record draft yang sama.
7. Sistem mencatat audit log before/after untuk field penting.

### Aturan implementasi

- Edit langsung hanya aman untuk soal yang belum pernah published.
- Jika status masih `DRAFT`, update dapat dilakukan in-place.
- Perubahan answer key atau scoring rule tetap harus diaudit karena bersifat sensitif.

## 8. Workflow publish/unpublish/nonaktif soal

### Tujuan

- Mengontrol kapan soal siap dipakai dalam test dan kapan soal harus dihentikan dari penggunaan baru.

### Flow publish

1. Admin membuka detail soal draft.
2. Admin memilih aksi publish.
3. Sistem memvalidasi kelengkapan field dan konsistensi answer key atau scoring rule.
4. Sistem mengubah status menjadi `PUBLISHED`.
5. Sistem mengisi `published_at` dan `published_by`.
6. Sistem mencatat audit log publish lengkap.

### Flow unpublish

1. Admin membuka soal `PUBLISHED` yang belum atau tidak lagi ingin dipakai untuk assignment baru.
2. Admin memilih aksi unpublish jika policy bisnis mengizinkan.
3. Sistem memeriksa apakah soal sedang dipakai test published atau attempt aktif.
4. Jika aman, sistem mengubah status menjadi `UNPUBLISHED` atau kembali ke `DRAFT` sesuai desain enum yang dipilih.
5. Sistem mencatat alasan dan audit log before/after.

### Flow nonaktif

1. Admin membuka soal yang tidak boleh dipakai lagi untuk test baru.
2. Admin memilih aksi nonaktif.
3. Sistem mengubah status menjadi `INACTIVE`.
4. Soal tetap tersimpan untuk histori dan relasi lama.
5. Sistem mencatat audit log lengkap.

### Aturan penting

- Publish state change wajib diaudit seluruhnya.
- Soal `INACTIVE` tidak boleh dipilih untuk test baru.
- Soal yang pernah dipakai di test atau attempt historis tidak boleh dihapus keras.
- Perubahan answer key atau scoring setelah publish harus diperlakukan sebagai aksi sangat sensitif.

## 9. Workflow versioning atau snapshot safety untuk soal published

### Prinsip utama

- Editing published questions tidak boleh merusak historical attempts.
- Strategi yang diprioritaskan adalah versioning atau clone-as-new-version.
- Perubahan answer key atau scoring rule pada soal published tidak boleh overwrite record versi lama.

### Strategi yang disarankan

1. Soal yang sudah `PUBLISHED` bersifat immutable untuk field konten inti.
2. Jika admin perlu mengubah pertanyaan, opsi, answer key, atau scoring rule, sistem membuat versi baru.
3. Versi lama tetap tersimpan dan tetap direferensikan oleh test snapshot atau attempt historis.
4. Versi baru dapat disimpan sebagai `DRAFT` terlebih dahulu, lalu dipublish setelah review.
5. Test atau attempt harus mereferensikan `question_version_id` atau snapshot konten soal saat test dibentuk atau dimulai.

### Model implementasi minimum

- Gunakan `root_question_id` untuk identitas logical question.
- Gunakan `version_no` untuk membedakan revisi.
- Gunakan `is_latest_version` untuk memudahkan query UI.
- Simpan snapshot soal pada level test item atau attempt item bila sistem test membutuhkan immutability penuh.

### Aturan sensitif

- Perubahan pada `answer_key` dan `scoring_rule` wajib membuat versi baru bila soal pernah published.
- Re-score historis tidak boleh terjadi otomatis hanya karena versi terbaru berubah.
- Jika dibutuhkan koreksi historis, prosesnya harus terpisah, eksplisit, dan diaudit ketat.

## 10. Audit log wajib

### Prinsip

- Audit log adalah komponen wajib untuk seluruh mutasi soal penting.
- Publish, unpublish, nonaktif, dan perubahan field sensitif harus selalu tercatat.

### Aksi minimum yang wajib diaudit

- create draft soal
- edit draft soal
- publish soal
- unpublish soal
- nonaktif soal
- pembuatan versi baru dari soal published
- perubahan `answer_key`
- perubahan `scoring_rule`
- perubahan status soal

### Field audit minimum

- `actor_id`
- `actor_role`
- `action`
- `entity_type`
- `entity_id`
- `root_question_id` bila ada
- `version_no`
- `before_data`
- `after_data`
- `reason` untuk aksi sensitif
- `created_at`
- `ip_address` bila tersedia
- `user_agent` bila tersedia

## 11. Status dan enum soal

### Status soal yang disarankan

- `DRAFT`
- `PUBLISHED`
- `UNPUBLISHED` opsional jika ingin membedakan dari draft
- `INACTIVE`
- `ARCHIVED` opsional untuk kebutuhan jangka panjang

### Enum tipe soal minimum

- `MULTIPLE_CHOICE_SINGLE`
- `MULTIPLE_CHOICE_MULTI` opsional
- `TRUE_FALSE` opsional
- `SHORT_ANSWER` opsional
- `ESSAY` opsional

### Aturan status

- `DRAFT`: belum tersedia untuk test live.
- `PUBLISHED`: boleh dipakai oleh test sesuai policy.
- `UNPUBLISHED`: pernah publish tetapi ditarik dari penggunaan baru.
- `INACTIVE`: tidak boleh dipakai lagi untuk assignment baru, namun histori tetap valid.
- `ARCHIVED`: disimpan untuk referensi, biasanya tidak tampil di list default.

## 12. Edge cases dan validasi

- Soal published yang sudah dipakai attempt tidak boleh diedit in-place pada field inti.
- Soal tanpa `answer_key` atau `scoring_rule` valid tidak boleh dipublish.
- Opsi jawaban duplikat atau kosong harus ditolak untuk tipe pilihan ganda.
- `answer_key` harus mereferensikan opsi yang benar-benar ada.
- Nonaktif soal yang sedang dipakai test published harus mengikuti policy yang jelas:
  - minimal mencegah pemakaian baru
  - tidak memutus relasi ke histori lama
- Delete hard terhadap soal yang sudah punya relasi test atau attempt tidak boleh dilakukan.
- Race condition publish ganda harus dicegah dengan locking atau optimistic concurrency.
- Jika dua admin mengedit draft yang sama, sistem sebaiknya memiliki `updated_at` check untuk mencegah overwrite diam-diam.
- Perubahan answer key atau scoring rule harus memerlukan konfirmasi eksplisit karena sangat sensitif.

## 13. Checklist implementasi

- [ ] Modul question bank memiliki list, search, filter, dan detail soal.
- [ ] Soal baru dibuat sebagai `DRAFT`.
- [ ] Edit in-place hanya diizinkan untuk soal yang belum pernah published.
- [ ] Publish soal memvalidasi field wajib dan konsistensi answer key/scoring.
- [ ] Publish, unpublish, dan nonaktif seluruhnya tercatat di audit log.
- [ ] Soal published yang diubah membuat versi baru, bukan overwrite versi lama.
- [ ] Relasi test atau attempt menyimpan referensi versi atau snapshot soal.
- [ ] Perubahan answer key atau scoring rule diperlakukan sebagai perubahan sensitif.
- [ ] Soal `INACTIVE` tidak dapat dipakai untuk test baru.
- [ ] Hard delete diblokir untuk soal yang sudah memiliki histori pemakaian.
- [ ] Backend dan frontend menggunakan enum status yang konsisten.
- [ ] Audit log menyimpan before/after untuk perubahan penting.

## 14. Kesimpulan

- Modul question bank admin harus mengutamakan integritas histori attempt di atas kemudahan edit langsung.
- Strategi versioning atau clone-as-new-version adalah pendekatan utama untuk soal yang pernah published.
- Perubahan answer key dan scoring rule adalah area paling sensitif dan wajib dikontrol ketat.
- Seluruh perubahan publish state harus diaudit penuh agar operasional dapat ditelusuri.
- Dengan workflow ini, bank soal dapat dikelola secara aman, implementatif, dan konsisten dengan prinsip admin panel MVP Sentosaku Academy.
