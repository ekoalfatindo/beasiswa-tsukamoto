<script>
  import { onMount } from 'svelte'
  import Swal from 'sweetalert2'
  import {
    ArrowDown,
    ArrowUp,
    Download,
    Eye,
    GraduationCap,
    Pencil,
    Plus,
    Search,
    Trash2,
  } from 'lucide-svelte'
  import Button from '../components/ui/Button.svelte'
  import EmptyState from '../components/ui/EmptyState.svelte'
  import ErrorState from '../components/ui/ErrorState.svelte'
  import Input from '../components/ui/Input.svelte'
  import Link from '../components/ui/Link.svelte'
  import Modal from '../components/ui/Modal.svelte'
  import PageHeader from '../components/ui/PageHeader.svelte'
  import Pagination from '../components/ui/Pagination.svelte'
  import ScoreBadge from '../components/ui/ScoreBadge.svelte'
  import Select from '../components/ui/Select.svelte'
  import TableSkeleton from '../components/ui/TableSkeleton.svelte'
  import Tooltip from '../components/ui/Tooltip.svelte'
  import { api } from '../api/client.js'
  import { auth } from '../stores/auth.svelte.js'
  import { toast } from '../stores/toast.svelte.js'
  import { router } from '../router.svelte.js'
  import { INCOME_FILTERS, IPK_FILTERS, SORT_OPTIONS } from '../constants.js'
  import {
    formatDateTime,
    formatNumber,
    formatRupiah,
    formatScore,
  } from '../utils/format.js'

  let items = $state([])
  let meta = $state(null)
  let loading = $state(true)
  let error = $state('')

  let q = $state('')
  let ipkMin = $state('')
  let incomeMax = $state('')
  let sort = $state('nama')
  let direction = $state('asc')
  let page = $state(1)
  let perPage = $state(10)

  let detailOpen = $state(false)
  let detailLoading = $state(false)
  let detailError = $state('')
  let selected = $state(null)
  let deletingId = $state(null)
  let exporting = $state(false)

  let searchTimer = null

  const hasFilters = $derived(Boolean(q.trim() || ipkMin || incomeMax))

  onMount(load)

  function queryParams() {
    return {
      q: q.trim(),
      ipk_min: ipkMin,
      penghasilan_max: incomeMax,
      sort,
      direction,
      page,
      per_page: perPage,
    }
  }

  async function load() {
    loading = true
    error = ''

    try {
      const response = await api.get('/mahasiswas', queryParams())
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

  function resetFilters() {
    clearTimeout(searchTimer)
    q = ''
    ipkMin = ''
    incomeMax = ''
    sort = 'nama'
    direction = 'asc'
    page = 1
    load()
  }

  function toggleDirection() {
    direction = direction === 'asc' ? 'desc' : 'asc'
    reloadFromFirstPage()
  }

  function goToPage(nextPage) {
    if (nextPage === page) return
    page = nextPage
    load()
  }

  async function openDetail(student) {
    selected = student
    detailOpen = true
    detailLoading = true
    detailError = ''

    try {
      const response = await api.get(`/mahasiswas/${student.id}`)
      selected = response.data
    } catch (requestError) {
      detailError = requestError.message
    } finally {
      detailLoading = false
    }
  }

  async function confirmDelete(student) {
    const result = await Swal.fire({
      title: 'Hapus data mahasiswa?',
      text: `Data ${student.nama} beserta skor perhitungannya akan dihapus permanen.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Ya, hapus',
      cancelButtonText: 'Batal',
      reverseButtons: true,
      confirmButtonColor: '#dc2626',
    })

    if (!result.isConfirmed) return

    deletingId = student.id

    try {
      await api.delete(`/mahasiswas/${student.id}`)
      toast.success('Data mahasiswa berhasil dihapus.')
      resetFilters()
    } catch (requestError) {
      toast.error(requestError.message)
    } finally {
      deletingId = null
    }
  }

  async function exportData() {
    exporting = true

    try {
      const filename = await api.download('/mahasiswas/export', {
        q: q.trim(),
        ipk_min: ipkMin,
        penghasilan_max: incomeMax,
      })
      toast.success(`Berkas ${filename} berhasil diunduh.`, 'Ekspor selesai')
    } catch (requestError) {
      toast.error(requestError.message)
    } finally {
      exporting = false
    }
  }
</script>

<PageHeader
  eyebrow="Master data"
  title="Data Mahasiswa"
  subtitle="Kelola data mahasiswa penerima beasiswa beserta skor prioritasnya."
>
  {#if auth.can('report-export')}
    <Tooltip label="Ekspor data mahasiswa ke Excel (.xlsx)" placement="bottom">
      <Button
        variant="outline"
        size="icon"
        loading={exporting}
        aria-label="Ekspor data mahasiswa ke Excel"
        onclick={exportData}
      >
        {#if !exporting}
          <Download class="size-4" aria-hidden="true" />
        {/if}
      </Button>
    </Tooltip>
  {/if}
  {#if auth.can('mahasiswa-create')}
    <Link
      href="/mahasiswa/tambah"
      class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-soft transition hover:bg-primary-700"
    >
      <Plus class="size-4" aria-hidden="true" />
      Tambah mahasiswa
    </Link>
  {/if}
</PageHeader>

<div class="surface-card mb-4 p-4">
  <div class="flex flex-col gap-3 xl:flex-row xl:items-end">
    <div class="min-w-0 flex-1">
      <Input
        placeholder="Cari nama, NIM, atau perguruan tinggi…"
        icon={Search}
        bind:value={q}
        oninput={handleSearchInput}
        aria-label="Cari mahasiswa"
      />
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 xl:flex xl:flex-none xl:items-end">
      <Select
        options={IPK_FILTERS}
        bind:value={ipkMin}
        onchange={reloadFromFirstPage}
        aria-label="Filter IPK"
        class="xl:w-[138px]"
      />
      <Select
        options={INCOME_FILTERS}
        bind:value={incomeMax}
        onchange={reloadFromFirstPage}
        aria-label="Filter penghasilan"
        class="xl:w-[168px]"
      />
      <Select
        options={SORT_OPTIONS}
        bind:value={sort}
        onchange={reloadFromFirstPage}
        aria-label="Urutkan data"
        class="xl:w-[190px]"
      />
      <button
        type="button"
        class="icon-button h-[42px] w-full xl:w-[42px]"
        aria-label={direction === 'asc' ? 'Urutkan menurun' : 'Urutkan menaik'}
        title={direction === 'asc' ? 'Urutan menaik' : 'Urutan menurun'}
        onclick={toggleDirection}
      >
        {#if direction === 'asc'}
          <ArrowUp class="size-4" aria-hidden="true" />
        {:else}
          <ArrowDown class="size-4" aria-hidden="true" />
        {/if}
      </button>
    </div>
  </div>

  <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
    <p class="text-xs text-muted">
      {#if meta}
        {formatNumber(meta.total)} mahasiswa ditemukan
      {:else}
        Memuat data…
      {/if}
    </p>
    {#if hasFilters}
      <button
        type="button"
        class="text-xs font-bold text-primary hover:text-primary-700"
        onclick={resetFilters}
      >
        Reset filter
      </button>
    {/if}
  </div>
</div>

<div class="surface-card overflow-hidden">
  {#if loading}
    <div class="overflow-x-auto">
      <table class="w-full min-w-[720px]">
        <thead class="table-head">
          <tr>
            <th class="px-5 py-3 sm:px-6">Mahasiswa</th>
            <th class="hidden px-4 py-3 lg:table-cell">Perguruan tinggi</th>
            <th class="px-4 py-3">IPK</th>
            <th class="hidden px-4 py-3 sm:table-cell">Penghasilan</th>
            <th class="px-4 py-3">Skor</th>
            <th class="px-5 py-3 text-right sm:px-6">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <TableSkeleton rows={6} columns={6} />
        </tbody>
      </table>
    </div>
  {:else if error}
    <ErrorState message={error} onretry={load} />
  {:else if items.length === 0}
    <EmptyState
      icon={GraduationCap}
      title={hasFilters ? 'Tidak ada hasil' : 'Belum ada mahasiswa'}
      description={hasFilters
        ? 'Tidak ada mahasiswa yang cocok dengan pencarian atau filter Anda.'
        : 'Tambahkan mahasiswa pertama untuk mulai menghitung prioritas beasiswa.'}
    >
      {#if hasFilters}
        <Button variant="outline" onclick={resetFilters}>Reset filter</Button>
      {:else if auth.can('mahasiswa-create')}
        <Link
          href="/mahasiswa/tambah"
          class="inline-flex items-center justify-center rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-soft transition hover:bg-primary-700"
        >
          Tambah mahasiswa
        </Link>
      {/if}
    </EmptyState>
  {:else}
    <div class="overflow-x-auto">
      <table class="w-full min-w-[720px]">
        <thead class="table-head">
          <tr>
            <th class="px-5 py-3 sm:px-6">Mahasiswa</th>
            <th class="hidden px-4 py-3 lg:table-cell">Perguruan tinggi</th>
            <th class="px-4 py-3">IPK</th>
            <th class="hidden px-4 py-3 sm:table-cell">Penghasilan</th>
            <th class="px-4 py-3">Skor</th>
            <th class="px-5 py-3 text-right sm:px-6">Aksi</th>
          </tr>
        </thead>
        <tbody>
          {#each items as student (student.id)}
            <tr class="transition hover:bg-canvas/40">
              <td class="table-cell px-5 sm:px-6">
                <p class="font-semibold text-ink">{student.nama}</p>
                <p class="text-[11px] text-muted">NIM {student.nim}</p>
              </td>
              <td class="table-cell hidden px-4 text-muted lg:table-cell">{student.nama_pt}</td>
              <td class="table-cell px-4 font-semibold text-ink">{formatScore(student.ipk)}</td>
              <td class="table-cell hidden px-4 text-muted sm:table-cell">
                {formatRupiah(student.penghasilan_ortu)}
              </td>
              <td class="table-cell px-4">
                <ScoreBadge score={student.score?.score ?? null} size="sm" />
              </td>
              <td class="table-cell px-5 text-right sm:px-6">
                <div class="flex items-center justify-end gap-1.5">
                  <button
                    type="button"
                    class="icon-button"
                    aria-label={`Detail ${student.nama}`}
                    title="Detail"
                    onclick={() => openDetail(student)}
                  >
                    <Eye class="size-4" aria-hidden="true" />
                  </button>

                  {#if auth.can('mahasiswa-edit')}
                    <Link
                      href={`/mahasiswa/${student.id}/ubah`}
                      class="icon-button"
                      aria-label={`Ubah ${student.nama}`}
                      title="Ubah"
                    >
                      <Pencil class="size-4" aria-hidden="true" />
                    </Link>
                  {/if}

                  {#if auth.can('mahasiswa-delete')}
                    <button
                      type="button"
                      class="icon-button hover:border-danger/30 hover:bg-red-50 hover:text-danger"
                      aria-label={`Hapus ${student.nama}`}
                      title="Hapus"
                      disabled={deletingId === student.id}
                      onclick={() => confirmDelete(student)}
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
  open={detailOpen}
  title="Detail mahasiswa"
  description="Rincian data dan skor prioritas mahasiswa."
  size="lg"
  onclose={() => (detailOpen = false)}
>
  {#if detailLoading}
    <div class="space-y-3">
      {#each Array.from({ length: 6 }) as _}
        <div class="h-10 animate-pulse rounded-xl bg-canvas"></div>
      {/each}
    </div>
  {:else if detailError}
    <ErrorState message={detailError} onretry={() => selected && openDetail(selected)} />
  {:else if selected}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
      <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-primary-50 text-lg font-extrabold text-primary">
        {selected.nama?.charAt(0) ?? '?'}
      </div>
      <div class="min-w-0 flex-1">
        <h3 class="text-lg font-bold text-ink">{selected.nama}</h3>
        <p class="text-sm text-muted">{selected.nama_pt}</p>
      </div>
      <ScoreBadge score={selected.score?.score ?? null} showLabel />
    </div>

    <dl class="mt-6 grid gap-x-6 gap-y-4 sm:grid-cols-2">
      <div>
        <dt class="text-[11px] font-bold tracking-wide text-muted uppercase">NIM</dt>
        <dd class="mt-1 text-sm font-semibold text-ink">{selected.nim}</dd>
      </div>
      <div>
        <dt class="text-[11px] font-bold tracking-wide text-muted uppercase">IPK</dt>
        <dd class="mt-1 text-sm font-semibold text-ink">{formatScore(selected.ipk)}</dd>
      </div>
      <div>
        <dt class="text-[11px] font-bold tracking-wide text-muted uppercase">
          Penghasilan orang tua
        </dt>
        <dd class="mt-1 text-sm font-semibold text-ink">
          {formatRupiah(selected.penghasilan_ortu)}
        </dd>
      </div>
      <div>
        <dt class="text-[11px] font-bold tracking-wide text-muted uppercase">Telepon</dt>
        <dd class="mt-1 text-sm font-semibold text-ink">{selected.telp}</dd>
      </div>
      <div class="sm:col-span-2">
        <dt class="text-[11px] font-bold tracking-wide text-muted uppercase">Alamat</dt>
        <dd class="mt-1 text-sm text-ink">{selected.alamat}</dd>
      </div>
      <div>
        <dt class="text-[11px] font-bold tracking-wide text-muted uppercase">Waktu hitung</dt>
        <dd class="mt-1 text-sm text-ink">{formatDateTime(selected.score?.calculated_at)}</dd>
      </div>
      <div>
        <dt class="text-[11px] font-bold tracking-wide text-muted uppercase">Terakhir diubah</dt>
        <dd class="mt-1 text-sm text-ink">{formatDateTime(selected.updated_at)}</dd>
      </div>
    </dl>
  {/if}

  {#snippet footer()}
    <Button variant="ghost" onclick={() => (detailOpen = false)}>Tutup</Button>
    {#if selected && auth.can('mahasiswa-edit')}
      <Button
        onclick={() => {
          detailOpen = false
          router.navigate(`/mahasiswa/${selected.id}/ubah`)
        }}
      >
        <Pencil class="size-4" aria-hidden="true" />
        Ubah data
      </Button>
    {/if}
  {/snippet}
</Modal>