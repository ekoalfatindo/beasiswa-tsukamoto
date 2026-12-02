<script>
  import { onMount } from 'svelte'
  import Swal from 'sweetalert2'
  import {
    Award,
    Calculator,
    GraduationCap,
    RefreshCw,
    TrendingUp,
    Wallet,
  } from 'lucide-svelte'
  import Button from '../components/ui/Button.svelte'
  import EmptyState from '../components/ui/EmptyState.svelte'
  import ErrorState from '../components/ui/ErrorState.svelte'
  import Link from '../components/ui/Link.svelte'
  import PageHeader from '../components/ui/PageHeader.svelte'
  import ScoreBadge from '../components/ui/ScoreBadge.svelte'
  import StatCard from '../components/ui/StatCard.svelte'
  import StudentHome from './StudentHome.svelte'
  import { api } from '../api/client.js'
  import { auth } from '../stores/auth.svelte.js'
  import { toast } from '../stores/toast.svelte.js'
  import {
    formatDateTime,
    formatLongDate,
    formatNumber,
    formatScore,
  } from '../utils/format.js'

  let data = $state(null)
  let loading = $state(true)
  let error = $state('')
  let recalculating = $state(false)

  const average = $derived(Number(data?.stats?.rata_rata_skor ?? 0))
  const circumference = 2 * Math.PI * 42
  const dashOffset = $derived(circumference * (1 - Math.min(100, Math.max(0, average)) / 100))
  const maxBucket = $derived(
    Math.max(1, ...(data?.score_distribution ?? []).map((bucket) => bucket.count)),
  )
  const firstName = $derived(auth.user?.name?.split(' ')[0] ?? 'Pengguna')
  const studentView = $derived(data?.mode === 'student')

  onMount(load)

  async function load() {
    loading = true
    error = ''

    try {
      const response = await api.get('/dashboard')
      data = response.data
    } catch (requestError) {
      error = requestError.message
    } finally {
      loading = false
    }
  }

  function percent(count) {
    const total = data?.stats?.sudah_dihitung ?? 0
    return total > 0 ? Math.round((count / total) * 100) : 0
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
      text: 'Seluruh data mahasiswa akan dihitung ulang menggunakan metode Fuzzy Tsukamoto.',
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
</script>

<PageHeader
  eyebrow={studentView ? 'Portal Mahasiswa' : 'Ringkasan'}
  title="Dashboard"
  subtitle={studentView
    ? 'Ringkasan data akademik, skor, dan status pendaftaran beasiswa Anda.'
    : 'Pantau data mahasiswa, sebaran skor, dan kandidat prioritas beasiswa.'}
>
  {#if auth.can('beasiswa-calculate')}
    <Button variant="outline" loading={recalculating} onclick={recalculate}>
      <RefreshCw class="size-4" aria-hidden="true" />
      Hitung ulang
    </Button>
  {/if}
  {#if auth.can('beasiswa-list')}
    <Link
      href="/skor"
      class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-soft transition hover:bg-primary-700"
    >
      <Award class="size-4" aria-hidden="true" />
      Lihat peringkat
    </Link>
  {/if}
</PageHeader>

{#if loading}
  <div class="space-y-5">
    <div class="h-52 animate-pulse rounded-3xl bg-white/70"></div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      {#each Array.from({ length: 4 }) as _}
        <div class="h-32 animate-pulse rounded-3xl bg-white/70"></div>
      {/each}
    </div>
    <div class="grid gap-5 lg:grid-cols-[1.35fr_1fr]">
      <div class="h-80 animate-pulse rounded-3xl bg-white/70"></div>
      <div class="h-80 animate-pulse rounded-3xl bg-white/70"></div>
    </div>
  </div>
{:else if error}
  <div class="surface-card">
    <ErrorState message={error} onretry={load} />
  </div>
{:else if studentView}
  <StudentHome {data} />
{:else if data}
  <div class="space-y-5">
    <section
      class="animate-rise relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0b5f59] via-[#0f766e] to-[#5faeaa] p-6 text-white shadow-float sm:p-8"
    >
      <div class="bg-grid-soft absolute inset-0 opacity-60" aria-hidden="true"></div>
      <div
        class="absolute -top-20 right-10 size-64 rounded-full bg-white/10 blur-3xl"
        aria-hidden="true"
      ></div>

      <div class="relative grid gap-7 lg:grid-cols-[1.5fr_auto] lg:items-center">
        <div>
          <p class="text-[11px] font-bold tracking-[0.16em] text-white/65 uppercase">
            {formatLongDate()}
          </p>
          <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">
            Halo, {firstName}.
          </h2>
          <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/75">
            {#if data.stats.total_mahasiswa > 0}
              Sistem mencatat {formatNumber(data.stats.total_mahasiswa)} mahasiswa dengan
              {formatNumber(data.stats.sudah_dihitung)} skor terhitung. Berikut kandidat prioritas
              beasiswa Anda hari ini.
            {:else}
              Belum ada data mahasiswa. Tambahkan data terlebih dahulu agar sistem dapat menghitung
              prioritas beasiswa.
            {/if}
          </p>

          <div class="mt-5 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
            <span
              class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-white/85"
            >
              <Calculator class="size-3.5" aria-hidden="true" />
              {formatNumber(data.stats.sudah_dihitung)} skor tersimpan
            </span>
            <span
              class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-white/85"
            >
              Terakhir dihitung: {formatDateTime(data.last_calculated_at)}
            </span>
          </div>
        </div>

        <div
          class="flex items-center gap-4 justify-self-start rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm lg:justify-self-end"
        >
          <div class="relative size-24 shrink-0">
            <svg viewBox="0 0 100 100" class="size-24 -rotate-90" aria-hidden="true">
              <circle cx="50" cy="50" r="42" fill="none" stroke="rgba(255,255,255,0.18)" stroke-width="8" />
              <circle
                cx="50"
                cy="50"
                r="42"
                fill="none"
                stroke="#eaf7f6"
                stroke-width="8"
                stroke-linecap="round"
                stroke-dasharray={circumference}
                stroke-dashoffset={dashOffset}
              />
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
              <span class="text-xl font-extrabold">{formatScore(average)}</span>
              <span class="text-[9px] font-bold tracking-wide text-white/60 uppercase">/ 100</span>
            </div>
          </div>
          <div>
            <p class="text-[11px] font-bold tracking-wide text-white/65 uppercase">Rata-rata skor</p>
            <p class="mt-1 text-xs leading-relaxed text-white/70">
              Dari seluruh mahasiswa yang telah dihitung.
            </p>
          </div>
        </div>
      </div>
    </section>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <StatCard
        icon={GraduationCap}
        label="Total mahasiswa"
        value={formatNumber(data.stats.total_mahasiswa)}
        hint="Mahasiswa terdaftar pada sistem."
      />
      <StatCard
        icon={TrendingUp}
        label="IPK tinggi"
        value={formatNumber(data.stats.ipk_tinggi)}
        hint="IPK di atas 3,00."
        tone="secondary"
      />
      <StatCard
        icon={Wallet}
        label="Penghasilan prioritas"
        value={formatNumber(data.stats.penghasilan_prioritas)}
        hint="Penghasilan orang tua di bawah Rp 4 juta."
        tone="emerald"
      />
      <StatCard
        icon={Calculator}
        label="Sudah dihitung"
        value={formatNumber(data.stats.sudah_dihitung)}
        hint="Memiliki skor Fuzzy Tsukamoto."
        tone="amber"
      />
    </div>

    <div class="grid gap-5 lg:grid-cols-[1.35fr_1fr]">
      <section class="surface-card p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h3 class="text-base font-bold text-ink">Sebaran skor</h3>
            <p class="mt-1 text-xs text-muted">Distribusi skor 0–100 dari mahasiswa terhitung.</p>
          </div>
          <span class="chip bg-primary-50 text-primary">
            {formatNumber(data.stats.sudah_dihitung)} data
          </span>
        </div>

        {#if data.stats.sudah_dihitung === 0}
          <div class="mt-6">
            <EmptyState
              icon={Calculator}
              title="Belum ada skor"
              description="Skor akan muncul setelah data mahasiswa dihitung."
            />
          </div>
        {:else}
          <ul class="mt-6 space-y-4">
            {#each data.score_distribution as bucket}
              <li>
                <div class="flex items-center justify-between text-xs font-semibold">
                  <span class="text-ink">{bucket.label}</span>
                  <span class="text-muted">
                    {formatNumber(bucket.count)} mahasiswa · {percent(bucket.count)}%
                  </span>
                </div>
                <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-canvas">
                  <div
                    class="h-full rounded-full bg-gradient-to-r from-secondary to-primary transition-all duration-500"
                    style="width: {(bucket.count / maxBucket) * 100}%"
                  ></div>
                </div>
              </li>
            {/each}
          </ul>
        {/if}
      </section>

      <section class="surface-card p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h3 class="text-base font-bold text-ink">Peringkat teratas</h3>
            <p class="mt-1 text-xs text-muted">Lima skor tertinggi saat ini.</p>
          </div>
          <Link href="/skor" class="text-xs font-bold text-primary hover:text-primary-700">
            Semua →
          </Link>
        </div>

        {#if data.top_scores.length === 0}
          <div class="mt-4">
            <EmptyState
              icon={Award}
              title="Belum ada peringkat"
              description="Tambahkan mahasiswa untuk mulai menghitung prioritas."
            />
          </div>
        {:else}
          <ol class="mt-4 space-y-2">
            {#each data.top_scores as item}
              <li
                class="flex items-center gap-3 rounded-xl border border-line/70 bg-canvas/40 px-3 py-2.5"
              >
                <span
                  class="flex size-7 shrink-0 items-center justify-center rounded-lg text-[11px] font-extrabold {rankTone(
                    item.rank,
                  )}"
                >
                  {item.rank}
                </span>
                <div class="min-w-0 flex-1">
                  <p class="truncate text-xs font-bold text-ink">{item.mahasiswa.nama}</p>
                  <p class="truncate text-[11px] text-muted">{item.mahasiswa.nama_pt}</p>
                </div>
                <ScoreBadge score={item.score} size="sm" />
              </li>
            {/each}
          </ol>
        {/if}
      </section>
    </div>

    <section class="surface-card overflow-hidden">
      <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-5 sm:px-6">
        <div>
          <h3 class="text-base font-bold text-ink">Mahasiswa terbaru</h3>
          <p class="mt-1 text-xs text-muted">Lima data mahasiswa yang terakhir ditambahkan.</p>
        </div>
        <Link href="/mahasiswa" class="text-xs font-bold text-primary hover:text-primary-700">
          Kelola data →
        </Link>
      </div>

      {#if data.recent_mahasiswa.length === 0}
        <EmptyState
          icon={GraduationCap}
          title="Belum ada mahasiswa"
          description="Data mahasiswa yang ditambahkan akan tampil di sini."
        >
          {#if auth.can('mahasiswa-create')}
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
          <table class="w-full min-w-[640px]">
            <thead class="table-head">
              <tr>
                <th class="px-5 py-3 sm:px-6">Mahasiswa</th>
                <th class="px-4 py-3">Perguruan tinggi</th>
                <th class="px-4 py-3">IPK</th>
                <th class="px-4 py-3">Skor</th>
                <th class="px-5 py-3 text-right sm:px-6">Ditambahkan</th>
              </tr>
            </thead>
            <tbody>
              {#each data.recent_mahasiswa as student}
                <tr class="transition hover:bg-canvas/40">
                  <td class="table-cell px-5 sm:px-6">
                    <p class="font-semibold text-ink">{student.nama}</p>
                    <p class="text-[11px] text-muted">NIM {student.nim}</p>
                  </td>
                  <td class="table-cell px-4 text-muted">{student.nama_pt}</td>
                  <td class="table-cell px-4 font-semibold text-ink">
                    {formatScore(student.ipk)}
                  </td>
                  <td class="table-cell px-4">
                    <ScoreBadge score={student.score?.score ?? null} size="sm" />
                  </td>
                  <td class="table-cell px-5 text-right text-xs text-muted sm:px-6">
                    {formatDateTime(student.created_at)}
                  </td>
                </tr>
              {/each}
            </tbody>
          </table>
        </div>
      {/if}
    </section>
  </div>
{/if}