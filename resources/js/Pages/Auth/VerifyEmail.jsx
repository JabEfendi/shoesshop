/** resources/js/Pages/Auth/VerifyEmail.jsx
 * Halaman verifikasi email: memberi tahu tautan verifikasi dan tombol kirim ulang.
 */
import { useState } from 'react';
import { Link } from '@inertiajs/react';
import SketchLayout from '../../Components/Sketch/SketchLayout';
import { Reveal } from '../../Components/Parallax/index.jsx';
import { isServerMode, submitJson } from '../../lib/api';

/** Halaman verifikasi email dengan tombol kirim ulang tautan.
 * 
 * @param {{email?: string, status?: string|null}} props
 * @returns {JSX.Element}
 */
export default function VerifyEmail({ email = '', status = null }) {
    const [processing, setProcessing] = useState(false);
    const [message, setMessage] = useState(status === 'verification-link-sent' ? 'Tautan verifikasi baru sudah dikirim.' : '');
    const [error, setError] = useState('');

    const resend = async () => {
    // resend(): minta server mengirim ulang tautan verifikasi; tampilkan pesan sukses/gagal.
        setError('');
        setMessage('');

        if (!isServerMode()) {
            setError('Kirim ulang verifikasi memerlukan server Laravel.');
            return;
        }

        setProcessing(true);
        const result = await submitJson('/email/verification-notification', {});
        setProcessing(false);

        if (result.ok) {
            setMessage(result.body.message || 'Tautan verifikasi sudah dikirim.');
        } else {
            setError(result.body.message || 'Gagal mengirim tautan verifikasi. Coba lagi.');
        }
    };

    return (
        <SketchLayout title="Verifikasi Email — SHOESHOP.ID" active="">
            <section className="atelier-auth">
                <div className="atelier-auth-story hm-parallax">
                    <div className="hm-parallax__content">
                        <Reveal>
                            <span className="hm-kicker">Account / Verifikasi</span>
                            <h2>Satu langkah<br /><em>sebelum produksi.</em></h2>
                            <p>Verifikasi email membantu kami mengirim invoice, status pesanan, dan info pengiriman ke alamat yang benar.</p>
                            <Link href="/sketch/shop" className="hm-btn hm-btn-ghost">Jelajahi koleksi</Link>
                        </Reveal>
                    </div>
                </div>
                <div className="atelier-auth-form">
                    <Reveal>
                        <span className="hm-kicker">Email Verification</span>
                        <h1 className="hm-display mt-3">Verifikasi emailmu.</h1>
                        <p>Kami mengirim tautan verifikasi ke <strong>{email || 'email akunmu'}</strong>. Buka tautan tersebut untuk mengaktifkan checkout dan pembayaran.</p>
                        {message && <div role="status" className="alert alert-success py-2">{message}</div>}
                        {error && <div role="alert" className="alert alert-danger py-2">{error}</div>}
                        <button type="button" className="hm-btn hm-btn-gold w-100" disabled={processing} onClick={resend}>
                            {processing ? 'Mengirim...' : 'Kirim ulang tautan verifikasi'}
                        </button>
                        <p className="mt-4 mb-1" style={{ fontSize: 13 }}>Sudah verifikasi? <Link href="/sketch/account/orders">Buka pesanan saya</Link></p>
                        <p className="mb-0" style={{ fontSize: 13 }}>Ganti email? <Link href="/sketch/account/profile">Edit profil</Link></p>
                    </Reveal>
                </div>
            </section>
        </SketchLayout>
    );
}
