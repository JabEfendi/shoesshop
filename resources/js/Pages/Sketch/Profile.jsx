/** resources/js/Pages/Sketch/Profile.jsx
 * Halaman pengaturan akun: kelola foto profil, biodata, ukuran kaki, kata sandi, dan alamat pengiriman (tambah/edit/hapus/utama).
 */
import { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import SketchLayout from '../../Components/Sketch/SketchLayout';
import { fetchJson, isServerMode, submitForm, submitJson, toFieldErrors } from '../../lib/api';

const EMPTY_ADDRESS = {
// Template kosong form alamat pengiriman.
    label: '',
    recipient_name: '',
    phone: '',
    address: '',
    city: '',
    postal_code: '',
    is_default: false,
};

const TABS = [
// Daftar tab pengaturan akun.
    { id: 'profil', label: 'Profil' },
    { id: 'ukuran', label: 'Ukuran kaki' },
    { id: 'keamanan', label: 'Keamanan' },
    { id: 'alamat', label: 'Alamat' },
];

const GENDER_OPTIONS = [
// Opsi jenis kelamin & bentuk lengkung kaki untuk form ukuran.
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
// Ambil field pengukuran kaki/biodata dari objek user dengan nilai fallback kosong.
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

/** Factory pembuat komponen field form (input/select/textarea) dengan label & error.
 * 
 * @param {Object} values - Nilai form saat ini.
 * @param {Function} setKey - Setter satu kolom.
 * @param {Object} errs - Peta error per field.
 * @returns {Function} Komponen Field(label, id, key, opts).
 */
function makeField(values, setKey, errs) {
    return function Field(label, id, key, opts = {}) {
        const { as = 'input', type = 'text', options = [], full = false, ...rest } = opts;
        const common = {
            id,
            className: 'acct-input',
            value: values?.[key] ?? '',
            onChange: (event) => setKey(key, event.target.value),
            ...rest,
        };

        return (
            <div className={full ? 'acct-field acct-field--full' : 'acct-field'}>
                <label className="acct-label" htmlFor={id}>{label}</label>
                {as === 'select' ? (
                    <select {...common}>{options.map(([value, text]) => <option key={value} value={value}>{text}</option>)}</select>
                ) : as === 'area' ? (
                    <textarea rows={3} {...common} />
                ) : (
                    <input type={type} {...common} />
                )}
                {errs[key] && <small role="alert" className="acct-error">{errs[key]}</small>}
            </div>
        );
    };
}

/** Header panel: judul, subjudul, dan aksi opsional.
 * 
 * @param {{title: string, sub?: string, action?: any}} props
 * @returns {JSX.Element}
 */
function PanelHead({ title, sub, action }) {
    return (
        <div className="acct-panel-head">
            <div>
                <h2 className="acct-title-sm">{title}</h2>
                {sub && <p className="acct-sub-sm">{sub}</p>}
            </div>
            {action || null}
        </div>
    );
}

/** Halaman pengaturan akun dengan tab Profil/Ukuran/Keamanan/Alamat.
 * 
 * @param {{user?: Object|null, addresses?: Array, verification_required?: boolean}} props
 * @returns {JSX.Element}
 */
export default function Profile({ user: initialUser = null, addresses: initialAddresses = [], verification_required = false }) {
    const [user, setUser] = useState(initialUser);
    const [addresses, setAddresses] = useState(initialAddresses);
    const [profile, setProfile] = useState({ name: initialUser?.name || '', email: initialUser?.email || '', phone: initialUser?.phone || '' });
    const [measurements, setMeasurements] = useState(pickMeasurements(initialUser));
    const [password, setPassword] = useState({ current_password: '', password: '', password_confirmation: '' });
    const [addressForm, setAddressForm] = useState(null);
    const [tab, setTab] = useState('profil');
    const [avatarUrl, setAvatarUrl] = useState(initialUser?.avatar_url || null);
    const [avatarBusy, setAvatarBusy] = useState(false);
    const [avatarError, setAvatarError] = useState('');
    const [errors, setErrors] = useState({});
    const [measurementErrors, setMeasurementErrors] = useState({});
    const [passwordErrors, setPasswordErrors] = useState({});
    const [message, setMessage] = useState('');
    const [busy, setBusy] = useState('');

    const load = async () => {
    // load(): ambil data user & alamat terbaru dari server dan sinkronkan state form.
        if (!isServerMode()) return;

        const result = await fetchJson('/sketch/account/profile');
        if (!result.ok) return;

        setUser(result.body.user);
        setAddresses(result.body.addresses || []);
        setProfile({ name: result.body.user?.name || '', email: result.body.user?.email || '', phone: result.body.user?.phone || '' });
        setMeasurements(pickMeasurements(result.body.user));
        setAvatarUrl(result.body.user?.avatar_url || null);
    };

    useEffect(() => {
    // Muat data saat mount bila server tidak mengirim user awal.
        if (!initialUser) load();
    }, []);

    const setField = (key, value) => setProfile((current) => ({ ...current, [key]: value }));
    // Setter per-field untuk form profil, ukuran, dan alamat.
    const setMeasurementField = (key, value) => setMeasurements((current) => ({ ...current, [key]: value }));
    const setAddressField = (key, value) => setAddressForm((current) => ({ ...current, [key]: value }));

    const pfField = makeField(profile, setField, errors);
    const mField = makeField(measurements, setMeasurementField, measurementErrors);
    const addrField = makeField(addressForm, setAddressField, errors);

    const displayName = user?.name || profile.name || 'Profil';
    const initial = ((displayName === 'Profil' ? (user?.email || 'U') : displayName).trim().charAt(0) || 'U').toUpperCase();

    const onAvatarChange = async (event) => {
    // onAvatarChange(): unggah foto profil dengan pratinjau instan, lalu simpan URL dari server.
        const file = event.target.files?.[0];
        event.target.value = '';
        if (!file) return;

        if (!isServerMode()) {
            setAvatarError('Mengunggah foto memerlukan server Laravel.');
            return;
        }

        const preview = URL.createObjectURL(file);
        setAvatarUrl(preview);
        setAvatarError('');
        setAvatarBusy(true);

        const result = await submitForm('/account/avatar', { avatar: file });
        setAvatarBusy(false);

        if (result.ok) {
            URL.revokeObjectURL(preview);
            setAvatarUrl(result.body.avatar_url || preview);
            setMessage(result.body.message || 'Foto profil diperbarui.');
        } else {
            URL.revokeObjectURL(preview);
            setAvatarUrl(user?.avatar_url || initialUser?.avatar_url || null);
            const errs = toFieldErrors(result.body);
            setAvatarError(errs.avatar || errs._form || 'Gagal mengunggah foto.');
        }
    };

    const removeAvatar = async () => {
    // removeAvatar(): hapus foto profil via DELETE.
        setAvatarError('');
        setAvatarBusy(true);
        const result = await submitJson('/account/avatar', {}, 'DELETE');
        setAvatarBusy(false);

        if (result.ok) {
            setAvatarUrl(null);
            setMessage(result.body.message || 'Foto profil dihapus.');
        } else {
            setAvatarError(result.body.message || 'Gagal menghapus foto.');
        }
    };

    const saveProfile = async (event) => {
    // saveProfile(): simpan nama/email/telepon lalu muat ulang data.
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
    // saveMeasurements(): simpan biodata & ukuran kaki.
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
    // savePassword(): ganti kata sandi (butuh kata sandi saat ini).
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
    // startAddress(): buka form alamat baru atau edit alamat yang ada.
        setErrors({});
        setAddressForm(address ? { ...EMPTY_ADDRESS, ...address } : { ...EMPTY_ADDRESS });
    };

    const saveAddress = async (event) => {
    // saveAddress(): simpan alamat (POST baru / PUT edit) lalu segarkan daftar.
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
    // deleteAddress(): konfirmasi lalu hapus alamat.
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
    // makeDefault(): jadikan alamat ini sebagai alamat utama.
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

    return (
        <SketchLayout title="Pengaturan Akun — SHOESHOP.ID" active="Account"
            breadcrumb={[
                { label: 'Home', href: '/sketch/home', done: true },
                { label: 'Pesanan', href: '/sketch/account/orders', done: true },
                { label: 'Profil', active: true },
            ]}>
            <div className="acct">
                <div className="hm-container">
                    <div className="acct-head">
                        <span className="acct-eyebrow">Akun</span>
                        <h1 className="acct-title">Pengaturan akun</h1>
                        <p className="acct-sub">Kelola foto profil, biodata, ukuran kaki, dan alamat pengirimanmu.</p>
                    </div>

                    <div className="acct-grid">
                        <aside className="acct-id hm-panel">
                            <div className="acct-photo">
                                <div className="acct-photo__frame">
                                    {avatarUrl
                                        ? <img src={avatarUrl} alt={`Foto profil ${displayName}`} />
                                        : <span>{initial}</span>}
                                </div>
                                <div className="acct-photo__actions">
                                    <label className="acct-photo__btn" htmlFor="avatar-input">
                                        {avatarBusy ? 'Mengunggah...' : (avatarUrl ? 'Ganti foto' : 'Unggah foto')}
                                        <input id="avatar-input" type="file" accept="image/png,image/jpeg,image/webp" hidden onChange={onAvatarChange} disabled={avatarBusy} />
                                    </label>
                                    {avatarUrl && !avatarBusy && (
                                        <button type="button" className="acct-photo__remove" onClick={removeAvatar}>Hapus</button>
                                    )}
                                </div>
                                <p className="acct-photo__hint">JPG, PNG, atau WebP hingga 2 MB.</p>
                                {avatarError && <small role="alert" className="acct-error">{avatarError}</small>}
                            </div>

                            <div className="acct-id__body">
                                <h2 className="acct-id__name">{displayName}</h2>
                                <p className="acct-id__email">{user?.email}</p>
                                <dl className="acct-id__meta">
                                    <div><dt>Telepon</dt><dd>{user?.phone || 'Belum diisi'}</dd></div>
                                    <div><dt>Ukuran</dt><dd>{measurements.shoe_size_eu ? `EU ${measurements.shoe_size_eu}` : 'Belum diisi'}</dd></div>
                                </dl>
                                <Link href="/sketch/account/orders" className="hm-btn hm-btn-outline-dark acct-id__link">Pesanan saya</Link>
                            </div>
                        </aside>

                        <div className="acct-main hm-panel">
                            <div className="acct-tabs" role="tablist" aria-label="Bagian akun">
                                {TABS.map((item) => (
                                    <button key={item.id} type="button" role="tab" aria-selected={tab === item.id}
                                        className={`acct-tab${tab === item.id ? ' is-active' : ''}`}
                                        onClick={() => setTab(item.id)}>
                                        {item.label}
                                    </button>
                                ))}
                            </div>

                            <div className="acct-panel">
                                {message && <div role="status" className="acct-flash">{message}</div>}
                                {!isServerMode() && <div className="acct-flash acct-flash--warn">Mode statis: perubahan memerlukan server Laravel.</div>}
                                {verification_required && user && !user.email_verified && (
                                    <div className="acct-flash acct-flash--warn">
                                        Email <strong>{user.email}</strong> belum diverifikasi. Buka tautan verifikasi yang dikirim ke emailmu.
                                    </div>
                                )}

                                {tab === 'profil' && (
                                    <section>
                                        <PanelHead title="Profil" sub="Nama, email, dan nomor telepon yang dipakai untuk pesananmu." />
                                        <form className="acct-form" onSubmit={saveProfile}>
                                            {pfField('Nama lengkap', 'profile-name', 'name', { required: true, maxLength: 100 })}
                                            {pfField('Email', 'profile-email', 'email', { type: 'email', required: true, autoComplete: 'email' })}
                                            {pfField('No. HP / WhatsApp', 'profile-phone', 'phone', { type: 'tel', autoComplete: 'tel', maxLength: 30 })}
                                            {errors._form && <small role="alert" className="acct-error acct-field--full">{errors._form}</small>}
                                            <div className="acct-foot">
                                                <button className="hm-btn hm-btn-gold" disabled={busy === 'profile'}>{busy === 'profile' ? 'Menyimpan...' : 'Simpan profil'}</button>
                                            </div>
                                        </form>
                                    </section>
                                )}

                                {tab === 'ukuran' && (
                                    <section>
                                        <PanelHead title="Biodata & ukuran kaki" sub="Dipakai untuk merekomendasikan ukuran yang pas sejak awal." />
                                        <form className="acct-form" onSubmit={saveMeasurements}>
                                            <div className="acct-field--full acct-group-label">Biodata</div>
                                            {mField('Tanggal lahir', 'm-birth', 'birth_date', { type: 'date', max: new Date().toISOString().slice(0, 10) })}
                                            {mField('Jenis kelamin', 'm-gender', 'gender', { as: 'select', options: GENDER_OPTIONS })}
                                            {mField('Tinggi (cm)', 'm-height', 'height_cm', { type: 'number', min: 60, max: 250, step: '0.1' })}
                                            {mField('Berat (kg)', 'm-weight', 'weight_kg', { type: 'number', min: 20, max: 300, step: '0.1' })}

                                            <div className="acct-field--full acct-group-label">Ukuran kaki</div>
                                            <p className="acct-hint acct-field--full">Ukur panjang dari tumit ke ujung jari terpanjang lalu lebar telapak. Gunakan kaki yang lebih panjang sebagai acuan.</p>
                                            {mField('Panjang kaki kiri (cm)', 'm-length-left', 'foot_length_left_cm', { type: 'number', min: 10, max: 40, step: '0.1' })}
                                            {mField('Panjang kaki kanan (cm)', 'm-length-right', 'foot_length_right_cm', { type: 'number', min: 10, max: 40, step: '0.1' })}
                                            {mField('Lebar kaki kiri (cm)', 'm-width-left', 'foot_width_left_cm', { type: 'number', min: 5, max: 25, step: '0.1' })}
                                            {mField('Lebar kaki kanan (cm)', 'm-width-right', 'foot_width_right_cm', { type: 'number', min: 5, max: 25, step: '0.1' })}
                                            {mField('Ukuran sepatu biasa (EU)', 'm-size', 'shoe_size_eu', { type: 'number', min: 30, max: 55, step: '0.5' })}
                                            {mField('Bentuk lengkung kaki', 'm-arch', 'foot_arch', { as: 'select', options: ARCH_OPTIONS })}
                                            {mField('Catatan kaki (nyeri, bunion, dll.)', 'm-notes', 'foot_notes', { as: 'area', full: true, maxLength: 500 })}

                                            {measurementErrors._form && <small role="alert" className="acct-error acct-field--full">{measurementErrors._form}</small>}
                                            <div className="acct-foot">
                                                <button className="hm-btn hm-btn-gold" disabled={busy === 'measurements'}>{busy === 'measurements' ? 'Menyimpan...' : 'Simpan ukuran'}</button>
                                            </div>
                                        </form>
                                    </section>
                                )}

                                {tab === 'keamanan' && (
                                    <section>
                                        <PanelHead title="Keamanan" sub="Ganti kata sandi untuk menjaga akunmu tetap aman." />
                                        <form className="acct-form" onSubmit={savePassword}>
                                            <div className="acct-field">
                                                <label className="acct-label" htmlFor="current-password">Kata sandi saat ini</label>
                                                <input id="current-password" type="password" autoComplete="current-password" className="acct-input" required value={password.current_password} onChange={(e) => setPassword((c) => ({ ...c, current_password: e.target.value }))} />
                                                {passwordErrors.current_password && <small role="alert" className="acct-error">{passwordErrors.current_password}</small>}
                                            </div>
                                            <div className="acct-field">
                                                <label className="acct-label" htmlFor="new-password">Kata sandi baru</label>
                                                <input id="new-password" type="password" autoComplete="new-password" className="acct-input" required minLength={8} value={password.password} onChange={(e) => setPassword((c) => ({ ...c, password: e.target.value }))} />
                                                {passwordErrors.password && <small role="alert" className="acct-error">{passwordErrors.password}</small>}
                                            </div>
                                            <div className="acct-field">
                                                <label className="acct-label" htmlFor="confirm-password">Ulangi kata sandi baru</label>
                                                <input id="confirm-password" type="password" autoComplete="new-password" className="acct-input" required minLength={8} value={password.password_confirmation} onChange={(e) => setPassword((c) => ({ ...c, password_confirmation: e.target.value }))} />
                                                {passwordErrors.confirm_password && <small role="alert" className="acct-error">{passwordErrors.confirm_password}</small>}
                                            </div>
                                            {passwordErrors._form && <small role="alert" className="acct-error acct-field--full">{passwordErrors._form}</small>}
                                            <div className="acct-foot">
                                                <button className="hm-btn hm-btn-outline-dark" disabled={busy === 'password'}>{busy === 'password' ? 'Menyimpan...' : 'Ganti kata sandi'}</button>
                                            </div>
                                        </form>
                                    </section>
                                )}

                                {tab === 'alamat' && (
                                    <section>
                                        <PanelHead title="Alamat pengiriman" sub="Simpan alamat agar checkout berikutnya lebih cepat."
                                            action={
                                                <button type="button" className="hm-btn hm-btn-gold" onClick={() => startAddress()}>
                                                    <i className="fas fa-plus mr-2" />Tambah alamat
                                                </button>
                                            } />

                                        {addresses.length === 0 && (
                                            <p className="acct-empty">Belum ada alamat tersimpan. Tambahkan alamat untuk mempercepat checkout.</p>
                                        )}

                                        <div className="acct-addr-list">
                                            {addresses.map((address) => (
                                                <div key={address.id} className={`acct-addr${address.is_default ? ' is-default' : ''}`}>
                                                    <div className="acct-addr__main">
                                                        <div className="acct-addr__label">
                                                            {address.label || 'Alamat'}
                                                            {address.is_default && <span className="acct-badge">Utama</span>}
                                                        </div>
                                                        <div className="acct-addr__name">{address.recipient_name}</div>
                                                        <div className="acct-addr__line">{address.phone}</div>
                                                        <div className="acct-addr__line">{address.address}, {address.city} {address.postal_code}</div>
                                                    </div>
                                                    <div className="acct-addr__act">
                                                        {!address.is_default && (
                                                            <button type="button" className="acct-link" disabled={busy === `default-${address.id}`} onClick={() => makeDefault(address)}>Jadikan utama</button>
                                                        )}
                                                        <button type="button" className="acct-link" onClick={() => startAddress(address)}>Edit</button>
                                                        <button type="button" className="acct-link acct-link--danger" disabled={busy === `delete-${address.id}`} onClick={() => deleteAddress(address)}>Hapus</button>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>

                                        {addressForm && (
                                            <form className="acct-form acct-addr-form" onSubmit={saveAddress}>
                                                <div className="acct-field--full acct-group-label">{addressForm.id ? 'Edit alamat' : 'Alamat baru'}</div>
                                                {addrField('Label (Rumah/Kantor)', 'address-label', 'label', { maxLength: 40 })}
                                                {addrField('Nama penerima', 'address-recipient', 'recipient_name', { required: true })}
                                                {addrField('No. HP / WA', 'address-phone', 'phone', { required: true, type: 'tel' })}
                                                {addrField('Kota / Kabupaten', 'address-city', 'city', { required: true })}
                                                {addrField('Kode pos', 'address-postal', 'postal_code', { required: true, inputMode: 'numeric', maxLength: 5 })}
                                                {addrField('Alamat lengkap', 'address-full', 'address', { as: 'area', full: true, required: true })}
                                                <label className="acct-check acct-field--full">
                                                    <input type="checkbox" checked={Boolean(addressForm.is_default)} onChange={(e) => setAddressField('is_default', e.target.checked)} />
                                                    Jadikan alamat utama
                                                </label>
                                                {errors._form && <small role="alert" className="acct-error acct-field--full">{errors._form}</small>}
                                                <div className="acct-foot">
                                                    <button className="hm-btn hm-btn-gold" disabled={busy === 'address'}>{busy === 'address' ? 'Menyimpan...' : 'Simpan alamat'}</button>
                                                    <button type="button" className="acct-link" onClick={() => setAddressForm(null)}>Batal</button>
                                                </div>
                                            </form>
                                        )}
                                    </section>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </SketchLayout>
    );
}
