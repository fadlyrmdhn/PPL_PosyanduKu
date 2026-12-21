<?php

namespace Database\Seeders;

use App\Models\ArtikelEdukasi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Data contoh artikel edukasi untuk demo (PBI-06).
 * Isi artikel bersifat edukasi umum dan bukan pengganti saran tenaga kesehatan.
 *
 * Aman dijalankan ulang: bila tabel sudah berisi artikel, seeder berhenti tanpa menambah data.
 *   php artisan db:seed --class=ArtikelEdukasiSeeder
 */
class ArtikelEdukasiSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('artikel_edukasi')) {
            return;
        }

        if (ArtikelEdukasi::exists()) {
            $this->command?->info('Artikel edukasi sudah ada, dilewati.');

            return;
        }

        $penulis = User::where('role', 'admin')->first();
        $sekarang = ArtikelEdukasi::sekarang();

        foreach ($this->daftarArtikel() as $artikel) {
            $terbit = $artikel['hari_lalu'] !== null;

            ArtikelEdukasi::create([
                'id_user' => $penulis?->id,
                'judul' => $artikel['judul'],
                'kategori' => $artikel['kategori'],
                'ringkasan' => $artikel['ringkasan'],
                'isi' => $artikel['isi'],
                'status' => $terbit ? ArtikelEdukasi::STATUS_DIPUBLIKASIKAN : ArtikelEdukasi::STATUS_DRAFT,
                'tanggal_publikasi' => $terbit ? $sekarang->copy()->subDays($artikel['hari_lalu'])->setTime(8, 0) : null,
                'jumlah_dibaca' => $terbit ? $artikel['dibaca'] : 0,
            ]);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function daftarArtikel(): array
    {
        return [
            [
                'judul' => 'ASI Eksklusif: Makanan Terbaik untuk Bayi 6 Bulan Pertama',
                'kategori' => 'gizi',
                'ringkasan' => 'Mengapa bayi cukup diberi ASI saja sampai usia 6 bulan dan bagaimana ibu bisa menyusui dengan nyaman.',
                'hari_lalu' => 1,
                'dibaca' => 42,
                'isi' => <<<'TEKS'
ASI eksklusif berarti bayi hanya mendapat ASI sejak lahir sampai usia 6 bulan, tanpa tambahan susu formula, air putih, madu, atau makanan lain. Pada rentang usia ini, ASI sudah mencukupi kebutuhan gizi dan cairan bayi.

## Manfaat ASI
- Mengandung zat gizi dan zat kekebalan yang membantu bayi melawan infeksi
- Membantu menurunkan risiko diare dan infeksi saluran napas
- Mempererat ikatan antara ibu dan bayi
- Praktis, higienis, dan tidak perlu biaya tambahan

## Tips menyusui
Susui bayi sesering yang ia mau, siang maupun malam. Pastikan perlekatan mulut bayi benar: mulut terbuka lebar dan sebagian besar areola masuk ke mulut bayi. Ibu menyusui perlu makan bergizi seimbang dan cukup minum.

## Kapan perlu bertanya ke tenaga kesehatan
Jika bayi sulit menyusu, berat badannya tidak naik sesuai grafik pada KMS, atau payudara ibu terasa sangat nyeri dan bengkak, segera konsultasikan ke kader atau tenaga kesehatan di posyandu.

Setelah usia 6 bulan, ASI tetap dilanjutkan bersama makanan pendamping ASI (MPASI) sampai anak berusia 2 tahun atau lebih.
TEKS,
            ],
            [
                'judul' => 'Memulai MPASI di Usia 6 Bulan: Panduan Singkat',
                'kategori' => 'mpasi',
                'ringkasan' => 'Tanda bayi siap makan, tekstur yang sesuai usia, dan hal yang perlu dihindari saat memperkenalkan MPASI.',
                'hari_lalu' => 3,
                'dibaca' => 58,
                'isi' => <<<'TEKS'
Mulai usia 6 bulan, ASI saja tidak lagi cukup untuk memenuhi kebutuhan zat besi dan energi bayi. Karena itu bayi mulai diperkenalkan dengan makanan pendamping ASI (MPASI), sementara pemberian ASI tetap dilanjutkan.

## Tanda bayi siap makan
- Mampu duduk dengan sedikit bantuan dan menegakkan kepala
- Tertarik pada makanan dan membuka mulut saat disuapi
- Tidak lagi mendorong makanan keluar dengan lidahnya

## Tekstur menurut usia
Usia 6 sampai 8 bulan: makanan lumat atau halus seperti bubur saring. Usia 9 sampai 11 bulan: makanan lembek atau dicincang halus. Usia 12 bulan ke atas: makanan keluarga yang dipotong kecil sesuai kemampuan mengunyah.

## Isi piring si kecil
Sertakan sumber karbohidrat, sayur, lemak, dan terutama protein hewani seperti telur, ikan, ayam, atau hati ayam yang kaya zat besi. Berikan makanan dalam porsi kecil lalu tambah bertahap.

## Yang perlu dihindari
- Madu untuk bayi di bawah 1 tahun
- Tambahan gula dan garam berlebihan
- Makanan keras dan bulat utuh seperti kacang atau anggur utuh karena berisiko tersedak

Tanyakan kepada kader contoh menu MPASI yang sesuai usia anak, dan perhatikan jika muncul tanda alergi seperti ruam atau bengkak setelah makan.
TEKS,
            ],
            [
                'judul' => 'Imunisasi Dasar Lengkap: Perlindungan Pertama untuk Si Kecil',
                'kategori' => 'imunisasi',
                'ringkasan' => 'Penyakit apa saja yang dicegah imunisasi dasar, kapan diberikan, dan apa yang perlu dilakukan jika anak demam.',
                'hari_lalu' => 6,
                'dibaca' => 31,
                'isi' => <<<'TEKS'
Imunisasi dasar membantu tubuh anak membentuk kekebalan terhadap penyakit berbahaya seperti TBC, hepatitis B, polio, difteri, pertusis (batuk rejan), tetanus, campak, dan rubella. Imunisasi diberikan bertahap sesuai usia, sehingga penting untuk datang tepat jadwal.

## Gambaran jadwal
- Hepatitis B pada 24 jam pertama setelah lahir
- BCG dan polio tetes pertama sekitar usia 1 bulan
- DPT-HB-Hib dan polio pada usia 2, 3, dan 4 bulan
- Campak-rubella pada usia 9 bulan

Jadwal lengkap tercantum di Buku KIA dan dapat disesuaikan oleh tenaga kesehatan. Orang tua juga dapat melihat jadwal dan riwayat imunisasi anak pada menu Imunisasi Anak di PosyanduKu.

## Setelah imunisasi
Demam ringan, bengkak, atau kemerahan di tempat suntikan umumnya reda dalam beberapa hari. Teruskan menyusui dan beri cairan yang cukup.

## Kapan harus segera ke fasilitas kesehatan
Jika anak demam tinggi, rewel terus-menerus, kejang, atau sulit bernapas setelah imunisasi, segera bawa ke fasilitas kesehatan terdekat dan beri tahu kader.

Jika ada jadwal yang terlewat, jangan menunda. Tanyakan ke kader atau tenaga kesehatan kapan anak dapat mengejar imunisasi.
TEKS,
            ],
            [
                'judul' => 'Mengenali Stunting dan Cara Mencegahnya',
                'kategori' => 'gizi',
                'ringkasan' => 'Stunting dapat dicegah sejak masa kehamilan. Kenali penyebab dan langkah pencegahannya.',
                'hari_lalu' => 9,
                'dibaca' => 27,
                'isi' => <<<'TEKS'
Stunting adalah kondisi ketika panjang atau tinggi badan anak berada di bawah standar menurut usianya. Penyebab utamanya adalah kekurangan gizi dalam waktu lama, terutama pada 1.000 hari pertama kehidupan (sejak kehamilan sampai anak berusia 2 tahun), ditambah infeksi yang berulang.

## Langkah pencegahan
- Ibu hamil rutin memeriksakan kehamilan dan minum tablet tambah darah
- Beri ASI eksklusif selama 6 bulan pertama
- Berikan MPASI bergizi dengan cukup protein hewani mulai usia 6 bulan
- Lengkapi imunisasi dan beri vitamin A sesuai jadwal
- Jaga kebersihan, air minum, dan sanitasi di rumah

## Pantau pertumbuhan setiap bulan
Datang ke posyandu setiap bulan agar berat badan, panjang atau tinggi badan, dan lingkar kepala anak terukur. Pengukuran yang rutin membantu kader menemukan gangguan pertumbuhan sejak dini sehingga dapat segera ditangani.

Aplikasi PosyanduKu menghitung status gizi anak secara otomatis dari hasil pengukuran. Hasil ini adalah alat bantu pemantauan, bukan pengganti pemeriksaan tenaga kesehatan. Bila hasilnya menunjukkan perlu perhatian, ikuti anjuran kader atau tenaga kesehatan.
TEKS,
            ],
            [
                'judul' => 'Cuci Tangan Pakai Sabun: Langkah Kecil Cegah Diare',
                'kategori' => 'kebersihan',
                'ringkasan' => 'Kapan harus mencuci tangan, bagaimana caranya, dan apa yang dilakukan saat anak diare.',
                'hari_lalu' => 12,
                'dibaca' => 19,
                'isi' => <<<'TEKS'
Tangan yang kotor adalah jalan masuk kuman penyebab diare dan infeksi lainnya. Mencuci tangan dengan sabun dan air mengalir adalah kebiasaan sederhana yang sangat efektif melindungi anak.

## Waktu penting mencuci tangan
- Sebelum makan dan sebelum menyiapkan makanan
- Sebelum menyusui atau menyuapi anak
- Setelah buang air besar dan setelah mengganti popok
- Setelah bermain di luar rumah atau memegang hewan

## Cara mencuci tangan
Basahi tangan dengan air mengalir, beri sabun, lalu gosok telapak tangan, punggung tangan, sela-sela jari, dan kuku selama kurang lebih 20 detik. Bilas sampai bersih dan keringkan dengan kain bersih atau tisu.

## Jika anak diare
Teruskan pemberian ASI dan makanan, serta beri cairan tambahan seperti oralit sesuai anjuran. Segera ke fasilitas kesehatan bila diare disertai darah, demam tinggi, muntah terus-menerus, mata cekung, atau anak tampak sangat lemas dan jarang buang air kecil.
TEKS,
            ],
            [
                'judul' => 'Memantau Tumbuh Kembang Si Kecil Setiap Bulan',
                'kategori' => 'tumbuh_kembang',
                'ringkasan' => 'Penimbangan rutin dan stimulasi sederhana di rumah membantu anak tumbuh dan berkembang optimal.',
                'hari_lalu' => 15,
                'dibaca' => 36,
                'isi' => <<<'TEKS'
Tumbuh berarti bertambahnya ukuran tubuh, seperti berat dan panjang badan. Berkembang berarti bertambahnya kemampuan, seperti mengangkat kepala, duduk, berjalan, berbicara, dan bersosialisasi. Keduanya perlu dipantau secara rutin.

## Mengapa harus ke posyandu setiap bulan
Penimbangan dan pengukuran yang dicatat dari bulan ke bulan menunjukkan apakah anak tumbuh sesuai kurvanya. Kenaikan berat badan yang tidak sesuai dapat menjadi tanda awal masalah gizi atau kesehatan.

## Kemampuan yang umum muncul
Setiap anak berkembang dengan kecepatan berbeda. Secara umum bayi mulai tengkurap dan duduk pada paruh pertama tahun pertama, merangkak dan berdiri menjelang usia 1 tahun, lalu berjalan dan mengucapkan kata pertama sekitar usia 1 sampai 1,5 tahun.

## Stimulasi di rumah
- Ajak bicara, bernyanyi, dan membacakan buku sejak bayi
- Beri kesempatan bergerak bebas dan bermain dengan aman
- Puji setiap kemampuan baru yang ditunjukkan anak

Jika anak belum dapat duduk tanpa bantuan pada usia sekitar 9 bulan, atau belum berjalan pada usia sekitar 18 bulan, konsultasikan dengan kader atau tenaga kesehatan.
TEKS,
            ],
            [
                'judul' => 'Vitamin A untuk Balita: Kapan dan Mengapa Diberikan',
                'kategori' => 'gizi',
                'ringkasan' => 'Vitamin A penting untuk penglihatan dan daya tahan tubuh. Ketahui jadwal pemberian kapsul di posyandu.',
                'hari_lalu' => 20,
                'dibaca' => 12,
                'isi' => <<<'TEKS'
Vitamin A berperan menjaga penglihatan, kesehatan kulit, dan daya tahan tubuh anak. Kekurangan vitamin A dapat membuat anak lebih mudah terkena infeksi dan mengganggu penglihatan.

## Jadwal pemberian kapsul vitamin A
Posyandu memberikan kapsul vitamin A dua kali setahun, yaitu pada bulan Februari dan Agustus.
- Kapsul biru (100.000 IU) untuk bayi usia 6 sampai 11 bulan
- Kapsul merah (200.000 IU) untuk anak usia 12 sampai 59 bulan

Pemberian kapsul dicatat oleh kader sehingga riwayatnya dapat dipantau.

## Sumber vitamin A dari makanan
Kapsul melengkapi, bukan menggantikan makanan bergizi. Sumber alaminya antara lain hati ayam, telur, ikan, wortel, labu kuning, pepaya, dan sayuran hijau.

Jangan memberi vitamin A tambahan di luar anjuran karena kelebihan dosis juga tidak baik. Tanyakan kepada kader atau tenaga kesehatan jika ragu.
TEKS,
            ],
            [
                'judul' => 'Persiapan Ibu Hamil Menjelang Persalinan',
                'kategori' => 'kesehatan_ibu_anak',
                'ringkasan' => 'Tanda bahaya kehamilan dan persiapan yang perlu dilakukan sebelum hari persalinan.',
                'hari_lalu' => null,
                'dibaca' => 0,
                'isi' => <<<'TEKS'
Draf artikel: persiapan ibu hamil menjelang persalinan. Belum dipublikasikan.

## Tanda bahaya yang perlu segera diperiksakan
- Perdarahan dari jalan lahir
- Demam tinggi atau sakit kepala yang sangat hebat
- Bengkak pada wajah dan tangan disertai pandangan kabur
- Gerakan janin berkurang atau tidak terasa

## Persiapan sebelum persalinan
Periksakan kehamilan secara rutin sesuai anjuran, rencanakan persalinan di fasilitas kesehatan, siapkan transportasi dan perlengkapan ibu serta bayi, dan pastikan dokumen seperti Buku KIA mudah dibawa.
TEKS,
            ],
        ];
    }
}
