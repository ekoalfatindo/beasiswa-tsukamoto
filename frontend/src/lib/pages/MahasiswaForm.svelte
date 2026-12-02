<script>
  import { onMount } from 'svelte'
  import { ArrowLeft, Calculator, Info, Save } from 'lucide-svelte'
  import Button from '../components/ui/Button.svelte'
  import ErrorState from '../components/ui/ErrorState.svelte'
  import Input from '../components/ui/Input.svelte'
  import NumberInput from '../components/ui/NumberInput.svelte'
  import Link from '../components/ui/Link.svelte'
  import PageHeader from '../components/ui/PageHeader.svelte'
  import ScoreBadge from '../components/ui/ScoreBadge.svelte'
  import { api } from '../api/client.js'
  import { toast } from '../stores/toast.svelte.js'
  import { router } from '../router.svelte.js'
  import {
    fieldErrors,
    formatDateTime,
    formatRupiah,
    formatScore,
  } from '../utils/format.js'

  let { mode = 'create', id = null } = $props()

  const isEdit = $derived(mode === 'edit')

  let form = $state({
    nama: '',
    nama_pt: '',
    nim: '',
    alamat: '',
    telp: '',
    ipk: '',
    penghasilan_ortu: '',
  })
  let existing = $state(null)
  let loading = $state(false)
  let loadError = $state('')
  let saving = $state(false)
  let errors = $state({})
  let serverMessage = $state('')

  const incomePreview = $derived(
    form.penghasilan_ortu !== '' && form.penghasilan_ortu !== null && Number(form.penghasilan_ortu) >= 0
      ? formatRupiah(form.penghasilan_ortu)
      : '—',
  )

  onMount(() => {
    if (isEdit) loadStudent()
  })

  async function loadStudent() {
    loading = true
    loadError = ''

    try {
      const response = await api.get(`/mahasiswas/${id}`)
      existing = response.data
      form = {
        nama: existing.nama,
        nama_pt: existing.nama_pt,
        nim: existing.nim,
        alamat: existing.alamat,
        telp: existing.telp,
        ipk: String(existing.ipk),
        penghasilan_ortu: String(existing.penghasilan_ortu),
      }
    } catch (requestError) {
      loadError = requestError.message
    } finally {
      loading = false
    }
  }

  function validate() {
    const next = {}

    if (!form.nama.trim()) next.nama = 'Nama mahasiswa wajib diisi.'
    if (!form.nama_pt.trim()) next.nama_pt = 'Nama perguruan tinggi wajib diisi.'
    if (!form.nim.trim()) next.nim = 'NIM wajib diisi.'
    if (!form.alamat.trim()) next.alamat = 'Alamat wajib diisi.'
    if (!form.telp.trim()) next.telp = 'Nomor telepon wajib diisi.'
    else if (!/^[0-9+\-().\s]{6,25}$/.test(form.telp.trim())) next.telp = 'Nomor telepon tidak valid.'

    const ipk = Number(form.ipk)
    if (form.ipk === '' || form.ipk === null || form.ipk === undefined || Number.isNaN(ipk)) {
      next.ipk = 'IPK wajib diisi.'
    } else if (ipk < 0 || ipk > 4) {
      next.ipk = 'IPK harus antara 0 dan 4.'
    }

    const income = Number(form.penghasilan_ortu)
    if (
      form.penghasilan_ortu === '' ||
      form.penghasilan_ortu === null ||
      form.penghasilan_ortu === undefined ||
      Number.isNaN(income)
    ) {
      next.penghasilan_ortu = 'Penghasilan orang tua wajib diisi.'
    } else if (income < 0) {
      next.penghasilan_ortu = 'Penghasilan orang tua tidak boleh negatif.'
    }

    return next
  }

  async function handleSubmit(event) {
    event.preventDefault()

    const next = validate()
    errors = next
    serverMessage = ''

    if (Object.keys(next).length > 0) return

    saving = true

    const payload = {
      nama: form.nama.trim(),
      nama_pt: form.nama_pt.trim(),
      nim: form.nim.trim(),
      alamat: form.alamat.trim(),
      telp: form.telp.trim(),
      ipk: Number(form.ipk),
      penghasilan_ortu: Math.round(Number(form.penghasilan_ortu)),
    }

    try {
      if (isEdit) {
        await api.put(`/mahasiswas/${id}`, payload)
        toast.success('Data mahasiswa berhasil diperbarui.', 'Perubahan tersimpan')
      } else {
        await api.post('/mahasiswas', payload)
        toast.success('Data mahasiswa berhasil disimpan.', 'Mahasiswa ditambahkan')
      }

      router.navigate('/mahasiswa')
    } catch (requestError) {
      if (requestError.errors && Object.keys(requestError.errors).length > 0) {
        errors = fieldErrors(requestError.errors)
        serverMessage = 'Periksa kembali data yang Anda isi.'
      } else {
        serverMessage = requestError.message
        toast.error(requestError.message)
      }
    } finally {
      saving = false
    }
  }
</script>

<PageHeader
  eyebrow={isEdit ? 'Ubah data' : 'Data baru'}
  title={isEdit ? 'Ubah Data Mahasiswa' : 'Tambah Mahasiswa'}
  subtitle={isEdit
    ? 'Perbarui data mahasiswa. Skor prioritas dihitung ulang otomatis setelah disimpan.'
    : 'Lengkapi data mahasiswa untuk menghitung skor prioritas beasiswa.'}
>
  <Link
    href="/mahasiswa"
    class="inline-flex items-center justify-center gap-2 rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink transition hover:border-primary/30 hover:bg-primary-50 hover:text-primary"
  >
    <ArrowLeft class="size-4" aria-hidden="true" />
    Kembali
  </Link>
</PageHeader>

{#if loading}
  <div class="grid gap-5 xl:grid-cols-[1fr_340px]">
    <div class="surface-card h-[520px] animate-pulse"></div>
    <div class="surface-card h-64 animate-pulse"></div>
  </div>
{:else if loadError}
  <div class="surface-card">
    <ErrorState message={loadError} onretry={loadStudent} />
  </div>
{:else}
  <form onsubmit={handleSubmit} novalidate>
    <div class="grid gap-5 xl:grid-cols-[1fr_340px]">
      <div class="surface-card p-5 sm:p-6">
        {#if serverMessage}
          <div
            class="mb-5 flex items-start gap-2.5 rounded-xl border border-amber-100 bg-amber-50 px-3.5 py-3 text-xs font-medium text-amber-800"
            role="alert"
          >
            <Info class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <span>{serverMessage}</span>
          </div>
        {/if}

        <div class="flex items-center gap-2.5">
          <span class="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary">
            <Calculator class="size-4" aria-hidden="true" />
          </span>
          <div>
            <h2 class="text-sm font-bold text-ink">Informasi mahasiswa</h2>
            <p class="text-[11px] text-muted">Seluruh kolom bertanda bintang wajib diisi.</p>
          </div>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
          <div class="sm:col-span-2">
            <Input
              label="Nama mahasiswa"
              placeholder="Nama lengkap"
              bind:value={form.nama}
              error={errors.nama ?? ''}
              maxlength="80"
              required
            />
          </div>

          <Input
            label="Perguruan tinggi"
            placeholder="Nama perguruan tinggi"
            bind:value={form.nama_pt}
            error={errors.nama_pt ?? ''}
            maxlength="120"
            required
          />

          <Input
            label="NIM"
            placeholder="Nomor induk mahasiswa"
            bind:value={form.nim}
            error={errors.nim ?? ''}
            maxlength="30"
            required
          />

          <Input
            label="Telepon"
            placeholder="0812-3456-7890"
            bind:value={form.telp}
            error={errors.telp ?? ''}
            hint="Gunakan angka, spasi, tanda hubung, atau +."
            maxlength="25"
            required
          />

          <NumberInput
            label="IPK"
            allowDecimal
            decimals={2}
            placeholder="Contoh: 3,25"
            bind:value={form.ipk}
            error={errors.ipk ?? ''}
            hint="Skala 0 sampai 4, gunakan koma untuk desimal."
            required
          />

          <div class="sm:col-span-2">
            <NumberInput
              label="Penghasilan orang tua"
              prefix="Rp"
              placeholder="Contoh: 3.250.000"
              bind:value={form.penghasilan_ortu}
              error={errors.penghasilan_ortu ?? ''}
              hint="Masukkan nominal rupiah per bulan; pemisah ribuan otomatis ditambahkan."
              required
            />
            <p class="mt-1.5 text-[11px] font-semibold text-primary">
              Nominal terbaca: {incomePreview}
            </p>
          </div>

          <div class="sm:col-span-2">
            <Input
              label="Alamat"
              placeholder="Alamat lengkap"
              bind:value={form.alamat}
              error={errors.alamat ?? ''}
              maxlength="255"
              required
            />
          </div>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-end gap-2 border-t border-line pt-5">
          <Link
            href="/mahasiswa"
            class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold text-muted transition hover:bg-canvas hover:text-ink"
          >
            Batal
          </Link>
          <Button type="submit" loading={saving}>
            {#if !saving}
              <Save class="size-4" aria-hidden="true" />
            {/if}
            {isEdit ? 'Simpan perubahan' : 'Simpan mahasiswa'}
          </Button>
        </div>
      </div>

      <aside class="space-y-4">
        {#if isEdit && existing}
          <section class="surface-card p-5">
            <h3 class="text-sm font-bold text-ink">Skor saat ini</h3>
            <div class="mt-3 flex items-center justify-between gap-3">
              <ScoreBadge score={existing.score?.score ?? null} showLabel />
              <span class="text-[11px] font-medium text-muted">
                {formatDateTime(existing.score?.calculated_at)}
              </span>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3">
              <div class="rounded-xl bg-canvas/70 p-3">
                <p class="text-[10px] font-bold tracking-wide text-muted uppercase">IPK</p>
                <p class="mt-1 text-sm font-bold text-ink">{formatScore(existing.ipk)}</p>
              </div>
              <div class="rounded-xl bg-canvas/70 p-3">
                <p class="text-[10px] font-bold tracking-wide text-muted uppercase">Penghasilan</p>
                <p class="mt-1 text-sm font-bold text-ink">
                  {formatRupiah(existing.penghasilan_ortu)}
                </p>
              </div>
            </div>
            <p class="mt-4 text-[11px] leading-relaxed text-muted">
              Skor akan dihitung ulang otomatis setelah perubahan disimpan.
            </p>
          </section>
        {:else}
          <section class="surface-card p-5">
            <h3 class="text-sm font-bold text-ink">Skor otomatis</h3>
            <p class="mt-2 text-[11px] leading-relaxed text-muted">
              Setelah data disimpan, sistem langsung menghitung skor prioritas dengan metode Fuzzy
              Tsukamoto berdasarkan IPK dan penghasilan orang tua.
            </p>
          </section>
        {/if}

        <section class="rounded-2xl border border-line bg-white/70 p-5">
          <h3 class="text-sm font-bold text-ink">Panduan pengisian</h3>
          <ul class="mt-3 space-y-2.5 text-[11px] leading-relaxed text-muted">
            <li class="flex gap-2">
              <span class="mt-1.5 size-1 shrink-0 rounded-full bg-secondary" aria-hidden="true"></span>
              IPK menggunakan skala 0–4 dengan dua digit desimal.
            </li>
            <li class="flex gap-2">
              <span class="mt-1.5 size-1 shrink-0 rounded-full bg-secondary" aria-hidden="true"></span>
              Penghasilan diisi nominal rupiah per bulan, bukan dalam juta.
            </li>
            <li class="flex gap-2">
              <span class="mt-1.5 size-1 shrink-0 rounded-full bg-secondary" aria-hidden="true"></span>
              NIM harus unik dan tidak boleh sama dengan mahasiswa lain.
            </li>
            <li class="flex gap-2">
              <span class="mt-1.5 size-1 shrink-0 rounded-full bg-secondary" aria-hidden="true"></span>
              Nomor telepon dapat diawali +62 atau 0.
            </li>
          </ul>
        </section>
      </aside>
    </div>
  </form>
{/if}