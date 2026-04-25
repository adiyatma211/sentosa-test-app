# Checklist Implementasi Admin Test Management

## Tujuan Modul

- [ ] Menyediakan workflow pembuatan, penyusunan, dan publikasi test yang aman.
- [ ] Menjaga revisi test tidak merusak histori attempt, result, dan report.
- [ ] Memastikan assignment soal, scoring rule, dan publish state berjalan terkontrol dan dapat diaudit.

## Dependency Singkat

- [ ] Bergantung pada `question bank`, `permission matrix`, `audit log`, dan referensi status entitas.
- [ ] Menjadi basis data sumber untuk modul attempts, results, dan reports.
- [ ] Membutuhkan strategi versioning test dan referensi ke versi soal yang stabil.

## Checklist Backend

- [ ] Sediakan endpoint list test dengan search, filter status, publish state, kategori, dan versi.
- [ ] Sediakan endpoint create draft test dengan validasi `test_code`, durasi, dan `scoring_rule`.
- [ ] Implementasikan edit in-place hanya untuk test `DRAFT` yang belum pernah dipakai.
- [ ] Sediakan endpoint assign question ke draft test dengan validasi duplikasi, urutan, dan kompatibilitas tipe soal.
- [ ] Pastikan assignment mengarah ke `question_version_id` atau snapshot versi soal yang stabil.
- [ ] Terapkan publish, unpublish, dan nonaktif dengan validasi draft completeness dan state transition yang aman.
- [ ] Gunakan versioning untuk revisi signifikan pada test yang sudah pernah published atau dipakai attempt.
- [ ] Audit seluruh aksi sensitif: create, edit, assign, reorder, publish, unpublish, nonaktif, dan perubahan scoring rule.

## Checklist Frontend Admin

- [ ] Buat halaman list test dengan filter judul, kode, status, kategori, dan versi.
- [ ] Buat form draft test untuk metadata inti, durasi, dan konfigurasi scoring awal.
- [ ] Buat UI assignment soal yang jelas untuk pilih soal, atur urutan, section, dan bobot bila relevan.
- [ ] Tampilkan indikator kelengkapan draft sebelum tombol publish diaktifkan.
- [ ] Buat halaman detail test dengan metadata, daftar soal, histori versi, dan audit ringkas.
- [ ] Tambahkan dialog konfirmasi untuk publish, unpublish, dan nonaktif, termasuk alasan jika diwajibkan policy.

## Checklist Database/Schema Jika Relevan

- [ ] Gunakan `tests`, `test_versions`, dan `test_version_questions` untuk menjaga immutability revisi penting.
- [ ] Simpan `root_test_id`, `version_no`, dan `is_latest_version` untuk grouping versi.
- [ ] Pastikan relasi soal di test menyimpan referensi versi soal, bukan hanya id logis.
- [ ] Simpan histori status test bila transisi state perlu ditelusuri rinci.
- [ ] Tambahkan unique constraint untuk `test_code` dan index pada status, publish state, dan query list utama.

## Checklist Permission/Policy

- [ ] Terapkan permission minimum: `tests.read`, `tests.read_detail`, `tests.write`, `tests.questions.assign`, `tests.publish`, `tests.unpublish`, `tests.deactivate`.
- [ ] Batasi perubahan scoring rule sensitif ke actor yang memiliki izin khusus.
- [ ] Pastikan test published tidak bisa diubah bebas in-place bila dapat memengaruhi histori.
- [ ] Wajibkan audit lengkap untuk publish/unpublish dan perubahan struktur test penting.
- [ ] Pastikan backend menolak assignment soal yang statusnya tidak layak pakai.

## Checklist QA/Testing

- [ ] Uji create draft, edit draft, dan validasi `test_code` unik.
- [ ] Uji assignment soal untuk kasus normal, duplikat, urutan bentrok, dan soal tidak valid.
- [ ] Uji publish hanya berhasil bila draft memenuhi syarat minimum.
- [ ] Uji unpublish/nonaktif pada test yang sudah punya attempt atau relasi operasional lain.
- [ ] Uji bahwa revisi test published membuat versi baru bila policy mengharuskan.
- [ ] Uji audit log untuk perubahan metadata, daftar soal, dan publish state.

## Checklist Done Criteria

- [ ] Admin dapat membuat dan mengelola draft test dengan assignment soal yang stabil.
- [ ] Publish test hanya terjadi setelah validasi kelengkapan dan permission lolos.
- [ ] Revisi test tidak merusak histori attempt/result/report lama.
- [ ] Struktur test dan scoring sensitif terlindungi oleh versioning serta audit.
- [ ] Modul siap menjadi sumber operasional untuk attempt dan result peserta.
