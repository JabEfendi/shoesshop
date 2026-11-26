import { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import SketchLayout from '../../Components/Sketch/SketchLayout';
import { fetchJson, isServerMode, submitJson, toFieldErrors } from '../../lib/api';

const EMPTY_ADDRESS = {
    label: '',
    recipient_name: '',
    phone: '',
    address: '',
    city: '',
    postal_code: '',
    is_default: false,
};

const NAV = [
    { id: 'akun', no: '01', label: 'Profil' },
    { id: 'ukuran', no: '02', label: 'Ukuran kaki' },
    { id: 'keamanan', no: '03', label: 'Keamanan' },
    { id: 'alamat', no: '04', label: 'Alamat' },
];

const GENDER_OPTIONS = [
    ['', 'Pilih'],
    ['male', 'Laki-laki'],
    ['female', 'Perempuan'],
    ['other', 'Lainnya'],
];

const ARCH_OPTIONS = [
    ['', 'Pilih'],
    ['flat', 'Datar'],
    ['normal', 'Normal'],
    ['high', 'Lengkung tinggi'],
];

const pickMeasurements = (u) => ({
    birth_date: u?.birth_date || '',
    gender: u?.gender || '',
    height_cm: u?.height_cm ?? '',
    weight_kg: u?.weight_kg ?? '',
    foot_length_left_cm: u?.foot_length_left_cm ?? '',
    foot_length_right_cm: u?.foot_length_right_cm ?? '',
    foot_width_left_cm: u?.foot_width_left_cm ?? '',
    foot_width_right_cm: u?.foot_width_right_cm ?? '',
    shoe_size_eu: u?.shoe_size_eu ?? '',
    foot_arch: u?.foot_arch || '',
    foot_notes: u?.foot_notes || '',
});

function makeField(values, setKey, errs) {
    return function Field(label, id, key, opts = {}) {
        const { as = 'input', type = 'text', options = [], full = false, ...rest } = opts;
        const common = {
            id,
            className: 'pf-input',
            value: values?.[key] ?? '',
            onChange: (event) => setKey(key, event.target.value),
            ...rest,
        };

        return (
            <div className={full ? 'pf-field pf-field--full' : 'pf-field'}>
                <label className="pf-label" htmlFor={id}>{label}</label>
                {as === 'select' ? (
                    <select {...common}>{options.map(([value, text]) => <option key={value} value={value}>{text}</option>)}</select>
                ) : as === 'area' ? (
                    <textarea rows={2} {...common} />
                ) : (
                    <input type={type} {...common} />
                )}
                {errs[key] && <small role="alert" className="pf-error">{errs[key]}</small>}
            </div>
        );
    };
}

export default function Profile({ user: initialUser = null, addresses: initialAddresses = [], verification_required = false }) {
    const [user, setUser] = useState(initialUser);
    const [addresses, setAddresses] = useState(initialAddresses);
    const [profile, setProfile] = useState({ name: initialUser?.name || '', email: initialUser?.email || '', phone: initialUser?.phone || '' });
    const [measurements, setMeasurements] = useState(pickMeasurements(initialUser));
    const [password, setPassword] = useState({ current_password: '', password: '', password_confirmation: '' });
    const [addressForm, setAddressForm] = useState(null);
    const [errors, setErrors] = useState({});
    const [measurementErrors, setMeasurementErrors] = useState({});
    const [passwordErrors, setPasswordErrors] = useState({});
    const [message, setMessage] = useState('');
    const [busy, setBusy] = useState('');
    const [activeSection, setActiveSection] = useState('akun');

    const load = async () => {
        if (!isServerMode()) return;

        const result = await fetchJson('/sketch/account/profile');
        if (!result.ok) return;

        setUser(result.body.user);
        setAddresses(result.body.addresses || []);
        setProfile({ name: result.body.user?.name || '', email: result.body.user?.email || '', phone: result.body.user?.phone || '' });
        setMeasurements(pickMeasurements(result.body.user));
    };

    useEffect(() => {
        if (!initialUser) load();
    }, []);

    useEffect(() => {
        if (!('IntersectionObserver' in window)) return undefined;

        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const content = document.querySelector('.pf-content');
        if (!reduce && content) content.classList.add('pf-anim');

        const sections = Array.from(document.querySelectorAll('.pf-section'));

        const reveal = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) entry.target.classList.add('is-in');
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0 });

        const spy = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) setActiveSection(entry.target.id);
            });
        }, { rootMargin: '-45% 0px -50% 0px', threshold: 0 });

        sections.forEach((section) => {
            reveal.observe(section);
            spy.observe(section);
        });

        return () => {
            reveal.disconnect();
            spy.disconnect();
        };
    }, []);

    const scrollTo = (event, id) => {
        event.preventDefault();
        const target = document.getElementById(id);
        if (!target) return;
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
    };

    const setField = (key, value) => setProfile((current) => ({ ...current, [key]: value }));
    const setMeasurementField = (key, value) => setMeasurements((current) => ({ ...current, [key]: value }));
    const setAddressField = (key, value) => setAddressForm((current) => ({ ...current, [key]: value }));

    const pfField = makeField(profile, setField, errors);
    const mField = makeField(measurements, setMeasurementField, measurementErrors);
    const addrField = makeField(addressForm, setAddressField, errors);

    const saveProfile = async (event) => {
        event.preventDefault();
        setErrors({});
        setMessage('');

        if (!isServerMode()) {
            setErrors({ _form: 'Profil memerlukan server Laravel.' });
            return;
        }

        setBusy('profile');
        const result = await submitJson('/account/profile', profile, 'PUT');
        setBusy('');

        if (result.ok) {
            setMessage(result.body.message || 'Profil tersimpan.');
            await load();
        } else {
            setErrors(toFieldErrors(result.body));
        }
    };

    const saveMeasurements = async (event) => {
        event.preventDefault();
        setMeasurementErrors({});
        setMessage('');

        if (!isServerMode()) {
            setMeasurementErrors({ _form: 'Ukuran kaki memerlukan server Laravel.' });
            return;
        }

        setBusy('measurements');
        const result = await submitJson('/account/measurements', measurements, 'PUT');
        setBusy('');

        if (result.ok) {
            setMessage(result.body.message || 'Ukuran kaki tersimpan.');
            await load();
        } else {
            setMeasurementErrors(toFieldErrors(result.body));
        }
    };

    const savePassword = async (event) => {
        event.preventDefault();
        setPasswordErrors({});
        setMessage('');

        if (!isServerMode()) {
            setPasswordErrors({ _form: 'Ganti kata sandi memerlukan server Laravel.' });
            return;
        }

        setBusy('password');
        const result = await submitJson('/account/password', password, 'PUT');
        setBusy('');

        if (result.ok) {
            setMessage(result.body.message || 'Kata sandi diganti.');
            setPassword({ current_password: '', password: '', password_confirmation: '' });
        } else {
            setPasswordErrors(toFieldErrors(result.body));
        }
    };

    const startAddress = (address = null) => {
        setErrors({});
        setAddressForm(address ? { ...EMPTY_ADDRESS, ...address } : { ...EMPTY_ADDRESS });
    };

    const saveAddress = async (event) => {
        event.preventDefault();
        setErrors({});
        setMessage('');

        if (!isServerMode()) {
            setErrors({ _form: 'Alamat memerlukan server Laravel.' });
            return;
        }

        const editing = Boolean(addressForm?.id);
        setBusy('address');
        const result = await submitJson(
            editing ? `/account/addresses/${addressForm.id}` : '/account/addresses',
            addressForm,
            editing ? 'PUT' : 'POST',
        );
        setBusy('');

        if (result.ok) {
            setMessage(result.body.message || 'Alamat tersimpan.');
            setAddressForm(null);
            await load();
        } else {
            setErrors(toFieldErrors(result.body));
        }
    };

    const deleteAddress = async (address) => {
        if (!window.confirm('Hapus alamat ini?')) return;

        setBusy(`delete-${address.id}`);
        const result = await submitJson(`/account/addresses/${address.id}`, {}, 'DELETE');
        setBusy('');

        if (result.ok) {
            setMessage(result.body.message || 'Alamat dihapus.');
            await load();
        } else {
            setMessage(result.body.message || 'Gagal menghapus alamat.');
        }
    };

    const makeDefault = async (address) => {
        setBusy(`default-${address.id}`);
        const result = await submitJson(`/account/addresses/${address.id}/default`, {});
        setBusy('');

        if (result.ok) {
            setMessage(result.body.message || 'Alamat utama diperbarui.');
            await load();
        } else {
            setMessage(result.body.message || 'Gagal mengubah alamat utama.');
        }
    };

    const displayName = user?.name || profile.name || 'Profil';

    return (
        <SketchLayout title="Profil & Alamat — SHOESHOP.ID" active="Account"
            breadcrumb={[
                { label: 'Home', href: '/sketch/home', done: true },
                { label: 'Pesanan', href: '/sketch/account/orders', done: true },
                { label: 'Profil', active: true },
            ]}>
            <div className="pf-page">
                <div className="pf-mast">
                    <div className="hm-container pf-mast__grid">
                        <div style={{ minWidth: 0 }}>
                            <span className="hm-kicker">Berkas pelanggan</span>
                            <h1 className="pf-name">{displayName}</h1>
                            <p className="pf-meta">{user?.email}{user?.phone ? `  ·  ${user.phone}` : ''}</p>
                        </div>
                        <Link href="/sketch/account/orders" className="hm-btn hm-btn-outline-dark">Pesanan saya</Link>
                    </div>
                </div>

                <div className="hm-container pf-body">
                    <aside className="pf-nav" aria-label="Bagian berkas">
                        <div className="pf-nav__title">Isi berkas</div>
                        <ul className="pf-nav__list">
                            {NAV.map((item) => (
                                <li key={item.id}>
                                    <a href={`#${item.id}`} onClick={(event) => scrollTo(event, item.id)}
                                        className={`pf-nav__item${activeSection === item.id ? ' is-active' : ''}`}
                                        aria-current={activeSection === item.id ? 'true' : undefined}>
                                        <span>{item.no}</span>{item.label}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </aside>

                    <div className="pf-content">
                        {message && <div role="status" className="pf-flash">{message}</div>}
                        {!isServerMode() && <div className="pf-flash pf-flash--warn">Mode statis: perubahan memerlukan server Laravel.</div>}
                        {verification_required && user && !user.email_verified && (
                            <div className="pf-flash pf-flash--warn">
                                Email <strong>{user.email}</strong> belum diverifikasi. Buka tautan verifikasi yang dikirim ke emailmu.
                            </div>
                        )}

                        <section id="akun" className="pf-section">
                            <header className="pf-sec-head">
                                <span className="pf-sec-no">01</span>
                                <div>
                                    <h2 className="pf-sec-title">Profil</h2>
                                    <p className="pf-sec-sub">Nama, email, dan nomor telepon yang dipakai untuk pesananmu.</p>
                                </div>
                            </header>
                            <form className="pf-form" onSubmit={saveProfile}>
                                {pfField('Nama lengkap', 'profile-name', 'name', { required: true, maxLength: 100 })}
                                {pfField('Email', 'profile-email', 'email', { type: 'email', required: true, autoComplete: 'email' })}
                                {pfField('No. HP / WhatsApp', 'profile-phone', 'phone', { type: 'tel', autoComplete: 'tel', maxLength: 30 })}
                                {errors._form && <small role="alert" className="pf-error pf-field--full">{errors._form}</small>}
                                <div className="pf-foot">
                                    <button className="hm-btn hm-btn-gold" disabled={busy === 'profile'}>{busy === 'profile' ? 'Menyimpan...' : 'Simpan profil'}</button>
                                </div>
                            </form>
                        </section>

                        <section id="ukuran" className="pf-section">
                            <header className="pf-sec-head">
                                <span className="pf-sec-no">02</span>
                                <div>
                                    <h2 className="pf-sec-title">Ukuran kaki</h2>
                                    <p className="pf-sec-sub">Dipakai untuk merekomendasikan ukuran yang pas sejak awal.</p>
                                </div>
                            </header>
                            <form className="pf-form" onSubmit={saveMeasurements}>
                                <div className="pf-field--full pf-subnote">Biodata</div>
                                {mField('Tanggal lahir', 'm-birth', 'birth_date', { type: 'date', max: new Date().toISOString().slice(0, 10) })}
                                {mField('Jenis kelamin', 'm-gender', 'gender', { as: 'select', options: GENDER_OPTIONS })}
                                {mField('Tinggi (cm)', 'm-height', 'height_cm', { type: 'number', min: 60, max: 250, step: '0.1' })}
                                {mField('Berat (kg)', 'm-weight', 'weight_kg', { type: 'number', min: 20, max: 300, step: '0.1' })}

                                <div className="pf-field--full pf-subnote">Ukuran kaki</div>
                                <p className="pf-hint pf-field--full">Ukur panjang dari tumit ke ujung jari terpanjang lalu lebar telapak. Gunakan kaki yang lebih panjang sebagai acuan.</p>
                                {mField('Panjang kaki kiri (cm)', 'm-length-left', 'foot_length_left_cm', { type: 'number', min: 10, max: 40, step: '0.1' })}
                                {mField('Panjang kaki kanan (cm)', 'm-length-right', 'foot_length_right_cm', { type: 'number', min: 10, max: 40, step: '0.1' })}
                                {mField('Lebar kaki kiri (cm)', 'm-width-left', 'foot_width_left_cm', { type: 'number', min: 5, max: 25, step: '0.1' })}
                                {mField('Lebar kaki kanan (cm)', 'm-width-right', 'foot_width_right_cm', { type: 'number', min: 5, max: 25, step: '0.1' })}
                                {mField('Ukuran sepatu biasa (EU)', 'm-size', 'shoe_size_eu', { type: 'number', min: 30, max: 55, step: '0.5' })}
                                {mField('Bentuk lengkung kaki', 'm-arch', 'foot_arch', { as: 'select', options: ARCH_OPTIONS })}
                                {mField('Catatan kaki (nyeri, bunion, dll.)', 'm-notes', 'foot_notes', { as: 'area', full: true, maxLength: 500 })}

                                {measurementErrors._form && <small role="alert" className="pf-error pf-field--full">{measurementErrors._form}</small>}
                                <div className="pf-foot">
                                    <button className="hm-btn hm-btn-gold" disabled={busy === 'measurements'}>{busy === 'measurements' ? 'Menyimpan...' : 'Simpan ukuran'}</button>
                                </div>
                            </form>
                        </section>

                        <section id="keamanan" className="pf-section">
                            <header className="pf-sec-head">
                                <span className="pf-sec-no">03</span>
                                <div>
                                    <h2 className="pf-sec-title">Keamanan</h2>
                                    <p className="pf-sec-sub">Ganti kata sandi untuk menjaga akunmu tetap aman.</p>
                                </div>
                            </header>
                            <form className="pf-form" onSubmit={savePassword}>
                                <div className="pf-field">
                                    <label className="pf-label" htmlFor="current-password">Kata sandi saat ini</label>
                                    <input id="current-password" type="password" autoComplete="current-password" className="pf-input" required value={password.current_password} onChange={(e) => setPassword((c) => ({ ...c, current_password: e.target.value }))} />
                                    {passwordErrors.current_password && <small role="alert" className="pf-error">{passwordErrors.current_password}</small>}
                                </div>
                                <div className="pf-field">
                                    <label className="pf-label" htmlFor="new-password">Kata sandi baru</label>
                                    <input id="new-password" type="password" autoComplete="new-password" className="pf-input" required minLength={8} value={password.password} onChange={(e) => setPassword((c) => ({ ...c, password: e.target.value }))} />
                                    {passwordErrors.password && <small role="alert" className="pf-error">{passwordErrors.password}</small>}
                                </div>
                                <div className="pf-field">
                                    <label className="pf-label" htmlFor="confirm-password">Ulangi kata sandi baru</label>
                                    <input id="confirm-password" type="password" autoComplete="new-password" className="pf-input" required minLength={8} value={password.password_confirmation} onChange={(e) => setPassword((c) => ({ ...c, password_confirmation: e.target.value }))} />
                                    {passwordErrors.confirm_password && <small role="alert" className="pf-error">{passwordErrors.confirm_password}</small>}
                                </div>
                                {passwordErrors._form && <small role="alert" className="pf-error pf-field--full">{passwordErrors._form}</small>}
                                <div className="pf-foot">
                                    <button className="hm-btn hm-btn-outline-dark" disabled={busy === 'password'}>{busy === 'password' ? 'Menyimpan...' : 'Ganti kata sandi'}</button>
                                </div>
                            </form>
                        </section>

                        <section id="alamat" className="pf-section">
                            <header className="pf-sec-head">
                                <span className="pf-sec-no">04</span>
                                <div>
                                    <h2 className="pf-sec-title">Alamat</h2>
                                    <p className="pf-sec-sub">Simpan alamat agar checkout berikutnya lebih cepat.</p>
                                </div>
                                <button type="button" className="pf-link" onClick={() => startAddress()} style={{ marginLeft: 'auto' }}>
                                    <i className="fas fa-plus mr-1" /> Tambah
                                </button>
                            </header>

                            {addresses.length === 0 && (
                                <p className="pf-empty">Belum ada alamat tersimpan. Tambahkan alamat untuk mempercepat checkout.</p>
                            )}

                            {addresses.map((address) => (
                                <div key={address.id} className="pf-addr">
                                    <div>
                                        <div className="pf-addr__label">
                                            {address.label || 'Alamat'}
                                            {address.is_default && <span className="pf-badge">Utama</span>}
                                        </div>
                                        <div className="pf-addr__name">{address.recipient_name}</div>
                                        <div className="pf-addr__line">{address.phone}</div>
                                        <div className="pf-addr__line">{address.address}, {address.city} {address.postal_code}</div>
                                    </div>
                                    <div className="pf-addr__act">
                                        {!address.is_default && (
                                            <button type="button" className="pf-link" disabled={busy === `default-${address.id}`} onClick={() => makeDefault(address)}>Jadikan utama</button>
                                        )}
                                        <button type="button" className="pf-link" onClick={() => startAddress(address)}>Edit</button>
                                        <button type="button" className="pf-link pf-link--danger" disabled={busy === `delete-${address.id}`} onClick={() => deleteAddress(address)}>Hapus</button>
                                    </div>
                                </div>
                            ))}

                            {addressForm && (
                                <form className="pf-form pf-addr-form" onSubmit={saveAddress}>
                                    <div className="pf-field--full pf-subnote">{addressForm.id ? 'Edit alamat' : 'Alamat baru'}</div>
                                    {addrField('Label (Rumah/Kantor)', 'address-label', 'label', { maxLength: 40 })}
                                    {addrField('Nama penerima', 'address-recipient', 'recipient_name', { required: true })}
                                    {addrField('No. HP / WA', 'address-phone', 'phone', { required: true, type: 'tel' })}
                                    {addrField('Kota / Kabupaten', 'address-city', 'city', { required: true })}
                                    {addrField('Kode pos', 'address-postal', 'postal_code', { required: true, inputMode: 'numeric', maxLength: 5 })}
                                    {addrField('Alamat lengkap', 'address-full', 'address', { as: 'area', full: true, required: true })}
                                    <label className="pf-check pf-field--full">
                                        <input type="checkbox" checked={Boolean(addressForm.is_default)} onChange={(e) => setAddressField('is_default', e.target.checked)} />
                                        Jadikan alamat utama
                                    </label>
                                    {errors._form && <small role="alert" className="pf-error pf-field--full">{errors._form}</small>}
                                    <div className="pf-foot">
                                        <button className="hm-btn hm-btn-gold" disabled={busy === 'address'}>{busy === 'address' ? 'Menyimpan...' : 'Simpan alamat'}</button>
                                        <button type="button" className="pf-link" onClick={() => setAddressForm(null)}>Batal</button>
                                    </div>
                                </form>
                            )}
                        </section>
                    </div>
                </div>
            </div>
        </SketchLayout>
    );
}
