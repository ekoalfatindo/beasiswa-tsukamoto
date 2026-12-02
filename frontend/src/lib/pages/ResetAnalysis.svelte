<script>
  import { onMount } from 'svelte'
  import Swal from 'sweetalert2'
  import {
    AlertTriangle,
    CheckCircle2,
    DatabaseZap,
    RotateCcw,
    ShieldCheck,
    Trash2,
  } from 'lucide-svelte'
  import Button from '../components/ui/Button.svelte'
  import Input from '../components/ui/Input.svelte'
  import PageHeader from '../components/ui/PageHeader.svelte'
  import { api } from '../api/client.js'
  import { router } from '../router.svelte.js'
  import { toast } from '../stores/toast.svelte.js'
  import { fieldErrors, formatNumber } from '../utils/format.js'

  // Label ramah pengguna untuk setiap tabel yang ikut dihapus.
  const TABLE_LABELS = {
    committee_decisions: 'Keputusan komite',
    committee_reviews: 'Peninjauan komite',
    scholarship_quota_allocations: 'Alokasi kuota',
    scholarship_rankings: 'Peringkat hasil seleksi',
    scholarship_assessment_results: 'Hasil penilaian',
    scholarship_assessments: 'Sesi penilaian',
    fuzzy_simulation_results: 'Hasil simulasi fuzzy',
    fuzzy_simulations: 'Sesi simulasi fuzzy',
    scholarship_document_verifications: 'Verifikasi dokumen',
    scholarship_documents: 'Dokumen pendaftar',
    scholarship_application_values: 'Nilai kriteria pendaftaran',
    scholarship_applications: 'Pendaftaran beasiswa',
    beasiswa_scores: 'Skor mahasiswa',
    mahasiswas: 'Data mahasiswa',
    linked_student_accounts: 'Akun portal mahasiswa terhubung',
  }

  // Konfigurasi metode dan akun staf tidak boleh ikut terhapus.
  const PRESERVED = [
    'Skema beasiswa dan versinya',
    'Kriteria penilaian',
    'Variabel fuzzy',
    'Membership function',
    'Rule base (aturan fuzzy)',
    'Kuota beasiswa',
    'Akun pengguna, role, dan hak akses',
  ]

  let counts = $state(null)
  let generatedAt = $state('')
  let loading = $state(true)
  let error = $state('')
  let confirmation = $state('')
  let resetting = $state(false)
  let lastResult = $state(null)

  const totalRows = $derived(
    counts ? Object.values(counts).reduce((sum, value) => sum + Number(value ?? 0), 0) : 0,
  )
  const hasData = $derived(totalRows > 0)
  const destructiveRows = $derived(
    counts
      ? Object.entries(TABLE_LABELS)
          .filter(([key]) => Number(counts[key] ?? 0) > 0)
          .map(([key, label]) => ({ key, label, total: Number(counts[key]) }))
      : [],
  )

  onMount(load)

  async function load() {
    loading = true
    error = ''

    try {
      const response = await api.get('/analysis/reset-preview')
      counts = response.data?.counts ?? null
      generatedAt = response.data?.generated_at ?? ''
    } catch (requestError) {
      error = requestError.message
    } finally {
      loading = false
    }
  }

  async function handleReset() {
    if (confirmation.trim() !== 'RESET' || resetting) return

    const list = destructiveRows
      .map(
        (row) =>
          `<li class="flex items-center justify-between gap-3 py-1"><span>${row.label}</span><strong>${formatNumber(row.total)}</strong></li>`,
      )
      .join('')

    const result = await Swal.fire({
      title: 'Reset seluruh data analisis?',
      html: `
        <p class="text-sm text-slate-600">Data berikut akan dihapus permanen dan tidak dapat dikembalikan:</p>
        <ul class="mt-3 max-h-56 overflow-y-auto rounded-xl bg-slate-50 px-3 py-2 text-left text-sm text-slate-700">${list}</ul>
        <p class="mt-3 text-xs text-slate-500">Kriteria, variabel fuzzy, membership function, rule base, kuota, dan akun pengguna tetap tersimpan.</p>
      `,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Ya, reset sekarang',
      cancelButtonText: 'Batal',
      reverseButtons: true,
      confirmButtonColor: '#dc2626',
      focusCancel: true,
    })

    if (!result.isConfirmed) return

    resetting = true

    try {
      const response = await api.post('/analysis/reset', { confirmation: 'RESET' })
      lastResult = response.data ?? null
      confirmation = ''
      toast.success(response.message)
      await load()
    } catch (requestError) {
      const detail = Object.values(fieldErrors(requestError.errors))[0]
      toast.error(detail ?? requestError.message)
    } finally {
      resetting = false
    }
  }

  function goToDashboard() {
    router.navigate('/')
  }
</script>

<PageHeader
  eyebrow="Administrasi"
  title="Reset Data Analisis"
  subtitle="Mulai sesi seleksi baru dengan mengosongkan data mahasiswa, penilaian, dan hasil perhitungan."
>
  <Button variant="outline" loading={loading} onclick={load}>
    {#if !loading}
      <RotateCcw class="size-4" aria-hidden="true" />
    {/if}
    Muat ulang data
  </Button>
</PageHeader>

{#if error}
  <div
    class="mb-4 flex items-start gap-3 rounded-2xl border border-rose-100 bg-rose-50 px-4 py-3.5 text-sm text-rose-700"
  >
    <AlertTriangle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
    <div class="min-w-0">
      <p class="font-semibold">Data reset tidak dapat dimuat.</p>
      <p class="mt-0.5 text-xs leading-relaxed">{error}</p>
    </div>
  </div>
{/if}

<div class="grid gap-4 lg:grid-cols-[1.35fr_1fr]">
  <section class="surface-card p-5 sm:p-6">
    <div class="flex items-start justify-between gap-3">
      <div>
        <h2 class="flex items-center gap-2 text-base font-bold text-ink">
          <DatabaseZap class="size-4 text-danger" aria-hidden="true" />
          Data yang akan dihapus
        </h2>
        <p class="mt-1 text-xs leading-relaxed text-muted">
          Seluruh baris pada tabel berikut dikosongkan, termasuk hasil perhitungan fuzzy dan
          pemeringkatan.
        </p>
      </div>
      <span class="chip bg-red-50 text-danger">
        {formatNumber(totalRows)} baris
      </span>
    </div>

    {#if loading}
      <div class="mt-5 space-y-2">
        {#each Array.from({ length: 5 }) as _}
          <div class="h-10 animate-pulse rounded-xl bg-canvas"></div>
        {/each}
      </div>
    {:else if destructiveRows.length === 0}
      <div
        class="mt-5 flex items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-4 text-sm text-emerald-800"
      >
        <CheckCircle2 class="size-5 shrink-0" aria-hidden="true" />
        <div>
          <p class="font-semibold">Tidak ada data analisis tersimpan.</p>
          <p class="mt-0.5 text-xs leading-relaxed">
            Sistem sudah bersih dan siap memulai seleksi beasiswa baru.
          </p>
        </div>
      </div>
    {:else}
      <ul class="mt-5 divide-y divide-line/70">
        {#each destructiveRows as row}
          <li class="flex items-center justify-between gap-3 py-2.5">
            <span class="flex min-w-0 items-center gap-2 text-sm text-ink">
              <Trash2 class="size-3.5 shrink-0 text-muted" aria-hidden="true" />
              <span class="truncate">{row.label}</span>
            </span>
            <span class="chip bg-canvas text-ink">{formatNumber(row.total)}</span>
          </li>
        {/each}
      </ul>

      {#if generatedAt}
        <p class="mt-4 text-[11px] text-muted">
          Ringkasan diambil pada {new Date(generatedAt).toLocaleString('id-ID')}.
        </p>
      {/if}
    {/if}
  </section>

  <section class="surface-card p-5 sm:p-6">
    <h2 class="flex items-center gap-2 text-base font-bold text-ink">
      <ShieldCheck class="size-4 text-primary" aria-hidden="true" />
      Data yang tetap tersimpan
    </h2>
    <p class="mt-1 text-xs leading-relaxed text-muted">
      Konfigurasi metode Tsukamoto tidak berubah setelah reset.
    </p>

    <ul class="mt-4 space-y-2">
      {#each PRESERVED as item}
        <li class="flex items-start gap-2 text-sm text-ink">
          <CheckCircle2 class="mt-0.5 size-3.5 shrink-0 text-emerald-600" aria-hidden="true" />
          <span>{item}</span>
        </li>
      {/each}
    </ul>
  </section>
</div>

<section class="surface-card mt-4 border-danger/20 p-5 sm:p-6">
  <div class="flex items-start gap-3">
    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-danger">
      <AlertTriangle class="size-5" aria-hidden="true" />
    </span>
    <div class="min-w-0 flex-1">
      <h2 class="text-base font-bold text-ink">Konfirmasi reset</h2>
      <p class="mt-1 text-xs leading-relaxed text-muted">
        Tindakan ini permanen. Ketik <span class="font-bold text-danger">RESET</span> pada kolom di
        bawah, lalu konfirmasi pada dialog yang muncul.
      </p>

      <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
        <div class="w-full sm:max-w-xs">
          <Input
            id="analysis-reset-confirmation"
            label="Ketik RESET"
            placeholder="RESET"
            autocomplete="off"
            bind:value={confirmation}
            class="uppercase"
          />
        </div>

        <Button
          variant="danger"
          class="w-full py-2.5 sm:w-auto"
          loading={resetting}
          disabled={confirmation.trim() !== 'RESET' || !hasData}
          onclick={handleReset}
        >
          {#if !resetting}
            <RotateCcw class="size-4" aria-hidden="true" />
          {/if}
          Reset data analisis
        </Button>
      </div>

      {#if !hasData && !loading}
        <p class="mt-2 text-[11px] text-muted">
          Tombol aktif kembali setelah ada data analisis yang dapat direset.
        </p>
      {/if}
    </div>
  </div>
</section>

{#if lastResult}
  <section class="surface-card mt-4 p-5 sm:p-6">
    <h2 class="flex items-center gap-2 text-base font-bold text-ink">
      <CheckCircle2 class="size-4 text-emerald-600" aria-hidden="true" />
      Reset terakhir berhasil
    </h2>
    <p class="mt-1 text-xs leading-relaxed text-muted">
      {formatNumber(lastResult.student_accounts_deleted ?? 0)} akun portal mahasiswa dihapus dan
      {formatNumber(lastResult.student_accounts_unlinked ?? 0)} akun staf dilepas tautannya.
    </p>
    <Button class="mt-4" variant="soft" onclick={goToDashboard}>Buka dashboard</Button>
  </section>
{/if}
