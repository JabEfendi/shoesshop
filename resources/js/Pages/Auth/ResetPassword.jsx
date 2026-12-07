/** resources/js/Pages/Auth/ResetPassword.jsx
 * Halaman reset kata sandi: mengisi kata sandi baru memakai token dari tautan email.
 */
import { useState } from 'react';
import { Link } from '@inertiajs/react';
import SketchLayout from '../../Components/Sketch/SketchLayout';
import { Reveal, ParallaxImage } from '../../Components/Parallax/index.jsx';
import { isServerMode, submitJson, toFieldErrors } from '../../lib/api';

const tokenFromUrl = () => {
// Ambil token reset dari path URL (mis. /reset-password/{token}) bila tidak dikirim via props.
    if (typeof window === 'undefined') return '';
    const parts = window.location.pathname.split('/').filter(Boolean);
    return parts[0] === 'reset-password' ? parts[1] || '' : '';
};

/** Halaman reset kata sandi memakai token dari tautan email.
 * 
 * @param {{token?: string, email?: string}} props
 * @returns {JSX.Element}
 */
export default function ResetPassword({ token = '', email = '' }) {
    const params = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : new URLSearchParams();
    const [data, setData] = useState({
        token: token || tokenFromUrl(),
        email: email || params.get('email') || '',
        password: '',
        password_confirmation: '',
    });
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState({});

    const setField = (key, value) => setData((current) => ({ ...current, [key]: value }));
    // setField(): perbarui satu kolom state form reset.

    const submit = async (e) => {
    // submit(): kirim token, email, dan kata sandi baru; redirect saat sukses.
        e.preventDefault();
        setErrors({});

        if (!isServerMode()) {
            setErrors({ _form: 'Reset kata sandi memerlukan server Laravel.' });
            return;
        }

        setProcessing(true);
        const result = await submitJson('/reset-password', data);
        setProcessing(false);

        if (result.ok) {
            window.location.href = result.body?.redirect || '/login';
            return;
        }

        setErrors(toFieldErrors(result.body));
    };

    return <SketchLayout title="Reset Kata Sandi" active="">
        <section className="atelier-auth">
            <div className="atelier-auth-story hm-parallax"><ParallaxImage src="/assets/images/opt/derby/back-side.webp" speed={0.08} /><div className="hm-parallax__content"><Reveal><span className="hm-kicker">A fresh start</span><h2>KATA SANDI<br /><em>baru.</em></h2><p>Buat kata sandi baru yang kuat dan mudah kamu ingat.</p><Link href="/login" className="hm-btn hm-btn-ghost">Kembali masuk</Link></Reveal></div></div>
            <div className="atelier-auth-form"><Reveal><span className="hm-kicker">Account / Reset sandi</span><h1 className="hm-display mt-3">Buat kata sandi baru.</h1>
                <form aria-busy={processing} onSubmit={submit}>
                    <label htmlFor="reset-email">Email</label>
                    <input id="reset-email" autoComplete="email" required type="email" value={data.email} onChange={(e) => setField('email', e.target.value)} className="form-control mb-1" aria-invalid={!!errors.email} />
                    {errors.email && <small role="alert" className="text-danger">{errors.email}</small>}
                    <label htmlFor="reset-password" className="mt-3">Kata sandi baru</label>
                    <input id="reset-password" autoComplete="new-password" required minLength={8} type="password" value={data.password} onChange={(e) => setField('password', e.target.value)} className="form-control mb-1" aria-invalid={!!errors.password} />
                    {errors.password && <small role="alert" className="text-danger">{errors.password}</small>}
                    <label htmlFor="reset-password-confirmation" className="mt-3">Konfirmasi kata sandi</label>
                    <input id="reset-password-confirmation" autoComplete="new-password" required minLength={8} type="password" value={data.password_confirmation} onChange={(e) => setField('password_confirmation', e.target.value)} className="form-control mb-1" />
                    {errors.token && <small role="alert" className="text-danger">{errors.token}</small>}
                    {errors._form && <p role="alert" className="text-danger mt-2" style={{ fontSize: 12 }}>{errors._form}</p>}
                    <button disabled={processing|| !data.token} className="hm-btn hm-btn-gold w-100 mt-3">{processing ? 'Menyimpan...' : 'Simpan kata sandi'} <span aria-hidden="true">→</span></button>
                </form>
                {!data.token && <p className="mt-3" style={{ fontSize: 12.5, color: '#b7410e' }}>Token reset tidak ditemukan. Minta tautan baru dari halaman lupa kata sandi.</p>}
                <p className="mt-4 mb-0">Ingat kata sandi? <Link href="/login">Masuk</Link></p>
            </Reveal></div>
        </section>
    </SketchLayout>;
}
