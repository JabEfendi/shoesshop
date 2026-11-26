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

const GENDER_OPTIONS = [
    ['', 'Pilih'],
    ['male', 'Laki-laki'],
    ['female', 'Perempuan'],
    ['other', 'Lainnya'],
];

const ARCH_OPTIONS = [
    ['', 'Pilih'],
    ['flat', 'Datar (flat)'],
    ['normal', 'Normal'],
    ['high', 'Tinggi (high arch)'],
];

function SectionHead({ icon, title, sub, action }) {
    return (
        <div className="d-flex flex-wrap align-items-start justify-content-between mb-4" style={{ gap: 12 }}>
            <div className="d-flex align-items-start" style={{ gap: 12 }}>
                <span className="pf-ic" aria-hidden="true"><i className={`fas ${icon}`} /></span>
                <div>
                    <h2 className="hm-display mb-0" style={{ fontSize: 20 }}>{title}</h2>
                    {sub && <p className="mb-0 mt-1" style={{ fontSize: 13, color: '#7a7361' }}>{sub}</p>}
                </div>
            </div>
            {action || null}
        </div>
    );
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

    const setField = (key, value) => setProfile((current) => ({ ...current, [key]: value }));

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

    const setMeasurementField = (key, value) => setMeasurements((current) => ({ ...current, [key]: value }));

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

    const setAddressField = (key, value) => setAddressForm((current) => ({ ...current, [key]: value }));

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
    const initial = ((displayName === 'Profil' ? (user?.email || 'U') : displayName).trim().charAt(0) || 'U').toUpperCase();

    const pInput = (id, label, key, props = {}) => (
        <div className="mb-3">
            <label htmlFor={id}>{label}</label>
            <input id={id} className="form-control" value={profile[key] ?? ''} onChange={(event) => setField(key, event.target.value)} {...props} />
            {errors[key] && <small role="alert" className="text-danger">{errors[key]}</small>}
        </div>
    );

    const addrInput = (id, label, key, props = {}) => (
        <div className="mb-3">
            <label htmlFor={id}>{label}</label>
            <input id={id} className="form-control" value={addressForm?.[key] ?? ''} onChange={(event) => setAddressField(key, event.target.value)} {...props} />
            {errors[key] && <small role="alert" className="text-danger">{errors[key]}</small>}
        </div>
    );

    const mInput = (id, label, key, props = {}) => (
        <div className="mb-3">
            <label htmlFor={id}>{label}</label>
            <input id={id} className="form-control" value={measurements?.[key] ?? ''} onChange={(event) => setMeasurementField(key, event.target.value)} {...props} />
            {measurementErrors[key] && <small role="alert" className="text-danger">{measurementErrors[key]}</small>}
        </div>
    );

    const mArea = (id, label, key, props = {}) => (
        <div className="mb-3">
            <label htmlFor={id}>{label}</label>
            <textarea id={id} rows={2} className="form-control" value={measurements?.[key] ?? ''} onChange={(event) => setMeasurementField(key, event.target.value)} {...props} />
            {measurementErrors[key] && <small role="alert" className="text-danger">{measurementErrors[key]}</small>}
        </div>
    );

    const mSelect = (id, label, key, options) => (
        <div className="mb-3">
            <label htmlFor={id}>{label}</label>
            <select id={id} className="form-control" value={measurements?.[key] ?? ''} onChange={(event) => setMeasurementField(key, event.target.value)}>
                {options.map(([value, text]) => <option key={value} value={value}>{text}</option>)}
            </select>
            {measurementErrors[key] && <small role="alert" className="text-danger">{measurementErrors[key]}</small>}
        </div>
    );

    return (
        <SketchLayout title="Profil & Alamat — SHOESHOP.ID" active="Account"
            breadcrumb={[
                { label: 'Home', href: '/sketch/home', done: true },
                { label: 'Pesanan', href: '/sketch/account/orders', done: true },
                { label: 'Profil', active: true },
            ]}>
            <section className="py-5" style={{ background: '#f3eee1' }}>
                <div className="container" style={{ maxWidth: 920 }}>
                    <div className="pf-hero hm-panel p-4 mb-4">
                        <div className="d-flex flex-wrap align-items-center justify-content-between" style={{ gap: 16 }}>
                            <div className="d-flex align-items-center" style={{ gap: 16, minWidth: 0 }}>
                                <div className="pf-avatar" aria-hidden="true">{initial}</div>
                                <div style={{ minWidth: 0 }}>
                                    <span className="hm-kicker">Akun saya</span>
                                    <h1 className="hm-display mb-1" style={{ fontSize: 28 }}>{displayName}</h1>
                                    <p className="mb-0" style={{ color: '#64634f', fontSize: 13.5, wordBreak: 'break-word' }}>
                                        {user?.email}{user?.phone ? ` · ${user.phone}` : ''}
                                    </p>
                                </div>
                            </div>
                            <Link href="/sketch/account/orders" className="hm-btn hm-btn-outline-dark"><i className="fas fa-box mr-2" />Pesanan saya</Link>
                        </div>
                    </div>

                    {message && <div role="status" className="alert alert-success py-2">{message}</div>}
                    {!isServerMode() && <div className="alert alert-warning py-2">Mode statis: perubahan profil memerlukan server Laravel.</div>}
                    {verification_required && user && !user.email_verified && (
                        <div className="alert alert-warning py-2">
                            Email <strong>{user.email}</strong> belum diverifikasi. Buka tautan verifikasi yang dikirim ke emailmu.
                        </div>
                    )}

                    <div className="d-grid" style={{ gap: 20 }}>
                        <div className="hm-panel p-4" id="akun">
                            <SectionHead icon="fa-user" title="Data profil" sub="Nama, email, dan nomor telepon yang dipakai untuk pesananmu." />
                            <form onSubmit={saveProfile}>
                                <div className="row">
                                    <div className="col-md-6">{pInput('profile-name', 'Nama lengkap', 'name', { required: true, maxLength: 100 })}</div>
                                    <div className="col-md-6">{pInput('profile-email', 'Email', 'email', { type: 'email', required: true, autoComplete: 'email' })}</div>
                                    <div className="col-md-6">{pInput('profile-phone', 'No. HP / WhatsApp', 'phone', { type: 'tel', autoComplete: 'tel', maxLength: 30 })}</div>
                                </div>
                                {errors._form && <p role="alert" className="text-danger" style={{ fontSize: 12 }}>{errors._form}</p>}
                                <div className="pf-actions">
                                    <button className="hm-btn hm-btn-gold" disabled={busy === 'profile'}>{busy === 'profile' ? 'Menyimpan...' : 'Simpan profil'}</button>
                                </div>
                            </form>
                        </div>

                        <div className="hm-panel p-4" id="biodata-kaki">
                            <SectionHead icon="fa-ruler-combined" title="Biodata & ukuran kaki" sub="Dipakai untuk merekomendasikan ukuran yang pas sejak awal." />

                            <form onSubmit={saveMeasurements}>
                                <div className="pf-subhead">Biodata</div>
                                <div className="row">
                                    <div className="col-md-6">{mInput('m-birth', 'Tanggal lahir', 'birth_date', { type: 'date', max: new Date().toISOString().slice(0, 10) })}</div>
                                    <div className="col-md-6">{mSelect('m-gender', 'Jenis kelamin', 'gender', GENDER_OPTIONS)}</div>
                                    <div className="col-md-6">{mInput('m-height', 'Tinggi (cm)', 'height_cm', { type: 'number', min: 60, max: 250, step: '0.1' })}</div>
                                    <div className="col-md-6">{mInput('m-weight', 'Berat (kg)', 'weight_kg', { type: 'number', min: 20, max: 300, step: '0.1' })}</div>
                                </div>

                                <div className="pf-subhead mt-2">Ukuran kaki</div>
                                <p className="pf-hint">Ukur panjang dari tumit ke ujung jari terpanjang, lalu lebar telapak. Gunakan kaki yang lebih panjang sebagai acuan.</p>
                                <div className="row">
                                    <div className="col-md-6">{mInput('m-length-left', 'Panjang kaki kiri (cm)', 'foot_length_left_cm', { type: 'number', min: 10, max: 40, step: '0.1' })}</div>
                                    <div className="col-md-6">{mInput('m-length-right', 'Panjang kaki kanan (cm)', 'foot_length_right_cm', { type: 'number', min: 10, max: 40, step: '0.1' })}</div>
                                    <div className="col-md-6">{mInput('m-width-left', 'Lebar kaki kiri (cm)', 'foot_width_left_cm', { type: 'number', min: 5, max: 25, step: '0.1' })}</div>
                                    <div className="col-md-6">{mInput('m-width-right', 'Lebar kaki kanan (cm)', 'foot_width_right_cm', { type: 'number', min: 5, max: 25, step: '0.1' })}</div>
                                    <div className="col-md-6">{mInput('m-size', 'Ukuran sepatu biasa (EU)', 'shoe_size_eu', { type: 'number', min: 30, max: 55, step: '0.5' })}</div>
                                    <div className="col-md-6">{mSelect('m-arch', 'Bentuk lengkung kaki', 'foot_arch', ARCH_OPTIONS)}</div>
                                    <div className="col-12">{mArea('m-notes', 'Catatan kaki (nyeri, bunion, dll.)', 'foot_notes', { maxLength: 500 })}</div>
                                </div>

                                {measurementErrors._form && <p role="alert" className="text-danger" style={{ fontSize: 12 }}>{measurementErrors._form}</p>}
                                <div className="pf-actions">
                                    <button className="hm-btn hm-btn-gold" disabled={busy === 'measurements'}>{busy === 'measurements' ? 'Menyimpan...' : 'Simpan biodata & ukuran'}</button>
                                </div>
                            </form>
                        </div>

                        <div className="hm-panel p-4" id="keamanan">
                            <SectionHead icon="fa-lock" title="Keamanan" sub="Ganti kata sandi untuk menjaga akunmu tetap aman." />
                            <form onSubmit={savePassword}>
                                <div className="row">
                                    <div className="col-md-6">
                                        <div className="mb-3">
                                            <label htmlFor="current-password">Kata sandi saat ini</label>
                                            <input id="current-password" type="password" autoComplete="current-password" className="form-control" required value={password.current_password} onChange={(e) => setPassword((c) => ({ ...c, current_password: e.target.value }))} />
                                            {passwordErrors.current_password && <small role="alert" className="text-danger">{passwordErrors.current_password}</small>}
                                        </div>
                                    </div>
                                    <div className="col-md-6">
                                        <div className="mb-3">
                                            <label htmlFor="new-password">Kata sandi baru</label>
                                            <input id="new-password" type="password" autoComplete="new-password" className="form-control" required minLength={8} value={password.password} onChange={(e) => setPassword((c) => ({ ...c, password: e.target.value }))} />
                                            {passwordErrors.password && <small role="alert" className="text-danger">{passwordErrors.password}</small>}
                                        </div>
                                    </div>
                                    <div className="col-md-6">
                                        <div className="mb-3">
                                            <label htmlFor="confirm-password">Ulangi kata sandi baru</label>
                                            <input id="confirm-password" type="password" autoComplete="new-password" className="form-control" required minLength={8} value={password.password_confirmation} onChange={(e) => setPassword((c) => ({ ...c, password_confirmation: e.target.value }))} />
                                            {passwordErrors.confirm_password && <small role="alert" className="text-danger">{passwordErrors.confirm_password}</small>}
                                        </div>
                                    </div>
                                </div>
                                {passwordErrors._form && <p role="alert" className="text-danger" style={{ fontSize: 12 }}>{passwordErrors._form}</p>}
                                <div className="pf-actions">
                                    <button className="hm-btn hm-btn-outline-dark" disabled={busy === 'password'}>{busy === 'password' ? 'Menyimpan...' : 'Ganti kata sandi'}</button>
                                </div>
                            </form>
                        </div>

                        <div className="hm-panel p-4" id="alamat">
                            <SectionHead icon="fa-location-dot" title="Buku alamat" sub="Simpan alamat agar checkout berikutnya lebih cepat."
                                action={
                                    <button type="button" className="hm-btn hm-btn-gold" onClick={() => startAddress()}>
                                        <i className="fas fa-plus mr-2" />Tambah alamat
                                    </button>
                                } />

                            {addresses.length === 0 && <p className="pf-hint mb-0">Belum ada alamat tersimpan.</p>}

                            {addresses.length > 0 && (
                                <div className="row">
                                    {addresses.map((address) => (
                                        <div key={address.id} className="col-md-6 mb-3">
                                            <div className={`pf-addr${address.is_default ? ' is-default' : ''}`}>
                                                <div>
                                                    <div className="pf-subhead">
                                                        {address.label || 'Alamat'}
                                                        {address.is_default && <span className="badge badge-warning ml-2">Utama</span>}
                                                    </div>
                                                    <div style={{ fontWeight: 700 }}>{address.recipient_name}</div>
                                                    <div style={{ fontSize: 13.5, color: '#4b4a3f' }}>{address.phone}</div>
                                                    <div style={{ fontSize: 13.5, color: '#4b4a3f' }}>{address.address}, {address.city} {address.postal_code}</div>
                                                </div>
                                                <div className="d-flex flex-wrap" style={{ gap: 6 }}>
                                                    {!address.is_default && <button type="button" className="btn btn-sm btn-outline-secondary" disabled={busy === `default-${address.id}`} onClick={() => makeDefault(address)}>Jadikan utama</button>}
                                                    <button type="button" className="btn btn-sm btn-outline-secondary" onClick={() => startAddress(address)}>Edit</button>
                                                    <button type="button" className="btn btn-sm btn-outline-danger" disabled={busy === `delete-${address.id}`} onClick={() => deleteAddress(address)}>Hapus</button>
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}

                            {addressForm && (
                                <form onSubmit={saveAddress} className="pf-addr-form mt-1">
                                    <div className="pf-subhead">{addressForm.id ? 'Edit alamat' : 'Alamat baru'}</div>
                                    <div className="row">
                                        <div className="col-md-6">{addrInput('address-label', 'Label (Rumah/Kantor)', 'label', { maxLength: 40 })}</div>
                                        <div className="col-md-6">{addrInput('address-recipient', 'Nama penerima', 'recipient_name', { required: true })}</div>
                                        <div className="col-md-6">{addrInput('address-phone', 'No. HP / WA', 'phone', { required: true, type: 'tel' })}</div>
                                        <div className="col-md-6">{addrInput('address-city', 'Kota / Kabupaten', 'city', { required: true })}</div>
                                        <div className="col-md-6">{addrInput('address-postal', 'Kode pos', 'postal_code', { required: true, inputMode: 'numeric', maxLength: 5 })}</div>
                                        <div className="col-12">
                                            <div className="mb-3">
                                                <label htmlFor="address-full">Alamat lengkap</label>
                                                <textarea id="address-full" className="form-control" rows={3} required value={addressForm.address} onChange={(e) => setAddressField('address', e.target.value)} />
                                                {errors.address && <small role="alert" className="text-danger">{errors.address}</small>}
                                            </div>
                                        </div>
                                    </div>
                                    <label className="d-flex align-items-center" style={{ gap: 8 }}>
                                        <input type="checkbox" checked={Boolean(addressForm.is_default)} onChange={(e) => setAddressField('is_default', e.target.checked)} />
                                        Jadikan alamat utama
                                    </label>
                                    {errors._form && <p role="alert" className="text-danger" style={{ fontSize: 12 }}>{errors._form}</p>}
                                    <div className="pf-actions">
                                        <button className="hm-btn hm-btn-gold" disabled={busy === 'address'}>{busy === 'address' ? 'Menyimpan...' : 'Simpan alamat'}</button>
                                        <button type="button" className="hm-btn hm-btn-outline-dark" onClick={() => setAddressForm(null)}>Batal</button>
                                    </div>
                                </form>
                            )}
                        </div>
                    </div>
                </div>
            </section>
        </SketchLayout>
    );
}
