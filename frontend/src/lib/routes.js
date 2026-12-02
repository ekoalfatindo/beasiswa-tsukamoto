const routes = [
  {
    name: 'login',
    path: '/login',
    title: 'Masuk',
    public: true,
  },
  {
    name: 'forgot-password',
    path: '/forgot-password',
    title: 'Lupa Password',
    public: true,
  },
  {
    name: 'reset-password',
    path: '/reset-password',
    title: 'Atur Ulang Password',
    public: true,
  },
  {
    name: 'dashboard',
    path: '/',
    title: 'Dashboard',
    subtitle: 'Ringkasan data mahasiswa dan hasil perhitungan beasiswa.',
  },
  {
    name: 'change-password',
    path: '/ubah-password',
    title: 'Ubah Password',
    subtitle: 'Perbarui kata sandi akun Anda.',
  },
  {
    name: 'mahasiswa',
    path: '/mahasiswa',
    title: 'Data Mahasiswa',
    subtitle: 'Kelola data mahasiswa penerima beasiswa.',
    permission: 'mahasiswa-list',
  },
  {
    name: 'mahasiswa-create',
    path: '/mahasiswa/tambah',
    title: 'Tambah Mahasiswa',
    subtitle: 'Lengkapi data mahasiswa untuk dihitung prioritasnya.',
    permission: 'mahasiswa-create',
  },
  {
    name: 'mahasiswa-edit',
    path: /^\/mahasiswa\/(\d+)\/ubah$/,
    title: 'Ubah Data Mahasiswa',
    subtitle: 'Perbarui data mahasiswa; skor dihitung ulang otomatis.',
    permission: 'mahasiswa-edit',
    params: (match) => ({ id: Number(match[1]) }),
  },
  {
    name: 'scores',
    path: '/skor',
    title: 'Perhitungan Beasiswa',
    subtitle: 'Peringkat dan rincian skor Fuzzy Tsukamoto.',
    permission: 'beasiswa-list',
  },
  {
    name: 'users',
    path: '/pengguna',
    title: 'Manajemen Pengguna',
    subtitle: 'Kelola akun dan peran pengguna sistem.',
    permission: 'user-list',
  },
  {
    name: 'roles',
    path: '/role',
    title: 'Role & Hak Akses',
    subtitle: 'Atur role dan izin akses setiap modul.',
    permission: 'role-list',
  },
  {
    name: 'reset-password-admin',
    path: '/reset-password-admin',
    title: 'Reset Password Pengguna',
    subtitle: 'Tetapkan kata sandi baru untuk akun pengguna lain (khusus administrator).',
    permission: 'user-reset-password',
  },
  {
    name: 'reset-analysis',
    path: '/reset-analisis',
    title: 'Reset Data Analisis',
    subtitle: 'Mulai sesi seleksi beasiswa baru dengan data analisis yang bersih.',
    permission: 'analysis-reset',
  },
  {
    name: 'schemes',
    path: '/beasiswa',
    title: 'Skema Beasiswa',
    subtitle: 'Kelola skema seleksi dan konfigurasi Fuzzy Tsukamoto.',
    permission: 'scheme-list',
  },
  {
    name: 'scheme-detail',
    path: /^\/beasiswa\/(\d+)$/,
    title: 'Detail Skema',
    subtitle: 'Konfigurasi, simulasi, dan penilaian skema beasiswa.',
    permission: 'scheme-list',
    params: (match) => ({ id: Number(match[1]) }),
  },
  {
    name: 'baca-dulu',
    path: '/baca-dulu',
    title: 'Baca Dulu',
    subtitle: 'Panduan alur seleksi beasiswa dan metode Fuzzy Tsukamoto.',
  },
  {
    name: 'student-scholarships',
    path: '/beasiswa-saya',
    title: 'Beasiswa Saya',
    subtitle: 'Ajukan dan pantau pendaftaran beasiswa Anda.',
  },
  {
    name: 'apply',
    path: /^\/beasiswa-saya\/(\d+)$/,
    title: 'Formulir Beasiswa',
    subtitle: 'Lengkapi data dan unggah dokumen persyaratan.',
    params: (match) => ({ id: Number(match[1]) }),
  },
]

export function resolveRoute(pathname) {
  const path = pathname !== '/' && pathname.endsWith('/') ? pathname.slice(0, -1) : pathname

  for (const route of routes) {
    if (route.path instanceof RegExp) {
      const match = path.match(route.path)
      if (match) {
        return { ...route, path, params: route.params?.(match) ?? {} }
      }
      continue
    }

    if (route.path === path) {
      return { ...route, path, params: {} }
    }
  }

  return {
    name: 'not-found',
    path,
    params: {},
    title: 'Halaman tidak ditemukan',
    subtitle: 'Alamat yang Anda tuju tidak tersedia.',
  }
}