## ## Spesifikasi Fungsional: Fase 4. Plugin "Static Page"

### **1. Tujuan Utama**
Plugin ini bertujuan untuk menyediakan fungsionalitas **CRUD** (Create, Read, Update, Delete) dan non CRUD bagi pengguna dengan peran tertentu (misalnya, Admin) untuk mengelola halaman dengan konten statis. Pengunjung biasa dapat melihat halaman ini melalui *route* dinamis berdasarkan *slug*.

---
### **2. Skema Database**
Kita akan membuat satu tabel baru bernama `static_pages`.
* **Nama Tabel**: `static_pages`
* **Kolom**:
    * `id`: INTEGER, PRIMARY KEY, AUTOINCREMENT
    * `title`: TEXT, NOT NULL (Judul halaman, misal: "Tentang Kami")
    * `slug`: TEXT, NOT NULL, UNIQUE (URL unik, misal: "tentang-kami")
    * `content`: TEXT (Isi konten halaman, bisa berupa HTML)
    * `author_id`: INTEGER, NOT NULL (Foreign key ke tabel `users`)
    * `status`: TEXT, NOT NULL (Status publikasi, misal: 'published', 'draft')
    * `created_at`: TEXT, NOT NULL
    * `updated_at`: TEXT, NOT NULL

---
### **3. Arsitektur & Komponen Baru**
Plugin ini akan terdiri dari komponen-komponen berikut, mengikuti pola yang sudah ada:
* **`StaticPageRepository.php`**: Berisi semua logika query SQL ke tabel `static_pages`.
* **`StaticPageController.php`**: Berisi metode-metode RESTful untuk menangani permintaan HTTP.
* **`Plugin.php`**: Titik masuk plugin untuk mendaftarkan *routes* ke *core router*.

---
### **4. Fungsionalitas & Endpoint API (CRUD)**
Berikut adalah "kontrak" API untuk manajemen halaman statis:

| Aksi | HTTP Method | URI | Controller Method | Izin RBAC Dibutuhkan |
| :--- | :--- | :--- | :--- | :--- |
| Daftar Halaman | `GET` | `/pages` | `index()` | `page.read` |
| Buat Halaman Baru | `POST` | `/pages` | `store()` | `page.create` |
| Lihat Detail Halaman | `GET` | `/pages/{id}` | `show(id)` | `page.read` |
| Perbarui Halaman | `PUT`/`PATCH`| `/pages/{id}` | `update(id)` | `page.update` |
| Hapus Halaman | `DELETE` | `/pages/{id}` | `destroy(id)` | `page.delete` |


-----

### **5. Alur Kerja Rinci: Dari URL ke Tampilan Halaman

Berikut adalah proses lengkap yang terjadi saat seorang pengunjung mengakses `situs-anda.com/tentang-kami`:

1.  **Permintaan HTTP**: Browser pengguna mengirimkan permintaan `GET` ke server untuk URI `/tentang-kami`.

2.  **Penerimaan oleh Core Router**: File `index.php` di direktori `public` menerima semua permintaan dan menyerahkannya ke `Router` inti.

3.  **Pencocokan Rute (Route Matching)**:

      * `Router` mencari rute yang cocok persis dengan `GET /tentang-kami`. Tidak ditemukan.
      * `Router` kemudian memeriksa rute dinamis yang terdaftar. Ia menemukan rute `GET /{slug}` yang didaftarkan oleh Plugin "Static Page".
      * `Router` mencocokkan URI ini dan mengekstrak nilai *wildcard*-nya: `$slug = 'tentang-kami'`.

4.  **Pemanggilan Controller**: Sesuai dengan pendaftaran rutenya, `Router` memanggil *method* yang telah ditentukan di `StaticPageController`, sambil meneruskan *slug* yang telah diekstrak. Mari kita beri nama *method* ini `view(string $slug)`.

5.  **Controller Meminta Data ke Repository**: Di dalam `StaticPageController`, *method* `view('tentang-kami')` dieksekusi. Ia kemudian memanggil *method* di `StaticPageRepository` untuk mengambil data dari database, misalnya: `$pageData = $this->repository->findPublishedBySlug('tentang-kami');`.

6.  **Repository Mengambil Data**: `StaticPageRepository` menjalankan *query* SQL yang spesifik:

    ```sql
    SELECT * FROM static_pages WHERE slug = 'tentang-kami' AND status = 'published' LIMIT 1;
    ```

    Ia mengembalikan satu baris data jika ditemukan, atau `null` jika tidak.

7.  **Controller Membuat Keputusan**: `StaticPageController` menerima hasil dari *repository*.

      * **Jika `$pageData` berisi data**: Controller menyiapkan respons sukses yang berisi data halaman (judul, konten, dll.) dengan status HTTP 200 OK.
      * **Jika `$pageData` adalah `null`**: Controller menyiapkan respons "Not Found" dengan status HTTP 404.

8.  **Aplikasi Merender Tampilan**: Sistem *templating* atau *view renderer* aplikasi (bagian dari *core*) menerima data dari *controller* dan menampilkannya sebagai halaman HTML kepada pengguna. Jika responsnya 404, ia akan menampilkan halaman "404 Not Found".

-----

### **6. Identifikasi Method Baru (Non-CRUD)

Dari alur kerja di atas, kita berhasil mengidentifikasi dua *method* penting di luar lingkup CRUD untuk admin:

1.  **Di `StaticPageController`**:

      * `view(string $slug)`: Method publik yang dipanggil oleh `Router` untuk menangani permintaan tampilan halaman dari pengunjung.

2.  **Di `StaticPageRepository`**:

      * `findPublishedBySlug(string $slug)`: Method yang menjalankan *query* spesifik untuk mencari halaman berdasarkan `slug`-nya DAN yang statusnya sudah `'published'`. Ini berbeda dari *method* CRUD `show(int $id)` yang mungkin bisa mengambil halaman berstatus `'draft'` untuk keperluan admin.

Spesifikasi kita sekarang menjadi lebih lengkap dengan adanya dua *method* ini.