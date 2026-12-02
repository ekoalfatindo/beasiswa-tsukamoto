<script>
  import { onMount } from 'svelte'
  import {
    ArrowRight, Award, CircleCheck, Filter, GraduationCap, Search, Trophy, X,
  } from 'lucide-svelte'
  import Button from '../../components/ui/Button.svelte'
  import EmptyState from '../../components/ui/EmptyState.svelte'
  import ErrorState from '../../components/ui/ErrorState.svelte'
  import Input from '../../components/ui/Input.svelte'
  import PageHeader from '../../components/ui/PageHeader.svelte'
  import Pagination from '../../components/ui/Pagination.svelte'
  import Select from '../../components/ui/Select.svelte'
  import TableSkeleton from '../../components/ui/TableSkeleton.svelte'
  import { api, ApiError } from '../../api/client.js'
  import { auth } from '../../stores/auth.svelte.js'
  import { router } from '../../router.svelte.js'
  import { formatDate, formatScore } from '../../utils/format.js'

  // Mahasiswa (akun terhubung ke data mahasiswa) hanya melihat datanya sendiri.
  // Staf dengan izin application-list dapat melihat dan memfilter seluruh data.
  const studentMode = $derived(Boolean(auth.user?.mahasiswa_id) || auth.hasRole('Mahasiswa'))

  const appStatusLabel = {
    draft: 'Draft',
    submitted: 'Diajukan',
    under_verification: 'Dalam Verifikasi',
    revision_required: 'Perlu Revisi',
    approved: 'Terverifikasi',
    rejected: 'Ditolak',
  }

  const selectionTone = {
    recommended: 'bg-emerald-50 text-emerald-700',
    reserve: 'bg-amber-50 text-amber-700',
    not_recommended: 'bg-slate-100 text-slate-600',
    no_applicable_rule: 'bg-slate-100 text-slate-600',
  }

  // ---------- skema yang dibuka (khusus mahasiswa) ----------
  let schemes = $state([])
  let schemesLoading = $state(false)
  let schemesError = $state('')

  async function loadOpenSchemes() {
    schemesLoading = true
    schemesError = ''
    try {
      const res = await api.get('/my/scholarships')
      schemes = res.data?.schemes ?? []
    } catch (e) {
      schemesError = e instanceof ApiError ? e.message : 'Gagal memuat skema.'
    } finally {
      schemesLoading = false
    }
  }

  // ---------- hasil seleksi (mahasiswa & staf) ----------
  let results = $state([])
  let meta = $state(null)
  let resultsLoading = $state(true)
  let resultsError = $state('')
  let page = $state(1)
  let search = $state('')
  let schemeFilter = $state('')
  let mahasiswaFilter = $state('')
  let selectionFilter = $state('')

  let studentOptions = $state([])
  let schemeOptions = $state([])
  let optionsLoading = $state(false)

  const hasFilters = $derived(
    Boolean(search.trim() || schemeFilter || mahasiswaFilter || selectionFilter),
  )

  const selectionOptions = [
    { value: '', label: 'Semua status seleksi' },
    { value: 'recommended', label: 'Lolos' },
    { value: 'reserve', label: 'Cadangan' },
    { value: 'not_recommended', label: 'Tidak Lolos' },
    { value: 'no_applicable_rule', label: 'Tidak Ada Rule Aktif' },
  ]

  async function loadResults() {
    resultsLoading = true
    resultsError = ''
    try {
      const res = await api.get('/scholarship-results', {
        page,
        per_page: 10,
        q: search.trim() || undefined,
        scheme_id: studentMode ? undefined : schemeFilter || undefined,
        mahasiswa_id: studentMode ? undefined : mahasiswaFilter || undefined,
        selection: studentMode ? undefined : selectionFilter || undefined,
      })
      results = res.data ?? []
      meta = res.meta ?? null
    } catch (e) {
      resultsError = e instanceof ApiError ? e.message : 'Gagal memuat hasil seleksi.'
      results = []
      meta = null
    } finally {
      resultsLoading = false
    }
  }

  async function loadFilterOptions() {
    if (studentMode) return

    optionsLoading = true
    try {
      const [mahasiswaRes, schemeRes] = await Promise.all([
        api.get('/mahasiswas', { per_page: 100 }).catch(() => null),
        api.get('/schemes', { per_page: 100 }).catch(() => null),
      ])

      const seen = new Set()
      studentOptions = [
        { value: '', label: 'Semua Mahasiswa' },
        ...(mahasiswaRes?.data ?? [])
          .filter((m) => {
            if (seen.has(m.id)) return false
            seen.add(m.id)
            return true
          })
          .map((m) => ({ value: String(m.id), label: `${m.nama} — ${m.nim}` })),
      ]

      schemeOptions = [
        { value: '', label: 'Semua skema' },
        ...(schemeRes?.data ?? []).map((s) => ({
          value: String(s.id),
          label: `${s.code} — ${s.name}`,
        })),
      ]
    } finally {
      optionsLoading = false
    }
  }

  function resetPageAndReload() {
    if (page !== 1) page = 1
    else loadResults()
  }

  function clearFilters() {
    search = ''
    schemeFilter = ''
    mahasiswaFilter = ''
    selectionFilter = ''
    page = 1
  }

  onMount(() => {
    if (studentMode) loadOpenSchemes()
    loadFilterOptions()
    loadResults()
  })

  // Pencarian diketik → tunggu sebentar agar tidak membanjiri API.
  let searchTimer
  let lastSearch = ''
  $effect(() => {
    const term = search
    if (term === lastSearch) return
    lastSearch = term
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => resetPageAndReload(), 300)
  })
</script>

<PageHeader
  eyebrow={studentMode ? 'Portal Mahasiswa' : 'Portal Beasiswa'}
  title="Beasiswa Saya"
  subtitle={studentMode
    ? 'Ajukan beasiswa yang sedang dibuka dan pantau hasil seleksi Anda.'
    : 'Pantau data dan hasil seleksi beasiswa seluruh mahasiswa.'}
/>

{#if studentMode}
  <!-- Skema yang sedang dibuka -->
  <section class="mb-6">
    <div class="mb-3 flex items-center gap-2">
      <Award class="size-4 text-primary" aria-hidden="true" />
      <h2 class="text-sm font-bold text-ink">Program Beasiswa Dibuka</h2>
    </div>

    {#if schemesLoading}
      <div class="grid gap-4 md:grid-cols-2">
        <div class="surface-card h-44 animate-pulse"></div>
        <div class="surface-card h-44 animate-pulse"></div>
      </div>
    {:else if schemesError}
      <div class="surface-card">
        <ErrorState message={schemesError} onretry={loadOpenSchemes} />
      </div>
    {:else if schemes.length === 0}
      <div class="surface-card">
        <EmptyState
          title="Belum ada beasiswa dibuka"
          description="Saat panitia membuka pendaftaran, skema akan tampil di sini."
        />
      </div>
    {:else}
      <div class="grid gap-4 md:grid-cols-2">
        {#each schemes as scheme}
          <article class="surface-card flex flex-col p-5">
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0">
                <p class="text-[11px] font-bold tracking-wider text-primary uppercase">{scheme.code}</p>
                <h3 class="mt-1 text-base font-bold text-ink">{scheme.name}</h3>
              </div>
              {#if scheme.application}
                <span class="shrink-0 rounded-full bg-primary-50 px-2.5 py-1 text-[11px] font-bold text-primary">
                  {appStatusLabel[scheme.application.status] ?? scheme.application.status}
                </span>
              {/if}
            </div>
            <p class="mt-2 line-clamp-2 flex-1 text-sm text-muted">{scheme.description}</p>
            <p class="mt-3 text-xs text-muted">
              TA {scheme.academic_year} · Kuota {scheme.quota} · Tutup {formatDate(scheme.registration_end)}
            </p>
            <button
              type="button"
              class="mt-4 inline-flex w-fit items-center gap-1.5 rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-700"
              onclick={() => router.navigate(`/beasiswa-saya/${scheme.id}`)}
            >
              {scheme.application ? 'Lanjutkan / Lihat' : 'Ajukan Sekarang'}
              <ArrowRight class="size-4" aria-hidden="true" />
            </button>
          </article>
        {/each}
      </div>
    {/if}
  </section>
{:else}
  <!-- Filter data seluruh mahasiswa -->
  <section class="surface-card mb-5 p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <Filter class="size-4 text-primary" aria-hidden="true" />
        <h2 class="text-sm font-bold text-ink">Filter Data</h2>
      </div>
      {#if hasFilters}
        <button
          type="button"
          class="inline-flex items-center gap-1 text-xs font-semibold text-muted transition hover:text-danger"
          onclick={clearFilters}
        >
          <X class="size-3.5" aria-hidden="true" /> Hapus filter
        </button>
      {/if}
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
      <Input
        bind:value={search}
        placeholder="Cari nama atau NIM…"
        icon={Search}
        aria-label="Cari mahasiswa"
      />
      <Select
        bind:value={mahasiswaFilter}
        options={studentOptions}
        disabled={optionsLoading}
        aria-label="Filter mahasiswa"
        onchange={resetPageAndReload}
      />
      <Select
        bind:value={schemeFilter}
        options={schemeOptions}
        disabled={optionsLoading}
        aria-label="Filter skema"
        onchange={resetPageAndReload}
      />
      <Select
        bind:value={selectionFilter}
        options={selectionOptions}
        onchange={resetPageAndReload}
      />
    </div>
  </section>
{/if}

<!-- Hasil seleksi -->
<section class="surface-card overflow-hidden">
  <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-4">
    <div class="flex items-center gap-2">
      <Trophy class="size-4 text-primary" aria-hidden="true" />
      <h2 class="text-sm font-bold text-ink">
        {studentMode ? 'Hasil Seleksi Saya' : 'Data & Hasil Seleksi Mahasiswa'}
      </h2>
    </div>
    {#if meta}<p class="text-xs text-muted">{meta.total} data ditemukan</p>{/if}
  </div>

  {#if resultsLoading}
    <TableSkeleton rows={6} />
  {:else if resultsError}
    <ErrorState message={resultsError} onretry={loadResults} />
  {:else if results.length === 0}
    <div class="p-6">
      {#if hasFilters}
        <EmptyState
          title="Tidak ada data yang cocok"
          description="Coba ubah kata kunci atau hapus filter untuk melihat seluruh data."
        />
        <div class="mt-3 flex justify-center">
          <Button variant="outline" size="sm" onclick={clearFilters}>Hapus filter</Button>
        </div>
      {:else}
        <EmptyState
          title={studentMode ? 'Belum ada hasil seleksi' : 'Belum ada data pendaftaran'}
          description={studentMode
            ? 'Hasil akan tampil setelah panitia menjalankan penilaian untuk pendaftaran Anda.'
            : 'Data akan tampil setelah mahasiswa mendaftar pada skema beasiswa.'}
        />
      {/if}
    </div>
  {:else if studentMode}
    <ul class="divide-y divide-line/60">
      {#each results as item}
        <li class="px-5 py-4">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="text-xs font-bold tracking-wider text-primary uppercase">
                {item.scheme?.code ?? '—'}
              </p>
              <h3 class="mt-0.5 text-sm font-bold text-ink">{item.scheme?.name ?? '—'}</h3>
              <p class="mt-1 text-xs text-muted">
                No. {item.application_number} · status pendaftaran
                <span class="font-semibold text-ink">
                  {item.status_label ?? appStatusLabel[item.status] ?? item.status}
                </span>
              </p>
            </div>

            {#if item.selection_status}
              <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {selectionTone[item.selection_status] ?? 'bg-slate-100 text-slate-600'}">
                {item.selection_label ?? item.selection_status}
              </span>
            {:else}
              <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">
                Belum dinilai
              </span>
            {/if}
          </div>

          <dl class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
            <div class="rounded-xl bg-canvas/70 p-2.5">
              <dt class="text-[10px] font-bold tracking-wide text-muted uppercase">Skor</dt>
              <dd class="mt-0.5 text-sm font-bold text-ink">{formatScore(item.score)}</dd>
            </div>
            <div class="rounded-xl bg-canvas/70 p-2.5">
              <dt class="text-[10px] font-bold tracking-wide text-muted uppercase">Peringkat</dt>
              <dd class="mt-0.5 text-sm font-bold text-ink">
                {item.rank ? `#${item.rank}${item.is_tie ? ' (seri)' : ''}` : '—'}
              </dd>
            </div>
            <div class="rounded-xl bg-canvas/70 p-2.5">
              <dt class="text-[10px] font-bold tracking-wide text-muted uppercase">Dinilai</dt>
              <dd class="mt-0.5 text-xs font-semibold text-ink">{formatDate(item.assessed_at)}</dd>
            </div>
            <div class="rounded-xl bg-canvas/70 p-2.5">
              <dt class="text-[10px] font-bold tracking-wide text-muted uppercase">Keputusan</dt>
              <dd class="mt-0.5 text-xs font-semibold text-ink">
                {item.decision?.final_status ?? 'Mengikuti hasil sistem'}
              </dd>
            </div>
          </dl>

          {#if item.decision?.reason}
            <p class="mt-2 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">
              <b>Catatan komite:</b> {item.decision.reason}
            </p>
          {/if}
        </li>
      {/each}
    </ul>
    <Pagination {meta} onpage={(next) => (page = next)} />
  {:else}
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-line text-left text-xs text-muted">
            <th class="px-5 py-2.5">Mahasiswa</th>
            <th class="px-3 py-2.5">Skema</th>
            <th class="px-3 py-2.5">Pendaftaran</th>
            <th class="px-3 py-2.5">Skor</th>
            <th class="px-3 py-2.5">Peringkat</th>
            <th class="px-3 py-2.5">Seleksi</th>
          </tr>
        </thead>
        <tbody>
          {#each results as item}
            <tr class="border-b border-line/60 last:border-0 hover:bg-canvas/40">
              <td class="px-5 py-3">
                <p class="font-semibold text-ink">{item.mahasiswa?.nama ?? '—'}</p>
                <p class="text-xs text-muted">
                  {item.mahasiswa?.nim ?? '—'} · {item.mahasiswa?.fakultas ?? '—'}
                </p>
              </td>
              <td class="px-3 py-3">
                <p class="text-xs font-bold text-primary">{item.scheme?.code ?? '—'}</p>
                <p class="text-xs text-muted">{item.scheme?.name ?? '—'}</p>
              </td>
              <td class="px-3 py-3 text-xs text-muted">
                {item.status_label ?? appStatusLabel[item.status] ?? item.status}
              </td>
              <td class="px-3 py-3 font-semibold text-ink">{formatScore(item.score)}</td>
              <td class="px-3 py-3 text-xs font-semibold text-ink">
                {item.rank ? `#${item.rank}${item.is_tie ? ' (seri)' : ''}` : '—'}
              </td>
              <td class="px-3 py-3">
                {#if item.selection_status}
                  <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {selectionTone[item.selection_status] ?? 'bg-slate-100 text-slate-600'}">
                    {item.selection_label ?? item.selection_status}
                  </span>
                  {#if item.decision?.final_status}
                    <p class="mt-1 text-[10px] text-muted">
                      Komite: {item.decision.final_status}
                    </p>
                  {/if}
                {:else}
                  <span class="text-xs text-muted">Belum dinilai</span>
                {/if}
              </td>
            </tr>
          {/each}
        </tbody>
      </table>
    </div>
    <Pagination {meta} onpage={(next) => (page = next)} />
  {/if}
</section>

{#if studentMode}
  <p class="mt-4 flex items-start gap-2 rounded-xl bg-primary-50/60 px-4 py-3 text-xs text-muted">
    <CircleCheck class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
    Hasil seleksi bersifat final setelah difinalisasi panitia. Bila terdapat kekeliruan data,
    hubungi panitia beasiswa dengan menyebutkan nomor aplikasi Anda.
  </p>
{:else}
  <p class="mt-4 flex items-start gap-2 rounded-xl bg-primary-50/60 px-4 py-3 text-xs text-muted">
    <GraduationCap class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
    Skor dan peringkat berasal dari perhitungan Fuzzy Tsukamoto yang dijalankan panitia.
    Keputusan komite dapat berbeda dari rekomendasi sistem dan selalu disertai alasan.
  </p>
{/if}
