# Sentosaku Academy — Admin Implementation Master Checklist

## 1. Tujuan dokumen

Dokumen ini dipakai sebagai tracker implementasi admin panel Sentosaku Academy agar pekerjaan backend, frontend admin, database, policy/permission, dan QA bisa dipantau per fase secara operasional.

- [ ] Ruang lingkup fitur admin sudah dipahami tim
- [ ] Owner teknis untuk backend ditetapkan
- [ ] Owner teknis untuk frontend admin ditetapkan
- [ ] Owner untuk validasi QA ditetapkan
- [ ] Checklist ini dijadikan referensi utama eksekusi implementasi

## 2. Cara penggunaan checklist

- [ ] Centang item hanya jika implementasi benar-benar selesai
- [ ] Gunakan item sebagai tracker kerja harian atau mingguan
- [ ] Tambahkan referensi PR, issue, atau ticket pada item yang relevan
- [ ] Pastikan setiap fase ditutup dengan verifikasi QA
- [ ] Jangan menandai fase selesai bila dependency fase sebelumnya masih terbuka
- [ ] Jika ada perubahan scope, perbarui item checklist sebelum implementasi lanjut
- [ ] Gunakan status pada judul task internal agar sinkron dengan checklist ini

## 3. Status legenda

- [ ] Belum mulai: pekerjaan belum dikerjakan
- [ ] Sedang jalan: implementasi aktif tetapi belum layak diuji penuh
- [ ] Blocked: ada dependency, keputusan, atau bug yang menghambat
- [ ] Ready for QA: implementasi selesai dan siap diverifikasi
- [ ] Done: sudah lolos verifikasi fungsional, permission, dan regresi dasar

## 4. Master checklist by phase

### Foundation

- [ ] Finalisasi kebutuhan modul admin dan batasan scope MVP
- [ ] Susun daftar entitas inti admin: users, token packages, payments, question bank, tests, attempts, reports, audit
- [ ] Review arsitektur route admin, controller/service, dan struktur menu
- [ ] Tetapkan naming convention database, API, dan komponen frontend admin Blade + Tailwind CSS + DaisyUI
- [ ] Siapkan migration dasar untuk tabel yang belum ada atau perlu penyesuaian
- [ ] Pastikan relasi database antar entitas inti tervalidasi
- [ ] Pasang Laravel Breeze sebagai fondasi autentikasi/session middleware admin
- [ ] Tambahkan seed data minimum untuk role Spatie, permission Spatie, dan akun admin awal
- [ ] Implementasikan role admin dan permission granular per modul dengan Spatie Laravel Permission
- [ ] Terapkan middleware/policy untuk membatasi akses admin sesuai permission Spatie
- [ ] Tetapkan pendekatan implementasi admin kustom berbasis Laravel Blade + Tailwind CSS + DaisyUI
- [ ] Siapkan layout dashboard admin, shell navigasi, breadcrumb, dan state loading/error
- [ ] Bangun komponen dasar DaisyUI untuk button, form input, select, table, badge, modal, dropdown, dan alert
- [ ] Standarkan pola validasi request backend untuk modul admin
- [ ] Standarkan pola response API untuk list, detail, create, update, dan delete
- [ ] Tambahkan logging dasar untuk aksi admin yang sensitif
- [ ] Siapkan test dasar untuk autentikasi admin, authorization, dan route protection
- [ ] Verifikasi admin tanpa permission tidak dapat membuka modul terlarang

### Users

- [ ] Finalisasi skema data user yang ditampilkan dan dikelola admin
- [ ] Implementasikan endpoint list user dengan filter, search, sort, dan pagination
- [ ] Implementasikan endpoint detail user
- [ ] Implementasikan endpoint create user dari admin
- [ ] Implementasikan endpoint update user dari admin
- [ ] Implementasikan mekanisme aktivasi/nonaktif user sesuai aturan bisnis
- [ ] Implementasikan reset password atau pengaturan ulang kredensial jika dibutuhkan
- [ ] Terapkan validasi unik untuk email, username, atau identifier lain
- [ ] Terapkan policy create, view, update, dan suspend user
- [ ] Bangun halaman daftar user di frontend admin
- [ ] Bangun form create/edit user di frontend admin
- [ ] Gunakan komponen Blade + DaisyUI yang konsisten untuk list, filter, status badge, dan form user
- [ ] Tampilkan status user, role, dan metadata penting secara jelas di UI admin
- [ ] Tambahkan feedback sukses/gagal pada aksi create dan update
- [ ] Tambahkan konfirmasi untuk aksi sensitif seperti suspend atau reset password
- [ ] Uji skenario validasi form, filter list, permission, dan perubahan status user

### Token Packages

- [x] Finalisasi struktur data paket token dan aturan harga
- [x] Pastikan tabel token packages mendukung status aktif/nonaktif
- [x] Implementasikan endpoint list paket token dengan filter dan pagination
- [x] Implementasikan endpoint create paket token
- [x] Implementasikan endpoint update paket token
- [x] Implementasikan endpoint ubah status paket token
- [x] Validasi backend untuk nama paket, jumlah token, harga, dan status
- [ ] Pastikan paket nonaktif tidak muncul pada alur pembelian publik bila memang disyaratkan
- [x] Terapkan policy CRUD paket token untuk admin terkait
- [x] Bangun halaman daftar paket token di frontend admin
- [x] Bangun form create/edit paket token di frontend admin
- [x] Gunakan pola card/table/form DaisyUI yang konsisten untuk workflow paket token
- [x] Tampilkan harga, jumlah token, status, dan tanggal update terakhir
- [x] Tambahkan proteksi UI agar aksi destruktif tidak berjalan tanpa konfirmasi
- [x] Uji skenario CRUD, validasi nominal, permission, dan dampak status paket

### Payments

- [ ] Finalisasi status pembayaran dan transisi status yang diizinkan
- [ ] Pastikan skema pembayaran menyimpan relasi ke user dan paket token
- [ ] Implementasikan endpoint list pembayaran dengan filter status, tanggal, dan user
- [ ] Implementasikan endpoint detail pembayaran
- [ ] Implementasikan endpoint verifikasi atau approve pembayaran manual bila diperlukan
- [ ] Implementasikan endpoint reject atau mark failed sesuai aturan bisnis
- [ ] Implementasikan pencatatan alasan reject atau catatan admin
- [ ] Validasi agar perubahan status pembayaran mengikuti transisi yang sah
- [ ] Pastikan update pembayaran yang sukses memicu penambahan token secara aman
- [ ] Pastikan idempotensi pada proses kredit token untuk mencegah duplikasi
- [ ] Terapkan policy view dan update pembayaran
- [ ] Bangun halaman daftar pembayaran di frontend admin
- [ ] Bangun halaman detail pembayaran dengan histori status dan bukti bayar bila ada
- [ ] Gunakan komponen detail panel, badge status, modal konfirmasi, dan alert DaisyUI untuk aksi pembayaran sensitif
- [ ] Tampilkan indikator status pembayaran yang konsisten di UI
- [ ] Tambahkan konfirmasi pada aksi approve atau reject
- [ ] Tambahkan logging audit untuk verifikasi pembayaran
- [ ] Uji skenario approve, reject, idempotensi kredit token, permission, dan regresi saldo token

### Question Bank

- [ ] Finalisasi entitas bank soal, kategori, level, mapel, atau tagging lain yang dibutuhkan
- [ ] Pastikan skema soal mendukung tipe soal yang dipakai sistem
- [ ] Implementasikan endpoint list soal dengan filter, search, dan pagination
- [ ] Implementasikan endpoint create soal
- [ ] Implementasikan endpoint update soal
- [ ] Implementasikan endpoint detail soal
- [ ] Implementasikan endpoint hapus atau arsip soal sesuai kebijakan
- [ ] Validasi backend untuk stem soal, opsi jawaban, kunci jawaban, pembahasan, dan metadata
- [ ] Validasi agar data soal konsisten untuk setiap tipe soal
- [ ] Terapkan policy CRUD bank soal
- [ ] Bangun halaman daftar bank soal di frontend admin
- [ ] Bangun form create/edit soal dengan UX yang efisien untuk input opsi dan jawaban benar
- [ ] Gunakan komponen form, textarea, tab, dan section layout Blade + DaisyUI yang konsisten untuk authoring soal
- [ ] Tampilkan preview soal agar admin bisa memeriksa format sebelum simpan
- [ ] Tambahkan indikator soal aktif, terpakai, atau terarsip
- [ ] Uji skenario CRUD soal, validasi tipe, filter, search, permission, dan integritas data

### Test Management

- [ ] Finalisasi struktur data test, section, aturan penilaian, dan konfigurasi durasi
- [ ] Pastikan relasi test ke bank soal tervalidasi dengan baik
- [ ] Implementasikan endpoint list test dengan filter status dan pagination
- [ ] Implementasikan endpoint create test
- [ ] Implementasikan endpoint update test
- [ ] Implementasikan endpoint publish/unpublish test
- [ ] Implementasikan endpoint attach/detach soal ke test
- [ ] Validasi backend untuk nama test, durasi, aturan token, jadwal, dan status
- [ ] Validasi agar test tidak bisa dipublish jika konfigurasi inti belum lengkap
- [ ] Terapkan policy CRUD dan publish test
- [ ] Bangun halaman daftar test di frontend admin
- [ ] Bangun form create/edit test di frontend admin
- [ ] Bangun UI manajemen daftar soal dalam test
- [ ] Gunakan komponen table, drawer/modal picker, badge, dan summary card DaisyUI untuk workflow manajemen test
- [ ] Tampilkan ringkasan jumlah soal, durasi, status, dan kebutuhan token
- [ ] Tambahkan guard UI untuk mencegah publish test yang belum valid
- [ ] Uji skenario create/update/publish test, assignment soal, permission, dan rule validasi

### Attempts/Results/Reports

- [ ] Finalisasi data yang perlu tampil untuk attempt, hasil, skor, dan ringkasan laporan
- [ ] Implementasikan endpoint list attempts dengan filter user, test, status, dan tanggal
- [ ] Implementasikan endpoint detail attempt
- [ ] Implementasikan endpoint list hasil atau rekap skor
- [ ] Implementasikan perhitungan hasil akhir sesuai aturan bisnis
- [ ] Pastikan data hasil konsisten dengan jawaban tersimpan dan aturan scoring
- [ ] Terapkan policy view attempts, results, dan reports
- [ ] Bangun halaman daftar attempts di frontend admin
- [ ] Bangun halaman detail attempt atau hasil
- [ ] Gunakan pola detail view dan filter panel Blade + DaisyUI yang konsisten untuk monitoring operasional
- [ ] Tampilkan informasi penting seperti status submit, durasi, skor, dan waktu pengerjaan
- [ ] Tambahkan filter laporan yang berguna untuk operasional admin
- [ ] Tambahkan empty state dan error state yang jelas di halaman laporan
- [ ] Uji akurasi hasil, filter data, permission, dan performa query list besar

### Export/Audit

- [ ] Finalisasi kebutuhan export data untuk user, payments, attempts, dan reports
- [ ] Tentukan format export yang didukung, misalnya CSV atau XLSX
- [ ] Implementasikan endpoint export dengan filter yang konsisten dengan halaman admin
- [ ] Pastikan export dibatasi oleh permission yang tepat
- [ ] Pastikan data sensitif yang tidak perlu tidak ikut diexport
- [ ] Implementasikan pencatatan audit untuk create, update, approve, reject, publish, dan export
- [ ] Pastikan audit log menyimpan actor, aksi, target, timestamp, dan konteks minimum
- [ ] Bangun UI admin untuk menjalankan export
- [ ] Bangun UI admin untuk melihat audit trail bila masuk scope
- [ ] Gunakan komponen table, filter, empty state, dan alert DaisyUI yang konsisten untuk export dan audit
- [ ] Tambahkan feedback saat proses export berjalan atau gagal
- [ ] Uji hak akses export, isi file export, dan kelengkapan audit log

### Final Hardening

- [ ] Lakukan review permission end-to-end pada semua modul admin
- [ ] Lakukan review validasi input untuk semua form admin
- [ ] Pastikan semua aksi sensitif memiliki logging audit yang memadai
- [ ] Pastikan query list utama sudah memiliki pagination dan filter yang efisien
- [ ] Tinjau potensi N+1 query dan bottleneck database pada modul admin
- [ ] Pastikan pesan error backend aman dan tidak membocorkan detail sensitif
- [ ] Pastikan UI admin menangani loading, empty state, error state, dan retry
- [ ] Lakukan smoke test lintas modul setelah integrasi penuh
- [ ] Jalankan test backend utama untuk route, service, policy, dan validasi
- [ ] Jalankan test frontend admin untuk flow utama dan state penting bila tersedia
- [ ] Lakukan regression test untuk pembelian token, publish test, dan hasil attempt
- [ ] Verifikasi akses role berbeda sesuai matriks permission
- [ ] Verifikasi data seed dan konfigurasi environment admin siap dipakai di staging
- [ ] Rapikan backlog bug dan catat known issues yang belum masuk blocker rilis

## 5. Dependency notes

- [ ] Foundation harus selesai minimum untuk authentication admin berbasis Laravel Breeze, role/permission Spatie, dan struktur menu sebelum modul lain dilanjutkan penuh
- [ ] Users sebaiknya stabil sebelum payment verification dan reporting dipakai operasional harian
- [ ] Token Packages harus siap sebelum alur payments dapat diuji end-to-end
- [ ] Payments bergantung pada user dan token package yang valid
- [ ] Question Bank perlu cukup matang sebelum test management dipublish
- [ ] Test Management bergantung pada bank soal dan aturan scoring yang jelas
- [ ] Attempts/Results/Reports bergantung pada test yang sudah aktif dan engine hasil yang stabil
- [ ] Export/Audit sebaiknya mengikuti finalisasi struktur data dan permission modul inti
- [ ] Final Hardening hanya ditutup setelah semua modul prioritas selesai dan QA inti lulus

## 6. Definition of done ringkas

- [ ] Semua endpoint inti modul admin berfungsi sesuai kebutuhan
- [ ] Semua halaman admin inti dapat dipakai tanpa blocker mayor
- [ ] Validasi backend dan frontend untuk flow utama sudah berjalan
- [ ] Permission per modul sudah diverifikasi dengan role yang relevan
- [ ] Database schema, relasi, dan data penting sudah stabil
- [ ] QA fungsional utama untuk setiap fase sudah lulus
- [ ] Bug kritis dan bug mayor untuk scope rilis sudah ditangani
- [ ] Audit/logging untuk aksi sensitif sudah tersedia
- [ ] Dokumentasi operasional minimum admin sudah cukup untuk handoff internal
