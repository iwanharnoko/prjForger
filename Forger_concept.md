## **Basis Pengetahuan Proyek "Forger" **

### **Prinsip & Konvensi Kode Global**

Bagian ini mendefinisikan standar pengkodean yang wajib diikuti di seluruh proyek, baik pada bagian *core* maupun pada setiap plugin, untuk menjamin konsistensi, keterbacaan, dan kemudahan pemeliharaan.

#### **1. Standar Kode & Penamaan (PSR-12 & PSR-4)**

Kita mengadopsi standar **PHP Standard Recommendations (PSR)**.

  * **File & Class Naming (PSR-4)**: Struktur *namespace* harus mengikuti struktur folder, dimulai dari root `Forger`. Satu class per file, dan nama file harus sama persis dengan nama class.

      * **Contoh Inti**: Class `Forger\Core\Database\SQLiteConnection` harus berada di file `forger/core/Database/SQLiteConnection.php`.
      * **Contoh Plugin**: Class `Forger\Plugins\User\Controllers\UserController` harus berada di file `forger/plugins/User/Controllers/UserController.php`.

  * **Penamaan Class**: Menggunakan format **PascalCase** (`StudlyCaps`).

      * **Contoh**: `PluginLoader`, `UserController`, `StaticPage`.

  * **Penamaan Method & Fungsi**: Menggunakan format **camelCase**.

      * **Contoh**: `loadPlugins()`, `getUserById($id)`.

  * **Penamaan Variabel**: Menggunakan format **camelCase**.

      * **Contoh**: `$activeUser`, `$dbConnection`.

  * **Penamaan Konstanta (Constants)**: Menggunakan format **UPPER\_CASE** dengan pemisah garis bawah (`_`).

      * **Contoh**: `const MAX_LOGIN_ATTEMPTS = 5;`.

#### **2. Konvensi Method Controller (Aksi CRUD)**

Untuk menjaga konsistensi pada setiap controller, kita mengadopsi konvensi penamaan method berbasis RESTful.

| Aksi | Deskripsi | HTTP Method | Contoh Route URI | Nama Method |
| :--- | :--- | :--- | :--- | :--- |
| **Index** | Menampilkan daftar semua resource. | `GET` | `/users` | `index()` |
| **Create**| Menampilkan form untuk membuat resource baru. | `GET` | `/users/create` | `create()` |
| **Store** | Menyimpan resource baru yang dikirim dari form. | `POST` | `/users` | `store()` |
| **Show** | Menampilkan satu resource spesifik. | `GET` | `/users/{id}` | `show($id)` |
| **Edit** | Menampilkan form untuk mengedit resource. | `GET` | `/users/{id}/edit`| `edit($id)` |
| **Update**| Memperbarui resource spesifik di database. | `PUT`/`PATCH`| `/users/{id}` | `update($id)` |
| **Destroy**| Menghapus resource spesifik. | `DELETE` | `/users/{id}` | `destroy($id)`|

-----

### **Fase 1: Fondasi & Struktur Proyek**

Tujuan dari fase ini adalah untuk membangun sebuah inti aplikasi (*core*) yang ramping, kuat, modular, dan siap untuk dikembangkan di masa depan.

#### **Struktur Folder & File**

```
forger/
├── core/
│   ├── Database/
│   │   ├── ConnectionInterface.php
│   │   └── SQLiteConnection.php
│   ├── Config.php
│   ├── Database.php
│   ├── EventDispatcher.php
│   ├── PluginLoader.php
│   └── Router.php
├── plugins/
├── config/
│   └── config.json
├── database/
└── public/
    └── index.php
```

-----

#### **Komponen & Arsitektur Inti**

1.  **Dependency Injection (DI) Container**: Menjadi pusat manajemen objek dan dependensi untuk seluruh aplikasi. Diinisialisasi di `public/index.php`, container ini bertanggung jawab untuk membuat semua layanan inti dan menginjeksikannya ke komponen lain yang membutuhkan.

2.  **Database Abstraction Layer (DAL)**: Menyediakan akses ke database secara *database-agnostic*.

      * **`ConnectionInterface.php`**: Mendefinisikan metode wajib untuk semua koneksi database.
      * **`SQLiteConnection.php`**: Implementasi konkret untuk SQLite.
      * **`Database.php`**: Bertindak sebagai *manager* yang membuat objek koneksi yang sesuai berdasarkan konfigurasi.
      * **Dukungan Hybrid (JSON)**: Arsitektur database mendukung penggunaan tipe data `JSON` di dalam SQLite/MySQL untuk memungkinkan penyimpanan data fleksibel (NoSQL-like) dalam skema relasional.

3.  **`PluginLoader.php`**: Memindai dan memuat plugin yang aktif.

      * **Manajemen Dependensi**: Mendukung *key* `"requires": ["pluginA"]` di dalam `plugin.json` untuk memastikan plugin dimuat dalam urutan yang benar dan dependensinya terpenuhi.

4.  **`EventDispatcher.php`**: Menyediakan sistem *event/listener* untuk komunikasi antar komponen secara *loosely coupled*.

      * **Event Inti**: `core.bootstrap.after`, `plugin.load.after`, `router.dispatch.before`, `user.auth.success`, `user.auth.logout`.

5.  **`Router.php`**: Mendaftarkan dan mencocokkan *routes* dari semua plugin.

      * **Middleware Support**: Memiliki kemampuan untuk menjalankan *middleware* sebelum mengeksekusi *handler* rute, terutama untuk otorisasi RBAC.

-----

### **Fase 2: Plugin "User"**

  * **Tujuan**: Mengelola user (register, login, list, edit, delete).
  * **Database**: Tabel `users` (`id`, `username`, `email`, `password_hash`, `role_id`, `created_at`, `updated_at`).
  * **Library**:  delight-im/PHP-Auth, 
  * **Arsitektur & Implementasi**:
      * **Authentication**: Menggunakan **JSON Web Tokens (JWT)** untuk manajemen sesi yang *stateless*.
      * **Otorisasi**: Kolom `role_id` (integer) digunakan sebagai *foreign key* yang akan terhubung ke plugin RBAC.
      * **Interaksi**: Mendaftarkan *routes*-nya secara dinamis ke Router dan memancarkan *event* `user.auth.success` saat login berhasil.

-----

### **Fase 3: Plugin "RBAC" (Role-Based Access Control)**

  * **Tujuan**: Mengatur otoritas (superadmin, admin, member).
  * **Database**: Tabel `roles` (`id`, `name`) dan `role_permissions` (`role_id`, `plugin_key`, `access_level`).
  * **Library**: php-rbac, laminas-permissions-rbac, php-casbin, spatie/laravel-permission
  * **Arsitektur & Implementasi**:
      * **Penyimpanan Izin**: Kolom `access_level` menggunakan format *string* yang mudah dibaca (contoh: "create", "read", "update", "delete").
      * **Penegakan Aturan**: Menggunakan sebuah **Middleware** terpusat di level Router untuk melindungi *endpoint* berdasarkan izin yang dimiliki oleh peran pengguna.

-----

### **Fase 4: Plugin "Static Page"**

  * **Tujuan**: Membuat dan mengelola halaman dengan konten statis seperti *Homepage*, *About Us*, atau *Contact*.
  * **Database**: Tabel `static_pages` (`id`, `title`, `slug`, `content`, `author_id`, `status`, `created_at`, `updated_at`).
  * **Arsitektur & Implementasi**:
      * **Routing**: Mendaftarkan *route* dinamis `/{slug}` dengan prioritas rendah untuk menangani tampilan halaman berdasarkan `slug`-nya.
      * **Integrasi RBAC**: Membutuhkan izin `page.manage` untuk akses CRUD, yang diberikan kepada peran Superadmin/Admin.

-----

### **Fase 5: Plugin "DB Admin"**

  * **Tujuan**: CRUD & manajemen database langsung via UI.
  * **Otoritas**: Hanya Superadmin.
  * **Arsitektur & Implementasi**:
      * **Keamanan**: Setiap *route* wajib dilindungi oleh Middleware RBAC yang secara spesifik memeriksa peran Superadmin (misal, `role_id = 1`).
      * **Strategi Iteratif**: Implementasi dilakukan bertahap: 1. Fitur *Read-only*. 2. Fitur CRUD pada data. 3. Fitur manajemen skema.

-----

### **Fase 6: Plugin "User Profile"**

  * **Tujuan**: Menyimpan & mengelola data profil user yang kaya.
  * **Arsitektur & Implementasi**:
      * **Pendekatan Hybrid**: Menggunakan satu tabel `user_profiles`.
      * **Skema**: Kolom relasional untuk data statis (`user_id`, `tahun_masuk`) dan satu kolom `JSON` untuk data dinamis (`education`, `training`, `experience`).

-----

### **Fase 7: Plugin "Layout Component"**

  * **Tujuan**: Mengatur struktur global aplikasi (navbar, sidebar, footer).
  * **Arsitektur & Implementasi**:
      * **Pendaftaran Menu Dinamis**: Setiap plugin mendaftarkan item menunya sendiri secara terprogram melalui `MenuBuilderService`.
      * **Menu Bertingkat**: Pendaftaran menu mendukung atribut `parent` untuk membuat struktur menu bertingkat.

-----

### **Fase 8: Plugin "Theme Manager"**

  * **Tujuan**: Mengatur tema global aplikasi menggunakan DaisyUI.
  * **Arsitektur & Implementasi**:
      * **Pemisahan Tanggung Jawab**: Didefinisikan sebuah **Pustaka Komponen Global** yang terpisah dari plugin ini.
      * **Peran Plugin**: Plugin ini bertindak sebagai **"Penata Gaya Global"** yang menerapkan tema dan kustomisasi pada komponen-komponen global tersebut.

-----

### **Fase 9: Plugin "Blog"**

  * **Tujuan**: Mengelola artikel & interaksi user.
  * **Database**: Tabel `articles` (dengan kolom `slug`), `categories`, `article_comments`, `article_likes`.
  * **Arsitektur & Implementasi**:
      * **Aturan Otorisasi**: Pengguna biasa hanya dapat mengelola konten miliknya sendiri; Admin/Superadmin dapat mengelola semua konten.

-----

### **Fase 10: Plugin "Quiz"**

  * **Tujuan**: Memberikan kuis ke user.
  * **Database**: Tabel `quizzes`, `quiz_questions` (`question_type`), `quiz_answers`, `quiz_scores` (`attempt_details` JSON).
  * **Arsitektur & Implementasi**:
      * **Logika Penilaian**: Menerapkan sistem **skor parsial** untuk soal dengan jawaban ganda.

-----

### **Fase 11: Plugin "Polling"**

  * **Tujuan**: Mengadakan polling user.
  * **Database**: Tabel `polls`, `poll_choices`, `poll_votes` (*unique* pada `poll_id` & `user_id`).
  * **Arsitektur & Implementasi**:
      * **Hasil Polling**: Hasil "bobot nilai" ditampilkan sebagai **skor rata-rata keseluruhan**.
      * **Visibilitas Hasil**: Hasil polling hanya dapat dilihat oleh **Admin**.

-----

### **Fase 12: Modul Integrasi "Community Interaction"**

  * **Tujuan**: Mengintegrasikan fungsionalitas Blog, Quiz, dan Polling.
  * **Arsitektur & Implementasi**:
      * **Menyisipkan Konten**: Menggunakan sistem **shortcode yang digerakkan oleh event** (`shortcode.render`).
      * **Menampilkan Aktivitas di Profil**: Menggunakan **Interface (`ProfileActivityProviderInterface`) dan Service Discovery**.
      * **Mengelompokkan Menu Sidebar**: Menggunakan sistem pendaftaran menu dinamis dengan atribut `parent` dengan menyertakan atribut `parent` pada definisi menu di setiap plugin.atribut `parent`.menyertakan atribut `parent` pada definisi menu di setiap plugin.