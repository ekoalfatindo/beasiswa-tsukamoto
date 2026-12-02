<script>
  import { Award, BookOpen, Calculator, GraduationCap, Trophy, Wallet } from 'lucide-svelte'
  import EmptyState from '../components/ui/EmptyState.svelte'
  import Link from '../components/ui/Link.svelte'
  import ScoreBadge from '../components/ui/ScoreBadge.svelte'
  import StatCard from '../components/ui/StatCard.svelte'
  import { formatLongDate, formatNumber, formatRupiah, formatScore } from '../utils/format.js'

  let { data = null } = $props()

  const mahasiswa = $derived(data?.mahasiswa ?? null)
  const applications = $derived(data?.applications ?? [])
  const firstName = $derived(mahasiswa?.nama?.split(' ')[0] ?? 'Mahasiswa')

  const bestRank = $derived.by(() => {
    const ranks = applications.map((item) => item.rank).filter((rank) => Number.isFinite(rank))
    return ranks.length > 0 ? Math.min(...ranks) : null
  })

  const latest = $derived(applications[0] ?? null)

  const selectionTone = {
    recommended: 'bg-emerald-50 text-emerald-700',
    reserve: 'bg-amber-50 text-amber-700',
    not_recommended: 'bg-slate-100 text-slate-600',
    no_applicable_rule: 'bg-slate-100 text-slate-600',
  }

  const statusLabel = {
    draft: 'Draft',
    submitted: 'Diajukan',
    under_verification: 'Dalam Verifikasi',
    revision_required: 'Perlu Revisi',
    approved: 'Terverifikasi',
    rejected: 'Ditolak',
  }
</script>

<div class="space-y-5">
  <section
    class="animate-rise relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0b5f59] via-[#0f766e] to-[#5faeaa] p-6 text-white shadow-float sm:p-8"
  >
    <div class="bg-grid-soft absolute inset-0 opacity-60" aria-hidden="true"></div>
    <div class="absolute -top-20 right-10 size-64 rounded-full bg-white/10 blur-3xl" aria-hidden="true"></div>

    <div class="relative grid gap-7 lg:grid-cols-[1.5fr_auto] lg:items-center">
      <div>
        <p class="text-[11px] font-bold tracking-[0.16em] text-white/65 uppercase">
          {formatLongDate()}
        </p>
        <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">
          Halo, {firstName}.
        </h2>
        <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/75">
          {#if mahasiswa}
            {mahasiswa.nama} · NIM {mahasiswa.nim} · {mahasiswa.program_studi ?? mahasiswa.fakultas}
          {:else}
            Akun Anda belum terhubung ke data mahasiswa. Hubungi panitia beasiswa untuk melengkapinya.
          {/if}
        </p>

        <div class="mt-5 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
          <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-white/85">
            <GraduationCap class="size-3.5" aria-hidden="true" />
            IPK {formatScore(mahasiswa?.ipk)}
          </span>
          <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-white/85">
            <Wallet class="size-3.5" aria-hidden="true" />
            Penghasilan {formatRupiah(mahasiswa?.penghasilan_ortu)}
          </span>
          <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-white/85">
            <BookOpen class="size-3.5" aria-hidden="true" />
            {formatNumber(data?.open_scheme_count ?? 0)} skema dibuka
          </span>
        </div>

        <div class="mt-5 flex flex-wrap gap-2">
          <Link
            href="/beasiswa"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-primary shadow-soft transition hover:bg-white/90"
          >
            <BookOpen class="size-4" aria-hidden="true" /> Lihat Skema Beasiswa
          </Link>
          <Link
            href="/beasiswa-saya"
            class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20"
          >
            <Award class="size-4" aria-hidden="true" /> Beasiswa Saya
          </Link>
        </div>
      </div>

      <div
        class="flex items-center gap-4 justify-self-start rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm lg:justify-self-end"
      >
        <div>
          <p class="text-[11px] font-bold tracking-wide text-white/65 uppercase">Skor Fuzzy Tsukamoto</p>
          <p class="mt-1 text-3xl font-extrabold">{formatScore(mahasiswa?.score?.score)}</p>
          <p class="mt-1 text-[11px] text-white/70">
            {bestRank ? `Peringkat terbaik #${bestRank}` : 'Belum ada peringkat'}
          </p>
        </div>
      </div>
    </div>
  </section>

  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <StatCard
      icon={Calculator}
      label="Skor saya"
      value={formatScore(mahasiswa?.score?.score)}
      hint="Hasil perhitungan Fuzzy Tsukamoto."
    />
    <StatCard
      icon={Trophy}
      label="Peringkat terbaik"
      value={bestRank ? `#${bestRank}` : '—'}
      hint="Peringkat pada assessment resmi."
      tone="secondary"
    />
    <StatCard
      icon={Award}
      label="Status seleksi"
      value={latest?.selection_label ?? 'Belum dinilai'}
      hint={latest?.scheme?.code ? `Skema ${latest.scheme.code}` : 'Menunggu hasil seleksi.'}
      tone="emerald"
    />
    <StatCard
      icon={BookOpen}
      label="Pendaftaran saya"
      value={formatNumber(applications.length)}
      hint="Jumlah pendaftaran beasiswa Anda."
      tone="amber"
    />
  </div>

  <section class="surface-card overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
      <div>
        <h3 class="text-base font-bold text-ink">Pendaftaran Beasiswa Saya</h3>
        <p class="mt-1 text-xs text-muted">Status pendaftaran dan hasil seleksi terbaru.</p>
      </div>
      <Link href="/beasiswa-saya" class="text-xs font-bold text-primary hover:text-primary-700">
        Lihat semua →
      </Link>
    </div>

    {#if applications.length === 0}
      <div class="p-5">
        <EmptyState
          icon={Award}
          title="Belum ada pendaftaran"
          description="Buka menu Skema Beasiswa untuk melihat program yang sedang dibuka, lalu ajukan pendaftaran."
        />
      </div>
    {:else}
      <ul class="divide-y divide-line/60">
        {#each applications.slice(0, 4) as item}
          <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
            <div class="min-w-0">
              <p class="text-[11px] font-bold tracking-wider text-primary uppercase">
                {item.scheme?.code ?? '—'}
              </p>
              <p class="text-sm font-bold text-ink">{item.scheme?.name ?? '—'}</p>
              <p class="mt-0.5 text-xs text-muted">
                No. {item.application_number} ·
                {item.status_label ?? statusLabel[item.status] ?? item.status}
              </p>
            </div>
            <div class="flex items-center gap-3">
              <ScoreBadge score={item.score ?? null} size="sm" />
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
          </li>
        {/each}
      </ul>
    {/if}
  </section>

  <p class="flex items-start gap-2 rounded-xl bg-primary-50/60 px-4 py-3 text-xs text-muted">
    <BookOpen class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
    Ingin memahami cara skor dihitung dan apa arti peringkat Anda? Buka menu
    <Link href="/baca-dulu" class="mx-1 font-semibold text-primary hover:underline">Baca Dulu</Link>
    untuk panduan lengkap.
  </p>
</div>
