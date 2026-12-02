<script>
  import { onMount } from 'svelte'
  import { Plus, Pencil, Search, Info } from 'lucide-svelte'
  import Button from '../../components/ui/Button.svelte'
  import EmptyState from '../../components/ui/EmptyState.svelte'
  import ErrorState from '../../components/ui/ErrorState.svelte'
  import Input from '../../components/ui/Input.svelte'
  import Modal from '../../components/ui/Modal.svelte'
  import NumberInput from '../../components/ui/NumberInput.svelte'
  import PageHeader from '../../components/ui/PageHeader.svelte'
  import Pagination from '../../components/ui/Pagination.svelte'
  import TableSkeleton from '../../components/ui/TableSkeleton.svelte'
  import { api, ApiError } from '../../api/client.js'
  import { auth } from '../../stores/auth.svelte.js'
  import { toast } from '../../stores/toast.svelte.js'
  import { router } from '../../router.svelte.js'
  import { fieldErrors } from '../../utils/format.js'

  let items = $state([])
  let meta = $state(null)
  let loading = $state(true)
  let error = $state('')
  let search = $state('')
  let page = $state(1)
  let formOpen = $state(false)
  let editing = $state(null)
  let saving = $state(false)
  let form = $state(emptyForm())
  let formErrors = $state({})
  let serverMessage = $state('')

  function emptyForm() {
    return {
      code: '', name: '', description: '', academic_year: '',
      period_start: '', period_end: '', registration_start: '', registration_end: '',
      quota: 0, reserve_count: 0, requires_verification: true,
    }
  }

  const statusLabel = {
    draft: 'Draft', configuration: 'Konfigurasi', ready_for_simulation: 'Siap Simulasi',
    simulation: 'Simulasi', approved: 'Disetujui', open_registration: 'Pendaftaran Dibuka',
    registration_closed: 'Pendaftaran Ditutup', administrative_verification: 'Verifikasi Administrasi',
    assessment: 'Penilaian', ranking: 'Peringkat', committee_review: 'Review Komite',
    finalized: 'Final', published: 'Diterbitkan',
  }
  const statusTone = {
    draft: 'bg-slate-100 text-slate-600', configuration: 'bg-amber-50 text-amber-700',
    ready_for_simulation: 'bg-sky-50 text-sky-700', simulation: 'bg-sky-50 text-sky-700',
    approved: 'bg-emerald-50 text-emerald-700', open_registration: 'bg-teal-50 text-teal-700',
    registration_closed: 'bg-slate-100 text-slate-600', administrative_verification: 'bg-violet-50 text-violet-700',
    assessment: 'bg-violet-50 text-violet-700', ranking: 'bg-violet-50 text-violet-700',
    committee_review: 'bg-orange-50 text-orange-700', finalized: 'bg-emerald-100 text-emerald-800',
    published: 'bg-emerald-100 text-emerald-800',
  }

  async function load() {
    loading = true
    error = ''
    try {
      const res = await api.get('/schemes', { page, per_page: 10, search: search || undefined })
      items = res.data ?? []
      meta = res.meta ?? null
    } catch (e) {
      error = e instanceof ApiError ? e.message : 'Gagal memuat data.'
    } finally {
      loading = false
    }
  }

  onMount(load)
  $effect(() => { void search; void page; load() })

  function openCreate() {
    editing = null
    form = emptyForm()
    formErrors = {}
    serverMessage = ''
    formOpen = true
  }

  function openEdit(scheme) {
    editing = scheme
    form = {
      ...emptyForm(),
      ...scheme,
      quota: scheme.quota ?? 0,
      reserve_count: scheme.reserve_count ?? 0,
      period_start: scheme.period_start ?? '', period_end: scheme.period_end ?? '',
      registration_start: scheme.registration_start ?? '', registration_end: scheme.registration_end ?? '',
    }
    formErrors = {}
    serverMessage = ''
    formOpen = true
  }

  function validateForm() {
    const next = {}
    const code = String(form.code ?? '').trim()
    const name = String(form.name ?? '').trim()
    const year = String(form.academic_year ?? '').trim()

    if (!code) next.code = 'Kode skema wajib diisi.'
    else if (code.length > 30) next.code = 'Kode skema maksimal 30 karakter.'

    if (!name) next.name = 'Nama skema wajib diisi.'
    else if (name.length > 120) next.name = 'Nama skema maksimal 120 karakter.'

    if (!year) next.academic_year = 'Tahun akademik wajib diisi.'
    else if (year.length > 12) next.academic_year = 'Tahun akademik maksimal 12 karakter.'
    else if (!/^\d{4}\/\d{4}$/.test(year)) next.academic_year = 'Gunakan format Tahun Awal/Tahun Akhir, mis. 2025/2026.'

    if (form.period_start && form.period_end && form.period_end < form.period_start) {
      next.period_end = 'Akhir periode tidak boleh sebelum mulai periode.'
    }

    if (form.registration_start && form.registration_end && form.registration_end < form.registration_start) {
      next.registration_end = 'Tutup pendaftaran tidak boleh sebelum buka pendaftaran.'
    }

    const quota = Number(form.quota)
    if (form.quota === '' || form.quota === null || form.quota === undefined || Number.isNaN(quota) || quota < 0) {
      next.quota = 'Kuota harus berupa angka minimal 0.'
    }

    const reserve = Number(form.reserve_count)
    if (
      form.reserve_count === '' ||
      form.reserve_count === null ||
      form.reserve_count === undefined ||
      Number.isNaN(reserve) ||
      reserve < 0
    ) {
      next.reserve_count = 'Kuota cadangan harus berupa angka minimal 0.'
    }

    return next
  }

  async function save() {
    if (saving) return

    const next = validateForm()
    formErrors = next
    serverMessage = ''

    if (Object.keys(next).length > 0) {
      toast.error('Periksa kembali isian skema.', 'Validasi gagal')
      return
    }

    saving = true
    try {
      const payload = {
        ...form,
        code: String(form.code).trim(),
        name: String(form.name).trim(),
        academic_year: String(form.academic_year).trim(),
        description: form.description || null,
        period_start: form.period_start || null,
        period_end: form.period_end || null,
        registration_start: form.registration_start || null,
        registration_end: form.registration_end || null,
        quota: Number(form.quota),
        reserve_count: Number(form.reserve_count),
        requires_verification: Boolean(form.requires_verification),
      }

      if (editing) {
        await api.put(`/schemes/${editing.id}`, payload)
        toast.success('Skema beasiswa diperbarui.', 'Perubahan tersimpan')
      } else {
        await api.post('/schemes', payload)
        toast.success('Skema beasiswa berhasil dibuat.', 'Skema dibuat')
      }
      formOpen = false
      load()
    } catch (e) {
      if (e instanceof ApiError && e.errors && Object.keys(e.errors).length > 0) {
        formErrors = fieldErrors(e.errors)
        serverMessage = 'Periksa kembali data yang Anda isi.'
      } else {
        const message = e instanceof ApiError ? e.message : 'Gagal menyimpan.'
        serverMessage = message
        toast.error(message, 'Periksa kembali isian')
      }
    } finally {
      saving = false
    }
  }

  function hasAnalysis(scheme) {
    return ['assessment', 'ranking', 'committee_review', 'finalized', 'published'].includes(scheme.status)
  }

  const nextStatus = {
    draft: 'configuration', configuration: 'ready_for_simulation',
    ready_for_simulation: 'simulation', simulation: 'approved',
    approved: 'open_registration', open_registration: 'registration_closed',
    registration_closed: 'administrative_verification', administrative_verification: 'assessment',
    assessment: 'ranking', ranking: 'committee_review', committee_review: 'finalized',
    finalized: 'published',
  }

  async function advance(scheme) {
    const target = nextStatus[scheme.status]
    if (!target) return
    try {
      await api.post(`/schemes/${scheme.id}/transition`, { status: target })
      toast.success(`Status diubah ke "${statusLabel[target]}".`)
      load()
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Transisi status gagal.', 'Tidak dapat diproses')
    }
  }
</script>

<PageHeader
  eyebrow="Decision Support System"
  title="Skema Beasiswa"
  subtitle="Kelola skema seleksi, konfigurasi fuzzy, dan proses penilaian."
>
  {#if auth.can('scheme-create')}
    <Button onclick={openCreate}><Plus class="size-4" /> Skema Baru</Button>
  {/if}
</PageHeader>

<div class="mb-4 max-w-sm">
  <Input bind:value={search} placeholder="Cari nama atau kode skema…" icon={Search} />
</div>

{#if loading}
  <TableSkeleton rows={6} />
{:else if error}
  <ErrorState message={error} onretry={load} />
{:else if items.length === 0}
  <EmptyState title="Belum ada skema beasiswa" description="Buat skema pertama untuk mulai mengonfigurasi seleksi." />
{:else}
  <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    {#each items as scheme}
      <button
        type="button"
        class="group rounded-2xl border border-line bg-white p-5 text-left shadow-sm transition hover:border-primary/30 hover:shadow-soft"
        onclick={() => router.navigate(`/beasiswa/${scheme.id}`)}
      >
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="text-[11px] font-bold tracking-wider text-primary uppercase">{scheme.code}</p>
            <h3 class="mt-1 truncate text-base font-bold text-ink group-hover:text-primary">{scheme.name}</h3>
          </div>
          <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold {statusTone[scheme.status] ?? 'bg-slate-100 text-slate-600'}">
            {statusLabel[scheme.status] ?? scheme.status}
          </span>
        </div>

        <p class="mt-2 text-xs text-muted">TA {scheme.academic_year} · Kuota {scheme.quota} (+{scheme.reserve_count} cadangan)</p>

        <div class="mt-4 flex items-center justify-between border-t border-line pt-3 text-xs text-muted">
          <span>{scheme.applications_count ?? 0} pendaftar · {scheme.rules_count ?? 0} rule</span>
          <span class="flex items-center gap-3">
            {#if auth.can('scheme-edit')}
              <span
                role="button"
                tabindex="0"
                class="inline-flex items-center gap-1 font-semibold text-muted transition hover:text-primary"
                onclick={(e) => { e.stopPropagation(); openEdit(scheme) }}
                onkeydown={(e) => { if (e.key === 'Enter') { e.stopPropagation(); openEdit(scheme) } }}
              >
                <Pencil class="size-3" aria-hidden="true" /> Ubah
              </span>
            {/if}
            {#if nextStatus[scheme.status] && auth.can('scheme-edit')}
              <span
                role="button"
                tabindex="0"
                class="font-semibold text-primary hover:underline"
                onclick={(e) => { e.stopPropagation(); advance(scheme) }}
                onkeydown={(e) => { if (e.key === 'Enter') { e.stopPropagation(); advance(scheme) } }}
              >Lanjutkan →</span>
            {/if}
          </span>
        </div>
      </button>
    {/each}
  </div>

  {#if meta}
    <Pagination {meta} onpage={(p) => (page = p)} />
  {/if}
{/if}

<Modal open={formOpen} title={editing ? 'Ubah Skema' : 'Skema Beasiswa Baru'} size="lg" onclose={() => (formOpen = false)}>
  {#if serverMessage}
    <div class="mb-4 rounded-xl border border-amber-100 bg-amber-50 px-3.5 py-3 text-xs font-medium text-amber-800" role="alert">
      {serverMessage}
    </div>
  {/if}

  {#if editing && hasAnalysis(editing)}
    <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-sky-100 bg-sky-50 px-3.5 py-3 text-xs text-sky-800" role="note">
      <Info class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
      <span>
        Skema ini sudah memiliki proses seleksi. Perubahan di sini hanya memengaruhi proses berikutnya —
        hasil assessment, peringkat, dan keputusan yang sudah tersimpan tetap utuh dan tidak dihitung ulang otomatis.
      </span>
    </div>
  {/if}

  <div class="grid gap-4 sm:grid-cols-2">
    <Input label="Kode" bind:value={form.code} error={formErrors.code ?? ''} required placeholder="mis. PRESTASI" maxlength="30" />
    <Input label="Tahun Akademik" bind:value={form.academic_year} error={formErrors.academic_year ?? ''} required placeholder="2025/2026" maxlength="12" />
    <div class="sm:col-span-2">
      <Input label="Nama Skema" bind:value={form.name} error={formErrors.name ?? ''} required maxlength="120" />
    </div>
    <div class="sm:col-span-2">
      <label class="field-label" for="scheme-description">Deskripsi</label>
      <textarea id="scheme-description" bind:value={form.description} rows="2" class="field-input"></textarea>
    </div>
    <Input label="Mulai Periode" type="date" bind:value={form.period_start} error={formErrors.period_start ?? ''} />
    <Input label="Akhir Periode" type="date" bind:value={form.period_end} error={formErrors.period_end ?? ''} />
    <Input label="Buka Pendaftaran" type="date" bind:value={form.registration_start} error={formErrors.registration_start ?? ''} />
    <Input label="Tutup Pendaftaran" type="date" bind:value={form.registration_end} error={formErrors.registration_end ?? ''} />
    <NumberInput label="Kuota" bind:value={form.quota} error={formErrors.quota ?? ''} hint="Jumlah penerima beasiswa utama." />
    <NumberInput label="Kuota Cadangan" bind:value={form.reserve_count} error={formErrors.reserve_count ?? ''} hint="Penerima cadangan bila ada pengunduran diri." />
    <label class="flex items-center gap-2 text-sm text-ink sm:col-span-2">
      <input type="checkbox" bind:checked={form.requires_verification} class="size-4 accent-primary" />
      Wajib verifikasi administrasi sebelum penilaian
    </label>
  </div>
  <svelte:fragment slot="footer">
    <Button variant="outline" onclick={() => (formOpen = false)} disabled={saving}>Batal</Button>
    <Button loading={saving} onclick={save} disabled={saving}>{editing ? 'Simpan' : 'Buat Skema'}</Button>
  </svelte:fragment>
</Modal>
