<script>
  import { onMount } from 'svelte'
  import Swal from 'sweetalert2'
  import {
    Award,
    Download,
    Eye,
    Info,
    RefreshCw,
    Search,
  } from 'lucide-svelte'
  import Button from '../components/ui/Button.svelte'
  import EmptyState from '../components/ui/EmptyState.svelte'
  import ErrorState from '../components/ui/ErrorState.svelte'
  import Input from '../components/ui/Input.svelte'
  import Modal from '../components/ui/Modal.svelte'
  import PageHeader from '../components/ui/PageHeader.svelte'
  import Pagination from '../components/ui/Pagination.svelte'
  import ScoreBadge from '../components/ui/ScoreBadge.svelte'
  import TableSkeleton from '../components/ui/TableSkeleton.svelte'
  import Tooltip from '../components/ui/Tooltip.svelte'
  import { api } from '../api/client.js'
  import { auth } from '../stores/auth.svelte.js'
  import { toast } from '../stores/toast.svelte.js'
  import {
    formatDateTime,
    formatDecimal,
    formatNumber,
    formatRupiah,
    formatScore,
  } from '../utils/format.js'

  let items = $state([])
  let meta = $state(null)
  let loading = $state(true)
  let error = $state('')
  let q = $state('')
  let page = $state(1)
  const perPage = 10
  let searchTimer = null

  let recalculating = $state(false)
  let exporting = $state(false)

  let detailOpen = $state(false)
  let selected = $state(null)

  const rules = $derived(selected?.detail?.rules ?? [])
  const ipkMembership = $derived(selected?.detail?.membership?.ipk ?? {})
  const incomeMembership = $derived(selected?.detail?.membership?.penghasilan ?? {})
  const totalAlpha = $derived(
    rules.reduce((total, rule) => total + Number(rule.alpha ?? 0), 0),
  )
  const totalWeighted = $derived(
    rules.reduce((total, rule) => total + Number(rule.weighted ?? 0), 0),
  )

  const categoryLabels = {
    rendah: 'Rendah',
    sedang: 'Sedang',
    tinggi: 'Tinggi',
    istimewa: 'Istimewa',
  }

  onMount(load)

  async function load() {
    loading = true
    error = ''

    try {
      const response = await api.get('/beasiswa-scores', {
        q: q.trim(),
        page,
        per_page: perPage,
      })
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

  function openDetail(row) {
    selected = row
    detailOpen = true
  }

  function rankTone(rank) {
    if (rank === 1) return 'bg-amber-100 text-amber-700'
    if (rank === 2) return 'bg-slate-200 text-slate-600'
    if (rank === 3) return 'bg-orange-100 text-orange-700'
    return 'bg-primary-50 text-primary'
  }

  async function recalculate() {
    const result = await Swal.fire({
      title: 'Hitung ulang semua skor?',
      text: 'Seluruh mahasiswa akan dihitung ulang dengan metode Fuzzy Tsukamoto.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Hitung ulang',
      cancelButtonText: 'Batal',
      reverseButtons: true,
    })

    if (!result.isConfirmed) return

    recalculating = true

    try {
      const response = await api.post('/beasiswa-scores/recalculate')
      toast.success(
        `Skor ${formatNumber(response.data.count)} mahasiswa berhasil diperbarui.`,
        'Perhitungan selesai',
      )
      await load()
    } catch (requestError) {
      toast.error(requestError.message)
    } finally {
      recalculating = false
    }
  }

  async function exportData() {
    exporting = true

    try {
      const filename = await api.download('/beasiswa-scores/export', { q: q.trim() })
      toast.success(`Berkas ${filename} berhasil diunduh.`, 'Ekspor selesai')
    } catch (requestError) {
      toast.error(requestError.message)
    } finally {
      exporting = false
    }
  }
</script>

<PageHeader
  eyebrow="Fuzzy Tsukamoto"
  title="Perhitungan Beasiswa"
  subtitle="Peringkat prioritas mahasiswa berdasarkan skor Fuzzy Tsukamoto dari IPK dan penghasilan orang tua."
>
  {#if auth.can('report-export')}
    <Tooltip label="Ekspor peringkat skor ke Excel (.xlsx)" placement="bottom">
      <Button
        variant="outline"
        size="icon"
        loading={exporting}
        aria-label="Ekspor peringkat skor ke Excel"
        onclick={exportData}
      >
        {#if !exporting}
          <Download class="size-4" aria-hidden="true" />
        {/if}
      </Button>
    </Tooltip>
  {/if}
  {#if auth.can('beasiswa-calculate')}
    <Button loading={recalculating} onclick={recalculate}>
      <RefreshCw class="size-4" aria-hidden="true" />
      Hitung ulang
    </Button>
  {/if}
</PageHeader>

<div class="mb-4 flex items-start gap-3 rounded-2xl border border-secondary-100 bg-white/70 p-4">
  <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary">
    <Info class="size-4" aria-hidden="true" />
  </span>
  <p class="text-xs leading-relaxed text-muted">
    Skor dihitung dari rata-rata terbobot 12 aturan:
    <span class="font-semibold text-ink">skor = Σ(α × output) ÷ Σα</span>. Penghasilan dinormalisasi
    ke satuan juta rupiah sebelum dievaluasi. Klik detail untuk melihat derajat keanggotaan dan
    kontribusi setiap aturan.
  </p>
</div>

<div class="surface-card mb-4 p-4">
  <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="w-full sm:max-w-sm">
      <Input
        placeholder="Cari nama, NIM, atau perguruan tinggi…"
        icon={Search}
        bind:value={q}
        oninput={handleSearchInput}
        aria-label="Cari hasil perhitungan"
      />
    </div>
    <p class="text-xs text-muted">
      {#if meta}
        {formatNumber(meta.total)} mahasiswa telah dihitung
      {:else}
        Memuat data…
      {/if}
    </p>
  </div>
</div>

<div class="surface-card overflow-hidden">
  {#if loading}
    <div class="overflow-x-auto">
      <table class="w-full min-w-[820px]">
        <thead class="table-head">
          <tr>
            <th class="px-5 py-3 text-center sm:px-6">Peringkat</th>
            <th class="px-4 py-3">Mahasiswa</th>
            <th class="hidden px-4 py-3 lg:table-cell">Perguruan tinggi</th>
            <th class="px-4 py-3">IPK</th>
            <th class="hidden px-4 py-3 sm:table-cell">Penghasilan</th>
            <th class="px-4 py-3">Skor</th>
            <th class="hidden px-4 py-3 xl:table-cell">Waktu hitung</th>
            <th class="px-5 py-3 text-right sm:px-6">Detail</th>
          </tr>
        </thead>
        <tbody>
          <TableSkeleton rows={6} columns={7} />
        </tbody>
      </table>
    </div>
  {:else if error}
    <ErrorState message={error} onretry={load} />
  {:else if items.length === 0}
    <EmptyState
      icon={Award}
      title="Belum ada hasil perhitungan"
      description="Skor akan muncul setelah data mahasiswa dihitung. Gunakan tombol hitung ulang untuk memproses seluruh data."
    >
      {#if auth.can('beasiswa-calculate')}
        <Button loading={recalculating} onclick={recalculate}>
          <RefreshCw class="size-4" aria-hidden="true" />
          Hitung sekarang
        </Button>
      {/if}
    </EmptyState>
  {:else}
    <div class="overflow-x-auto">
      <table class="w-full min-w-[820px]">
        <thead class="table-head">
          <tr>
            <th class="px-5 py-3 text-center sm:px-6">Peringkat</th>
            <th class="px-4 py-3">Mahasiswa</th>
            <th class="hidden px-4 py-3 lg:table-cell">Perguruan tinggi</th>
            <th class="px-4 py-3">IPK</th>
            <th class="hidden px-4 py-3 sm:table-cell">Penghasilan</th>
            <th class="px-4 py-3">Skor</th>
            <th class="hidden px-4 py-3 xl:table-cell">Waktu hitung</th>
            <th class="px-5 py-3 text-right sm:px-6">Detail</th>
          </tr>
        </thead>
        <tbody>
          {#each items as row (row.id)}
            <tr class="transition hover:bg-canvas/40">
              <td class="table-cell px-5 text-center sm:px-6">
                <span
                  class="inline-flex size-8 items-center justify-center rounded-xl text-xs font-extrabold {rankTone(
                    row.rank,
                  )}"
                >
                  {row.rank}
                </span>
              </td>
              <td class="table-cell px-4">
                <p class="font-semibold text-ink">{row.mahasiswa.nama}</p>
                <p class="text-[11px] text-muted">NIM {row.mahasiswa.nim}</p>
              </td>
              <td class="table-cell hidden px-4 text-muted lg:table-cell">
                {row.mahasiswa.nama_pt}
              </td>
              <td class="table-cell px-4 font-semibold text-ink">
                {formatScore(row.mahasiswa.ipk)}
              </td>
              <td class="table-cell hidden px-4 text-muted sm:table-cell">
                {formatRupiah(row.mahasiswa.penghasilan_ortu)}
              </td>
              <td class="table-cell px-4">
                <ScoreBadge score={row.score} size="sm" />
              </td>
              <td class="table-cell hidden px-4 text-xs text-muted xl:table-cell">
                {formatDateTime(row.calculated_at)}
              </td>
              <td class="table-cell px-5 text-right sm:px-6">
                <button
                  type="button"
                  class="icon-button"
                  aria-label={`Lihat rincian skor ${row.mahasiswa.nama}`}
                  title="Lihat rincian"
                  onclick={() => openDetail(row)}
                >
                  <Eye class="size-4" aria-hidden="true" />
                </button>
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
  open={detailOpen}
  title="Rincian perhitungan"
  description="Derajat keanggotaan dan kontribusi aturan Fuzzy Tsukamoto."
  size="xl"
  onclose={() => (detailOpen = false)}
>
  {#if selected}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
      <span
        class="flex size-12 shrink-0 items-center justify-center rounded-2xl text-sm font-extrabold {rankTone(
          selected.rank,
        )}"
      >
        #{selected.rank}
      </span>
      <div class="min-w-0 flex-1">
        <h3 class="text-lg font-bold text-ink">{selected.mahasiswa.nama}</h3>
        <p class="text-sm text-muted">
          {selected.mahasiswa.nama_pt} · NIM {selected.mahasiswa.nim}
        </p>
      </div>
      <ScoreBadge score={selected.score} showLabel />
    </div>

    <div class="mt-5 grid gap-3 sm:grid-cols-3">
      <div class="rounded-xl border border-line bg-canvas/50 p-3">
        <p class="text-[10px] font-bold tracking-wide text-muted uppercase">IPK</p>
        <p class="mt-1 text-lg font-extrabold text-ink">
          {formatScore(selected.mahasiswa.ipk)}
        </p>
      </div>
      <div class="rounded-xl border border-line bg-canvas/50 p-3">
        <p class="text-[10px] font-bold tracking-wide text-muted uppercase">Penghasilan</p>
        <p class="mt-1 text-lg font-extrabold text-ink">
          {formatRupiah(selected.mahasiswa.penghasilan_ortu)}
        </p>
      </div>
      <div class="rounded-xl border border-line bg-canvas/50 p-3">
        <p class="text-[10px] font-bold tracking-wide text-muted uppercase">Waktu hitung</p>
        <p class="mt-1 text-sm font-semibold text-ink">
          {formatDateTime(selected.calculated_at)}
        </p>
      </div>
    </div>

    {#if selected.detail}
      <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <section>
          <h4 class="text-sm font-bold text-ink">Derajat keanggotaan IPK</h4>
          <p class="mt-1 text-[11px] text-muted">Domain IPK 0–4.</p>
          <div class="mt-3 space-y-3">
            {#each Object.entries(ipkMembership) as [key, value]}
              <div>
                <div class="flex items-center justify-between text-[11px] font-semibold">
                  <span class="text-ink">{categoryLabels[key] ?? key}</span>
                  <span class="text-muted">{formatDecimal(value, 4)}</span>
                </div>
                <div class="mt-1 h-2 overflow-hidden rounded-full bg-canvas">
                  <div
                    class="h-full rounded-full bg-primary"
                    style="width: {Math.max(0, Math.min(1, Number(value))) * 100}%"
                  ></div>
                </div>
              </div>
            {/each}
          </div>
        </section>

        <section>
          <h4 class="text-sm font-bold text-ink">Derajat keanggotaan penghasilan</h4>
          <p class="mt-1 text-[11px] text-muted">
            Dinormalisasi: {formatDecimal(selected.detail.income_in_millions, 2)} juta rupiah.
          </p>
          <div class="mt-3 space-y-3">
            {#each Object.entries(incomeMembership) as [key, value]}
              <div>
                <div class="flex items-center justify-between text-[11px] font-semibold">
                  <span class="text-ink">{categoryLabels[key] ?? key}</span>
                  <span class="text-muted">{formatDecimal(value, 4)}</span>
                </div>
                <div class="mt-1 h-2 overflow-hidden rounded-full bg-canvas">
                  <div
                    class="h-full rounded-full bg-secondary"
                    style="width: {Math.max(0, Math.min(1, Number(value))) * 100}%"
                  ></div>
                </div>
              </div>
            {/each}
          </div>
        </section>
      </div>

      <section class="mt-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h4 class="text-sm font-bold text-ink">Evaluasi 12 aturan</h4>
          <div class="flex flex-wrap gap-2 text-[11px] font-semibold">
            <span class="chip bg-primary-50 text-primary">Σα = {formatDecimal(totalAlpha, 4)}</span>
            <span class="chip bg-secondary-100 text-primary">
              Σ(α × output) = {formatDecimal(totalWeighted, 2)}
            </span>
          </div>
        </div>

        <div class="mt-3 overflow-x-auto rounded-xl border border-line">
          <table class="w-full min-w-[520px] text-xs">
            <thead class="table-head">
              <tr>
                <th class="px-3 py-2.5">IPK</th>
                <th class="px-3 py-2.5">Penghasilan</th>
                <th class="px-3 py-2.5 text-right">Output</th>
                <th class="px-3 py-2.5 text-right">α</th>
                <th class="px-3 py-2.5 text-right">α × output</th>
              </tr>
            </thead>
            <tbody>
              {#each rules as rule}
                <tr class={Number(rule.alpha) > 0 ? 'bg-primary-50/40' : ''}>
                  <td class="border-b border-line/60 px-3 py-2 font-medium text-ink">
                    {categoryLabels[rule.ipk] ?? rule.ipk}
                  </td>
                  <td class="border-b border-line/60 px-3 py-2 text-muted">
                    {categoryLabels[rule.penghasilan] ?? rule.penghasilan}
                  </td>
                  <td class="border-b border-line/60 px-3 py-2 text-right text-ink">
                    {formatDecimal(rule.output, 0)}
                  </td>
                  <td class="border-b border-line/60 px-3 py-2 text-right text-ink">
                    {formatDecimal(rule.alpha, 4)}
                  </td>
                  <td class="border-b border-line/60 px-3 py-2 text-right font-semibold text-ink">
                    {formatDecimal(rule.weighted, 4)}
                  </td>
                </tr>
              {/each}
            </tbody>
          </table>
        </div>

        <p class="mt-3 rounded-xl bg-canvas/70 px-3.5 py-3 text-[11px] leading-relaxed text-muted">
          Skor akhir = {formatDecimal(totalWeighted, 4)} ÷ {formatDecimal(totalAlpha, 4)} =
          <span class="font-bold text-primary">{formatScore(selected.score)}</span>. Baris yang
          tersorot memiliki derajat keanggotaan (α) lebih dari nol.
        </p>
      </section>
    {:else}
      <div class="mt-6 rounded-xl border border-amber-100 bg-amber-50 px-4 py-3 text-xs text-amber-800">
        Rincian perhitungan tidak tersedia. Jalankan hitung ulang untuk membuat rincian baru.
      </div>
    {/if}
  {/if}

  {#snippet footer()}
    <Button variant="ghost" onclick={() => (detailOpen = false)}>Tutup</Button>
  {/snippet}
</Modal>