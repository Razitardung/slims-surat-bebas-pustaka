# SLiMS Surat Bebas Pustaka
Plugin SLiMS untuk menyeleksi siswa/anggota yang tidak memiliki tanggungan pinjaman aktif dan mencetak **Surat Keterangan Bebas Pustaka** dalam format PDF (kompatibel dengan SLiMS 9.6.1+ / 9.8.0).

Repository ini merupakan fork dan penyesuaian untuk kebutuhan perpustakaan sekolah dari plugin asli [slims-bebas-pustaka](https://github.com/drajathasan/slims-bebas-pustaka) karya **Drajat Hasan** ([GitHub](https://github.com/drajathasan)).

## Tugas & Fitur Utama
- **Seleksi Otomatis Bebas Pinjaman**: Menampilkan daftar siswa/anggota (`member`) yang tidak sedang meminjam koleksi (`is_return = 0 AND is_lent = 1`), lengkap dengan kolom **NIS / ID Anggota**, **Nama Siswa / Anggota**, dan **Kelas / Jurusan** (`inst_name`).
- **Pencarian & Antrian Cetak**: Mendukung pencarian berdasarkan NIS, nama, atau kelas/jurusan, serta cetak massal hingga 50 surat sekaligus melalui antrian cetak.
- **Penomoran Surat Permanen**: Nomor urut `{no}` disimpan di tabel `bebas_pustaka_history` dan melekat per `member_id`, sehingga pencetakan ulang untuk siswa yang sama tetap memakai nomor surat sebelumnya.
- **Pengaturan & Live Preview**: Pengaturan format nomor surat, kalimat pembuka/penutup baku sekolah, kota, jabatan/nama/NIP kepala perpustakaan, kop surat, dan tanda tangan disertai pratinjau PDF langsung.

## Instalasi
1. Clone repository ini ke folder `plugins/` SLiMS:
   ```bash
   git clone https://github.com/Razitardung/slims-surat-bebas-pustaka.git
   ```
2. Masuk ke folder plugin lalu install dependensi Composer:
   ```bash
   composer install
   ```
3. Buka admin SLiMS → **System → Plugins**, lalu aktifkan plugin **Surat Bebas Pustaka** agar migrasi tabel `bebas_pustaka_history` berjalan.
4. Akses melalui modul **Circulation → Surat Bebas Pustaka**.

## Placeholder Template
- Data siswa: `{member_id}`, `{member_name}`, `{inst_name}` (Kelas/Jurusan), `{member_address}`
- Surat & tanggal: `{letternumber}`, `{no}`, `{rm}` (bulan Romawi), `{m}`, `{zm}`, `{y}`, `{date}`
- Pejabat & gambar: `{openstate}`, `{closestate}`, `{city}`, `{librarian_position}`, `{librarian}`, `{numid}`, `{headerimage}`, `{signature}`

# Kredit & Unduh
- **Author Utama:** [Drajat Hasan](https://github.com/drajathasan) — Repository asli: [drajathasan/slims-bebas-pustaka](https://github.com/drajathasan/slims-bebas-pustaka)
- **Fork Repository:** [Razitardung/slims-surat-bebas-pustaka](https://github.com/Razitardung/slims-surat-bebas-pustaka)
- **Rilis Asli v3.0.0:** [Unduh Disini](https://github.com/drajathasan/slims-bebas-pustaka/releases/download/v3.0.0/slims-bebas-pustaka-3.0.0.zip)

# Catatan dan Peringatan ⚠️
Bagi anda yang bertujuan untuk memasukan plugin saya kedalam daftar pekerjaan anda yang dimana anda mendapatkan "keuntungan" dari memasang/memodifikasi plugin saya pada instansi tertentu atau bahkan mencantumkan plugin ini didalam website anda dan tidak berkontribusi balik ke saya maka anda perlu memperhatikan butir-butir poin dibawah ini:
1. Apa yang anda rubah maka anda yang memperbaiki jika itu "error" pada SLiMS yang anda pasangkan plugin ini
2. **Jangan** pernah mempaketkan ulang plugin ini dengan proteksi **"Kata Sandi"** dengan alasan apapun.
3. Jika anda ingin membagikan hasil modifikasi plugin ini maka tolong untuk tidak setengah-setengah dalam membagikan, apabila "free" maka katakan "free" dan bagikan apabila "berbayar" katakan "berbayar" dengan rasa penuh tanggung jawab dari apa yang anda dapatkan tanpa perlu repot-repot melibatkan saya.

Mohon untuk kebijaksanaannya 😊, Terimakasih.
