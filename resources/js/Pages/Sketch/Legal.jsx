/** resources/js/Pages/Sketch/Legal.jsx
 * Halaman dokumen legal publik: Syarat & Ketentuan, Kebijakan Privasi, dan Retur & Garansi (dipilih via prop `kind`).
 */
import { Link } from '@inertiajs/react';
import SketchLayout from '../../Components/Sketch/SketchLayout';

const CONTACT = {
// Data kontak yang ditampilkan di bagian bawah dokumen legal.
    email: 'hello@shoesshop.id',
    whatsapp: '+62 812 0000 0000',
    whatsappUrl: 'https://wa.me/6281200000000',
};

const UPDATED = '19 November 2026';
// Tanggal pembaruan terakhir dokumen.

const PAGES = {
// Isi lengkap semua jenis dokumen legal yang dapat dipilih via prop `kind`.
    terms: {
        title: 'Syarat & Ketentuan',
        eyebrow: 'Ketentuan layanan',
        intro: 'Ketentuan ini mengatur pemesanan sepatu preset maupun custom di SHOESHOP.ID. Dengan menyelesaikan checkout, kamu dianggap sudah membaca dan menyetujui isi halaman ini.',
        sections: [
            {
                id: 'ruang-lingkup',
                title: 'Ruang lingkup',
                body: [
                    'Ketentuan berlaku untuk semua pesanan yang dibuat melalui situs SHOESHOP.ID, baik sepatu preset maupun sepatu custom.',
                    'Setiap pesanan dianggap sebagai perjanjian antara kamu sebagai pembeli dan SHOESHOP.ID sebagai penyedia produk dan jasa produksi.',
                ],
            },
            {
                id: 'pemesanan',
                title: 'Pemesanan dan pembayaran',
                body: [
                    'Harga yang ditampilkan dalam Rupiah dan sudah termasuk biaya pengiriman yang kamu pilih saat checkout.',
                    'Pesanan dimulai setelah DP 50% diterima dan terverifikasi. Sisa pembayaran dilunasi setelah pesanan siap dikirim.',
                    'Pembayaran dilakukan melalui QRIS atau Virtual Account yang tersedia di halaman pembayaran. Status pembayaran mengikuti verifikasi penyedia pembayaran.',
                    'Kami berhak menolak atau membatalkan pesanan jika data yang diberikan tidak lengkap, pembayaran tidak sesuai, atau terdapat indikasi penyalahgunaan.',
                ],
            },
            {
                id: 'produksi',
                title: 'Produksi',
                body: [
                    'Estimasi produksi sekitar 7 hari kerja untuk preset dan dapat lebih lama untuk custom dengan tingkat kesulitan tertentu.',
                    'Warna, tekstur, dan pola kulit dapat berbeda sedikit dari tampilan layar karena karakter alami bahan.',
                    'Perubahan spesifikasi setelah produksi dimulai tidak selalu dapat dilakukan. Hubungi admin secepatnya jika ada perubahan.',
                    'Progres produksi dapat dipantau dari halaman Order & Tracking.',
                ],
            },
            {
                id: 'pembatalan',
                title: 'Pembatalan dan pengembalian DP',
                body: [
                    'Pembatalan sebelum produksi dimulai: DP dikembalikan penuh setelah dikonfirmasi admin.',
                    'Pembatalan setelah produksi dimulai: DP tidak dapat dikembalikan karena bahan sudah dipotong dan proses sudah berjalan.',
                    'Pesanan custom tidak dapat dibatalkan setelah pemotongan bahan dimulai.',
                ],
            },
            {
                id: 'pengiriman',
                title: 'Pengiriman',
                body: [
                    'Pengiriman dilakukan melalui kurir pihak ketiga yang kamu pilih saat checkout.',
                    'Nomor resi diberikan setelah paket diserahkan ke kurir dan dapat dilacak dari halaman Order & Tracking.',
                    'Risiko kerusakan atau kehilangan setelah paket diserahkan ke kurir mengikuti ketentuan kurir. Kami tetap membantu proses klaim.',
                    'Pastikan alamat, nomor telepon, dan nama penerima benar. Kesalahan alamat yang menyebabkan paket kembali atau hilang menjadi tanggung jawab pembeli.',
                ],
            },
            {
                id: 'garansi',
                title: 'Garansi dan retur',
                body: [
                    'Ketentuan garansi, retur, dan klaim kerusakan dijelaskan pada halaman Retur & Garansi.',
                    'Klaim karena kerusakan pengiriman wajib disertai video unboxing penuh tanpa potongan dan diajukan maksimal 3 hari sejak paket diterima.',
                ],
            },
            {
                id: 'akun',
                title: 'Akun',
                body: [
                    'Kamu bertanggung jawab menjaga kerahasiaan kata sandi dan semua aktivitas yang terjadi pada akunmu.',
                    'Data yang diberikan harus benar dan terbaru. Pesanan dengan data palsu dapat dibatalkan.',
                ],
            },
            {
                id: 'kekayaan-intelektual',
                title: 'Konten dan kekayaan intelektual',
                body: [
                    'Desain, foto, model 3D, tulisan, dan identitas merek SHOESHOP.ID dilindungi hukum dan tidak boleh digunakan untuk kepentingan komersial tanpa izin tertulis.',
                    'Dengan mengirim foto kaki atau referensi desain, kamu memberi kami izin terbatas untuk menggunakannya hanya untuk keperluan produksi pesananmu.',
                ],
            },
            {
                id: 'tanggung-jawab',
                title: 'Batasan tanggung jawab',
                body: [
                    'Tanggung jawab kami atas suatu pesanan dibatasi sebesar nilai pesanan tersebut.',
                    'Kami tidak bertanggung jawab atas keterlambatan atau kegagalan yang disebabkan bencana alam, gangguan kurir, gangguan penyedia pembayaran, atau keadaan di luar kendali kami.',
                ],
            },
            {
                id: 'perubahan',
                title: 'Perubahan ketentuan',
                body: [
                    'Ketentuan dapat diperbarui sewaktu-waktu. Versi terbaru berlaku setelah dipublikasikan di halaman ini.',
                    'Tanggal pembaruan terakhir tercantum di bagian atas halaman.',
                ],
            },
            {
                id: 'hukum',
                title: 'Hukum yang berlaku',
                body: [
                    'Ketentuan ini tunduk pada hukum Indonesia.',
                    'Jika timbul sengketa, kedua pihak sepakat menyelesaikannya secara musyawarah terlebih dahulu.',
                ],
            },
        ],
    },
    privacy: {
        title: 'Kebijakan Privasi',
        eyebrow: 'Data dan privasi',
        intro: 'Kami hanya mengumpulkan data yang dibutuhkan untuk memproses pesanan, produksi, dan pengiriman. Halaman ini menjelaskan data apa yang kami simpan dan bagaimana penggunaannya.',
        sections: [
            {
                id: 'data',
                title: 'Data yang kami kumpulkan',
                list: [
                    'Identitas dan kontak: nama, email, nomor telepon.',
                    'Alamat pengiriman dan catatan pesanan.',
                    'Ukuran kaki, preferensi bahan, dan detail custom.',
                    'Foto kaki atau referensi desain jika kamu mengirimkannya untuk kebutuhan fitting.',
                    'Riwayat pesanan, pembayaran, dan pengiriman.',
                    'Data teknis terbatas seperti alamat IP dan jenis perangkat untuk keamanan sesi.',
                ],
            },
            {
                id: 'tujuan',
                title: 'Tujuan penggunaan data',
                list: [
                    'Memproses pesanan, produksi, dan pengiriman.',
                    'Mengirim notifikasi status pesanan melalui email atau WhatsApp.',
                    'Menjawab pertanyaan dan menangani klaim garansi.',
                    'Mencegah penyalahgunaan, penipuan, dan akses tidak sah.',
                    'Memenuhi kewajiban hukum yang berlaku.',
                ],
            },
            {
                id: 'foto-kaki',
                title: 'Foto kaki dan data custom',
                body: [
                    'Foto kaki bersifat privat dan hanya diakses oleh tim produksi serta admin yang membutuhkan.',
                    'Kami tidak mempublikasikan foto kaki tanpa izin tertulis dari kamu.',
                    'Foto dapat dihapus setelah pesanan selesai jika kamu mengajukan permintaan.',
                ],
            },
            {
                id: 'pembayaran',
                title: 'Data pembayaran',
                body: [
                    'Pembayaran diproses oleh penyedia gateway pembayaran. Kami tidak menyimpan nomor kartu, CVV, atau kredensial perbankanmu.',
                    'Kami hanya menyimpan status pembayaran, nominal, waktu, dan identitas transaksi dari penyedia pembayaran.',
                ],
            },
            {
                id: 'berbagi',
                title: 'Berbagi data dengan pihak lain',
                body: [
                    'Kami tidak menjual data pribadimu.',
                    'Data dibagikan seperlunya kepada kurir, penyedia pembayaran, penyedia layanan WhatsApp dan email, serta pihak berwenang jika diwajibkan hukum.',
                ],
            },
            {
                id: 'keamanan',
                title: 'Penyimpanan dan keamanan',
                body: [
                    'Data disimpan selama diperlukan untuk pesanan, garansi, dan kewajiban hukum.',
                    'Kami memakai koneksi terenkripsi, pembatasan akses, dan pencatatan aktivitas admin. Meski begitu, tidak ada sistem yang sepenuhnya bebas risiko.',
                ],
            },
            {
                id: 'hak',
                title: 'Hak kamu',
                list: [
                    'Meminta salinan data pribadi yang kami simpan.',
                    'Meminta koreksi data yang tidak akurat.',
                    'Meminta penghapusan data, dengan catatan kewajiban hukum tertentu tetap berlaku.',
                    'Menarik persetujuan untuk komunikasi pemasaran kapan saja.',
                    'Mengajukan keluhan melalui kontak di bawah.',
                ],
            },
            {
                id: 'cookie',
                title: 'Cookie dan penyimpanan lokal',
                body: [
                    'Kami memakai cookie dan penyimpanan lokal untuk sesi login, keranjang, dan preferensi bahasa.',
                    'Kami tidak memakai cookie iklan pihak ketiga di situs ini.',
                ],
            },
            {
                id: 'anak',
                title: 'Pengguna di bawah umur',
                body: [
                    'Layanan ini ditujukan untuk pengguna berusia 18 tahun ke atas atau pengguna yang mendapat izin orang tua atau wali.',
                ],
            },
            {
                id: 'perubahan',
                title: 'Perubahan dan kontak',
                body: [
                    'Kebijakan ini dapat diperbarui. Versi terbaru berlaku setelah dipublikasikan.',
                    'Pertanyaan tentang data pribadi dapat dikirim ke kontak di bawah.',
                ],
            },
        ],
    },
    warranty: {
        title: 'Retur & Garansi',
        eyebrow: 'Setelah barang diterima',
        intro: 'Setiap pasang sepatu diperiksa sebelum dikirim. Jika ada cacat produksi, ajukan klaim sesuai ketentuan berikut agar bisa kami proses dengan cepat.',
        sections: [
            {
                id: 'cakupan',
                title: 'Cakupan garansi',
                body: [
                    'Garansi berlaku 3 hari sejak paket diterima.',
                    'Garansi mencakup cacat produksi seperti jahitan lepas, sol terlepas, atau kerusakan bahan yang bukan disebabkan pemakaian.',
                    'Klaim wajib disertai video unboxing penuh tanpa potongan dan tanpa jeda.',
                ],
            },
            {
                id: 'tidak-ditanggung',
                title: 'Yang tidak ditanggung',
                list: [
                    'Ukuran tidak pas karena pengukuran dilakukan sendiri tanpa panduan size chart.',
                    'Lecet, patina, atau perubahan warna akibat pemakaian normal.',
                    'Kerusakan karena air, panas, bahan kimia, atau cara perawatan yang salah.',
                    'Perubahan bentuk akibat kebiasaan berjalan atau ukuran kaki.',
                    'Kerusakan karena modifikasi yang dilakukan pihak lain.',
                    'Klaim tanpa video unboxing penuh.',
                ],
            },
            {
                id: 'klaim',
                title: 'Cara mengajukan klaim',
                list: [
                    'Hubungi kami melalui email atau WhatsApp di bawah.',
                    'Sertakan nomor invoice, video unboxing penuh, foto bagian yang bermasalah, dan deskripsi singkat.',
                    'Tim kami merespons maksimal 1x24 jam kerja.',
                    'Jika diperlukan, kami akan meminta barang dikirim kembali untuk pemeriksaan.',
                ],
            },
            {
                id: 'biaya',
                title: 'Biaya klaim',
                body: [
                    'Jika terbukti cacat produksi, biaya kirim balik dan perbaikan ditanggung SHOESHOP.ID.',
                    'Jika penyebabnya di luar cakupan garansi, biaya kirim dan perbaikan ditanggung pembeli setelah disetujui.',
                ],
            },
            {
                id: 'retur',
                title: 'Retur barang',
                body: [
                    'Retur karena alasan pribadi hanya diterima jika barang belum dipakai, kemasan lengkap, dan diajukan maksimal 3 hari sejak diterima.',
                    'Ongkir retur karena alasan pribadi ditanggung pembeli. Dana dikembalikan maksimal 7 hari kerja setelah barang diperiksa.',
                    'Sepatu custom tidak dapat diretur kecuali terdapat cacat produksi.',
                ],
            },
            {
                id: 'resoling',
                title: 'Perbaikan dan re-soling',
                body: [
                    'Setelah masa garansi, perbaikan dan re-soling tersedia dengan biaya terpisah.',
                    'Konstruksi Goodyear Welt memungkinkan outsole diganti tanpa mengganti upper, sehingga sepatu bisa dipakai lebih lama.',
                ],
            },
        ],
    },
};

const RELATED = [
// Daftar tautan dokumen legal terkait yang ditampilkan di sidebar.
    { href: '/sketch/terms', label: 'Syarat & Ketentuan' },
    { href: '/sketch/privacy', label: 'Kebijakan Privasi' },
    { href: '/sketch/warranty', label: 'Retur & Garansi' },
];

/** Render satu bagian dokumen legal (judul bernomor + paragraf/daftar).
 * 
 * @param {{section: Object, index: number}} props
 * @returns {JSX.Element}
 */
function Section({ section, index }) {
    return (
        <section id={section.id} style={{ scrollMarginTop: 96, marginBottom: 40 }}>
            <h2 style={{ fontSize: 20, fontWeight: 700, color: '#2e2f24', marginBottom: 12 }}>
                <span style={{ color: '#a49c8d', fontSize: 13, marginRight: 8 }}>{String(index + 1).padStart(2, '0')}</span>
                {section.title}
            </h2>
            {section.body?.map((paragraph, i) => (
                <p key={i} style={{ fontSize: 15, lineHeight: 1.85, color: '#3a302a', marginBottom: 12 }}>{paragraph}</p>
            ))}
            {section.list && (
                <ul style={{ paddingLeft: 20, margin: '4px 0 0' }}>
                    {section.list.map((item, i) => (
                        <li key={i} style={{ fontSize: 15, lineHeight: 1.85, color: '#3a302a', marginBottom: 8 }}>{item}</li>
                    ))}
                </ul>
            )}
        </section>
    );
}

/** Halaman dokumen legal; memilih konten berdasarkan `kind`.
 * 
 * @param {{kind?: 'terms'|'privacy'|'warranty'}} props
 * @returns {JSX.Element}
 */
export default function Legal({ kind = 'terms' }) {
    const page = PAGES[kind] ?? PAGES.terms;

    return (
        <SketchLayout
            title={`${page.title} | SHOESHOP.ID`}
            breadcrumb={[
                { label: 'Home', href: '/sketch/home', done: true },
                { label: page.title, active: true },
            ]}
        >
            <section style={{ background: '#fbf8f0', padding: 'clamp(48px, 7vw, 88px) 0 clamp(64px, 8vw, 104px)' }}>
                <div className="hm-container">
                    <div className="row">
                        <div className="col-lg-4 mb-4 mb-lg-0">
                            <div style={{ position: 'sticky', top: 96 }}>
                                <div className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.18em', textTransform: 'uppercase', color: '#a49c8d', marginBottom: 10 }}>
                                    {page.eyebrow}
                                </div>
                                <h1 className="hm-display" style={{ fontSize: 'clamp(30px, 4vw, 42px)', fontWeight: 800, color: '#2e2f24', lineHeight: 1.15, marginBottom: 12 }}>
                                    {page.title}
                                </h1>
                                <p style={{ fontSize: 13, color: '#64634f', marginBottom: 20 }}>Diperbarui {UPDATED}</p>

                                <nav aria-label="Daftar isi" style={{ borderTop: '1px solid rgba(46,47,36,.12)', paddingTop: 16 }}>
                                    <div className="hm-mono" style={{ fontSize: 10, letterSpacing: '.14em', textTransform: 'uppercase', color: '#a49c8d', marginBottom: 8 }}>Daftar isi</div>
                                    {page.sections.map((section) => (
                                        <a key={section.id} href={`#${section.id}`} className="d-block text-decoration-none" style={{ fontSize: 13, lineHeight: 2, color: '#64634f' }}>
                                            {section.title}
                                        </a>
                                    ))}
                                </nav>

                                <div className="mt-4" style={{ borderTop: '1px solid rgba(46,47,36,.12)', paddingTop: 16 }}>
                                    {RELATED.filter((item) => item.href !== `/sketch/${kind}`).map((item) => (
                                        <Link key={item.href} href={item.href} className="d-block text-decoration-none" style={{ fontSize: 13, lineHeight: 2, color: '#5b4744', fontWeight: 600 }}>
                                            {item.label} <span aria-hidden="true">→</span>
                                        </Link>
                                    ))}
                                </div>
                            </div>
                        </div>

                        <div className="col-lg-8">
                            <div className="hm-panel" style={{ padding: 'clamp(24px, 4vw, 40px)', background: '#fffdf8' }}>
                                <p style={{ fontSize: 15.5, lineHeight: 1.85, color: '#3a302a', marginBottom: 32 }}>{page.intro}</p>

                                {page.sections.map((section, index) => (
                                    <Section key={section.id} section={section} index={index} />
                                ))}

                                <div style={{ borderTop: '1px solid rgba(46,47,36,.12)', paddingTop: 24, marginTop: 8 }}>
                                    <h2 style={{ fontSize: 20, fontWeight: 700, color: '#2e2f24', marginBottom: 12 }}>Kontak</h2>
                                    <p style={{ fontSize: 15, lineHeight: 1.85, color: '#3a302a', marginBottom: 6 }}>
                                        Email: <a href={`mailto:${CONTACT.email}`} style={{ color: '#5b4744', fontWeight: 600 }}>{CONTACT.email}</a>
                                    </p>
                                    <p style={{ fontSize: 15, lineHeight: 1.85, color: '#3a302a', marginBottom: 16 }}>
                                        WhatsApp: <a href={CONTACT.whatsappUrl} target="_blank" rel="noopener noreferrer" style={{ color: '#5b4744', fontWeight: 600 }}>{CONTACT.whatsapp}</a>
                                    </p>
                                    <p style={{ fontSize: 13, color: '#64634f', marginBottom: 0 }}>
                                        Sertakan nomor invoice agar tim kami bisa mengecek pesanan lebih cepat.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </SketchLayout>
    );
}
