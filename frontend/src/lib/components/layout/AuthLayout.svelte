<script>
  import { BadgeCheck, Calculator, GraduationCap, ShieldCheck } from 'lucide-svelte'
  import Brand from '../ui/Brand.svelte'
  import ThemeToggle from '../ui/ThemeToggle.svelte'
  import AuthFooter from './AuthFooter.svelte'

  let { eyebrow = 'Selamat datang', title = '', subtitle = '', children } = $props()

  const features = [
    {
      icon: Calculator,
      title: 'Fuzzy Tsukamoto otomatis',
      description: 'Skor prioritas dihitung dari kriteria seleksi yang terukur.',
    },
    {
      icon: GraduationCap,
      title: 'Data mahasiswa terpusat',
      description: 'Pencarian, filter, dan pemeringkatan dalam satu tempat.',
    },
    {
      icon: ShieldCheck,
      title: 'Akses berbasis role',
      description: 'Kewenangan admin, staf, dan mahasiswa dipisahkan dengan jelas.',
    },
  ]
</script>

<div class="min-h-screen lg:grid lg:grid-cols-[1.05fr_1fr]">
  <section
    class="relative hidden overflow-hidden bg-gradient-to-br from-[#0a4d48] via-[#0f766e] to-[#0b5f59] p-12 lg:flex lg:flex-col lg:justify-between"
  >
    <div class="bg-grid-soft absolute inset-0 opacity-70" aria-hidden="true"></div>
    <div
      class="absolute -top-24 -right-24 size-80 rounded-full bg-white/10 blur-3xl"
      aria-hidden="true"
    ></div>
    <div
      class="absolute -bottom-32 -left-16 size-96 rounded-full bg-secondary/20 blur-3xl"
      aria-hidden="true"
    ></div>

    <div class="relative">
      <Brand inverse />
    </div>

    <div class="relative max-w-lg">
      <span
        class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-[11px] font-bold tracking-wide text-white/85 uppercase"
      >
        <BadgeCheck class="size-3.5" aria-hidden="true" />
        Sistem penunjang keputusan
      </span>

      <h1 class="mt-6 text-[38px] leading-[1.12] font-extrabold tracking-tight text-white">
        Keputusan beasiswa yang lebih terukur.
      </h1>
      <p class="mt-4 text-sm leading-relaxed text-white/70">
        Kelola data mahasiswa, hitung prioritas dengan Fuzzy Tsukamoto, dan unduh laporan — tanpa
        pencatatan manual yang terpisah-pisah.
      </p>

      <ul class="mt-9 space-y-5">
        {#each features as feature}
          {@const Icon = feature.icon}
          <li class="flex items-start gap-3.5">
            <span
              class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-white"
            >
              <Icon class="size-4" aria-hidden="true" />
            </span>
            <div>
              <p class="text-sm font-bold text-white">{feature.title}</p>
              <p class="mt-0.5 text-xs leading-relaxed text-white/65">{feature.description}</p>
            </div>
          </li>
        {/each}
      </ul>
    </div>

    <div class="relative flex items-center gap-2 text-[11px] font-medium text-white/55">
      <span class="size-1.5 rounded-full bg-emerald-300" aria-hidden="true"></span>
      Data tersimpan pada basis data terpusat · Akses aman dengan token
    </div>
  </section>

  <section class="relative flex min-h-screen flex-col px-5 py-10 sm:px-8 lg:py-12">
    <div class="absolute top-5 right-5 z-10">
      <ThemeToggle />
    </div>

    <div class="flex flex-1 items-center justify-center">
      <div class="w-full max-w-[420px]">
        <div class="mb-8 lg:hidden">
          <Brand />
        </div>

        <p class="text-[11px] font-bold tracking-[0.14em] text-secondary uppercase">{eyebrow}</p>
        <h2 class="mt-1.5 text-2xl font-extrabold tracking-tight text-ink">{title}</h2>
        {#if subtitle}
          <p class="mt-1.5 text-sm leading-relaxed text-muted">{subtitle}</p>
        {/if}

        <div class="mt-8">
          {@render children?.()}
        </div>
      </div>
    </div>

    <div class="mx-auto mt-10 w-full max-w-[420px]">
      <AuthFooter />
    </div>
  </section>
</div>
