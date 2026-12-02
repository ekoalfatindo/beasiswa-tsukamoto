<script>
  import { onMount } from 'svelte'
  import Swal from 'sweetalert2'
  import { ArrowLeft, CircleCheck, Upload } from 'lucide-svelte'
  import Button from '../../components/ui/Button.svelte'
  import ErrorState from '../../components/ui/ErrorState.svelte'
  import Input from '../../components/ui/Input.svelte'
  import NumberInput from '../../components/ui/NumberInput.svelte'
  import PageHeader from '../../components/ui/PageHeader.svelte'
  import Select from '../../components/ui/Select.svelte'
  import TableSkeleton from '../../components/ui/TableSkeleton.svelte'
  import { api, ApiError } from '../../api/client.js'
  import { toast } from '../../stores/toast.svelte.js'
  import { router } from '../../router.svelte.js'

  let { id } = $props()

  let scheme = $state(null)
  let application = $state(null)
  let loading = $state(true)
  let error = $state('')
  let saving = $state(false)
  let uploading = $state(null)
  let values = $state({})

  const editable = $derived(
    application && ['draft', 'revision_required'].includes(application.status),
  )

  async function load() {
    loading = true
    error = ''
    try {
      const res = await api.get(`/my/scholarships/${id}`)
      scheme = res.data.scheme
      application = res.data.application
      values = {}
      for (const v of application?.values ?? []) {
        values[v.criteria_id] = {
          value_numeric: v.value_numeric ?? '',
          value_text: v.value_text ?? '',
          value_category: v.value_category ?? '',
        }
      }
    } catch (e) {
      error = e instanceof ApiError ? e.message : 'Gagal memuat data.'
    } finally {
      loading = false
    }
  }

  onMount(load)

  async function ensureApplication() {
    if (application) return application
    const res = await api.post(`/my/scholarships/${id}/apply`)
    application = res.data
    return application
  }

  async function saveValues() {
    saving = true
    try {
      const app = await ensureApplication()
      const payload = Object.entries(values).map(([criteria_id, v]) => ({
        criteria_id: Number(criteria_id),
        value_numeric: v.value_numeric === '' ? null : Number(v.value_numeric),
        value_text: v.value_text || null,
        value_category: v.value_category || null,
      }))
      const res = await api.put(`/my/applications/${app.id}/values`, { values: payload })
      application = res.data
      toast.success('Data tersimpan.')
    } catch (e) {
      toast.error(e instanceof ApiError ? Object.values(e.errors ?? {}).flat()[0] ?? e.message : 'Gagal menyimpan.')
    } finally {
      saving = false
    }
  }

  async function submit() {
    saving = true
    try {
      await saveValuesQuiet()
      const res = await api.post(`/my/applications/${application.id}/submit`)
      application = res.data
      toast.success('Aplikasi berhasil dikirim.')
    } catch (e) {
      toast.error(e instanceof ApiError ? Object.values(e.errors ?? {}).flat()[0] ?? e.message : 'Gagal mengirim aplikasi.')
    } finally {
      saving = false
    }
  }

  async function saveValuesQuiet() {
    const app = await ensureApplication()
    const payload = Object.entries(values).map(([criteria_id, v]) => ({
      criteria_id: Number(criteria_id),
      value_numeric: v.value_numeric === '' ? null : Number(v.value_numeric),
      value_text: v.value_text || null,
      value_category: v.value_category || null,
    }))
    const res = await api.put(`/my/applications/${app.id}/values`, { values: payload })
    application = res.data
  }

  async function uploadDoc(criterion) {
    const input = document.createElement('input')
    input.type = 'file'
    input.accept = '.pdf,.jpg,.jpeg,.png,.webp,.doc,.docx'
    input.onchange = async () => {
      const file = input.files?.[0]
      if (!file) return
      const app = await ensureApplication()
      uploading = criterion.code
      try {
        const fd = new FormData()
        fd.append('document_type', criterion.code)
        fd.append('file', file)
        // fetch manual karena client.js hanya JSON
        const token = localStorage.getItem('tsukamoto.token')
        const res = await fetch(`${(import.meta.env.VITE_API_URL ?? 'http://127.0.0.1:8000/api/v1').replace(/\/$/, '')}/my/applications/${app.id}/documents`, {
          method: 'POST',
          headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' },
          body: fd,
        })
        const payload = await res.json()
        if (!res.ok) throw new ApiError(payload?.message ?? 'Upload gagal.', res.status, payload?.errors ?? {})
        toast.success('Dokumen diunggah.')
        load()
      } catch (e) {
        toast.error(e instanceof ApiError ? e.message : 'Upload gagal.')
      } finally {
        uploading = null
      }
    }
    input.click()
  }

  const statusLabel = {
    draft: 'Draft', submitted: 'Diajukan', under_verification: 'Dalam Verifikasi',
    revision_required: 'Perlu Revisi', approved: 'Terverifikasi', rejected: 'Ditolak',
  }
  const docStatusLabel = { pending: 'Menunggu', under_review: 'Ditinjau', verified: 'Terverifikasi', rejected: 'Ditolak' }
</script>

{#if loading}
  <TableSkeleton rows={6} />
{:else if error}
  <ErrorState message={error} onretry={load} />
{:else if scheme}
  <button type="button" class="mb-3 inline-flex items-center gap-1 text-sm font-semibold text-muted hover:text-primary" onclick={() => router.navigate('/beasiswa-saya')}>
    <ArrowLeft class="size-4" /> Kembali
  </button>

  <PageHeader eyebrow={scheme.code} title={scheme.name} subtitle={scheme.requirements ?? ''}>
    {#if application}
      <span class="rounded-full bg-primary-50 px-3 py-1 text-xs font-bold text-primary">
        {statusLabel[application.status] ?? application.status}
      </span>
    {/if}
  </PageHeader>

  <!-- Dokumen -->
  {#if scheme.criteria?.some((c) => c.requires_document)}
    <div class="mb-4 rounded-2xl border border-line bg-white p-5">
      <h3 class="text-sm font-bold text-ink">Dokumen Persyaratan</h3>
      <div class="mt-3 space-y-2">
        {#each scheme.criteria.filter((c) => c.requires_document) as c}
          {@const doc = application?.documents?.find((d) => d.document_type === c.code)}
          <div class="flex items-center justify-between rounded-xl border border-line px-4 py-2.5 text-sm">
            <div>
              <p class="font-semibold text-ink">{c.name}</p>
              <p class="text-xs text-muted">{doc ? `${doc.original_name} · ${docStatusLabel[doc.status] ?? doc.status}${doc.rejection_reason ? ` — ${doc.rejection_reason}` : ''}` : 'Belum diunggah'}</p>
            </div>
            {#if editable}
              <Button size="sm" variant="outline" loading={uploading === c.code} onclick={() => uploadDoc(c)}>
                <Upload class="size-3.5" /> {doc ? 'Ganti' : 'Unggah'}
              </Button>
            {/if}
          </div>
        {/each}
      </div>
    </div>
  {/if}

  <!-- Form kriteria -->
  <div class="rounded-2xl border border-line bg-white p-5">
    <h3 class="text-sm font-bold text-ink">Data Kelengkapan</h3>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
      {#each scheme.criteria ?? [] as c}
        {@const v = values[c.id] ??= { value_numeric: '', value_text: '', value_category: '' }}
        <div class="sm:col-span-{c.input_type === 'text' ? 2 : 1}">
          {#if c.source === 'mahasiswa'}
            <p class="text-xs font-semibold text-muted">{c.name} <span class="font-normal">(dari data mahasiswa)</span></p>
          {:else if c.data_type === 'category'}
            <Select
              label="{c.name}{c.is_required ? ' *' : ''}"
              bind:value={v.value_category}
              disabled={!editable}
              options={[
                { value: '', label: '— pilih —' },
                ...(c.category_options ?? []).map((o) => ({ value: o.value, label: o.label ?? o.value })),
              ]}
            />
          {:else if c.data_type === 'text'}
            <Input label="{c.name}{c.is_required ? ' *' : ''}" bind:value={v.value_text} disabled={!editable} />
          {:else}
            <NumberInput
              label="{c.name}{c.is_required ? ' *' : ''}"
              allowDecimal
              decimals={4}
              bind:value={v.value_numeric}
              disabled={!editable}
              hint={c.unit ? `Satuan: ${c.unit}` : ''}
            />
          {/if}
        </div>
      {/each}
    </div>

    {#if editable}
      <div class="mt-5 flex gap-2 border-t border-line pt-4">
        <Button variant="outline" loading={saving} onclick={saveValues}>Simpan Draft</Button>
        <Button loading={saving} onclick={submit}><CircleCheck class="size-4" /> Ajukan Beasiswa</Button>
      </div>
    {:else if application?.status === 'submitted' || application?.status === 'under_verification' || application?.status === 'approved'}
      <p class="mt-4 rounded-xl bg-primary-50 p-3 text-sm text-ink">
        {#if application.status === 'approved'}Dokumen dan data Anda telah diverifikasi. Hasil seleksi akan diumumkan sesuai kebijakan panitia.{:else}Aplikasi Anda sedang dalam proses verifikasi. Anda akan mendapat notifikasi bila ada perubahan status.{/if}
      </p>
    {:else if application?.verification_notes}
      <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
        <b>Catatan verifikator:</b> {application.verification_notes}
        <p class="mt-1 text-xs">Silakan perbaiki data/dokumen lalu ajukan kembali.</p>
      </div>
    {/if}
  </div>
{/if}
