# Checklist Implementasi Admin Question Bank

## Tujuan Modul

- [ ] Menyediakan pengelolaan bank soal yang aman dari draft sampai publish.
- [ ] Menjaga perubahan soal tidak merusak histori test, attempt, dan scoring lama.
- [ ] Memastikan field sensitif seperti `answer_key` dan `scoring_rule` dikontrol ketat dan diaudit.

## Dependency Singkat

- [ ] Bergantung pada `permission matrix`, `audit log`, dan referensi status entitas.
- [ ] Menjadi fondasi untuk modul `test management`.
- [ ] Perlu sinkron dengan strategi versioning/snapshot agar soal published tetap immutable secara historis.

## Checklist Backend

- [ ] Sediakan endpoint list soal dengan search, filter status, kategori, tipe, versi, dan pagination.
- [ ] Sediakan endpoint create draft soal dengan validasi `category_id`, `question_type`, `question_text`, dan opsi bila relevan.
- [ ] Implementasikan edit in-place hanya untuk soal `DRAFT` yang belum pernah published.
- [ ] Terapkan publish, unpublish, dan nonaktif dengan state transition yang eksplisit.
- [ ] Jadikan perubahan `answer_key` atau `scoring_rule` pada soal published sebagai pembuatan versi baru.
- [ ] Simpan audit log untuk create, edit, publish, unpublish, nonaktif, dan perubahan field sensitif.
- [ ] Pastikan soal `INACTIVE` atau `UNPUBLISHED` tidak bisa dipakai untuk assignment baru jika policy melarang.

## Checklist Frontend Admin

- [ ] Buat halaman list soal dengan filter kategori, tipe, status, versi, dan keyword.
- [ ] Buat form create/edit draft yang mendukung struktur soal sesuai tipe.
- [ ] Tampilkan indikator versi terbaru, status publish, dan metadata publish.
- [ ] Buat halaman detail soal dengan tab metadata, konten, histori versi, dan audit ringkas.
- [ ] Tampilkan guardrail UI saat admin mencoba mengubah soal yang sudah pernah published.
- [ ] Tambahkan konfirmasi untuk publish, unpublish, dan nonaktif dengan alasan bila diwajibkan.

## Checklist Database/Schema Jika Relevan

- [ ] Gunakan model `question_roots` dan `question_versions` untuk versioning logical question.
- [ ] Simpan opsi jawaban stabil pada `question_version_options` atau struktur setara.
- [ ] Simpan status historis di `question_status_histories` bila dibutuhkan untuk tracing state.
- [ ] Pastikan referensi test/attempt mengarah ke `question_version_id` atau snapshot yang immutable.
- [ ] Tambahkan unique constraint untuk kode soal dan index pada status, kategori, tipe, dan root/version query.

## Checklist Permission/Policy

- [ ] Terapkan permission minimum: `questions.read`, `questions.write`, `questions.publish`, `questions.unpublish`, `questions.deactivate`.
- [ ] Batasi perubahan field sensitif ke actor yang memiliki izin yang tepat.
- [ ] Wajibkan audit penuh untuk publish state dan perubahan answer key/scoring.
- [ ] Tolak hard delete pada soal yang pernah dipakai test atau attempt historis.
- [ ] Pastikan policy backend menjadi sumber kebenaran atas visibilitas dan aksi publish.

## Checklist QA/Testing

- [ ] Uji create draft untuk semua tipe soal MVP yang didukung.
- [ ] Uji edit draft, publish, unpublish, dan nonaktif pada state valid dan invalid.
- [ ] Uji bahwa perubahan soal published membuat versi baru, bukan overwrite versi lama.
- [ ] Uji bahwa soal nonaktif tidak dapat dipilih pada assignment test baru.
- [ ] Uji masking/akses field sensitif bila ada pembatasan role.
- [ ] Uji audit log before/after untuk perubahan konten dan publish state.

## Checklist Done Criteria

- [ ] Admin dapat mengelola draft soal dan lifecycle publish dengan aman.
- [ ] Soal published memiliki proteksi historis melalui versioning atau snapshot yang stabil.
- [ ] Field sensitif tidak berubah diam-diam tanpa audit.
- [ ] Soal yang tidak layak pakai dapat dihentikan untuk penggunaan baru tanpa merusak histori.
- [ ] Modul siap dipakai sebagai sumber assignment untuk test management.
