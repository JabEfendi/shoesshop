/** resources/js/Pages/Auth/Register.jsx
 * Halaman pendaftaran akun baru: nama, email, dan kata sandi dengan konfirmasi.
 */
import { Link, useForm } from '@inertiajs/react';
import SketchLayout from '../../Components/Sketch/SketchLayout';
import { Reveal, ParallaxImage } from '../../Components/Parallax/index.jsx';
import { isServerMode } from '../../lib/api';

/** Halaman pendaftaran akun baru.
 * 
 * @returns {JSX.Element}
 */
export default function Register() {
    const { data, setData, post, processing, errors } = useForm({ name: '', email: '', password: '', password_confirmation: '' });
    const serverMode = isServerMode();

    const submit = (e) => {
    // submit(): kirim form pendaftaran via Inertia; hanya aktif saat mode server Laravel.
        e.preventDefault();
        if (!serverMode) return;
        post('/register');
    };

    return <SketchLayout title="Daftar" active="">
        <section className="atelier-auth atelier-auth-register">
            <div className="atelier-auth-story hm-parallax"><ParallaxImage src="/assets/images/products/loafers/out-side.jpeg" speed={0.08} /><div className="hm-parallax__content"><Reveal><span className="hm-kicker">A pair. A personal story.</span><h2>LANGKAH<br />PERTAMA.<br /><em>Mulai dari kamu.</em></h2><p>Buat akun untuk menyelesaikan pesanan dan mengikuti perkembangannya.</p><Link href="/sketch/custom" className="hm-btn hm-btn-ghost">Kenali custom studio</Link></Reveal></div></div>
            <div className="atelier-auth-form"><Reveal><span className="hm-kicker">Account / Daftar</span><h1 className="hm-display mt-3 mb-4">Buat ruang untuk ceritamu.</h1>
                {!serverMode && <p role="status" className="mb-3" style={{ fontSize: 12.5, color: '#8a6a1f' }}><i className="fas fa-circle-info mr-1" />Mode statis: pendaftaran dinonaktifkan. Jalankan server Laravel untuk membuat akun.</p>}
                <form aria-busy={processing} onSubmit={submit}>
                    {[['name', 'Nama', 'text', 'name'], ['email', 'Email', 'email', 'email'], ['password', 'Kata sandi', 'password', 'new-password'], ['password_confirmation', 'Konfirmasi kata sandi', 'password', 'new-password']].map(([key, label, type, autocomplete]) => <div key={key} className="mb-3"><label htmlFor={`register-${key}`}>{label}</label><input id={`register-${key}`} autoComplete={autocomplete} required type={type} value={data[key]} onChange={e => setData(key, e.target.value)} className="form-control" aria-invalid={!!errors[key]} />{errors[key] && <small role="alert" className="text-danger">{errors[key]}</small>}</div>)}
                    {errors._form && <p role="alert" className="text-danger" style={{ fontSize: 12 }}>{errors._form}</p>}
                    <button disabled={processing || !serverMode} className="hm-btn hm-btn-gold w-100">{processing ? 'Membuat akun...' : 'Buat akun'} <span aria-hidden="true">→</span></button>
                </form><p className="mt-4 mb-0">Sudah punya akun? <Link href="/login">Masuk</Link></p>
            </Reveal></div>
        </section>
    </SketchLayout>;
}
