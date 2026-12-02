<script>
  import Swal from 'sweetalert2'
  import { fade } from 'svelte/transition'
  import {
    Award,
    BookOpen,
    BookOpenCheck,
    GraduationCap,
    KeyRound,
    LayoutDashboard,
    LogOut,
    RotateCcw,
    ShieldCheck,
    Users,
    X,
  } from 'lucide-svelte'
  import Brand from '../ui/Brand.svelte'
  import Link from '../ui/Link.svelte'
  import { auth } from '../../stores/auth.svelte.js'
  import { toast } from '../../stores/toast.svelte.js'
  import { router } from '../../router.svelte.js'
  import { initials } from '../../utils/format.js'

  let { mobileOpen = false, collapsed = false, onclose = () => {} } = $props()

  // Akun mahasiswa (terhubung ke data mahasiswa) hanya melihat menu portal
  // mahasiswa. Backend tetap menjadi penentu akhir hak akses setiap endpoint.
  const isStudent = $derived(Boolean(auth.user?.mahasiswa_id) || auth.hasRole('Mahasiswa'))

  const staffGroups = [
    {
      label: 'Utama',
      items: [{ href: '/', label: 'Dashboard', icon: LayoutDashboard, exact: true }],
    },
    {
      label: 'Data & Seleksi',
      items: [
        {
          href: '/mahasiswa',
          label: 'Data Mahasiswa',
          icon: GraduationCap,
          permission: 'mahasiswa-list',
        },
        {
          href: '/skor',
          label: 'Perhitungan Beasiswa',
          icon: Award,
          permission: 'beasiswa-list',
        },
        { href: '/beasiswa', label: 'Skema Beasiswa', icon: BookOpenCheck, permission: 'scheme-list' },
      ],
    },
    {
      label: 'Portal Mahasiswa',
      items: [{ href: '/beasiswa-saya', label: 'Beasiswa Saya', icon: GraduationCap }],
    },
    {
      label: 'Administrasi Sistem',
      items: [
        { href: '/pengguna', label: 'Pengguna', icon: Users, permission: 'user-list' },
        { href: '/role', label: 'Role & Hak Akses', icon: ShieldCheck, permission: 'role-list' },
        {
          href: '/reset-password-admin',
          label: 'Reset Password',
          icon: KeyRound,
          permission: 'user-reset-password',
        },
        {
          href: '/reset-analisis',
          label: 'Reset Data Analisis',
          icon: RotateCcw,
          permission: 'analysis-reset',
        },
      ],
    },
    {
      label: 'Panduan',
      items: [{ href: '/baca-dulu', label: 'Baca Dulu', icon: BookOpen }],
    },
    {
      label: 'Akun',
      items: [{ href: '/ubah-password', label: 'Ubah Password', icon: KeyRound }],
    },
  ]

  const studentGroups = [
    {
      label: 'Utama',
      items: [{ href: '/', label: 'Dashboard', icon: LayoutDashboard, exact: true }],
    },
    {
      label: 'Portal Mahasiswa',
      items: [
        { href: '/beasiswa', label: 'Skema Beasiswa', icon: BookOpenCheck, permission: 'scheme-list' },
        { href: '/beasiswa-saya', label: 'Beasiswa Saya', icon: GraduationCap },
      ],
    },
    {
      label: 'Panduan',
      items: [{ href: '/baca-dulu', label: 'Baca Dulu', icon: BookOpen }],
    },
    {
      label: 'Akun',
      items: [{ href: '/ubah-password', label: 'Ubah Password', icon: KeyRound }],
    },
  ]

  const groups = $derived(isStudent ? studentGroups : staffGroups)

  const visibleGroups = $derived(
    groups
      .map((group) => ({
        ...group,
        items: group.items.filter((item) => !item.permission || auth.can(item.permission)),
      }))
      .filter((group) => group.items.length > 0),
  )

  const path = $derived(router.path)

  function isActive(item) {
    if (item.exact) return path === item.href
    return path === item.href || path.startsWith(`${item.href}/`)
  }

  async function handleLogout() {
    const result = await Swal.fire({
      title: 'Keluar dari akun?',
      text: 'Anda perlu masuk kembali untuk melanjutkan.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Ya, keluar',
      cancelButtonText: 'Batal',
      reverseButtons: true,
    })

    if (!result.isConfirmed) return

    await auth.logout()
    toast.success('Anda telah keluar dari sistem.', 'Sampai jumpa')
    router.navigate('/login')
  }
</script>

{#if mobileOpen}
  <button
    type="button"
    class="fixed inset-0 z-30 bg-ink/45 backdrop-blur-sm lg:hidden"
    aria-label="Tutup menu navigasi"
    onclick={onclose}
    transition:fade={{ duration: 160 }}
  ></button>
{/if}

<aside
  class="fixed inset-y-0 left-0 z-40 flex w-[280px] flex-col border-r border-line bg-white transition-[width,transform] duration-300 {collapsed
    ? 'lg:w-[76px]'
    : 'lg:w-[280px]'} {mobileOpen
    ? 'translate-x-0 shadow-float'
    : '-translate-x-full'} lg:translate-x-0"
>
  <div
    class="flex items-center {collapsed
      ? 'lg:justify-center lg:px-2'
      : 'justify-between'} px-6 pt-6 pb-5"
  >
    <Link href="/" onclick={onclose} class="flex items-center">
      <Brand compact={collapsed && !mobileOpen} />
    </Link>
    <button
      type="button"
      class="icon-button lg:hidden"
      aria-label="Tutup menu navigasi"
      onclick={onclose}
    >
      <X class="size-4" aria-hidden="true" />
    </button>
  </div>

  <nav class="flex-1 overflow-x-hidden overflow-y-auto px-3.5 pb-4" aria-label="Menu utama">
    {#each visibleGroups as group, groupIndex (group.label)}
      <div class={groupIndex > 0 ? 'mt-5' : ''}>
        {#if !collapsed}
          <p class="px-3 text-[10px] font-bold tracking-[0.16em] text-muted uppercase">
            {group.label}
          </p>
          <div class="mx-3 mt-2 mb-2 border-t border-line/70" aria-hidden="true"></div>
        {:else if groupIndex > 0}
          <div class="mx-2 mb-2 border-t border-line/70" aria-hidden="true"></div>
        {/if}

        <ul class="{collapsed ? 'lg:space-y-1.5' : 'space-y-1'}">
          {#each group.items as item (item.href)}
            {@const Icon = item.icon}
            {@const active = isActive(item)}
            <li>
              <Link
                href={item.href}
                onclick={onclose}
                aria-current={active ? 'page' : undefined}
                title={item.label}
                class="group relative flex items-center {collapsed
                  ? 'lg:justify-center lg:px-0'
                  : ''} gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {active
                  ? 'bg-primary-50 text-primary'
                  : 'text-muted hover:bg-canvas hover:text-ink'}"
              >
                {#if active}
                  <span
                    class="absolute top-1/2 left-0 h-6 w-1 -translate-y-1/2 rounded-r-full bg-primary"
                    aria-hidden="true"
                  ></span>
                {/if}
                <Icon
                  class="size-[18px] shrink-0 {active
                    ? 'text-primary'
                    : 'text-muted group-hover:text-primary'}"
                  aria-hidden="true"
                />
                {#if !collapsed}
                  <span class="truncate">{item.label}</span>
                {/if}
              </Link>
            </li>
          {/each}
        </ul>
      </div>
    {/each}

    {#if !collapsed && !isStudent}
      <div class="mt-6 rounded-2xl border border-line/80 bg-canvas/70 p-4">
        <p class="text-[11px] font-bold tracking-[0.1em] text-secondary uppercase">Metode penilaian</p>
        <p class="mt-1.5 text-xs leading-relaxed text-muted">
          Skor dihitung otomatis dengan Fuzzy Tsukamoto berdasarkan IPK dan penghasilan orang tua.
        </p>
        {#if auth.can('beasiswa-list')}
          <Link
            href="/skor"
            onclick={onclose}
            class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-primary hover:text-primary-700"
          >
            Lihat perhitungan
            <span aria-hidden="true">→</span>
          </Link>
        {/if}
      </div>
    {:else if !collapsed && isStudent}
      <div class="mt-6 rounded-2xl border border-line/80 bg-canvas/70 p-4">
        <p class="text-[11px] font-bold tracking-[0.1em] text-secondary uppercase">Baru pertama kali?</p>
        <p class="mt-1.5 text-xs leading-relaxed text-muted">
          Pelajari alur pendaftaran beasiswa dan cara sistem menghitung skor Anda.
        </p>
        <Link
          href="/baca-dulu"
          onclick={onclose}
          class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-primary hover:text-primary-700"
        >
          Baca panduan
          <span aria-hidden="true">→</span>
        </Link>
      </div>
    {/if}
  </nav>

  <div class="border-t border-line px-4 py-4">
    {#if !collapsed}
      <div class="flex items-center gap-3 rounded-2xl bg-canvas/70 p-3">
        <div
          class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary text-xs font-extrabold text-white"
          title={auth.user?.name ?? 'Pengguna'}
        >
          {initials(auth.user?.name)}
        </div>
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-bold text-ink">{auth.user?.name ?? 'Pengguna'}</p>
          <p class="truncate text-[11px] font-medium text-muted">
            {auth.user?.roles?.join(', ') ?? 'Tanpa role'}
          </p>
        </div>
      </div>
    {:else}
      <div class="flex justify-center" title={auth.user?.name ?? 'Pengguna'}>
        <div
          class="flex size-10 items-center justify-center rounded-xl bg-primary text-xs font-extrabold text-white"
        >
          {initials(auth.user?.name)}
        </div>
      </div>
    {/if}

    <button
      type="button"
      class="mt-2 flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-danger transition hover:bg-red-50 {collapsed
        ? 'lg:justify-center lg:px-0'
        : ''}"
      aria-label="Keluar dari akun"
      title="Keluar"
      onclick={handleLogout}
    >
      <LogOut class="size-[18px] shrink-0" aria-hidden="true" />
      {#if !collapsed}
        <span>Keluar</span>
      {/if}
    </button>
  </div>
</aside>
