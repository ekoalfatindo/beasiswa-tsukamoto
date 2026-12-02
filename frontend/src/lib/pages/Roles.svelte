<script>
  import { onMount } from 'svelte'
  import Swal from 'sweetalert2'
  import {
    KeyRound,
    Lock,
    Pencil,
    Plus,
    Shield,
    ShieldCheck,
    Trash2,
    Users,
  } from 'lucide-svelte'
  import Button from '../components/ui/Button.svelte'
  import EmptyState from '../components/ui/EmptyState.svelte'
  import ErrorState from '../components/ui/ErrorState.svelte'
  import Input from '../components/ui/Input.svelte'
  import Modal from '../components/ui/Modal.svelte'
  import PageHeader from '../components/ui/PageHeader.svelte'
  import { api } from '../api/client.js'
  import { auth } from '../stores/auth.svelte.js'
  import { toast } from '../stores/toast.svelte.js'
  import { PERMISSION_GROUPS } from '../constants.js'
  import { fieldErrors, formatNumber } from '../utils/format.js'

  let roles = $state([])
  let loading = $state(true)
  let error = $state('')

  let formOpen = $state(false)
  let editing = $state(null)
  let saving = $state(false)
  let form = $state({ name: '', permissions: [] })
  let formErrors = $state({})
  let formError = $state('')

  const isEditing = $derived(Boolean(editing))
  const isProtected = $derived(isEditing && editing.name.toLowerCase() === 'admin')

  onMount(load)

  async function load() {
    loading = true
    error = ''

    try {
      const response = await api.get('/roles')
      roles = response.data
    } catch (requestError) {
      error = requestError.message
    } finally {
      loading = false
    }
  }

  function permissionLabel(name) {
    for (const group of PERMISSION_GROUPS) {
      const found = group.permissions.find((permission) => permission.name === name)
      if (found) return found.label
    }

    return name
  }

  function resetForm() {
    form = { name: '', permissions: [] }
    formErrors = {}
    formError = ''
  }

  function openCreate() {
    editing = null
    resetForm()
    formOpen = true
  }

  function openEdit(role) {
    editing = role
    resetForm()
    form = { name: role.name, permissions: [...(role.permissions ?? [])] }
    formOpen = true
  }

  function closeForm() {
    if (saving) return
    formOpen = false
  }

  function groupFullySelected(group) {
    return group.permissions.every((permission) => form.permissions.includes(permission.name))
  }

  function groupPartiallySelected(group) {
    const selected = group.permissions.filter((permission) =>
      form.permissions.includes(permission.name),
    ).length
    return selected > 0 && selected < group.permissions.length
  }

  function toggleGroup(group) {
    const names = group.permissions.map((permission) => permission.name)

    if (groupFullySelected(group)) {
      form.permissions = form.permissions.filter((name) => !names.includes(name))
    } else {
      form.permissions = [...new Set([...form.permissions, ...names])]
    }
  }

  async function submitForm() {
    saving = true
    formErrors = {}
    formError = ''

    const payload = {
      name: form.name.trim(),
      permissions: form.permissions,
    }

    try {
      if (isEditing) {
        await api.put(`/roles/${editing.id}`, payload)
        toast.success('Role berhasil diperbarui.')
      } else {
        await api.post('/roles', payload)
        toast.success('Role baru berhasil ditambahkan.')
      }

      formOpen = false
      await auth.bootstrap()
      await load()
    } catch (requestError) {
      formErrors = fieldErrors(requestError.errors)
      formError = Object.keys(formErrors).length ? '' : requestError.message
    } finally {
      saving = false
    }
  }

  async function confirmDelete(role) {
    const result = await Swal.fire({
      title: 'Hapus role?',
      text:
        role.users_count > 0
          ? `Role ${role.name} masih digunakan oleh ${role.users_count} pengguna dan tidak dapat dihapus.`
          : `Role ${role.name} akan dihapus permanen.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Ya, hapus',
      cancelButtonText: 'Batal',
      reverseButtons: true,
      confirmButtonColor: '#dc2626',
    })

    if (!result.isConfirmed) return

    try {
      await api.delete(`/roles/${role.id}`)
      toast.success('Role berhasil dihapus.')
      await load()
    } catch (requestError) {
      const detail = Object.values(fieldErrors(requestError.errors))[0]
      toast.error(detail ?? requestError.message)
    }
  }
</script>

<PageHeader
  eyebrow="Administrasi"
  title="Role & Hak Akses"
  subtitle="Atur kelompok izin yang menentukan fitur yang dapat diakses setiap pengguna."
>
  {#if auth.can('role-create')}
    <Button onclick={openCreate}>
      <Plus class="size-4" aria-hidden="true" />
      Tambah role
    </Button>
  {/if}
</PageHeader>

<div class="mb-4 flex items-start gap-3 rounded-2xl border border-secondary-100 bg-white/70 p-4">
  <span
    class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary"
  >
    <KeyRound class="size-4" aria-hidden="true" />
  </span>
  <p class="text-xs leading-relaxed text-muted">
    Hak akses selalu diverifikasi di backend. Role
    <span class="font-semibold text-ink">Admin</span> dilindungi dan tidak dapat diubah atau dihapus.
    Role yang masih dipakai pengguna juga tidak dapat dihapus.
  </p>
</div>

{#if loading}
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    {#each Array.from({ length: 3 }) as _}
      <div class="surface-card h-52 animate-pulse bg-canvas/50"></div>
    {/each}
  </div>
{:else if error}
  <div class="surface-card">
    <ErrorState message={error} onretry={load} />
  </div>
{:else if roles.length === 0}
  <div class="surface-card">
    <EmptyState
      icon={Shield}
      title="Belum ada role"
      description="Tambahkan role untuk mulai mengatur hak akses pengguna."
    >
      {#if auth.can('role-create')}
        <Button onclick={openCreate}>
          <Plus class="size-4" aria-hidden="true" />
          Tambah role
        </Button>
      {/if}
    </EmptyState>
  </div>
{:else}
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    {#each roles as role (role.id)}
      {@const admin = role.name.toLowerCase() === 'admin'}
      <article class="surface-card flex flex-col p-5">
        <div class="flex items-start justify-between gap-3">
          <div class="flex min-w-0 items-center gap-3">
            <span
              class="flex size-11 shrink-0 items-center justify-center rounded-2xl {admin
                ? 'bg-primary text-white'
                : 'bg-primary-50 text-primary'}"
            >
              {#if admin}
                <ShieldCheck class="size-5" aria-hidden="true" />
              {:else}
                <Shield class="size-5" aria-hidden="true" />
              {/if}
            </span>
            <div class="min-w-0">
              <h2 class="truncate text-base font-bold text-ink">{role.name}</h2>
              <p class="text-[11px] text-muted">
                {admin ? 'Role sistem · dilindungi' : 'Role kustom'}
              </p>
            </div>
          </div>

          {#if admin}
            <span class="chip bg-primary-50 text-primary">
              <Lock class="size-3" aria-hidden="true" />
              Terkunci
            </span>
          {/if}
        </div>

        <div class="mt-4 grid grid-cols-2 gap-2">
          <div class="rounded-xl border border-line bg-canvas/50 px-3 py-2.5">
            <p class="flex items-center gap-1.5 text-[10px] font-bold tracking-wide text-muted uppercase">
              <Users class="size-3" aria-hidden="true" />
              Pengguna
            </p>
            <p class="mt-1 text-lg font-extrabold text-ink">{formatNumber(role.users_count ?? 0)}</p>
          </div>
          <div class="rounded-xl border border-line bg-canvas/50 px-3 py-2.5">
            <p
              class="flex items-center gap-1.5 text-[10px] font-bold tracking-wide text-muted uppercase"
            >
              <KeyRound class="size-3" aria-hidden="true" />
              Izin
            </p>
            <p class="mt-1 text-lg font-extrabold text-ink">
              {formatNumber(role.permissions?.length ?? 0)}
            </p>
          </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-1.5">
          {#each (role.permissions ?? []).slice(0, 5) as permission}
            <span class="chip bg-secondary-100/70 text-primary">{permissionLabel(permission)}</span>
          {/each}
          {#if (role.permissions?.length ?? 0) > 5}
            <span class="chip bg-canvas text-muted">
              +{role.permissions.length - 5} lainnya
            </span>
          {/if}
          {#if (role.permissions?.length ?? 0) === 0}
            <span class="text-[11px] text-muted">Belum ada izin diberikan.</span>
          {/if}
        </div>

        {#if !admin && (auth.can('role-edit') || auth.can('role-delete'))}
          <div class="mt-auto flex items-center justify-end gap-2 border-t border-line/70 pt-4">
            {#if auth.can('role-edit')}
              <Button variant="ghost" size="sm" onclick={() => openEdit(role)}>
                <Pencil class="size-3.5" aria-hidden="true" />
                Ubah
              </Button>
            {/if}
            {#if auth.can('role-delete')}
              <Button variant="danger-soft" size="sm" onclick={() => confirmDelete(role)}>
                <Trash2 class="size-3.5" aria-hidden="true" />
                Hapus
              </Button>
            {/if}
          </div>
        {/if}
      </article>
    {/each}
  </div>
{/if}

<Modal
  open={formOpen}
  title={isEditing ? 'Ubah role' : 'Tambah role'}
  description={isEditing
    ? 'Sesuaikan nama dan izin yang melekat pada role ini.'
    : 'Tentukan nama role dan izin yang diberikan.'}
  size="lg"
  onclose={closeForm}
>
  {#if formError}
    <div class="mb-4 rounded-xl border border-rose-100 bg-rose-50 px-3.5 py-3 text-xs text-rose-700">
      {formError}
    </div>
  {/if}

  <form class="space-y-5" onsubmit={(event) => event.preventDefault()}>
    <Input
      label="Nama role"
      placeholder="Contoh: Operator"
      bind:value={form.name}
      error={formErrors.name}
      disabled={isProtected}
      hint={isProtected ? 'Nama role Admin dilindungi dan tidak dapat diubah.' : ''}
      required
    />

    <div>
      <div class="flex items-center justify-between gap-3">
        <p class="field-label mb-0">Izin akses</p>
        <p class="text-[11px] text-muted">{formatNumber(form.permissions.length)} izin dipilih</p>
      </div>

      {#if formErrors.permissions}
        <span class="mt-1.5 block text-xs font-medium text-danger">{formErrors.permissions}</span>
      {/if}

      <div class="mt-3 space-y-3">
        {#each PERMISSION_GROUPS as group}
          <fieldset class="rounded-2xl border border-line bg-white p-4">
            <div class="flex items-start justify-between gap-3">
              <legend class="text-sm font-bold text-ink">{group.label}</legend>
              <button
                type="button"
                class="text-[11px] font-bold text-primary hover:text-primary-700"
                onclick={() => toggleGroup(group)}
              >
                {groupFullySelected(group) ? 'Kosongkan' : 'Pilih semua'}
              </button>
            </div>

            <div class="mt-3 grid gap-2 sm:grid-cols-2">
              {#each group.permissions as permission}
                <label
                  class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-line px-3 py-2 transition hover:border-primary/30 has-[:checked]:border-primary/40 has-[:checked]:bg-primary-50/50"
                >
                  <input
                    type="checkbox"
                    class="size-4 rounded border-line text-primary accent-teal-700"
                    value={permission.name}
                    bind:group={form.permissions}
                  />
                  <span class="text-xs font-medium text-ink">{permission.label}</span>
                </label>
              {/each}
            </div>

            {#if groupPartiallySelected(group)}
              <p class="mt-2 text-[10px] font-semibold text-secondary">Sebagian izin dipilih</p>
            {/if}
          </fieldset>
        {/each}
      </div>
    </div>
  </form>

  {#snippet footer()}
    <Button variant="ghost" onclick={closeForm} disabled={saving}>Batal</Button>
    <Button loading={saving} onclick={submitForm}>
      {isEditing ? 'Simpan perubahan' : 'Tambah role'}
    </Button>
  {/snippet}
</Modal>