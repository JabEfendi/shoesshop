# Aset Besar & Repo Referensi

Beberapa file besar **sengaja tidak masuk git** agar clone/push tetap ringan.
Semua file tetap ada di mesin pengembang; di server baru harus disalin manual
sebelum deploy.

## Daftar yang di-ignore

| Path | Isi | Ukuran |
| --- | --- | --- |
| `public/assets/3d-models/*` (kecuali `*-home.glb`) | model mentah Tripo/FBX/`.fbm` | ~265 MB |
| `public/assets/evid/` | `.blend` + glb bukti/eksplorasi | ~135 MB |
| `scripts/tools/nodejs/` | Node portable untuk tooling 3D | ~150 MB |
| `scripts/pylibs/` | venv Python (PIL, numpy, reportlab, dll.) | ~140 MB |
| `storage/tmp/` | arsip sementara | ~25 MB |
| `3d execute/{2Dto3D-Shoes,glTF-Sample-Assets,iGibsonChallenge2021,trellis2-finetuning}` | repo referensi yang di-clone terpisah | — |

Yang **tetap** di git dan dipakai aplikasi:

- `public/assets/3d-models/leather-boot-home.glb`
- `public/assets/3d-models/chelsea-boot-home.glb`
- `public/3d-assets/*-optimized.glb` (lihat `.gitignore`, disalin saat deploy)
- `public/assets/images/products/**` (foto & `.glb` produk)

## Cek kelengkapan aset

```bash
php artisan assets:check
```

## Menyalin aset ke server baru

```bash
# dari mesin pengembang
scp -r public/assets/3d-models public/assets/evid user@server:/path/shoesshop/public/assets/
scp -r storage/tmp user@server:/path/shoesshop/storage/
```

Repo referensi 3D di `3d execute/` di-clone ulang sesuai kebutuhan riset,
bukan bagian dari aplikasi.
