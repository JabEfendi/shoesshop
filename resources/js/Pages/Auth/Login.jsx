/** resources/js/Pages/Auth/Login.jsx
 * Halaman masuk akun: form email & kata sandi, opsi 'ingat saya', lalu redirect setelah login sukses.
 */
import { useState } from 'react';
import { Link } from '@inertiajs/react';
import SketchLayout from '../../Components/Sketch/SketchLayout';
import { Reveal, ParallaxImage } from '../../Components/Parallax/index.jsx';
import { isServerMode, submitJson, toFieldErrors } from '../../lib/api';

/** Halaman masuk akun.
 * 
 * @returns {JSX.Element}
 */
export default function Login() {
    const [data, setData] = useState({ email: '', password: '', remember: false });
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState({});

    const setField = (key, value) => setData((current) => ({ ...current, [key]: value }));
    // setField(): perbarui satu kolom state form login.

    const submit = async (e) => {
    // submit(): kirim kredensial ke server, redirect saat sukses, petakan error validasi saat gagal.
        e.preventDefault();
        setErrors({});

        if (!isServerMode()) {
            setErrors({ _form: 'Login memerlukan server Laravel. Mode statis hanya untuk pratinjau tampilan.' });
            return;
        }

        setProcessing(true);
        const result = await submitJson('/login', data);
        setProcessing(false);

        if (result.ok) {
            window.location.href = result.body?.redirect || '/sketch/account/orders';
            return;
        }

        setErrors(toFieldErrors(result.body));
    };

    return <SketchLayout title="Masuk" active="">
        <section className="atelier-auth">
            <div className="atelier-auth-story hm-parallax"><ParallaxImage src="/assets/images/opt/boots/out-side.webp" speed={0.08} /><div className="hm-parallax__content"><Reveal><span className="hm-kicker">Your everyday companion</span><h2>KEMBALI.<br /><em>Lanjutkan langkahmu.</em></h2><p>Koleksi pilihan, rancangan personal, dan pesananmu — dalam satu akun.</p><Link href="/sketch/shop" className="hm-btn hm-btn-ghost">Jelajahi koleksi</Link></Reveal></div></div>
            <div className="atelier-auth-form"><Reveal><span className="hm-kicker">Account / Masuk</span><h1 className="hm-display mt-3">Selamat datang kembali.</h1><p>Masuk untuk checkout dan melihat pesananmu.</p>
                <form aria-busy={processing} onSubmit={submit}>
                    <label htmlFor="login-email">Email</label><input id="login-email" autoComplete="email" required type="email" value={data.email} onChange={e => setField('email', e.target.value)} className="form-control mb-1" aria-invalid={!!errors.email} />{errors.email && <small role="alert" className="text-danger">{errors.email}</small>}
                    <label htmlFor="login-password" className="mt-3">Kata sandi</label><input id="login-password" autoComplete="current-password" required type="password" value={data.password} onChange={e => setField('password', e.target.value)} className="form-control mb-3" aria-invalid={!!errors.password} />{errors.password && <small role="alert" className="text-danger">{errors.password}</small>}
                    <label className="d-flex align-items-center gap-2 mb-2"><input type="checkbox" checked={data.remember} onChange={e => setField('remember', e.target.checked)} /> Ingat saya</label>
                    <p className="mb-4" style={{ fontSize: 12.5 }}><Link href="/forgot-password">Lupa kata sandi?</Link></p>
                    {errors._form && <p role="alert" className="text-danger" style={{ fontSize: 12 }}>{errors._form}</p>}
                    <button disabled={processing} className="hm-btn hm-btn-gold w-100">{processing ? 'Memproses...' : 'Masuk ke akun'} <span aria-hidden="true">→</span></button>
                </form><p className="mt-4 mb-0">Belum punya akun? <Link href="/register">Daftar</Link></p>
            </Reveal></div>
        </section>
    </SketchLayout>;
}
