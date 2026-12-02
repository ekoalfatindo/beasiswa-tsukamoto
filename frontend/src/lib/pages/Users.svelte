<script>
  import { onMount } from 'svelte'
  import Swal from 'sweetalert2'
  import {
    Eye,
    EyeOff,
    KeyRound,
    Pencil,
    Search,
    ShieldCheck,
    Trash2,
    UserPlus,
    Users,
  } from 'lucide-svelte'
  import ResetPasswordForm from '../components/users/ResetPasswordForm.svelte'
  import Button from '../components/ui/Button.svelte'
  import EmptyState from '../components/ui/EmptyState.svelte'
  import ErrorState from '../components/ui/ErrorState.svelte'
  import Input from '../components/ui/Input.svelte'
  import Modal from '../components/ui/Modal.svelte'
  import PageHeader from '../components/ui/PageHeader.svelte'
  import Pagination from '../components/ui/Pagination.svelte'
  import TableSkeleton from '../components/ui/TableSkeleton.svelte'
  import { api } from '../api/client.js'
  import { auth } from '../stores/auth.svelte.js'
  import { toast } from '../stores/toast.svelte.js'
  import { fieldErrors, formatDate, formatNumber, initials } from '../utils/format.js'

  let items = $state([])
  let meta = $state(null)
  let loading = $state(true)
  let error = $state('')
  let q = $state('')
  let page = $state(1)
  const perPage = 10
  let searchTimer = null

  let roles = $state([])
  let rolesLoading = $state(false)
  let rolesError = $state('')
  let rolesLoaded = false

  let formOpen = $state(false)
  let editing = $state(null)
  let saving = $state(false)
  let showPassword = $state(false)
  let form = $state({ name: '', email: '', password: '', roles: [] })
  let formErrors = $state({})
  let formError = $state('')

  let deletingId = $state(null)

  let resetOpen = $state(false)
  let resetTarget = $state(null)

  const isEditing = $derived(Boolean(editing))
  const isSelf = $derived(Boolean(editing && editing.id === auth.user?.id))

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

  function reloadFromFirstPage() {
    page = 1
    load()
  }

  function handleSearchInput() {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(reloadFromFirstPage, 350)
  }

  function goToPage(nextPage) {
    if (nextPage === page) return
    page = nextPage
    load()
  }

  async function ensureRoles() {
    if (rolesLoaded || rolesLoading) return

    rolesLoading = true
    rolesError = ''

    try {
      const response = await api.get('/roles')
      roles = response.data
      rolesLoaded = true
    } catch (requestError) {
      rolesError = requestError.message
    } finally {
      rolesLoading = false
    }
  }

  function resetForm() {
    form = { name: '', email: '', password: '', roles: [] }
    formErrors = {}
    formError = ''
    showPassword = false
  }

  function openCreate() {
    editing = null
    resetForm()
    formOpen = true
    ensureRoles()
  }

  function openEdit(user) {
    editing = user
    resetForm()
    form = {
      name: user.name,
      email: user.email,
      password: '',
      roles: [...(user.roles ?? [])],
    }
    formOpen = true
    ensureRoles()
  }

  function closeForm() {
    if (saving) return
    formOpen = false
  }

  async function submitForm() {
    saving = true
    formErrors = {}
    formError = ''

    const payload = {
      name: form.name.trim(),
      email: form.email.trim(),
      roles: form.roles,
    }

    if (!isEditing) {
      payload.password = form.password
    } else if (form.password) {
      payload.password = form.password
    }

    try {
      if (isEditing) {
        await api.put(`/users/${editing.id}`, payload)
        toast.success('Data pengguna berhasil diperbarui.')
        await auth.bootstrap()
      } else {
        await api.post('/users', payload)
        toast.success('Pengguna baru berhasil ditambahkan.')
      }

      formOpen = false
      await load()
    } catch (requestError) {
      formErrors = fieldErrors(requestError.errors)
      formError = Object.keys(formErrors).length ? '' : requestError.message
    } finally {
      saving = false
    }
  }

  async function confirmDelete(user) {
    const result = await Swal.fire({
      title: 'Hapus pengguna?',
      text: `Akun ${user.name} tidak akan dapat mengakses sistem lagi.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Ya, hapus',
      cancelButtonText: 'Batal',
      reverseButtons: true,
      confirmButtonColor: '#dc2626',
    })

    if (!result.isConfirmed) return

    deletingId = user.id

    try {
      await api.delete(`/users/${user.id}`)
      toast.success('Pengguna berhasil dihapus.')
      clearTimeout(searchTimer)
      q = ''
      page = 1
      await load()
    } catch (requestError) {
      const detail = Object.values(fieldErrors(requestError.errors))[0]
      toast.error(detail ?? requestError.message)
    } finally {
      deletingId = null
    }
  }

  function openReset(user) {
    resetTarget = user
    resetOpen = true
  }

  function closeReset() {
    resetOpen = false
  }

  function roleTone(name) {
    if (name === 'Admin') return 'bg-primary text-white'
    return 'bg-secondary-100 text-primary'
  }
</script>

<PageHeader
  eyebrow="Administrasi"
  title="Manajemen Pengguna"
  subtitle="Kelola akun pengguna beserta peran dan hak aksesnya."
>
  {#if auth.can('user-create')}
    <Button onclick={openCreate}>
      <UserPlus class="size-4" aria-hidden="true" />
      Tambah pengguna
    </Button>
  {/if}
</PageHeader>

<div class="surface-card mb-4 p-4">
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

<div class="surface-card overflow-hidden">
  {#if loading}
    <div class="overflow-x-auto">
      <table class="w-full min-w-[760px]">
        <thead class="table-head">
          <tr>
            <th class="px-5 py-3 sm:px-6">Pengguna</th>
            <th class="px-4 py-3">Role</th>
            <th class="hidden px-4 py-3 sm:table-cell">Jumlah izin</th>
            <th class="hidden px-4 py-3 lg:table-cell">Dibuat</th>
            <th class="px-5 py-3 text-right sm:px-6">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <TableSkeleton rows={6} columns={5} />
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
        : 'Tambahkan akun pengguna pertama untuk mengakses sistem.'}
    >
      {#if q.trim()}
        <Button
          variant="outline"
          onclick={() => {
            clearTimeout(searchTimer)
            q = ''
            reloadFromFirstPage()
          }}
        >
          Hapus pencarian
        </Button>
      {:else if auth.can('user-create')}
        <Button onclick={openCreate}>
          <UserPlus class="size-4" aria-hidden="true" />
          Tambah pengguna
        </Button>
      {/if}
    </EmptyState>
  {:else}
    <div class="overflow-x-auto">
      <table class="w-full min-w-[760px]">
        <thead class="table-head">
          <tr>
            <th class="px-5 py-3 sm:px-6">Pengguna</th>
            <th class="px-4 py-3">Role</th>
            <th class="hidden px-4 py-3 sm:table-cell">Jumlah izin</th>
            <th class="hidden px-4 py-3 lg:table-cell">Dibuat</th>
            <th class="px-5 py-3 text-right sm:px-6">Aksi</th>
          </tr>
        </thead>
        <tbody>
          {#each items as user (user.id)}
            <tr class="transition hover:bg-canvas/40">
              <td class="table-cell px-5 sm:px-6">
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
              <td class="table-cell hidden px-4 text-muted sm:table-cell">
                {formatNumber(user.permissions?.length ?? 0)} izin
              </td>
              <td class="table-cell hidden px-4 text-xs text-muted lg:table-cell">
                {formatDate(user.created_at)}
              </td>
              <td class="table-cell px-5 text-right sm:px-6">
                <div class="flex items-center justify-end gap-1.5">
                  {#if auth.can('user-reset-password')}
                    <button
                      type="button"
                      class="icon-button hover:border-amber-200 hover:bg-amber-50 hover:text-amber-700"
                      aria-label={`Reset kata sandi ${user.name}`}
                      title="Reset kata sandi"
                      onclick={() => openReset(user)}
                    >
                      <KeyRound class="size-4" aria-hidden="true" />
                    </button>
                  {/if}

                  {#if auth.can('user-edit')}
                    <button
                      type="button"
                      class="icon-button"
                      aria-label={`Ubah ${user.name}`}
                      title="Ubah"
                      onclick={() => openEdit(user)}
                    >
                      <Pencil class="size-4" aria-hidden="true" />
                    </button>
                  {/if}

                  {#if auth.can('user-delete') && user.id !== auth.user?.id}
                    <button
                      type="button"
                      class="icon-button hover:border-danger/30 hover:bg-red-50 hover:text-danger"
                      aria-label={`Hapus ${user.name}`}
                      title="Hapus"
                      disabled={deletingId === user.id}
                      onclick={() => confirmDelete(user)}
                    >
                      <Trash2 class="size-4" aria-hidden="true" />
                    </button>
                  {/if}
                </div>
              </td>
            </tr>
          {/each}
        </tbody>
      </table>
    </div>

    <Pagination {meta} onpage={goToPage} />
  {/if}
</div>

<Modal
  open={formOpen}
  title={isEditing ? 'Ubah pengguna' : 'Tambah pengguna'}
  description={isEditing
    ? 'Perbarui identitas, role, atau kata sandi pengguna.'
    : 'Buat akun baru dan tentukan role yang sesuai.'}
  size="md"
  onclose={closeForm}
>
  {#if formError}
    <div class="mb-4 rounded-xl border border-rose-100 bg-rose-50 px-3.5 py-3 text-xs text-rose-700">
      {formError}
    </div>
  {/if}

  <form id="user-form" class="space-y-4" onsubmit={(event) => event.preventDefault()}>
    <Input
      label="Nama lengkap"
      placeholder="Nama pengguna"
      bind:value={form.name}
      error={formErrors.name}
      required
      autocomplete="name"
    />

    <Input
      label="Email"
      type="email"
      placeholder="nama@instansi.ac.id"
      bind:value={form.email}
      error={formErrors.email}
      required
      autocomplete="email"
    />

    <Input
      label={isEditing ? 'Kata sandi baru' : 'Kata sandi'}
      type={showPassword ? 'text' : 'password'}
      placeholder={isEditing ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter'}
      bind:value={form.password}
      error={formErrors.password}
      hint={isEditing ? 'Isi hanya jika ingin mengganti kata sandi.' : 'Minimal 8 karakter.'}
      required={!isEditing}
      autocomplete="new-password"
    >
      {#snippet trailing()}
        <button
          type="button"
          class="rounded-lg p-1.5 text-muted transition hover:bg-canvas hover:text-ink"
          aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
          onclick={() => (showPassword = !showPassword)}
        >
          {#if showPassword}
            <EyeOff class="size-4" aria-hidden="true" />
          {:else}
            <Eye class="size-4" aria-hidden="true" />
          {/if}
        </button>
      {/snippet}
    </Input>

    <fieldset>
      <legend class="field-label">Role</legend>

      {#if rolesLoading}
        <div class="mt-2 space-y-2">
          {#each Array.from({ length: 2 }) as _}
            <div class="h-11 animate-pulse rounded-xl bg-canvas"></div>
          {/each}
        </div>
      {:else if rolesError}
        <div
          class="mt-2 flex items-center justify-between gap-3 rounded-xl border border-amber-100 bg-amber-50 px-3.5 py-3 text-xs text-amber-800"
        >
          <span>{rolesError}</span>
          <button
            type="button"
            class="font-bold text-amber-900 underline"
            onclick={() => {
              rolesLoaded = false
              ensureRoles()
            }}
          >
            Coba lagi
          </button>
        </div>
      {:else}
        <div class="mt-2 grid gap-2">
          {#each roles as role}
            <label
              class="flex cursor-pointer items-center gap-3 rounded-xl border border-line bg-white px-3.5 py-2.5 transition hover:border-primary/30 has-[:checked]:border-primary/40 has-[:checked]:bg-primary-50/50"
            >
              <input
                type="checkbox"
                class="size-4 rounded border-line text-primary accent-teal-700"
                value={role.name}
                bind:group={form.roles}
              />
              <span class="flex min-w-0 flex-1 items-center gap-2">
                <span class="text-sm font-semibold text-ink">{role.name}</span>
                {#if role.name === 'Admin'}
                  <ShieldCheck class="size-3.5 text-primary" aria-hidden="true" />
                {/if}
              </span>
              <span class="text-[11px] text-muted">
                {formatNumber(role.permissions?.length ?? 0)} izin
              </span>
            </label>
          {/each}
        </div>
        {#if formErrors.roles}
          <span class="mt-1.5 block text-xs font-medium text-danger">{formErrors.roles}</span>
        {/if}
      {/if}
    </fieldset>

    {#if isSelf && isEditing}
      <p class="flex items-start gap-2 rounded-xl bg-canvas/70 px-3.5 py-3 text-[11px] leading-relaxed text-muted">
        <KeyRound class="mt-0.5 size-3.5 shrink-0 text-primary" aria-hidden="true" />
        Anda sedang mengubah akun sendiri. Menghapus role Admin dari akun ini tidak diperbolehkan
        bila Anda satu-satunya administrator.
      </p>
    {/if}
  </form>

  {#snippet footer()}
    <Button variant="ghost" onclick={closeForm} disabled={saving}>Batal</Button>
    <Button loading={saving} onclick={submitForm}>
      {isEditing ? 'Simpan perubahan' : 'Tambah pengguna'}
    </Button>
  {/snippet}
</Modal>

<Modal
  open={resetOpen}
  title="Reset kata sandi"
  description="Tinjau akun tujuan, lalu tetapkan kata sandi baru untuk pengguna tersebut."
  size="md"
  onclose={closeReset}
>
  {#if resetTarget}
    <div class="mb-4 grid gap-1 rounded-xl bg-canvas/70 px-3.5 py-3">
      <p class="text-[11px] font-bold tracking-wide text-muted uppercase">Akun tujuan</p>
      <p class="text-sm font-semibold text-ink">{resetTarget.name}</p>
      <p class="text-xs text-muted">{resetTarget.email}</p>
    </div>

    {#key resetTarget.id}
      <ResetPasswordForm
        user={resetTarget}
        onsuccess={() => (resetOpen = false)}
        oncancel={closeReset}
      />
    {/key}
  {/if}
</Modal>