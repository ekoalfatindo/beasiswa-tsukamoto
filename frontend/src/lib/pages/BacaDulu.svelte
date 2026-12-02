<script>
  import {
    Award,
    BadgeCheck,
    BookOpen,
    Calculator,
    ChevronDown,
    ClipboardCheck,
    Compass,
    FileText,
    GitBranch,
    GraduationCap,
    Layers,
    ListOrdered,
    Lock,
    Play,
    ShieldCheck,
    Sparkles,
    Target,
    Trophy,
    UserCheck,
    Users,
  } from 'lucide-svelte'
  import PageHeader from '../components/ui/PageHeader.svelte'
  import Link from '../components/ui/Link.svelte'

  const sections = [
    { id: 'pengenalan', label: 'Pengenalan' },
    { id: 'peran', label: 'Peran Pengguna' },
    { id: 'alur', label: 'Alur Seleksi' },
    { id: 'tsukamoto', label: 'Fuzzy Tsukamoto' },
    { id: 'peringkat', label: 'Peringkat & Kuota' },
    { id: 'beasiswa-saya', label: 'Beasiswa Saya' },
    { id: 'tips', label: 'Tips' },
    { id: 'faq', label: 'FAQ' },
  ]

  const roles = [
    {
      name: 'Admin',
      icon: ShieldCheck,
      description: 'Mengelola seluruh konfigurasi, pengguna, role, dan reset data analisis.',
    },
    {
      name: 'Operator',
      icon: ClipboardCheck,
      description: 'Mengelola data mahasiswa dan membantu proses verifikasi administrasi.',
    },
    {
      name: 'Verifikator',
      icon: FileText,
      description: 'Memeriksa kelengkapan dokumen dan menyetujui atau meminta revisi pendaftaran.',
    },
    {
      name: 'Komite',
      icon: Users,
      description: 'Menjalankan simulasi, meninjau hasil, memberi keputusan, dan finalisasi seleksi.',
    },
    {
      name: 'Mahasiswa',
      icon: GraduationCap,
      description: 'Mendaftar beasiswa, memantau status, dan melihat hasil seleksi miliknya sendiri.',
    },
  ]

  const steps = [
    {
      title: 'Persiapan skema beasiswa',
      role: 'Admin / Operator',
      icon: Layers,
      body: 'Tentukan nama, tahun akademik, periode, kuota utama, kuota cadangan, serta kebijakan verifikasi. Skema baru dimulai pada status draft.',
    },
    {
      title: 'Konfigurasi kriteria dan fuzzy',
      role: 'Admin',
      icon: GitBranch,
      body: 'Tetapkan kriteria penilaian, variabel fuzzy (input/output), membership function, dan rule base (IF … THEN …) yang dipakai sistem.',
    },
    {
      title: 'Validasi konfigurasi',
      role: 'Sistem',
      icon: BadgeCheck,
      body: 'Sistem memeriksa kelengkapan rule, rentang domain, dan membership function output. Konfigurasi tidak valid tidak dapat disetujui.',
    },
    {
      title: 'Simulasi',
      role: 'Admin / Komite',
      icon: Play,
      body: 'Jalankan simulasi untuk melihat dampak konfigurasi dan kuota. Simulasi tidak mengubah hasil seleksi resmi.',
    },
    {
      title: 'Persetujuan dan penguncian versi',
      role: 'Admin',
      icon: Lock,
      body: 'Versi konfigurasi disetujui lalu dikunci. Versi terkunci menjadi snapshot immutable yang dipakai assessment resmi.',
    },
    {
      title: 'Pembukaan pendaftaran',
      role: 'Admin',
      icon: Compass,
      body: 'Status skema diubah menjadi pendaftaran dibuka. Skema tampil di portal mahasiswa sampai pendaftaran ditutup.',
    },
    {
      title: 'Pendaftaran mahasiswa',
      role: 'Mahasiswa',
      icon: GraduationCap,
      body: 'Mahasiswa melengkapi data kriteria dan mengunggah dokumen persyaratan, lalu mengirim aplikasi.',
    },
    {
      title: 'Verifikasi administrasi',
      role: 'Verifikator / Operator',
      icon: UserCheck,
      body: 'Berkas diperiksa. Aplikasi dapat disetujui, diminta revisi, atau ditolak. Hanya aplikasi terverifikasi yang menjadi kandidat.',
    },
    {
      title: 'Penilaian resmi (assessment)',
      role: 'Admin',
      icon: Calculator,
      body: 'Sistem menghitung skor Fuzzy Tsukamoto untuk seluruh kandidat, menyimpan detail perhitungan, dan menentukan status seleksi awal.',
    },
    {
      title: 'Peringkat dan alokasi kuota',
      role: 'Sistem',
      icon: ListOrdered,
      body: 'Kandidat diurutkan berdasarkan skor, lalu dialokasikan ke kuota skema dan kuota fakultas/prodi. Sisa kandidat terbaik menjadi cadangan.',
    },
    {
      title: 'Keputusan komite dan publikasi',
      role: 'Komite',
      icon: Trophy,
      body: 'Komite meninjau hasil, mencatat keputusan (boleh berbeda dari rekomendasi dengan alasan), lalu finalisasi. Hasil tampil di Beasiswa Saya.',
    },
  ]

  const faq = [
    {
      question: 'Mengapa skor saya berubah setelah data diperbarui?',
      answer:
        'Skor dihitung ulang ketika data mahasiswa (mis. IPK atau penghasilan) berubah. Nilai assessment resmi yang sudah final tidak berubah otomatis karena tersimpan sebagai snapshot konfigurasi terkunci.',
    },
    {
      question: 'Apa arti status Lolos, Cadangan, dan Tidak Lolos?',
      answer:
        'Lolos berarti masuk kuota utama. Cadangan berarti memenuhi syarat namun berada di luar kuota utama dan dapat dipromosikan bila ada penerima yang mengundurkan diri. Tidak Lolos berarti skor atau peringkat belum memenuhi kuota.',
    },
    {
      question: 'Apakah keputusan komite selalu sama dengan sistem?',
      answer:
        'Tidak selalu. Komite dapat menetapkan keputusan berbeda berdasarkan pertimbangan kebijakan, namun wajib mencatat alasan. Keputusan komite ditampilkan di halaman Beasiswa Saya.',
    },
    {
      question: 'Mengapa konfigurasi tidak bisa diubah setelah dikunci?',
      answer:
        'Versi yang terkunci menjamin hasil seleksi dapat diaudit dan direproduksi. Perubahan konfigurasi harus dibuat sebagai versi baru yang melalui validasi, persetujuan, dan penguncian ulang.',
    },
    {
      question: 'Mengapa saya harus mengganti kata sandi saat pertama login?',
      answer:
        'Akun yang direset administrator memakai kata sandi default. Sistem mewajibkan penggantian kata sandi agar akun tidak dapat diakses orang lain yang mengetahui kata sandi default tersebut.',
    },
    {
      question: 'Mengapa menu saya berbeda dengan rekan lain?',
      answer:
        'Menu mengikuti role dan izin akun. Mahasiswa hanya melihat menu portal mahasiswa, sedangkan staf melihat menu sesuai tugasnya. Hak akses juga diperiksa di backend, bukan hanya disembunyikan di tampilan.',
    },
  ]

  let openFaq = $state(0)

  function toggleFaq(index) {
    openFaq = openFaq === index ? -1 : index
  }
</script>

<PageHeader
  eyebrow="Panduan"
  title="Baca Dulu"
  subtitle="Panduan singkat alur seleksi beasiswa, peran pengguna, dan cara sistem Fuzzy Tsukamoto menentukan penerima."
/>

<div class="grid gap-5 lg:grid-cols-[220px_1fr]">
  <!-- Navigasi bagian -->
  <nav class="h-fit lg:sticky lg:top-5" aria-label="Navigasi panduan">
    <div class="surface-card p-3">
      <p class="px-2 pt-1 pb-2 text-[10px] font-bold tracking-[0.16em] text-muted uppercase">
        Isi panduan
      </p>
      <ul class="flex gap-1 overflow-x-auto lg:flex-col lg:overflow-visible">
        {#each sections as section}
          <li class="shrink-0 lg:shrink">
            <a
              href="#{section.id}"
              class="block rounded-lg px-2.5 py-2 text-xs font-semibold text-muted transition hover:bg-primary-50 hover:text-primary"
            >
              {section.label}
            </a>
          </li>
        {/each}
      </ul>
    </div>
  </nav>

  <div class="min-w-0 space-y-5">
    <!-- Pengenalan -->
    <section id="pengenalan" class="surface-card scroll-mt-5 p-5 sm:p-6">
      <div class="flex items-start gap-3">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary">
          <Sparkles class="size-5" aria-hidden="true" />
        </span>
        <div>
          <h2 class="text-lg font-bold text-ink">Apa itu sistem ini?</h2>
          <p class="mt-1.5 text-sm leading-relaxed text-muted">
            Sistem Management Scholarship ini membantu panitia mengelola seleksi beasiswa secara
            terstruktur: mulai dari konfigurasi kriteria, pendaftaran mahasiswa, verifikasi dokumen,
            penilaian dengan metode <b class="text-ink">Fuzzy Tsukamoto</b>, hingga keputusan akhir
            komite yang dapat diaudit.
          </p>
        </div>
      </div>

      <div class="mt-5 grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl bg-canvas/70 p-3.5">
          <Target class="size-4 text-primary" aria-hidden="true" />
          <p class="mt-2 text-xs font-bold text-ink">Objektif</p>
          <p class="mt-1 text-[11px] leading-relaxed text-muted">
            Menilai kelayakan penerima secara konsisten dan transparan.
          </p>
        </div>
        <div class="rounded-xl bg-canvas/70 p-3.5">
          <GitBranch class="size-4 text-primary" aria-hidden="true" />
          <p class="mt-2 text-xs font-bold text-ink">Terstruktur</p>
          <p class="mt-1 text-[11px] leading-relaxed text-muted">
            Setiap tahap memiliki status, peran, dan jejak audit.
          </p>
        </div>
        <div class="rounded-xl bg-canvas/70 p-3.5">
          <Lock class="size-4 text-primary" aria-hidden="true" />
          <p class="mt-2 text-xs font-bold text-ink">Dapat diaudit</p>
          <p class="mt-1 text-[11px] leading-relaxed text-muted">
            Konfigurasi dikunci sebagai versi sebelum penilaian resmi.
          </p>
        </div>
      </div>
    </section>

    <!-- Peran -->
    <section id="peran" class="surface-card scroll-mt-5 p-5 sm:p-6">
      <div class="flex items-center gap-2">
        <Users class="size-4 text-primary" aria-hidden="true" />
        <h2 class="text-lg font-bold text-ink">Peran pengguna</h2>
      </div>
      <p class="mt-1.5 text-sm text-muted">Hak akses mengikuti role, diperiksa juga di backend.</p>

      <ul class="mt-4 grid gap-3 sm:grid-cols-2">
        {#each roles as role}
          {@const Icon = role.icon}
          <li class="flex items-start gap-3 rounded-xl border border-line/70 p-3.5">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary">
              <Icon class="size-4" aria-hidden="true" />
            </span>
            <div>
              <p class="text-sm font-bold text-ink">{role.name}</p>
              <p class="mt-0.5 text-[11px] leading-relaxed text-muted">{role.description}</p>
            </div>
          </li>
        {/each}
      </ul>

      <p class="mt-4 rounded-xl bg-primary-50/60 px-3.5 py-3 text-xs leading-relaxed text-muted">
        Mahasiswa hanya dapat membuka Dashboard, Skema Beasiswa, Beasiswa Saya, Baca Dulu, dan Ubah
        Password. Menu administrasi tidak tersedia dan endpoint-nya dilindungi izin khusus.
      </p>
    </section>

    <!-- Alur seleksi -->
    <section id="alur" class="surface-card scroll-mt-5 p-5 sm:p-6">
      <div class="flex items-center gap-2">
        <ListOrdered class="size-4 text-primary" aria-hidden="true" />
        <h2 class="text-lg font-bold text-ink">Alur seleksi beasiswa</h2>
      </div>
      <p class="mt-1.5 text-sm text-muted">Sebelas tahap, dari persiapan skema sampai publikasi hasil.</p>

      <ol class="mt-5 space-y-3">
        {#each steps as step, index}
          {@const Icon = step.icon}
          <li class="relative flex gap-3 rounded-xl border border-line/70 p-3.5">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary text-xs font-extrabold text-white">
              {index + 1}
            </span>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <p class="text-sm font-bold text-ink">{step.title}</p>
                <span class="rounded-full bg-canvas px-2 py-0.5 text-[10px] font-bold text-muted">
                  {step.role}
                </span>
              </div>
              <p class="mt-1 text-xs leading-relaxed text-muted">{step.body}</p>
            </div>
            <Icon class="ml-auto hidden size-4 shrink-0 text-primary/60 sm:block" aria-hidden="true" />
          </li>
        {/each}
      </ol>
    </section>

    <!-- Fuzzy Tsukamoto -->
    <section id="tsukamoto" class="surface-card scroll-mt-5 p-5 sm:p-6">
      <div class="flex items-center gap-2">
        <Calculator class="size-4 text-primary" aria-hidden="true" />
        <h2 class="text-lg font-bold text-ink">Bagaimana Fuzzy Tsukamoto menghitung skor?</h2>
      </div>
      <p class="mt-1.5 text-sm leading-relaxed text-muted">
        Fuzzy Tsukamoto menilai data yang tidak tegas (misalnya “penghasilan rendah” atau “IPK tinggi”)
        dengan derajat keanggotaan 0 sampai 1, lalu menghasilkan skor tegas.
      </p>

      <ol class="mt-4 space-y-3 text-sm leading-relaxed text-muted">
        <li class="flex gap-3">
          <span class="flex size-6 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-[11px] font-extrabold text-primary">1</span>
          <p><b class="text-ink">Fuzzifikasi.</b> Setiap nilai input diubah menjadi derajat keanggotaan μ memakai membership function (linear naik/turun, segitiga, atau trapesium).</p>
        </li>
        <li class="flex gap-3">
          <span class="flex size-6 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-[11px] font-extrabold text-primary">2</span>
          <p><b class="text-ink">Evaluasi rule.</b> Setiap rule menghitung α-predikat: nilai minimum untuk operator AND, atau maksimum untuk operator OR.</p>
        </li>
        <li class="flex gap-3">
          <span class="flex size-6 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-[11px] font-extrabold text-primary">3</span>
          <p><b class="text-ink">Nilai z.</b> Setiap output rule memiliki fungsi linear sehingga nilai z dapat dihitung dari α (inverse Tsukamoto).</p>
        </li>
        <li class="flex gap-3">
          <span class="flex size-6 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-[11px] font-extrabold text-primary">4</span>
          <p><b class="text-ink">Defuzzifikasi.</b> Skor akhir adalah rata-rata berbobot: Σ(α · z) ÷ Σα, sehingga menghasilkan nilai tegas 0–100.</p>
        </li>
      </ol>

      <div class="mt-4 rounded-xl border border-line/70 bg-canvas/60 p-4 font-mono text-xs text-ink">
        Skor = Σ(α<sub>i</sub> × z<sub>i</sub>) ÷ Σα<sub>i</sub>
      </div>

      <p class="mt-3 text-[11px] leading-relaxed text-muted">
        Konfigurasi (kriteria, variabel, membership function, rule, kuota) disimpan sebagai versi.
        Assessment resmi memakai versi terkunci sehingga hasil dapat direproduksi dan diaudit.
      </p>
    </section>

    <!-- Peringkat & kuota -->
    <section id="peringkat" class="surface-card scroll-mt-5 p-5 sm:p-6">
      <div class="flex items-center gap-2">
        <Trophy class="size-4 text-primary" aria-hidden="true" />
        <h2 class="text-lg font-bold text-ink">Peringkat, kuota, dan cadangan</h2>
      </div>

      <div class="mt-4 grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-3.5">
          <p class="text-xs font-bold text-emerald-800">Lolos</p>
          <p class="mt-1 text-[11px] leading-relaxed text-emerald-900/80">
            Masuk kuota utama sesuai peringkat dan alokasi fakultas/prodi.
          </p>
        </div>
        <div class="rounded-xl border border-amber-100 bg-amber-50/60 p-3.5">
          <p class="text-xs font-bold text-amber-800">Cadangan</p>
          <p class="mt-1 text-[11px] leading-relaxed text-amber-900/80">
            Memenuhi syarat, menunggu promosi bila penerima utama mengundurkan diri.
          </p>
        </div>
        <div class="rounded-xl border border-line bg-canvas/60 p-3.5">
          <p class="text-xs font-bold text-slate-700">Tidak lolos</p>
          <p class="mt-1 text-[11px] leading-relaxed text-slate-600">
            Skor/peringkat belum memenuhi kuota yang tersedia.
          </p>
        </div>
      </div>

      <p class="mt-4 text-xs leading-relaxed text-muted">
        Urutan peringkat berasal dari skor tertinggi ke terendah. Bila terjadi skor seri, kebijakan
        tie-breaker skema yang menentukan urutan. Komite dapat menetapkan keputusan akhir berbeda
        dengan mencatat alasan pada kolom keputusan.
      </p>
    </section>

    <!-- Beasiswa Saya -->
    <section id="beasiswa-saya" class="surface-card scroll-mt-5 p-5 sm:p-6">
      <div class="flex items-center gap-2">
        <Award class="size-4 text-primary" aria-hidden="true" />
        <h2 class="text-lg font-bold text-ink">Halaman Beasiswa Saya</h2>
      </div>
      <ul class="mt-3 space-y-2.5 text-sm leading-relaxed text-muted">
        <li class="flex gap-2">
          <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
          <span><b class="text-ink">Mahasiswa</b> melihat pendaftaran, skor, peringkat, dan hasil seleksi miliknya sendiri. Data mahasiswa lain tidak dapat diakses.</span>
        </li>
        <li class="flex gap-2">
          <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
          <span><b class="text-ink">Staf</b> dapat melihat seluruh data dan memfilter berdasarkan mahasiswa, skema, pencarian nama/NIM, serta status seleksi.</span>
        </li>
      </ul>
      <div class="mt-4 flex flex-wrap gap-2">
        <Link
          href="/beasiswa-saya"
          class="inline-flex items-center gap-1.5 rounded-xl bg-primary px-4 py-2 text-xs font-bold text-white transition hover:bg-primary-700"
        >
          Buka Beasiswa Saya
        </Link>
        <Link
          href="/beasiswa"
          class="inline-flex items-center gap-1.5 rounded-xl border border-line px-4 py-2 text-xs font-bold text-ink transition hover:border-primary/30 hover:text-primary"
        >
          <BookOpen class="size-3.5" aria-hidden="true" /> Lihat Skema Beasiswa
        </Link>
      </div>
    </section>

    <!-- Tips -->
    <section id="tips" class="surface-card scroll-mt-5 p-5 sm:p-6">
      <div class="flex items-center gap-2">
        <BadgeCheck class="size-4 text-primary" aria-hidden="true" />
        <h2 class="text-lg font-bold text-ink">Tips penggunaan</h2>
      </div>
      <ul class="mt-3 space-y-2.5 text-sm leading-relaxed text-muted">
        <li class="flex gap-2">
          <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-secondary" aria-hidden="true"></span>
          <span>Isi angka tanpa perlu mengetik titik ribuan — format otomatis diterapkan sistem.</span>
        </li>
        <li class="flex gap-2">
          <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-secondary" aria-hidden="true"></span>
          <span>Jalankan simulasi sebelum mengunci versi konfigurasi agar dampak kuota terlihat lebih dulu.</span>
        </li>
        <li class="flex gap-2">
          <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-secondary" aria-hidden="true"></span>
          <span>Periksa kelengkapan dokumen mahasiswa sebelum penilaian agar kandidat tidak terlewat.</span>
        </li>
        <li class="flex gap-2">
          <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-secondary" aria-hidden="true"></span>
          <span>Ganti kata sandi default segera setelah menerima akun dari administrator.</span>
        </li>
      </ul>
    </section>

    <!-- FAQ -->
    <section id="faq" class="surface-card scroll-mt-5 p-5 sm:p-6">
      <div class="flex items-center gap-2">
        <Compass class="size-4 text-primary" aria-hidden="true" />
        <h2 class="text-lg font-bold text-ink">Pertanyaan umum</h2>
      </div>

      <div class="mt-4 divide-y divide-line/70">
        {#each faq as item, index}
          <div>
            <button
              type="button"
              class="flex w-full items-center justify-between gap-3 py-3 text-left"
              aria-expanded={openFaq === index}
              onclick={() => toggleFaq(index)}
            >
              <span class="text-sm font-semibold text-ink">{item.question}</span>
              <ChevronDown
                class="size-4 shrink-0 text-muted transition {openFaq === index ? 'rotate-180' : ''}"
                aria-hidden="true"
              />
            </button>
            {#if openFaq === index}
              <p class="pb-3.5 text-xs leading-relaxed text-muted">{item.answer}</p>
            {/if}
          </div>
        {/each}
      </div>
    </section>
  </div>
</div>
