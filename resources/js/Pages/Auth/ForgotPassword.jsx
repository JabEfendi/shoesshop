/** resources/js/Pages/Auth/ForgotPassword.jsx
 * Halaman lupa kata sandi: kirim email berisi tautan reset kata sandi ke akun terdaftar.
 */
import { useState } from 'react';
import { Link } from '@inertiajs/react';
import SketchLayout from '../../Components/Sketch/SketchLayout';
import { Reveal, ParallaxImage } from '../../Components/Parallax/index.jsx';
import { isServerMode, submitJson, toFieldErrors } from '../../lib/api';

/** Halaman lupa kata sandi: form minta tautan reset via email.
 * 
 * @returns {JSX.Element}
 */
export default function ForgotPassword() {
    const [email, setEmail] = useState('');
    const [processing, setProcessing] = useState(false);
    const [message, setMessage] = useState('');
    const [errors, setErrors] = useState({});

    const submit = async (e) => {
    // submit(): validasi mode server, kirim email reset, tampilkan pesan sukses atau error validasi.
        e.preventDefault();
        setErrors({});
        setMessage('');

        if (!isServerMode()) {
            setErrors({ _form: 'Reset kata sandi memerlukan server Laravel.' });
            return;
        }

        setProcessing(true);
        const result = await submitJson('/forgot-password', { email });
        setProcessing(false);

        if (result.ok) {
            setMessage(result.body?.message || 'Tautan reset sudah dikirim.');
            return;
        }

        setErrors(toFieldErrors(result.body));
    };

    return <SketchLayout title="Lupa Kata Sandi" active="">
        <section className="atelier-auth">
            <div className="atelier-auth-story hm-parallax"><ParallaxImage src="/assets/images/opt/loafers/out-side.webp" speed={0.08} /><div className="hm-parallax__content"><Reveal><span className="hm-kicker">Account recovery</span><h2>KEMBALI<br /><em>ke akunmu.</em></h2><p>Masukkan email yang terdaftar. Kami kirimkan tautan untuk membuat kata sandi baru.</p><Link href="/login" className="hm-btn hm-btn-ghost">Kembali masuk</Link></Reveal></div></div>
            <div className="atelier-auth-form"><Reveal><span className="hm-kicker">Account / Lupa sandi</span><h1 className="hm-display mt-3">Atur ulang kata sandi.</h1><p>Tautan reset berlaku selama 60 menit.</p>
                <form aria-busy={processing} onSubmit={submit}>
                    <label htmlFor="forgot-email">Email</label>
                    <input id="forgot-email" autoComplete="email" required type="email" value={email} onChange={(e) => setEmail(e.target.value)} className="form-control mb-1" aria-invalid={!!errors.email} />
                    {errors.email && <small role="alert" className="text-danger">{errors.email}</small>}
                    {errors._form && <p role="alert" className="text-danger mt-2" style={{ fontSize: 12 }}>{errors._form}</p>}
                    {message && <p role="status" className="mt-2" style={{ fontSize: 12.5, color: '#3d6b4b' }}><i className="fas fa-circle-check mr-1" />{message}</p>}
                    <button disabled={processing} className="hm-btn hm-btn-gold w-100 mt-3">{processing ? 'Mengirim...' : 'Kirim tautan reset'} <span aria-hidden="true">→</span></button>
                </form>
                <p className="mt-4 mb-0">Ingat kata sandi? <Link href="/login">Masuk</Link></p>
            </Reveal></div>
        </section>
    </SketchLayout>;
}
