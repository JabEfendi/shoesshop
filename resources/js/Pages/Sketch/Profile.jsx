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

    const input = (id, label, key, props = {}) => (
        <div className="mb-3">
            <label htmlFor={id}>{label}</label>
            <input
                id={id}
                className="form-control"
                value={addressForm?.[key] ?? ''}
                onChange={(event) => setAddressField(key, event.target.value)}
                {...props}
            />
            {errors[key] && <small role="alert" className="text-danger">{errors[key]}</small>}
        </div>
    );

    const mInput = (id, label, key, props = {}) => (
        <div className="mb-3">
            <label htmlFor={id}>{label}</label>
            <input
                id={id}
                className="form-control"
                value={measurements?.[key] ?? ''}
                onChange={(event) => setMeasurementField(key, event.target.value)}
                {...props}
            />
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
                <div className="container" style={{ maxWidth: 1080 }}>
                    <div className="d-flex flex-wrap justify-content-between align-items-end mb-4" style={{ gap: 12 }}>
                        <div>
                            <span className="hm-kicker">Account / Profil</span>
                            <h1 className="hm-display mt-2 mb-1">Profil & alamat.</h1>
                            <p className="mb-0" style={{ color: '#64634f' }}>Data ini dipakai untuk mempercepat checkout dan pengiriman.</p>
                        </div>
                        <Link href="/sketch/account/orders" className="hm-btn hm-btn-outline-dark"><i className="fas fa-box mr-2" />Pesanan saya</Link>
                    </div>

                    {message && <div role="status" className="alert alert-success py-2">{message}</div>}
                    {!isServerMode() && <div className="alert alert-warning py-2">Mode statis: perubahan profil memerlukan server Laravel.</div>}
                    {verification_required && user && !user.email_verified && (
                        <div className="alert alert-warning py-2">
                            Email <strong>{user.email}</strong> belum diverifikasi. Buka tautan verifikasi yang dikirim ke emailmu.
                        </div>
                    )}

                    <div className="row">
                        <div className="col-lg-5 mb-4">
                            <div className="hm-panel p-4 mb-4">
                                <h2 className="hm-display mb-3" style={{ fontSize: 22 }}>Data profil</h2>
                                <form onSubmit={saveProfile}>
                                    <div className="mb-3">
                                        <label htmlFor="profile-name">Nama</label>
                                        <input id="profile-name" className="form-control" required value={profile.name} onChange={(e) => setField('name', e.target.value)} />
                                        {errors.name && <small role="alert" className="text-danger">{errors.name}</small>}
                                    </div>
                                    <div className="mb-3">
                                        <label htmlFor="profile-email">Email</label>
                                        <input id="profile-email" type="email" autoComplete="email" className="form-control" required value={profile.email} onChange={(e) => setField('email', e.target.value)} />
                                        {errors.email && <small role="alert" className="text-danger">{errors.email}</small>}
                                    </div>
                                    <div className="mb-3">
                                        <label htmlFor="profile-phone">No. HP / WA</label>
                                        <input id="profile-phone" type="tel" autoComplete="tel" className="form-control" value={profile.phone} onChange={(e) => setField('phone', e.target.value)} />
                                        {errors.phone && <small role="alert" className="text-danger">{errors.phone}</small>}
                                    </div>
                                    {errors._form && <p role="alert" className="text-danger" style={{ fontSize: 12 }}>{errors._form}</p>}
                                    <button className="hm-btn hm-btn-gold" disabled={busy === 'profile'}>{busy === 'profile' ? 'Menyimpan...' : 'Simpan profil'}</button>
                                </form>
                            </div>

                            <div className="hm-panel p-4">
                                <h2 className="hm-display mb-3" style={{ fontSize: 22 }}>Ganti kata sandi</h2>
                                <form onSubmit={savePassword}>
                                    <div className="mb-3">
                                        <label htmlFor="current-password">Kata sandi saat ini</label>
                                        <input id="current-password" type="password" autoComplete="current-password" className="form-control" required value={password.current_password} onChange={(e) => setPassword((c) => ({ ...c, current_password: e.target.value }))} />
                                        {passwordErrors.current_password && <small role="alert" className="text-danger">{passwordErrors.current_password}</small>}
                                    </div>
                                    <div className="mb-3">
                                        <label htmlFor="new-password">Kata sandi baru</label>
                                        <input id="new-password" type="password" autoComplete="new-password" className="form-control" required minLength={8} value={password.password} onChange={(e) => setPassword((c) => ({ ...c, password: e.target.value }))} />
                                        {passwordErrors.password && <small role="alert" className="text-danger">{passwordErrors.password}</small>}
                                    </div>
                                    <div className="mb-3">
                                        <label htmlFor="confirm-password">Ulangi kata sandi baru</label>
                                        <input id="confirm-password" type="password" autoComplete="new-password" className="form-control" required minLength={8} value={password.password_confirmation} onChange={(e) => setPassword((c) => ({ ...c, password_confirmation: e.target.value }))} />
                                    </div>
                                    {passwordErrors._form && <p role="alert" className="text-danger" style={{ fontSize: 12 }}>{passwordErrors._form}</p>}
                                    <button className="hm-btn hm-btn-outline-dark" disabled={busy === 'password'}>{busy === 'password' ? 'Menyimpan...' : 'Ganti kata sandi'}</button>
                                </form>
                            </div>
                        </div>

                        <div className="col-lg-7">
                            <div className="hm-panel p-4">
                                <div className="d-flex flex-wrap justify-content-between align-items-center mb-3" style={{ gap: 10 }}>
                                    <h2 className="hm-display mb-0" style={{ fontSize: 22 }}>Buku alamat</h2>
                                    <button type="button" className="hm-btn hm-btn-gold" onClick={() => startAddress()}>
                                        <i className="fas fa-plus mr-2" />Tambah alamat
                                    </button>
                                </div>

                                {addresses.length === 0 && <p style={{ color: '#64634f' }}>Belum ada alamat tersimpan. Tambahkan alamat agar checkout berikutnya lebih cepat.</p>}

                                <div className="d-grid" style={{ gap: 12 }}>
                                    {addresses.map((address) => (
                                        <div key={address.id} className="p-3" style={{ border: '1px solid rgba(91,71,68,.25)', borderRadius: 8, background: '#fbf8f1' }}>
                                            <div className="d-flex flex-wrap justify-content-between align-items-start" style={{ gap: 10 }}>
                                                <div>
                                                    <div className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.12em', textTransform: 'uppercase', color: '#8a826f' }}>
                                                        {address.label || 'Alamat'} {address.is_default && <span className="badge badge-warning ml-1">Utama</span>}
                                                    </div>
                                                    <div style={{ fontWeight: 700 }}>{address.recipient_name} · {address.phone}</div>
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
                            </div>

                            {addressForm && (
                                <div className="hm-panel p-4 mt-4">
                                    <h2 className="hm-display mb-3" style={{ fontSize: 22 }}>{addressForm.id ? 'Edit alamat' : 'Alamat baru'}</h2>
                                    <form onSubmit={saveAddress}>
                                        <div className="row">
                                            <div className="col-md-6">{input('address-label', 'Label (Rumah/Kantor)', 'label', { maxLength: 40 })}</div>
                                            <div className="col-md-6">{input('address-recipient', 'Nama penerima', 'recipient_name', { required: true })}</div>
                                            <div className="col-md-6">{input('address-phone', 'No. HP / WA', 'phone', { required: true, type: 'tel' })}</div>
                                            <div className="col-md-6">{input('address-city', 'Kota / Kabupaten', 'city', { required: true })}</div>
                                            <div className="col-md-4">{input('address-postal', 'Kode pos', 'postal_code', { required: true, inputMode: 'numeric', maxLength: 5 })}</div>
                                            <div className="col-md-8">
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
                                        <div className="d-flex mt-3" style={{ gap: 8 }}>
                                            <button className="hm-btn hm-btn-gold" disabled={busy === 'address'}>{busy === 'address' ? 'Menyimpan...' : 'Simpan alamat'}</button>
                                            <button type="button" className="hm-btn hm-btn-outline-dark" onClick={() => setAddressForm(null)}>Batal</button>
                                        </div>
                                    </form>
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="hm-panel p-4 mt-4" id="biodata-kaki">
                        <div className="d-flex flex-wrap justify-content-between align-items-center mb-3" style={{ gap: 10 }}>
                            <h2 className="hm-display mb-0" style={{ fontSize: 22 }}>Biodata & ukuran kaki</h2>
                            <span className="hm-mono" style={{ fontSize: 10.5, letterSpacing: '.12em', textTransform: 'uppercase', color: '#8a826f' }}>
                                <i className="fas fa-ruler-combined mr-1" /> Dipakai untuk rekomendasi ukuran
                            </span>
                        </div>

                        <form onSubmit={saveMeasurements}>
                            <div className="row">
                                <div className="col-md-3">{mInput('m-birth', 'Tanggal lahir', 'birth_date', { type: 'date', max: new Date().toISOString().slice(0, 10) })}</div>
                                <div className="col-md-3">{mSelect('m-gender', 'Jenis kelamin', 'gender', GENDER_OPTIONS)}</div>
                                <div className="col-md-3">{mInput('m-height', 'Tinggi (cm)', 'height_cm', { type: 'number', min: 60, max: 250, step: '0.1' })}</div>
                                <div className="col-md-3">{mInput('m-weight', 'Berat (kg)', 'weight_kg', { type: 'number', min: 20, max: 300, step: '0.1' })}</div>
                            </div>

                            <hr style={{ borderColor: 'rgba(91,71,68,.18)' }} />
                            <h3 className="hm-display" style={{ fontSize: 16 }}>Ukuran kaki</h3>
                            <p style={{ fontSize: 13, color: '#64634f' }}>Ukur panjang dari tumit ke ujung jari terpanjang lalu lebar telapak. Gunakan kaki yang lebih panjang sebagai acuan.</p>

                            <div className="row">
                                <div className="col-md-3">{mInput('m-length-left', 'Panjang kaki kiri (cm)', 'foot_length_left_cm', { type: 'number', min: 10, max: 40, step: '0.1' })}</div>
                                <div className="col-md-3">{mInput('m-length-right', 'Panjang kaki kanan (cm)', 'foot_length_right_cm', { type: 'number', min: 10, max: 40, step: '0.1' })}</div>
                                <div className="col-md-3">{mInput('m-width-left', 'Lebar kaki kiri (cm)', 'foot_width_left_cm', { type: 'number', min: 5, max: 25, step: '0.1' })}</div>
                                <div className="col-md-3">{mInput('m-width-right', 'Lebar kaki kanan (cm)', 'foot_width_right_cm', { type: 'number', min: 5, max: 25, step: '0.1' })}</div>
                            </div>
                            <div className="row">
                                <div className="col-md-4">{mInput('m-size', 'Ukuran sepatu biasa (EU)', 'shoe_size_eu', { type: 'number', min: 30, max: 55, step: '0.5' })}</div>
                                <div className="col-md-4">{mSelect('m-arch', 'Bentuk lengkung kaki', 'foot_arch', ARCH_OPTIONS)}</div>
                                <div className="col-md-4">{mInput('m-notes', 'Catatan kaki (nyeri, bunion, dll.)', 'foot_notes', { maxLength: 500 })}</div>
                            </div>

                            {measurementErrors._form && <p role="alert" className="text-danger" style={{ fontSize: 12 }}>{measurementErrors._form}</p>}
                            <button className="hm-btn hm-btn-gold" disabled={busy === 'measurements'}>{busy === 'measurements' ? 'Menyimpan...' : 'Simpan biodata & ukuran'}</button>
                        </form>
                    </div>
                </div>
            </section>
        </SketchLayout>
    );
}
