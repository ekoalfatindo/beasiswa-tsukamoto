<script>
  import { onMount } from 'svelte'
  import Swal from 'sweetalert2'
  import { AlertTriangle, KeyRound, RotateCcw, Search, ShieldAlert, UserCheck, Users, X } from 'lucide-svelte'
  import Button from '../components/ui/Button.svelte'
  import EmptyState from '../components/ui/EmptyState.svelte'
  import ErrorState from '../components/ui/ErrorState.svelte'
  import Input from '../components/ui/Input.svelte'
  import PageHeader from '../components/ui/PageHeader.svelte'
  import Pagination from '../components/ui/Pagination.svelte'
  import TableSkeleton from '../components/ui/TableSkeleton.svelte'
  import ResetPasswordForm from '../components/users/ResetPasswordForm.svelte'
  import { api } from '../api/client.js'
  import { auth } from '../stores/auth.svelte.js'
  import { toast } from '../stores/toast.svelte.js'
  import { formatNumber, initials } from '../utils/format.js'

  const DEFAULT_PASSWORD = 'Password123'

  let items = $state([])
  let meta = $state(null)
  let loading = $state(true)
  let error = $state('')
  let q = $state('')
  let page = $state(1)
  const perPage = 8
  let searchTimer = null

  let target = $state(null)

  onMount(load)

  async function load() {
    loading = true
    error = ''

    try {
      const response = await api.get('/users', { q: q.trim(), page, per_page: perPage })
      items = response.data
      meta = response.meta
    } catch (requestError) {
      error = requestError.message
    } finally {
      loading = false
    }
  }

  function handleSearchInput() {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => {
      page = 1
      load()
    }, 350)
  }

  function goToPage(nextPage) {
    if (nextPage === page) return
    page = nextPage
    load()
  }

  function selectUser(user) {
    target = user
  }

  function clearSelection() {
    target = null
  }

  function roleTone(name) {
    if (name === 'Admin') return 'bg-primary text-white'
    return 'bg-secondary-100 text-primary'
  }

  // Reset satu akun ke kata sandi default. Pengguna wajib menggantinya saat
  // login berikutnya; kata sandi tidak pernah ditampilkan di UI selain
  // konstanta kebijakan ini.
  async function resetDefault(user) {
    const result = await Swal.fire({
      title: 'Reset ke kata sandi default?',
      html: `<div style="text-align:left;font-size:13px;line-height:1.6">
        <p>Akun <b>${user.name}</b> (${user.email}) akan direset ke kata sandi default <b>${DEFAULT_PASSWORD}</b>.</p>
        <p style="margin-top:8px">Seluruh sesi aktif akun ini diakhiri dan pengguna wajib mengganti kata sandi saat login berikutnya.</p>
      </div>`,
      input: 'text',
      inputLabel: 'Ketik email akun tujuan untuk konfirmasi',
      inputPlaceholder: user.email,
      showCancelButton: true,
      confirmButtonText: 'Reset ke default',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#dc2626',
      focusCancel: true,
      preConfirm: (value) => {
        if ((value ?? '').trim().toLowerCase() !== user.email.toLowerCase()) {
          Swal.showValidationMessage('Email konfirmasi tidak sesuai.')
          return false
        }
        return value
      },
    })

    if (!result.isConfirmed) return

    try {
      const response = await api.post(`/users/${user.id}/reset-default`, { confirm_email: user.email })
      toast.success(
        response.message ?? `Kata sandi ${user.name} direset ke default.`,
        'Reset berhasil',
      )
      if (target?.id === user.id) target = null
      load()
    } catch (error) {
      toast.error(error.message ?? 'Gagal mereset kata sandi.', 'Reset gagal')
    }
  }

  async function resetAllDefault() {
    const result = await Swal.fire({
      title: 'Reset SEMUA akun ke kata sandi default?',
      html: `<div style="text-align:left;font-size:13px;line-height:1.6">
        <p>Seluruh akun akan direset ke <b>${DEFAULT_PASSWORD}</b>, kecuali akun Anda sendiri agar tidak terkunci.</p>
        <p style="margin-top:8px">Setiap pengguna wajib mengganti kata sandi saat login berikutnya. Tindakan ini dicatat pada audit log.</p>
        <p style="margin-top:8px;color:#b91c1c"><b>Tindakan ini tidak dapat dibatalkan.</b></p>
      </div>`,
      input: 'text',
      inputLabel: 'Ketik RESET untuk mengonfirmasi',
      inputPlaceholder: 'RESET',
      showCancelButton: true,
      confirmButtonText: 'Reset semua akun',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#dc2626',
      focusCancel: true,
      preConfirm: (value) => {
        if ((value ?? '').trim().toUpperCase() !== 'RESET') {
          Swal.showValidationMessage('Ketik RESET (huruf kapital) untuk melanjutkan.')
          return false
        }
        return value
      },
    })

    if (!result.isConfirmed) return

    try {
      const response = await api.post('/users/reset-default', { confirmation: 'RESET' })
      const data = response.data ?? {}
      toast.success(
        `${formatNumber(data.accounts_reset ?? 0)} akun direset ke kata sandi default. Akun Anda (${data.excluded_account ?? auth.user?.email}) tidak diubah.`,
        'Reset massal selesai',
      )
      target = null
      load()
    } catch (error) {
      toast.error(error.message ?? 'Gagal mereset massal.', 'Reset gagal')
    }
  }
</script>

<PageHeader
  eyebrow="Administrasi sistem"
  title="Reset Password Pengguna"
  subtitle="Reset akun ke kata sandi default atau tetapkan kata sandi baru. Menu ini hanya tersedia untuk administrator."
/>

<div class="mb-4 flex flex-wrap items-start justify-between gap-3 rounded-2xl border border-rose-100 bg-rose-50/70 px-4 py-3.5">
  <div class="flex items-start gap-3 text-xs leading-relaxed text-rose-900">
    <ShieldAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
    <p>
      Kata sandi default adalah <b>{DEFAULT_PASSWORD}</b> (disimpan sebagai hash). Pengguna yang
      direset <b>wajib mengganti kata sandi</b> saat login berikutnya sebelum dapat mengakses menu lain.
    </p>
  </div>
  <Button variant="danger-soft" size="sm" onclick={resetAllDefault}>
    <RotateCcw class="size-3.5" aria-hidden="true" /> Reset semua ke default
  </Button>
</div>

<div class="grid gap-4 xl:grid-cols-[1.4fr_1fr]">
  <section class="surface-card overflow-hidden">
    <div class="border-b border-line px-4 py-4 sm:px-5">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="w-full sm:max-w-sm">
          <Input
            placeholder="Cari nama atau email…"
            icon={Search}
            bind:value={q}
            oninput={handleSearchInput}
            aria-label="Cari pengguna"
          />
        </div>
        <p class="text-xs text-muted">
          {#if meta}
            {formatNumber(meta.total)} pengguna terdaftar
          {:else}
            Memuat data…
          {/if}
        </p>
      </div>
    </div>

    {#if loading}
      <div class="overflow-x-auto">
        <table class="w-full min-w-[560px]">
          <thead class="table-head">
            <tr>
              <th class="px-5 py-3">Pengguna</th>
              <th class="px-4 py-3">Role</th>
              <th class="px-5 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <TableSkeleton rows={5} columns={3} />
          </tbody>
        </table>
      </div>
    {:else if error}
      <ErrorState message={error} onretry={load} />
    {:else if items.length === 0}
      <EmptyState
        icon={Users}
        title={q.trim() ? 'Tidak ada hasil' : 'Belum ada pengguna'}
        description={q.trim()
          ? 'Tidak ada pengguna yang cocok dengan pencarian Anda.'
          : 'Tambahkan akun pengguna terlebih dahulu melalui menu Pengguna.'}
      />
    {:else}
      <div class="overflow-x-auto">
        <table class="w-full min-w-[560px]">
          <thead class="table-head">
            <tr>
              <th class="px-5 py-3">Pengguna</th>
              <th class="px-4 py-3">Role</th>
              <th class="px-5 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            {#each items as user (user.id)}
              <tr
                class="transition {target?.id === user.id
                  ? 'bg-primary-50/60'
                  : 'hover:bg-canvas/40'}"
              >
                <td class="table-cell px-5">
                  <div class="flex items-center gap-3">
                    <span
                      class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-xs font-extrabold text-primary"
                    >
                      {initials(user.name)}
                    </span>
                    <div class="min-w-0">
                      <p class="flex items-center gap-2 font-semibold text-ink">
                        <span class="truncate">{user.name}</span>
                        {#if user.id === auth.user?.id}
                          <span class="chip bg-secondary-100 text-primary">Akun Anda</span>
                        {/if}
                      </p>
                      <p class="truncate text-[11px] text-muted">{user.email}</p>
                    </div>
                  </div>
                </td>
                <td class="table-cell px-4">
                  <div class="flex flex-wrap gap-1.5">
                    {#each user.roles ?? [] as role}
                      <span class="chip {roleTone(role)}">{role}</span>
                    {/each}
                  </div>
                </td>
                <td class="table-cell px-5 text-right">
                  <div class="flex items-center justify-end gap-1.5">
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-lg px-2 py-1.5 text-[11px] font-bold text-danger transition hover:bg-red-50"
                      aria-label={`Reset ${user.name} ke kata sandi default`}
                      title="Reset ke kata sandi default"
                      onclick={() => resetDefault(user)}
                    >
                      <RotateCcw class="size-3.5" aria-hidden="true" /> Default
                    </button>
                    <button
                      type="button"
                      class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-[11px] font-bold transition {target?.id ===
                      user.id
                        ? 'bg-primary text-white'
                        : 'border border-line bg-white text-muted hover:border-primary/30 hover:text-primary'}"
                      aria-label={`Pilih akun ${user.name} untuk direset`}
                      onclick={() => selectUser(user)}
                    >
                      <KeyRound class="size-3.5" aria-hidden="true" />
                      {target?.id === user.id ? 'Dipilih' : 'Pilih'}
                    </button>
                  </div>
                </td>
              </tr>
            {/each}
          </tbody>
        </table>
      </div>

      <Pagination {meta} onpage={goToPage} />
    {/if}
  </section>

  <section class="surface-card h-fit p-5 sm:p-6">
    {#if !target}
      <EmptyState
        icon={UserCheck}
        title="Pilih akun terlebih dahulu"
        description="Klik tombol Pilih pada daftar pengguna untuk menampilkan formulir reset kata sandi."
      />
    {:else}
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <p class="text-[11px] font-bold tracking-wide text-muted uppercase">Akun tujuan</p>
          <p class="mt-1 truncate text-sm font-bold text-ink">{target.name}</p>
          <p class="truncate text-xs text-muted">{target.email}</p>
          <div class="mt-2 flex flex-wrap gap-1.5">
            {#each target.roles ?? [] as role}
              <span class="chip {roleTone(role)}">{role}</span>
            {/each}
          </div>
        </div>
        <button
          type="button"
          class="icon-button"
          aria-label="Batalkan pilihan akun"
          title="Batalkan pilihan"
          onclick={clearSelection}
        >
          <X class="size-4" aria-hidden="true" />
        </button>
      </div>

      <div class="mt-4">
        {#key target.id}
          <ResetPasswordForm user={target} oncancel={clearSelection} />
        {/key}
      </div>

      <div class="mt-4 rounded-xl border border-rose-100 bg-rose-50/60 p-3.5">
        <p class="text-xs font-bold text-rose-900">Reset cepat ke kata sandi default</p>
        <p class="mt-1 text-[11px] leading-relaxed text-rose-800">
          Akun direset ke {DEFAULT_PASSWORD} dan pengguna wajib menggantinya saat login berikutnya.
        </p>
        <Button
          variant="danger-soft"
          size="sm"
          class="mt-2.5"
          disabled={target.id === auth.user?.id}
          onclick={() => resetDefault(target)}
        >
          <RotateCcw class="size-3.5" aria-hidden="true" /> Reset {target.name} ke default
        </Button>
        {#if target.id === auth.user?.id}
          <p class="mt-1.5 text-[11px] font-semibold text-rose-900">
            Akun Anda sendiri tidak dapat direset dari menu ini. Gunakan Ubah Password.
          </p>
        {/if}
      </div>
    {/if}
  </section>
</div>

<div
  class="mt-4 flex items-start gap-3 rounded-2xl border border-line bg-canvas/50 px-4 py-3 text-[11px] leading-relaxed text-muted"
>
  <AlertTriangle class="mt-0.5 size-4 shrink-0 text-amber-600" aria-hidden="true" />
  <p>
    Setiap reset kata sandi dicatat pada audit log dan dibatasi 10 permintaan per menit. Reset massal
    tidak mengubah akun Anda sendiri agar Anda tidak terkunci. Untuk akun sendiri, gunakan menu
    <span class="font-semibold text-ink">Ubah Password</span>.
  </p>
</div>
