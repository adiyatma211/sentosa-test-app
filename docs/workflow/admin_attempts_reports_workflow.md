# Sentosaku Academy — Workflow Admin Attempts, Results, and Reports

## 1. Tujuan modul

- Mendefinisikan workflow admin untuk monitoring `attempt`, `result`, `AI report`, dan `PDF report` secara implementatif dan operasional.
- Menjaga integritas data hasil ujian agar nilai akhir, histori scoring, dan artefak report tidak berubah tanpa kontrol yang ketat.
- Menjadi acuan backend, frontend, QA, dan ops dalam membangun modul monitoring hasil pada admin panel.
- Memastikan status proses report yang `PROCESSING` atau `FAILED` terlihat jelas sehingga dapat ditindaklanjuti secara operasional.

## 2. Scope MVP

- List dan detail `attempt`.
- List dan detail `result`.
- List dan detail `report` AI dan PDF.
- Search, filter, dan sorting dasar untuk kebutuhan operasional.
- Monitoring status generate AI report dan PDF report.
- Trigger regenerate PDF dalam batas policy yang aman.
- Penanganan kasus `processing`, `failed`, `partial`, atau data belum sinkron.
- Audit log untuk seluruh aksi sensitif dan operasional penting.

## 3. Role dan permission terkait

### Superadmin

- Dapat melihat seluruh data `attempt`, `result`, `AI report`, dan `PDF report`.
- Dapat memicu regenerate PDF sesuai policy.
- Dapat melakukan koreksi sensitif hanya jika fitur tersebut memang diaktifkan oleh bisnis dan SOP.
- Dapat melihat audit log penuh termasuk before/after dan alasan perubahan.

### Admin operasional

- Dapat melihat list dan detail `attempt`, `result`, `AI report`, dan `PDF report`.
- Dapat melakukan search, filter, export ringkas bila diizinkan.
- Dapat memicu retry proses report yang gagal hanya jika permission tersedia.
- Tidak boleh mengubah final attempt scores secara bebas.
- Tidak boleh mengubah histori scoring yang sudah final.

### Mentor/HR opsional

- Dapat melihat `result` dan report yang relevan dengan peserta yang ditangani.
- Tidak memiliki akses ke audit log penuh kecuali diberikan eksplisit.
- Tidak boleh memicu perubahan scoring final kecuali ada workflow approval terpisah di masa depan.

### Permission yang disarankan

- `attempts.read`
- `results.read`
- `reports.read`
- `reports.regenerate_pdf`
- `reports.retry_failed_job`
- `results.sensitive_correction`
- `audit_logs.read`

## 4. Data attempt/result/report yang ditampilkan

### Data minimum pada list attempt

- `attempt_id`
- `user_id` dan nama user
- `test_id` dan nama test
- status attempt
- waktu mulai
- waktu submit atau auto-submit
- durasi aktual
- source submit: manual atau auto-submit
- flag indikasi masalah bila ada

### Data minimum pada list result

- `result_id`
- referensi `attempt_id`
- user dan test terkait
- final score
- passing status bila ada
- graded at
- scoring version atau snapshot version
- status result

### Data minimum pada list report

- `report_id`
- tipe report: `AI` atau `PDF`
- referensi `result_id`
- report status
- generator version atau template version bila ada
- requested at
- completed at
- failed reason ringkas bila gagal
- actor pemicu generate atau regenerate bila relevan

### Aturan tampilan data

- Final score ditampilkan sebagai data final yang tidak editable secara langsung dari UI umum.
- Jika ada koreksi sensitif, UI wajib menampilkan indikator bahwa nilai pernah dikoreksi dan tersedia jejak audit.
- Report PDF harus dikaitkan ke snapshot result, bukan ke query dinamis yang dapat berubah tanpa jejak.

## 5. Workflow list, search, filter

### Tujuan

- Memudahkan admin menemukan attempt, result, atau report tertentu secara cepat dan konsisten.

### Flow umum

1. Admin membuka modul `Attempts & Reports`.
2. Sistem menampilkan tab atau section terpisah untuk `Attempts`, `Results`, dan `Reports`.
3. Sistem memuat filter default dengan status aktif, rentang tanggal, dan keyword kosong.
4. Admin memasukkan keyword atau memilih filter.
5. Sistem mengembalikan list paginated yang konsisten dengan total count.
6. Admin membuka detail dari item yang dipilih.

### Filter minimum MVP

- keyword: nama user, email, `attempt_id`, `result_id`, `report_id`
- test
- kategori test bila tersedia
- status attempt
- status result
- status report
- rentang tanggal dibuat
- rentang tanggal submit atau graded
- source report: AI atau PDF

### Aturan implementasi

- Filter harus dapat dikombinasikan.
- Pagination wajib stabil dengan sorting yang eksplisit.
- Sorting minimum disarankan berdasarkan `created_at desc` atau `updated_at desc`.
- Saat filter kosong, sistem tetap menampilkan status proses bermasalah agar isu operasional terlihat.

## 6. Workflow detail attempt

### Tujuan

- Memberikan visibilitas penuh terhadap perjalanan pengerjaan test tanpa membuka ruang edit yang berisiko.

### Data detail minimum

- identitas user
- identitas test
- status attempt
- start time
- submit time
- auto-submit flag
- remaining time atau expiry reason bila relevan
- jawaban per soal atau summary jawaban
- snapshot test/question version bila tersedia
- aktivitas penting selama attempt bila tersedia secara teknis

### Flow

1. Admin memilih satu attempt dari list.
2. Sistem memuat detail attempt dan relasi result/report terkait.
3. Admin meninjau status, jawaban, durasi, dan event penting.
4. Jika attempt bermasalah, admin melihat penanda seperti `AUTO_SUBMITTED`, `EXPIRED`, atau `INVALIDATED`.

### Aturan penting

- Attempt historis tidak boleh diubah dari modul ini.
- Jika admin perlu menandai kasus khusus seperti `INVALIDATED`, aksi tersebut harus dibatasi ketat dan wajib audit.
- Snapshot question/test yang dipakai saat attempt dimulai harus tetap dapat dibaca walaupun master data sudah berubah.

## 7. Workflow detail result

### Tujuan

- Menyajikan hasil akhir scoring secara jelas, konsisten, dan tidak mudah dimanipulasi.

### Data detail minimum

- `result_id`
- referensi `attempt_id`
- final score
- subscore per dimensi bila ada
- passing status
- scoring version
- graded at
- grading source: auto, manual review terbatas, atau hybrid
- referensi report AI/PDF terkait

### Flow

1. Admin membuka detail result dari list atau dari detail attempt.
2. Sistem menampilkan final score, komponen score, metadata grading, dan report terkait.
3. Jika tersedia, sistem menampilkan indikator apakah result sudah menjadi sumber snapshot report PDF.

### Aturan integritas nilai

- Final attempt scores tidak boleh diedit bebas oleh admin umum.
- Pada MVP, disarankan tidak ada tombol edit langsung untuk final score di UI standar.
- Jika koreksi sensitif benar-benar diperlukan, workflow harus:
  - dibatasi ke role sangat terbatas
  - mewajibkan alasan
  - menyimpan nilai sebelum dan sesudah
  - menyimpan actor, timestamp, dan reference case
  - membuat audit log lengkap
- Koreksi sensitif tidak boleh menghapus histori scoring lama.

## 8. Workflow detail report AI/PDF

### Tujuan

- Memastikan admin dapat memantau isi, status, dan asal-usul report secara operasional.

### Data detail AI report

- `report_id`
- `result_id`
- report type = `AI`
- status report
- summary atau insight utama
- prompt/template version bila tersedia
- generator model/version bila tersedia
- requested at
- completed at
- failed reason bila ada

### Data detail PDF report

- `report_id`
- `result_id`
- report type = `PDF`
- status report
- file url atau storage key yang aman
- file version
- snapshot score version
- requested at
- completed at
- failed reason bila ada

### Flow

1. Admin membuka detail report dari list report atau dari detail result.
2. Sistem menampilkan metadata report dan status proses terakhir.
3. Jika report siap, admin dapat melihat atau mengunduh file sesuai permission.
4. Jika report gagal atau masih diproses, UI menampilkan status operasional yang jelas.

### Aturan implementasi

- AI report dan PDF report dapat memiliki record terpisah namun tetap terhubung ke `result_id` yang sama.
- PDF harus merepresentasikan snapshot result pada saat generate dijalankan.
- Regenerate PDF tidak boleh menulis ulang histori scoring yang menjadi dasar result final.

## 9. Workflow regenerate PDF policy

### Tujuan

- Memberikan mekanisme generate ulang PDF tanpa merusak histori hasil dan audit trail.

### Policy utama

- Regenerate PDF hanya membuat artefak PDF baru dari snapshot data yang valid.
- Regenerate PDF tidak boleh rewrite historical scoring data.
- Regenerate PDF tidak boleh mengubah final score, komponen score, atau grading timestamp historis.
- Jika diperlukan pembaruan tampilan PDF, simpan sebagai versi file baru atau record report baru.

### Flow

1. Admin berizin membuka detail PDF report.
2. Admin memilih aksi `Regenerate PDF`.
3. Sistem menampilkan konfirmasi yang menjelaskan bahwa regenerate hanya membuat file report baru, bukan mengubah nilai historis.
4. Sistem membuat job async baru dengan referensi ke snapshot result yang sama atau snapshot correction yang sah.
5. Sistem menyimpan status `QUEUED` atau `PROCESSING`.
6. Setelah selesai, sistem menandai record report baru atau versi baru sebagai `COMPLETED`.
7. Sistem membuat audit log lengkap.

### Aturan tambahan

- Jika result pernah mendapat koreksi sensitif yang sah, regenerate harus memakai snapshot result final terbaru yang telah disahkan, bukan menghitung ulang tanpa kontrol.
- Report lama tetap dipertahankan untuk kebutuhan audit atau rollback operasional.
- Aksi regenerate harus memiliki cooldown atau rate limit bila dibutuhkan untuk mencegah spam job.

## 10. Workflow handling report failed/processing

### Tujuan

- Memastikan report yang gagal atau lama diproses terlihat, dapat ditelusuri, dan dapat ditindaklanjuti.

### Prinsip utama

- Status `PROCESSING` dan `FAILED` harus terlihat secara operasional pada list dan detail.
- Kegagalan report tidak boleh diam-diam tersembunyi di backend tanpa indikator UI.
- Retry harus terkontrol, tidak menghasilkan duplikasi liar.

### Flow report processing

1. Sistem menerima permintaan generate report.
2. Sistem membuat record report berstatus `QUEUED` atau `PROCESSING`.
3. Worker memproses job.
4. Selama proses berjalan, list dan detail admin menampilkan status yang sedang aktif.
5. Jika proses berhasil, status berubah ke `COMPLETED`.

### Flow report failed

1. Jika worker gagal, sistem mengubah status menjadi `FAILED`.
2. Sistem menyimpan `failed_reason`, error code ringkas, dan waktu gagal.
3. Admin melihat item gagal pada dashboard list/filter report.
4. Admin berizin dapat memicu `Retry` atau `Regenerate PDF` sesuai tipe report.
5. Sistem membuat job baru dan tetap menyimpan histori kegagalan sebelumnya.

### Aturan implementasi

- `PROCESSING` yang melebihi SLA harus diberi indikator `stuck` atau warning operasional.
- Retry harus idempotent terhadap job aktif agar tidak menghasilkan banyak file/report identik secara bersamaan.
- Kegagalan harus tetap menyimpan metadata cukup untuk debug tanpa membuka data sensitif yang tidak perlu di UI.

## 11. Audit log wajib

### Aksi yang wajib diaudit

- akses detail attempt sensitif bila ada policy khusus
- perubahan status attempt khusus seperti `INVALIDATED`
- koreksi sensitif pada result atau score
- trigger generate AI report
- trigger generate PDF report
- regenerate PDF
- retry failed report job
- download report sensitif bila diperlukan oleh policy keamanan

### Field audit minimum

- `actor_id`
- `actor_role`
- `action`
- `entity_type`
- `entity_id`
- `before_data` bila relevan
- `after_data` bila relevan
- `reason` untuk aksi sensitif
- `reference_case_id` bila ada
- `ip_address` bila tersedia
- `user_agent` bila tersedia
- `created_at`

### Aturan audit

- Koreksi sensitif apa pun wajib diaudit secara ketat.
- Audit log harus append-only atau sangat sulit dimodifikasi.
- Event generate dan regenerate report harus dapat dibedakan jelas lewat `action` yang spesifik.

## 12. Status dan enum attempt/result/report

### Attempt

- `NOT_STARTED`
- `IN_PROGRESS`
- `SUBMITTED`
- `AUTO_SUBMITTED`
- `GRADED`
- `EXPIRED`
- `INVALIDATED`

### Result

- `PENDING_GRADING`
- `GRADED`
- `PASSED`
- `FAILED`
- `CORRECTED`
- `INVALIDATED`

### Report

- `NOT_REQUESTED`
- `QUEUED`
- `PROCESSING`
- `COMPLETED`
- `FAILED`
- `CANCELLED` opsional

### Report type

- `AI`
- `PDF`

### Catatan enum

- `CORRECTED` pada result hanya digunakan jika workflow koreksi sensitif benar-benar diaktifkan.
- `INVALIDATED` untuk attempt/result wajib dibatasi dan memerlukan alasan yang jelas.
- Frontend dan backend harus memakai enum yang sama agar tidak ada mismatch status operasional.

## 13. Edge cases dan validasi

- Attempt ada tetapi result belum terbentuk: tampilkan status `pending grading` atau `not available`, bukan error generik.
- Result ada tetapi AI report/PDF belum pernah diminta: tampilkan `NOT_REQUESTED`.
- PDF lama masih tersedia tetapi result memiliki koreksi sensitif baru: tandai PDF lama sebagai versi historis, jangan overwrite diam-diam.
- Job report ganda dipicu hampir bersamaan: backend harus menahan duplikasi aktif berdasarkan `result_id`, `report_type`, dan status job aktif.
- Report `PROCESSING` terlalu lama: tandai sebagai warning operasional dan sediakan retry policy.
- File PDF hilang di storage tetapi record report `COMPLETED`: tampilkan mismatch operasional dan arahkan ke regenerate terkontrol.
- User atau test sudah nonaktif tetapi attempt historis tetap harus dapat dibaca.
- Final attempt scores tidak boleh diubah bebas meskipun admin menemukan typo tampilan; perbaikan presentasi tidak boleh menyentuh data scoring historis.
- Koreksi sensitif tanpa alasan atau reference case harus ditolak.
- Regenerate PDF harus gagal jika snapshot result sumber tidak valid atau belum final.

## 14. Checklist implementasi

- [ ] Modul memiliki tab/list terpisah untuk `Attempts`, `Results`, dan `Reports`.
- [ ] Search dan filter mendukung status, test, user, tanggal, dan tipe report.
- [ ] Detail attempt menampilkan snapshot data yang relevan tanpa membuka edit bebas.
- [ ] Detail result menampilkan final score, scoring version, dan relasi report.
- [ ] UI tidak menyediakan edit bebas untuk final attempt scores.
- [ ] Koreksi sensitif, jika diaktifkan, mewajibkan alasan, before/after, actor, timestamp, dan reference case.
- [ ] AI report dan PDF report memiliki status operasional yang eksplisit.
- [ ] Status `PROCESSING` dan `FAILED` terlihat jelas pada list dan detail.
- [ ] PDF report dibangun dari snapshot result yang terkontrol.
- [ ] Regenerate PDF tidak menulis ulang historical scoring data.
- [ ] Retry failed report job tercatat dan tidak menimbulkan duplikasi liar.
- [ ] Audit log tersedia untuk generate, regenerate, retry, dan koreksi sensitif.
- [ ] Enum status konsisten antara database, backend, frontend, dan worker.
- [ ] Report historis lama tetap dapat ditelusuri untuk kebutuhan audit.

## 15. Kesimpulan

- Workflow admin untuk `attempt`, `result`, dan `report` harus berfokus pada monitoring yang jelas, integritas data, dan auditability yang kuat.
- Nilai akhir attempt tidak boleh diedit bebas, dan setiap koreksi sensitif wajib diaudit secara ketat.
- Proses `AI report` dan `PDF report` harus memiliki status operasional yang eksplisit agar kasus `PROCESSING` dan `FAILED` dapat ditangani cepat.
- Regenerate PDF hanya boleh membuat artefak report baru yang aman tanpa mengubah histori scoring atau result final yang sudah tercatat.
