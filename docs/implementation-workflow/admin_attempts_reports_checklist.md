# Checklist Implementasi Admin Attempts & Reports

## Tujuan Modul

- [ ] Menyediakan monitoring operasional untuk `attempt`, `result`, `AI report`, dan `PDF report`.
- [ ] Menjaga final score, histori scoring, dan artefak report tetap konsisten dan tidak mudah dimanipulasi.
- [ ] Memudahkan deteksi kasus `PROCESSING`, `FAILED`, `PARTIAL`, atau data tidak sinkron.

## Dependency Singkat

- [ ] Bergantung pada `test management`, snapshot test/soal, `audit log`, dan permission matrix.
- [ ] Memerlukan integrasi hasil scoring, generator AI/PDF report, dan status job backend.
- [ ] Mengandalkan historical safety agar detail attempt/result tetap bisa dibaca walau master data berubah.

## Checklist Backend

- [ ] Sediakan endpoint list dan detail untuk `attempt`, `result`, dan `report` dengan filter operasional minimum.
- [ ] Pastikan detail attempt memuat snapshot test/question version atau referensi immutable yang stabil.
- [ ] Sediakan status eksplisit untuk attempt, result, AI report, dan PDF report.
- [ ] Implementasikan retry/regenerate PDF hanya melalui jalur backend terkontrol.
- [ ] Tandai anomali seperti result tanpa report yang seharusnya ada, report gagal berulang, atau sinkronisasi status yang tidak sesuai.
- [ ] Pisahkan koreksi sensitif nilai dari UI standar dan wajibkan alasan serta audit lengkap bila fitur itu diaktifkan.
- [ ] Pastikan final score tidak bisa diedit bebas oleh actor umum.

## Checklist Frontend Admin

- [ ] Buat halaman/tab terpisah untuk `Attempts`, `Results`, dan `Reports` dengan filter yang konsisten.
- [ ] Tampilkan kolom status, waktu proses, user, test, dan indikator masalah secara ringkas.
- [ ] Buat halaman detail attempt yang menampilkan timeline, jawaban ringkas, status submit, dan relasi result/report.
- [ ] Buat halaman detail result yang menampilkan final score, subscore bila ada, sumber grading, dan status kelulusan.
- [ ] Buat halaman detail report untuk AI/PDF dengan status generate, versi generator/template, dan alasan gagal bila ada.
- [ ] Tampilkan tombol retry/regenerate hanya untuk actor yang memiliki permission dan kondisi state yang valid.

## Checklist Database/Schema Jika Relevan

- [ ] Pastikan tabel `attempts`, `attempt_answers`, `results`, `result_score_details`, `reports`, dan `report_artifacts` tersedia atau ekuivalen.
- [ ] Simpan referensi ke `test_version_id`, `question_version_id`, atau snapshot yang immutable.
- [ ] Simpan `scoring_version`, `generator_version`, atau `template_version` untuk kebutuhan tracing.
- [ ] Tambahkan status histories atau event log bila proses report/job perlu investigasi lebih detail.
- [ ] Tambahkan index pada status, `user_id`, `test_id`, dan waktu proses untuk query operasional.

## Checklist Permission/Policy

- [ ] Terapkan permission minimum: `attempts.read`, `results.read`, `reports.read`, `reports.regenerate_pdf`, `reports.retry_failed_job`.
- [ ] Batasi koreksi sensitif nilai ke permission khusus seperti `results.sensitive_correction` bila memang diaktifkan.
- [ ] Pastikan detail report sensitif hanya tampil sesuai scope role.
- [ ] Audit semua retry/regenerate dan koreksi sensitif dengan actor, reason, before, dan after.
- [ ] Tolak mutasi attempt historis dari workflow monitoring biasa.

## Checklist QA/Testing

- [ ] Uji list/filter untuk attempt, result, dan report dengan kombinasi status yang berbeda.
- [ ] Uji detail attempt tetap terbaca walau test/question master sudah berubah.
- [ ] Uji final score tidak editable dari UI umum maupun endpoint tanpa izin.
- [ ] Uji retry/regenerate PDF pada state valid, state invalid, dan actor tanpa permission.
- [ ] Uji penandaan report `FAILED`, `PROCESSING`, dan `PARTIAL` muncul jelas di UI.
- [ ] Uji audit trail untuk regenerate report dan koreksi sensitif bila fitur tersedia.

## Checklist Done Criteria

- [ ] Admin dapat memonitor attempt, result, dan report dari satu workflow yang konsisten.
- [ ] Historis nilai dan artefak report tetap aman walau ada revisi data master.
- [ ] Kasus gagal atau tidak sinkron dapat ditemukan cepat dan ditindaklanjuti.
- [ ] Retry/regenerate report berjalan terkontrol serta tercatat di audit log.
- [ ] Tidak ada jalur edit nilai final bebas pada workflow admin umum.
