export const PERMISSION_GROUPS = [
  {
    label: 'Data Mahasiswa',
    permissions: [
      { name: 'mahasiswa-list', label: 'Lihat data mahasiswa' },
      { name: 'mahasiswa-create', label: 'Tambah mahasiswa' },
      { name: 'mahasiswa-edit', label: 'Ubah data mahasiswa' },
      { name: 'mahasiswa-delete', label: 'Hapus mahasiswa' },
    ],
  },
  {
    label: 'Perhitungan Beasiswa',
    permissions: [
      { name: 'beasiswa-list', label: 'Lihat hasil perhitungan' },
      { name: 'beasiswa-calculate', label: 'Hitung ulang skor' },
      { name: 'report-export', label: 'Ekspor laporan Excel' },
    ],
  },
  {
    label: 'Manajemen Pengguna',
    permissions: [
      { name: 'user-list', label: 'Lihat pengguna' },
      { name: 'user-create', label: 'Tambah pengguna' },
      { name: 'user-edit', label: 'Ubah pengguna' },
      { name: 'user-delete', label: 'Hapus pengguna' },
      { name: 'user-reset-password', label: 'Reset kata sandi pengguna' },
    ],
  },
  {
    label: 'Role & Hak Akses',
    permissions: [
      { name: 'role-list', label: 'Lihat role' },
      { name: 'role-create', label: 'Tambah role' },
      { name: 'role-edit', label: 'Ubah role' },
      { name: 'role-delete', label: 'Hapus role' },
    ],
  },
  {
    label: 'Data Analisis',
    permissions: [{ name: 'analysis-reset', label: 'Reset data analisis beasiswa' }],
  },
]

export const SORT_OPTIONS = [
  { value: 'nama', label: 'Nama mahasiswa' },
  { value: 'ipk', label: 'IPK' },
  { value: 'penghasilan_ortu', label: 'Penghasilan orang tua' },
  { value: 'created_at', label: 'Terbaru ditambahkan' },
]

export const IPK_FILTERS = [
  { value: '', label: 'Semua IPK' },
  { value: '2.5', label: 'IPK ≥ 2,50' },
  { value: '3', label: 'IPK ≥ 3,00' },
  { value: '3.5', label: 'IPK ≥ 3,50' },
]

export const INCOME_FILTERS = [
  { value: '', label: 'Semua penghasilan' },
  { value: '2000000', label: '≤ Rp 2.000.000' },
  { value: '3000000', label: '≤ Rp 3.000.000' },
  { value: '4000000', label: '≤ Rp 4.000.000' },
  { value: '5000000', label: '≤ Rp 5.000.000' },
]