# Sentosaku Academy — Admin Menu Structure

## 1. Tujuan dokumen

- Mendefinisikan struktur menu admin panel Sentosaku Academy secara implementatif untuk MVP.
- Menjadi acuan bersama backend, frontend, product, QA, dan ops dalam menyusun navigasi, route, dan kontrol akses admin.
- Menurunkan workflow admin yang sudah didefinisikan ke dalam hierarki menu yang konsisten, mudah dipahami, dan aman.
- Memastikan struktur menu mendukung prinsip minimum privilege, auditability, dan pemisahan jelas antara visibilitas UI dan otorisasi backend.

## 2. Prinsip struktur menu admin

- Struktur menu harus mengikuti domain operasional utama: dashboard, user, payment, token, konten test, monitoring hasil, export, dan audit.
- Menu harus memprioritaskan tugas harian admin, bukan sekadar mencerminkan struktur database.
- Default akses harus minimum privilege.
- Menu tidak boleh diekspos hanya berdasarkan kebutuhan frontend; backend tetap menjadi otoritas utama untuk permission dan akses route.
- Implementasi menu mengikuti panel admin kustom berbasis Laravel Blade + Tailwind CSS + DaisyUI, sehingga struktur navigasi, komponen sidebar, dan breadcrumb perlu dijaga konsisten lintas halaman.
- Visibilitas menu dan akses route adalah dua hal berbeda.
- Menu yang disembunyikan berarti item navigasi tidak ditampilkan pada sidebar atau search command karena user role tidak memerlukan entry point tersebut.
- Route yang tidak dapat diakses berarti user bisa saja mengetahui URL-nya, tetapi backend dan guard route tetap harus menolak akses bila permission tidak cukup.
- Aksi sensitif tidak boleh bergantung pada hidden button atau hidden menu saja.
- Struktur menu harus stabil agar breadcrumb, deep link, dan pencarian internal tetap konsisten.
- Modul yang belum menjadi scope MVP boleh disiapkan sebagai placeholder, tetapi tidak boleh menimbulkan kesan tersedia penuh bila backend belum siap.

## 3. Struktur menu level 1, level 2, optional level 3

### Struktur utama yang disarankan

1. `Dashboard`
2. `Users`
   - `User List`
   - `Admin Accounts` opsional bila dipisahkan
3. `Commerce`
   - `Token Packages`
   - `Payments`
4. `Question Bank`
   - `Categories`
   - `Questions`
5. `Test Management`
   - `Tests`
   - `Published Tests` opsional bila perlu pemisahan cepat
6. `Attempts & Results`
   - `Attempts`
   - `Results`
   - `Reports`
7. `Export & Audit`
   - `Exports`
   - `Audit Logs`
8. `Settings` opsional
   - `Admin Roles`
   - `System Preferences` sangat opsional di luar MVP

### Catatan level menu

- Level 1 adalah group domain utama pada sidebar.
- Level 2 adalah halaman list atau submodul operasional.
- Level 3 hanya dipakai bila benar-benar membantu orientasi, misalnya tab state yang memiliki route sendiri seperti `Payments > Detail > Callback History` atau `Attempts & Results > Reports > PDF`.
- Untuk MVP, gunakan level 3 seminimal mungkin agar sidebar tetap ringkas.

## 4. Group menu wajib MVP

- `Dashboard`
- `Users`
- `Commerce`
- `Question Bank`
- `Test Management`
- `Attempts & Results`
- `Export & Audit`

### Catatan MVP

- `Settings` tidak wajib pada MVP awal bila belum ada kebutuhan operasional harian yang jelas.
- Jika `Settings` belum tersedia, pengelolaan role admin yang sangat terbatas dapat tetap dilakukan melalui route khusus superadmin tanpa menambah kompleksitas sidebar publik admin umum.

## 5. Detail menu per modul

### Dashboard

- Tujuan: ringkasan operasional dan pintu masuk ke modul prioritas.
- Route utama: `/admin/dashboard`.
- Konten minimum:
  - total user
  - payment dengan status penting
  - token package aktif
  - jumlah test published
  - attempt berjalan, selesai, atau bermasalah
  - shortcut ke modul prioritas
- Tidak menjadi tempat edit data langsung.

### Users

- Group: `Users`.
- Level 2 minimum:
  - `User List` pada `/admin/users`
  - `User Detail` pada `/admin/users/:userId`
- Level 2 opsional:
  - `Admin Accounts` pada `/admin/admin-users`
- Aksi umum:
  - list, search, filter, detail
  - update status sesuai permission
  - reset password admin internal sesuai SOP
- Catatan:
  - summary payment, token, attempt, dan report boleh muncul pada detail user sebagai read-only summary
  - detail user bukan pintu belakang untuk bypass permission modul lain

### Token Packages

- Group: `Commerce`.
- Level 2 minimum:
  - `Token Packages` pada `/admin/token-packages`
  - `Package Detail` pada `/admin/token-packages/:packageId`
- Aksi umum:
  - create, update, active/inactive
  - lihat histori perubahan penting
- Catatan:
  - package nonaktif tidak boleh bisa dibeli baru
  - histori transaksi lama harus tetap mereferensikan snapshot transaksi, bukan data master terbaru

### Payments

- Group: `Commerce`.
- Level 2 minimum:
  - `Payments` pada `/admin/payments`
  - `Payment Detail` pada `/admin/payments/:paymentId`
- Level 3 opsional pada detail:
  - `Callback History`
  - `Audit Trail`
- Aksi umum:
  - list, search, filter, detail
  - review callback history
  - `manual mark as paid` hanya untuk superadmin
- Catatan:
  - tombol sensitif tidak cukup disembunyikan dari UI; backend tetap wajib memvalidasi `payments.manual_mark_paid`
  - token effect harus berasal dari transaction record terkontrol

### Question Bank

- Group: `Question Bank`.
- Level 2 minimum:
  - `Categories` pada `/admin/question-categories`
  - `Questions` pada `/admin/questions`
- Level 2 detail:
  - `Question Detail` pada `/admin/questions/:questionId`
- Aksi umum:
  - create/edit draft
  - review internal bila ada
  - publish/inactive
- Catatan:
  - perubahan pada soal published tidak boleh merusak historical attempts
  - bila perlu edit setelah publish, gunakan versioning atau clone-as-new-version

### Test Management

- Group: `Test Management`.
- Level 2 minimum:
  - `Tests` pada `/admin/tests`
  - `Test Detail` pada `/admin/tests/:testId`
- Level 2 opsional:
  - `Published Tests`
- Aksi umum:
  - create draft test
  - pilih kategori dan soal
  - atur durasi dan aturan submit
  - publish/unpublish sesuai policy
- Catatan:
  - test yang sudah dipakai attempt sebaiknya immutable untuk elemen kritikal
  - perubahan besar sebaiknya menghasilkan versi test baru

### Attempts & Results

- Group: `Attempts & Results`.
- Level 2 minimum:
  - `Attempts` pada `/admin/attempts`
  - `Results` pada `/admin/results`
  - `Reports` pada `/admin/reports`
- Level 2 detail:
  - `Attempt Detail` pada `/admin/attempts/:attemptId`
  - `Result Detail` pada `/admin/results/:resultId`
  - `Report Detail` pada `/admin/reports/:reportId`
- Level 3 opsional:
  - `AI Report`
  - `PDF Report`
- Aksi umum:
  - monitoring status attempt
  - lihat score dan metadata result
  - monitoring generate AI report/PDF
  - trigger regenerate PDF atau retry report job bila diizinkan
- Catatan:
  - final attempt scores tidak boleh diedit bebas
  - route detail harus tetap read-only secara default untuk role operasional

### Reports

- Untuk MVP, `Reports` direkomendasikan tetap berada di bawah group `Attempts & Results`, bukan menjadi group level 1 terpisah.
- Alasan:
  - report merupakan turunan dari `result`
  - navigasi operasional lebih konsisten dari attempt ke result lalu ke report

### Export & Audit

- Group: `Export & Audit`.
- Level 2 minimum:
  - `Exports` pada `/admin/exports`
  - `Audit Logs` pada `/admin/audit-logs`
- Aksi umum:
  - export dataset terkontrol
  - lihat histori export
  - review audit log aksi sensitif
- Catatan:
  - aktivitas export wajib dicatat
  - tampilan audit log penuh dapat dibatasi ke superadmin

### Settings opsional

- Group: `Settings`.
- Level 2 opsional:
  - `Admin Roles` pada `/admin/settings/admin-roles`
  - `System Preferences` pada `/admin/settings/system`
- Scope:
  - hanya diaktifkan jika backend, SOP, dan permission sudah matang
- Catatan:
  - pada MVP, hindari menjadikan settings sebagai penampung semua hal yang belum jelas domainnya

## 6. Visibility rules per role

### Superadmin

- Melihat seluruh group menu MVP.
- Melihat menu sensitif seperti `Audit Logs`, `Exports`, dan route aksi manual pada payment bila permission tersedia.
- Dapat melihat route settings opsional bila fitur tersebut diaktifkan.

### Admin operasional

- Melihat `Dashboard`, `Users`, `Commerce`, `Question Bank`, `Test Management`, dan `Attempts & Results` sesuai permission.
- Dapat melihat `Export & Audit` secara terbatas bila memiliki `reports.export`, `exports.read`, atau `audit_logs.read`.
- Tidak boleh melihat atau mengeksekusi entry point `manual mark as paid` jika tidak memiliki permission.
- Bila hanya memiliki read permission, menu tetap boleh tampil tetapi aksi write harus hilang dan route write harus ditolak.

### Mentor/HR opsional

- Fokus pada `Attempts & Results` dan data user yang relevan.
- Umumnya tidak melihat `Commerce`, `Token Packages`, atau `Audit Logs` penuh.
- Tidak memiliki akses ke route payment sensitif atau pengelolaan konten test kecuali diberikan eksplisit.

### Aturan umum visibilitas

- Menu level 1 tampil bila user memiliki minimal satu permission yang relevan di bawah group tersebut.
- Menu level 2 tampil bila user memiliki permission untuk membuka halaman list atau detail yang terkait.
- Item aksi dalam halaman mengikuti permission aksi, bukan sekadar permission baca halaman.
- Hidden menu tidak sama dengan inaccessible route.
- Route yang tidak terlihat di sidebar tetap harus dilindungi backend, middleware, dan guard frontend.

## 7. Menu-to-permission mapping ringkas

| Menu / Route Group | Permission minimum untuk melihat menu | Permission aksi penting |
| --- | --- | --- |
| `Dashboard` | `dashboard.read` atau kombinasi read metrics terkait | tidak ada write langsung |
| `Users` | `users.read` | `users.read_detail`, `users.status_update`, `users.role_update`, `users.password_reset` |
| `Token Packages` | `token_packages.read` | `token_packages.write`, `token_packages.status_update` |
| `Payments` | `payments.read` | `payments.detail.read`, `payments.callback_history.read`, `payments.manual_mark_paid` |
| `Question Bank` | `questions.read` atau `question_categories.read` | `question_categories.write`, `questions.write`, `questions.publish` |
| `Test Management` | `tests.read` | `tests.write`, `tests.publish` |
| `Attempts` | `attempts.read` | `attempts.invalidate` sangat terbatas bila ada |
| `Results` | `results.read` | `results.sensitive_correction` sangat terbatas |
| `Reports` | `reports.read` | `reports.regenerate_pdf`, `reports.retry_failed_job`, `reports.export` |
| `Exports` | `exports.read` atau `reports.export` | `reports.export`, `payments.export`, `users.export` sesuai domain |
| `Audit Logs` | `audit_logs.read` | read-only pada MVP |
| `Settings` | `settings.read` | `admin_roles.write`, `settings.write` |

### Catatan mapping

- Nama permission dapat disesuaikan dengan standar backend, tetapi granularitas aksi harus tetap eksplisit.
- Jika belum ada `dashboard.read`, dashboard dapat mengikuti agregasi permission domain, tetapi implementasi dedicated permission lebih rapi.
- Jangan memberikan akses menu berdasarkan role name statis saja bila sistem sudah mendukung permission granular.

## 8. Routing considerations

- Gunakan namespace route admin yang konsisten, misalnya seluruh halaman berada di bawah prefix `/admin`.
- Pisahkan route list dan route detail secara eksplisit agar breadcrumb dan permission check lebih sederhana.
- Route detail harus dapat diakses melalui deep link bila user memiliki permission yang sesuai.
- Route create/edit sensitif sebaiknya memakai pola jelas seperti `/admin/token-packages/new` atau `/admin/tests/:testId/edit`.
- Route aksi yang sangat sensitif tidak harus menjadi halaman terpisah; dapat berupa modal berbasis endpoint yang tetap dilindungi backend.
- Frontend guard hanya berfungsi sebagai UX layer.
- Backend permission tetap authoritative untuk seluruh request page data, API list, API detail, dan mutasi.
- Untuk route yang tidak dapat diakses, tampilkan state `403` yang jelas, bukan sekadar redirect diam-diam ke dashboard.
- Untuk route yang tidak ditemukan, tampilkan `404` admin yang berbeda dari `403`.
- Breadcrumb sebaiknya dibangun dari route metadata, bukan dari string manual per halaman.

## 9. UX notes untuk sidebar/breadcrumb/search

### Sidebar

- Sidebar harus menampilkan group domain yang stabil dan tidak terlalu banyak item level 1.
- Gunakan shell/layout admin kustom Blade dengan komponen DaisyUI yang konsisten untuk sidebar, drawer, topbar, dropdown, dan indicator state.
- Gunakan expandable group hanya pada modul yang memang punya submodul jelas seperti `Commerce`, `Question Bank`, dan `Attempts & Results`.
- Sorot halaman aktif dan pertahankan open state group saat user berpindah ke detail page.
- Sediakan indikator read-only bila halaman terlihat tetapi role tidak punya aksi write.

### Breadcrumb

- Breadcrumb minimum mengikuti pola `Admin > Group > Halaman > Detail`.
- Detail page harus menampilkan label entitas yang bermakna jika tersedia, misalnya `Payment #PAY-12345` atau nama test.
- Breadcrumb tidak boleh memunculkan menu yang sebenarnya tidak visible di sidebar tanpa alasan yang jelas.

### Search internal menu

- Search command atau quick navigation sebaiknya hanya menampilkan menu dan route yang memang visible untuk role tersebut.
- Hasil pencarian harus bisa mencakup nama modul, alias umum, dan ID entitas saat konteks halaman mendukung.
- Search tidak boleh menjadi bypass ke route yang tidak diizinkan.

### Empty state dan access state

- Bedakan state berikut secara eksplisit:
  - tidak ada data
  - tidak punya permission
  - route tidak ditemukan
  - fitur belum tersedia pada tenant atau phase ini
- Pesan UI harus membantu admin memahami apakah masalahnya data kosong atau akses dibatasi.

## 10. Checklist implementasi

- [ ] File konfigurasi menu admin memisahkan label, icon, route, dan permission requirement.
- [ ] Shell/sidebar admin kustom berbasis Blade + Tailwind CSS + DaisyUI sudah disiapkan sebelum item menu diperluas.
- [ ] Setiap group menu level 1 memiliki domain operasional yang jelas.
- [ ] Struktur sidebar mengikuti group wajib MVP: dashboard, users, commerce, question bank, test management, attempts & results, export & audit.
- [ ] `Settings` hanya diaktifkan jika scope backend dan SOP sudah siap.
- [ ] Menu ditampilkan berdasarkan permission minimum yang relevan, bukan hanya role name kasar.
- [ ] Hidden menu dibedakan secara implementatif dari inaccessible route.
- [ ] Guard frontend memeriksa autentikasi dan permission per route.
- [ ] Backend tetap memvalidasi permission pada seluruh endpoint admin.
- [ ] Route sensitif seperti `manual mark as paid` tidak dapat dieksekusi tanpa permission walau URL diketahui.
- [ ] Detail user, payment, attempt, result, dan report mendukung deep link dengan permission check yang benar.
- [ ] Breadcrumb dibangun dari metadata route yang konsisten.
- [ ] Search menu hanya menampilkan halaman yang visible untuk role aktif.
- [ ] Halaman `403` dan `404` admin dibedakan dengan jelas.
- [ ] Aksi write disembunyikan untuk role read-only, tetapi backend tetap authoritative.
- [ ] Audit log dan export ditempatkan pada group terpisah agar fungsi sensitif mudah diawasi.

## 11. Kesimpulan

- Struktur menu admin Sentosaku Academy untuk MVP sebaiknya berpusat pada domain operasional inti, bukan kumpulan halaman acak.
- Hierarki `Dashboard`, `Users`, `Commerce`, `Question Bank`, `Test Management`, `Attempts & Results`, dan `Export & Audit` sudah cukup untuk menampung workflow admin utama secara rapi.
- Prinsip minimum privilege wajib diterapkan sejak level menu, route, hingga endpoint backend.
- Hidden menu hanya membantu UX, tetapi backend permission tetap menjadi otoritas utama.
- Pemisahan jelas antara menu tersembunyi dan route tidak dapat diakses akan mengurangi kebingungan implementasi, meningkatkan keamanan, dan memudahkan QA memverifikasi kontrol akses.
