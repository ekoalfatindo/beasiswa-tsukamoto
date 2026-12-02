<script>
  import { onMount } from 'svelte'
  import Swal from 'sweetalert2'
  import {
    BadgeCheck, BookOpen, CalendarDays, ChevronLeft, ClipboardList, FileText,
    GitBranch, Play, Plus, Save, Settings2, Trash2, Users, Vote,
  } from 'lucide-svelte'
  import Button from '../../components/ui/Button.svelte'
  import EmptyState from '../../components/ui/EmptyState.svelte'
  import ErrorState from '../../components/ui/ErrorState.svelte'
  import Input from '../../components/ui/Input.svelte'
  import Modal from '../../components/ui/Modal.svelte'
  import NumberInput from '../../components/ui/NumberInput.svelte'
  import PageHeader from '../../components/ui/PageHeader.svelte'
  import Select from '../../components/ui/Select.svelte'
  import TableSkeleton from '../../components/ui/TableSkeleton.svelte'
  import MembershipChart from '../../components/dss/MembershipChart.svelte'
  import { api, ApiError } from '../../api/client.js'
  import { auth } from '../../stores/auth.svelte.js'
  import { toast } from '../../stores/toast.svelte.js'
  import { router } from '../../router.svelte.js'
  import { formatDate, formatDateTime, formatNumber, formatScore } from '../../utils/format.js'

  let { id } = $props()

  let scheme = $state(null)
  let validation = $state(null)
  let loading = $state(true)
  let error = $state('')
  let tab = $state('ringkasan')

  const tabs = [
    { key: 'ringkasan', label: 'Ringkasan', icon: Settings2 },
    { key: 'kriteria', label: 'Kriteria', icon: ClipboardList },
    { key: 'variabel', label: 'Variabel & MF', icon: GitBranch },
    { key: 'rules', label: 'Rule Base', icon: Vote },
    { key: 'kuota', label: 'Kuota', icon: Users },
    { key: 'pendaftaran', label: 'Pendaftaran', icon: FileText },
    { key: 'simulasi', label: 'Simulasi', icon: Play },
    { key: 'assessment', label: 'Assessment & Ranking', icon: BadgeCheck },
    { key: 'komite', label: 'Komite', icon: Vote },
    { key: 'versi', label: 'Versi', icon: CalendarDays },
  ]

  // ---------- data loads ----------
  async function load() {
    loading = true
    error = ''
    try {
      const res = await api.get(`/schemes/${id}`)
      scheme = res.data.scheme
      validation = res.data.validation
    } catch (e) {
      error = e instanceof ApiError ? e.message : 'Gagal memuat skema.'
    } finally {
      loading = false
    }
  }

  onMount(load)

  async function reload() { await load() }

  // ---------- criteria ----------
  let critForm = $state(null)
  let critOpen = $state(false)
  let critSaving = $state(false)

  function emptyCriterion() {
    return {
      code: '', name: '', description: '', data_type: 'decimal', unit: '',
      min_value: '', max_value: '', input_type: 'number', is_required: true,
      is_active: true, sort_order: 0, source: 'application', requires_document: false,
      is_fuzzy_input: false, is_eligibility_filter: false, visible_to_student: true,
      category_options: '',
    }
  }

  function openCriterion(c = null) {
    critForm = c
      ? { ...c, category_options: Array.isArray(c.category_options) ? c.category_options.map((o) => `${o.value}|${o.label}`).join('\n') : '' }
      : emptyCriterion()
    critOpen = true
  }

  async function saveCriterion() {
    critSaving = true
    try {
      const payload = { ...critForm }
      payload.min_value = payload.min_value === '' ? null : Number(payload.min_value)
      payload.max_value = payload.max_value === '' ? null : Number(payload.max_value)
      payload.sort_order = Number(payload.sort_order || 0)
      payload.category_options = payload.category_options
        ? payload.category_options.split('\n').map((l) => l.trim()).filter(Boolean).map((l) => {
            const [value, label] = l.split('|')
            return { value: value?.trim(), label: (label ?? value)?.trim() }
          })
        : null
      if (critForm.id) {
        await api.put(`/criteria/${critForm.id}`, payload)
      } else {
        await api.post(`/schemes/${id}/criteria`, payload)
      }
      toast.success('Kriteria disimpan.')
      critOpen = false
      reload()
    } catch (e) {
      toast.error(e instanceof ApiError ? Object.values(e.errors ?? {}).flat()[0] ?? e.message : 'Gagal menyimpan kriteria.')
    } finally {
      critSaving = false
    }
  }

  async function deleteCriterion(c) {
    const ok = await Swal.fire({ title: 'Hapus kriteria?', text: c.name, icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' })
    if (!ok.isConfirmed) return
    await api.delete(`/criteria/${c.id}`)
    toast.success('Kriteria dihapus.')
    reload()
  }

  // ---------- variables & MF ----------
  let varForm = $state(null)
  let varOpen = $state(false)
  let varSaving = $state(false)
  let mfForm = $state(null)
  let mfVariable = $state(null)
  let mfOpen = $state(false)
  let mfSaving = $state(false)
  let chartMf = $state(null)
  let chartData = $state(null)

  function emptyVariable() {
    return { criteria_id: '', code: '', name: '', role: 'input', data_type: 'decimal', domain_min: 0, domain_max: 100, unit: '', normalization: '', is_active: true, sort_order: 0 }
  }

  function openVariable(v = null) {
    varForm = v ? { ...v } : emptyVariable()
    varOpen = true
  }

  async function saveVariable() {
    varSaving = true
    try {
      const payload = {
        ...varForm,
        criteria_id: varForm.criteria_id || null,
        domain_min: Number(varForm.domain_min),
        domain_max: Number(varForm.domain_max),
        sort_order: Number(varForm.sort_order || 0),
      }
      if (varForm.id) await api.put(`/variables/${varForm.id}`, payload)
      else await api.post(`/schemes/${id}/variables`, payload)
      toast.success('Variabel fuzzy disimpan.')
      varOpen = false
      reload()
    } catch (e) {
      toast.error(e instanceof ApiError ? Object.values(e.errors ?? {}).flat()[0] ?? e.message : 'Gagal menyimpan variabel.')
    } finally {
      varSaving = false
    }
  }

  async function deleteVariable(v) {
    const ok = await Swal.fire({ title: 'Hapus variabel?', text: `${v.name} beserta rule terkait akan dihapus.`, icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' })
    if (!ok.isConfirmed) return
    await api.delete(`/variables/${v.id}`)
    toast.success('Variabel dihapus.')
    reload()
  }

  const mfTypes = [
    { value: 'linear_up', label: 'Linear Naik (0→1)' },
    { value: 'linear_down', label: 'Linear Turun (1→0)' },
    { value: 'triangular', label: 'Triangular (a,b,c)' },
    { value: 'trapezoidal', label: 'Trapezoidal (a,b,c,d)' },
  ]

  function mfParamKeys(type) {
    if (type === 'triangular') return ['a', 'b', 'c']
    if (type === 'trapezoidal') return ['a', 'b', 'c', 'd']
    return ['a', 'b']
  }

  function openMf(v, mf = null) {
    mfVariable = v
    mfForm = mf
      ? { ...mf }
      : { code: '', label: '', type: 'linear_up', parameters: { a: v.domain_min, b: v.domain_max }, sort_order: (v.membership_functions?.length ?? 0) + 1 }
    mfOpen = true
  }

  async function saveMf() {
    mfSaving = true
    try {
      const params = {}
      for (const k of mfParamKeys(mfForm.type)) params[k] = Number(mfForm.parameters[k] ?? 0)
      const payload = { ...mfForm, parameters: params }
      if (mfForm.id) await api.put(`/membership-functions/${mfForm.id}`, payload)
      else await api.post(`/variables/${mfVariable.id}/membership-functions`, payload)
      toast.success('Membership function disimpan.')
      mfOpen = false
      reload()
    } catch (e) {
      toast.error(e instanceof ApiError ? Object.values(e.errors ?? {}).flat()[0] ?? e.message : 'Gagal menyimpan MF.')
    } finally {
      mfSaving = false
    }
  }

  async function deleteMf(mf) {
    const ok = await Swal.fire({ title: 'Hapus membership function?', text: mf.label, icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' })
    if (!ok.isConfirmed) return
    await api.delete(`/membership-functions/${mf.id}`)
    toast.success('Membership function dihapus.')
    reload()
  }

  async function openChart(mf) {
    chartMf = mf
    chartData = null
    try {
      const res = await api.get(`/membership-functions/${mf.id}/chart`)
      chartData = res.data
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal memuat grafik.')
      chartMf = null
    }
  }

  // ---------- rules ----------
  let ruleForm = $state(null)
  let ruleOpen = $state(false)
  let ruleSaving = $state(false)

  const outputVariables = $derived((scheme?.variables ?? []).filter((v) => v.role === 'output'))
  const outputSets = $derived(
    outputVariables.find((v) => v.code === ruleForm?.output_variable_code)?.membership_functions ?? [],
  )

  function emptyRule() {
    const outVar = outputVariables[0]
    return {
      code: '', name: '', description: '', operator: 'AND',
      output_variable_code: outVar?.code ?? '', output_membership_code: outVar?.membership_functions?.[0]?.code ?? '',
      priority: 0, is_active: true,
      conditions: [{ variable_code: '', membership_code: '' }],
    }
  }

  function openRule(r = null) {
    if (r) {
      const outVarCode = r.output_membership_function?.variable?.code
      ruleForm = {
        id: r.id, code: r.code, name: r.name, description: r.description ?? '',
        operator: r.operator, output_variable_code: outVarCode ?? '',
        output_membership_code: r.output_membership_function?.code ?? '',
        priority: r.priority, is_active: r.is_active,
        conditions: (r.conditions ?? []).map((c) => ({
          variable_code: c.variable?.code, membership_code: c.membership_function?.code,
        })),
      }
    } else {
      ruleForm = emptyRule()
    }
    ruleOpen = true
  }

  function ruleSetsFor(varCode) {
    return (scheme?.variables ?? []).find((v) => v.code === varCode)?.membership_functions ?? []
  }

  async function saveRule() {
    ruleSaving = true
    try {
      const payload = {
        ...ruleForm,
        conditions: ruleForm.conditions.filter((c) => c.variable_code && c.membership_code),
      }
      if (ruleForm.id) await api.put(`/rules/${ruleForm.id}`, payload)
      else await api.post(`/schemes/${id}/rules`, payload)
      toast.success('Rule disimpan.')
      ruleOpen = false
      reload()
    } catch (e) {
      toast.error(e instanceof ApiError ? Object.values(e.errors ?? {}).flat()[0] ?? e.message : 'Gagal menyimpan rule.')
    } finally {
      ruleSaving = false
    }
  }

  async function toggleRule(r) {
    await api.post(`/rules/${r.id}/toggle`)
    reload()
  }

  async function deleteRule(r) {
    const ok = await Swal.fire({ title: 'Hapus rule?', text: `${r.code} — ${r.name}`, icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' })
    if (!ok.isConfirmed) return
    await api.delete(`/rules/${r.id}`)
    toast.success('Rule dihapus.')
    reload()
  }

  async function runValidation() {
    try {
      const res = await api.get(`/schemes/${id}/validate`)
      validation = res.data
      toast.success(`Validasi: ${res.data.status}`)
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Validasi gagal.')
    }
  }

  // ---------- quotas ----------
  let quotaForm = $state(null)
  let quotaOpen = $state(false)
  let quotaSaving = $state(false)

  function openQuota(q = null) {
    quotaForm = q ? { ...q } : { scope: 'fakultas', scope_value: '', quota: 0 }
    quotaOpen = true
  }

  async function saveQuota() {
    quotaSaving = true
    try {
      if (quotaForm.id) await api.put(`/quotas/${quotaForm.id}`, { ...quotaForm, quota: Number(quotaForm.quota) })
      else await api.post(`/schemes/${id}/quotas`, { ...quotaForm, quota: Number(quotaForm.quota) })
      toast.success('Kuota disimpan.')
      quotaOpen = false
      reload()
    } catch (e) {
      toast.error(e instanceof ApiError ? Object.values(e.errors ?? {}).flat()[0] ?? e.message : 'Gagal menyimpan kuota.')
    } finally {
      quotaSaving = false
    }
  }

  async function deleteQuota(q) {
    await api.delete(`/quotas/${q.id}`)
    toast.success('Kuota dihapus.')
    reload()
  }

  // ---------- applications ----------
  let applications = $state([])
  let appsMeta = $state(null)
  let appsLoading = $state(false)
  let appPage = $state(1)
  let appStatus = $state('')
  let appDetail = $state(null)

  async function loadApplications() {
    appsLoading = true
    try {
      const res = await api.get('/applications', { scheme_id: id, page: appPage, per_page: 10, status: appStatus || undefined })
      applications = res.data ?? []
      appsMeta = res.meta ?? null
    } catch {
      applications = []
    } finally {
      appsLoading = false
    }
  }

  async function openAppDetail(appId) {
    try {
      const res = await api.get(`/applications/${appId}`)
      appDetail = res.data
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal memuat detail.')
    }
  }

  async function verifyApp(approved) {
    const notes = await Swal.fire({
      title: approved ? 'Setujui aplikasi?' : 'Minta revisi?',
      input: 'textarea', inputLabel: 'Catatan', showCancelButton: true,
      confirmButtonText: approved ? 'Setujui' : 'Minta Revisi', cancelButtonText: 'Batal',
    })
    if (!notes.isConfirmed) return
    try {
      await api.post(`/applications/${appDetail.application.id}/verify`, { approved, notes: notes.value })
      toast.success('Verifikasi disimpan.')
      appDetail = null
      loadApplications()
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal memverifikasi.')
    }
  }

  async function rejectApp() {
    const reason = await Swal.fire({ title: 'Tolak aplikasi?', input: 'textarea', inputLabel: 'Alasan penolakan', inputAttributes: { required: true }, showCancelButton: true, confirmButtonText: 'Tolak', cancelButtonText: 'Batal' })
    if (!reason.isConfirmed) return
    try {
      await api.post(`/applications/${appDetail.application.id}/reject`, { reason: reason.value })
      toast.success('Aplikasi ditolak.')
      appDetail = null
      loadApplications()
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal menolak.')
    }
  }

  async function verifyDoc(doc, status) {
    const reason = status === 'rejected'
      ? await Swal.fire({ title: 'Tolak dokumen?', input: 'textarea', inputLabel: 'Alasan', inputAttributes: { required: true }, showCancelButton: true, confirmButtonText: 'Tolak', cancelButtonText: 'Batal' })
      : { isConfirmed: true, value: null }
    if (!reason.isConfirmed) return
    try {
      await api.post(`/documents/${doc.id}/verify`, { status, rejection_reason: reason.value ?? undefined })
      toast.success('Dokumen diperbarui.')
      openAppDetail(appDetail.application.id)
      loadApplications()
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal memverifikasi dokumen.')
    }
  }

  // ---------- simulations ----------
  let simulations = $state([])
  let simsLoading = $state(false)
  let simQuota = $state('')

  async function loadSimulations() {
    simsLoading = true
    try {
      const res = await api.get(`/schemes/${id}/simulations`, { per_page: 10 })
      simulations = res.data ?? []
    } catch { simulations = [] } finally { simsLoading = false }
  }

  async function runSimulation() {
    try {
      await api.post(`/schemes/${id}/simulations`, { quota: simQuota ? Number(simQuota) : undefined })
      toast.success('Simulasi selesai.')
      loadSimulations()
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Simulasi gagal.')
    }
  }

  // ---------- assessments ----------
  let assessments = $state([])
  let assessLoading = $state(false)
  let assessDetail = $state(null)

  async function loadAssessments() {
    assessLoading = true
    try {
      const res = await api.get(`/schemes/${id}/assessments`, { per_page: 10 })
      assessments = res.data ?? []
    } catch { assessments = [] } finally { assessLoading = false }
  }

  async function runAssessment() {
    const ok = await Swal.fire({ title: 'Jalankan assessment resmi?', text: 'Menggunakan versi konfigurasi approved/locked terbaru.', icon: 'question', showCancelButton: true, confirmButtonText: 'Jalankan', cancelButtonText: 'Batal' })
    if (!ok.isConfirmed) return
    try {
      await api.post(`/schemes/${id}/assessments`)
      toast.success('Assessment selesai.')
      loadAssessments()
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Assessment gagal.')
    }
  }

  async function openAssessment(a) {
    try {
      const res = await api.get(`/assessments/${a.id}`)
      assessDetail = res.data
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal memuat assessment.')
    }
  }

  async function explain(appId) {
    try {
      const res = await api.get(`/assessments/${assessDetail.id}/explainability/${appId}`)
      await Swal.fire({
        title: 'Detail Perhitungan Fuzzy',
        html: explainHtml(res.data),
        width: 760,
        confirmButtonText: 'Tutup',
      })
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal memuat detail.')
    }
  }

  function explainHtml(d) {
    const r = d.result
    const detail = r.detail ?? {}
    const rows = (detail.rules ?? []).map((rule) => `
      <tr>
        <td class="py-1 pr-2 font-mono text-xs">${rule.rule_code}</td>
        <td class="py-1 pr-2 text-xs">${rule.operator} · α=${formatScore(rule.alpha)}</td>
        <td class="py-1 pr-2 text-xs">${rule.output?.membership_code ?? '-'}</td>
        <td class="py-1 text-xs">${rule.z === null ? '—' : formatScore(rule.z)}</td>
      </tr>`).join('')
    return `
      <div style="text-align:left;font-size:13px">
        <p><b>Skor akhir:</b> ${r.score === null ? '—' : formatScore(r.score)} · status: ${r.status}</p>
        <p class="mt-2"><b>Rules dievaluasi:</b></p>
        <table style="width:100%;border-collapse:collapse;margin-top:4px">
          <tr style="text-align:left;color:#64748B"><th>Rule</th><th>Operator · α</th><th>Output</th><th>z</th></tr>
          ${rows || '<tr><td colspan="4">Tidak ada rule.</td></tr>'}
        </table>
        <p class="mt-2 text-xs text-slate-500">${detail.defuzzification?.formula ?? ''} = ${detail.defuzzification?.numerator ?? 0} / ${detail.defuzzification?.denominator ?? 0}</p>
      </div>`
  }

  async function committeeDecide(appId, currentStatus) {
    const { value: formValues } = await Swal.fire({
      title: 'Keputusan Komite',
      html: `
        <div style="text-align:left">
          <label style="font-size:12px">Status akhir</label>
          <select id="swal-status" class="swal2-input" style="width:100%">
            <option value="recommended" ${currentStatus === 'recommended' ? 'selected' : ''}>Lolos (recommended)</option>
            <option value="reserve" ${currentStatus === 'reserve' ? 'selected' : ''}>Cadangan (reserve)</option>
            <option value="not_recommended" ${currentStatus === 'not_recommended' ? 'selected' : ''}>Tidak Lolos</option>
          </select>
          <label style="font-size:12px">Alasan (wajib bila override)</label>
          <textarea id="swal-reason" class="swal2-textarea" placeholder="Alasan perubahan keputusan"></textarea>
        </div>`,
      focusConfirm: false,
      showCancelButton: true,
      confirmButtonText: 'Simpan Keputusan',
      cancelButtonText: 'Batal',
      preConfirm: () => ({
        final_status: document.getElementById('swal-status').value,
        reason: document.getElementById('swal-reason').value,
      }),
    })
    if (!formValues) return
    try {
      await api.post(`/assessments/${assessDetail.id}/decisions`, { application_id: appId, ...formValues })
      toast.success('Keputusan dicatat.')
      openAssessment({ id: assessDetail.id })
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal menyimpan keputusan.')
    }
  }

  async function finalizeAssessment() {
    const ok = await Swal.fire({ title: 'Finalisasi assessment?', text: 'Hasil tidak dapat diubah lagi.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Finalisasi', cancelButtonText: 'Batal' })
    if (!ok.isConfirmed) return
    try {
      await api.post(`/assessments/${assessDetail.id}/finalize`)
      toast.success('Assessment difinalisasi.')
      openAssessment({ id: assessDetail.id })
      loadAssessments()
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal finalisasi.')
    }
  }

  // ---------- versions ----------
  let versions = $state([])

  async function loadVersions() {
    try {
      const res = await api.get(`/schemes/${id}`)
      versions = res.data.scheme.versions ?? []
    } catch { versions = [] }
  }

  async function createVersion() {
    const { value: notes } = await Swal.fire({ title: 'Buat versi konfigurasi', input: 'textarea', inputLabel: 'Catatan (opsional)', showCancelButton: true, confirmButtonText: 'Buat', cancelButtonText: 'Batal' })
    if (notes === undefined) return
    try {
      await api.post(`/schemes/${id}/versions`, { notes })
      toast.success('Versi konfigurasi dibuat.')
      loadVersions()
      reload()
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal membuat versi.')
    }
  }

  async function approveVersion(v) {
    try {
      await api.post(`/schemes/${id}/versions/${v.id}/approve`)
      toast.success('Versi disetujui.')
      loadVersions()
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal menyetujui versi.')
    }
  }

  async function lockVersion(v) {
    try {
      await api.post(`/schemes/${id}/versions/${v.id}/lock`)
      toast.success('Versi dikunci.')
      loadVersions()
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : 'Gagal mengunci versi.')
    }
  }

  $effect(() => {
    if (tab === 'pendaftaran' && applications.length === 0 && !appsLoading) loadApplications()
    if (tab === 'simulasi' && simulations.length === 0 && !simsLoading) loadSimulations()
    if (tab === 'assessment' && assessments.length === 0 && !assessLoading) loadAssessments()
    if (tab === 'versi' && versions.length === 0) loadVersions()
  })

  const canEdit = $derived(auth.can('scheme-edit') || auth.can('fuzzy-config') || auth.can('rule-manage'))
  const statusLabel = {
    draft: 'Draft', configuration: 'Konfigurasi', ready_for_simulation: 'Siap Simulasi', simulation: 'Simulasi',
    approved: 'Disetujui', open_registration: 'Pendaftaran Dibuka', registration_closed: 'Pendaftaran Ditutup',
    administrative_verification: 'Verifikasi Administrasi', assessment: 'Penilaian', ranking: 'Peringkat',
    committee_review: 'Review Komite', finalized: 'Final', published: 'Diterbitkan',
  }
</script>

{#if loading}
  <TableSkeleton rows={8} />
{:else if error}
  <ErrorState message={error} onretry={load} />
{:else if scheme}
  <button type="button" class="mb-3 inline-flex items-center gap-1 text-sm font-semibold text-muted hover:text-primary" onclick={() => router.navigate('/beasiswa')}>
    <ChevronLeft class="size-4" /> Kembali ke skema
  </button>

  <PageHeader eyebrow={scheme.code} title={scheme.name} subtitle={scheme.description ?? ''}>
    <span class="rounded-full bg-primary-50 px-3 py-1 text-xs font-bold text-primary">{statusLabel[scheme.status] ?? scheme.status}</span>
  </PageHeader>

  <!-- Tabs -->
  <div class="mb-5 flex gap-1 overflow-x-auto rounded-2xl border border-line bg-white p-1.5">
    {#each tabs as t}
      {@const Icon = t.icon}
      <button
        type="button"
        class="flex shrink-0 items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition {tab === t.key ? 'bg-primary text-white shadow-soft' : 'text-muted hover:bg-canvas hover:text-ink'}"
        onclick={() => (tab = t.key)}
      >
        <Icon class="size-3.5" /> {t.label}
      </button>
    {/each}
  </div>

  <!-- Validasi panel -->
  {#if validation}
    <div class="mb-4 rounded-2xl border {validation.status === 'invalid' ? 'border-red-200 bg-red-50' : validation.status === 'warning' ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50'} px-4 py-3 text-sm">
      <span class="font-bold {validation.status === 'invalid' ? 'text-red-700' : validation.status === 'warning' ? 'text-amber-700' : 'text-emerald-700'}">
        Validasi konfigurasi: {validation.status === 'invalid' ? 'TIDAK VALID' : validation.status === 'warning' ? 'PERINGATAN' : 'VALID'}
      </span>
      {#if validation.issues?.length}
        <ul class="mt-1 list-inside list-disc text-xs opacity-80">
          {#each validation.issues.slice(0, 5) as issue}
            <li>[{issue.severity}] {issue.message}</li>
          {/each}
        </ul>
      {/if}
      <button type="button" class="ml-2 text-xs font-semibold underline" onclick={runValidation}>Periksa ulang</button>
    </div>
  {/if}

  {#if tab === 'ringkasan'}
    <div class="grid gap-4 md:grid-cols-3">
      <div class="rounded-2xl border border-line bg-white p-5">
        <p class="text-xs font-bold tracking-wide text-muted uppercase">Periode</p>
        <p class="mt-2 text-sm font-semibold text-ink">{formatDate(scheme.period_start)} — {formatDate(scheme.period_end)}</p>
        <p class="mt-1 text-xs text-muted">Pendaftaran: {formatDate(scheme.registration_start)} — {formatDate(scheme.registration_end)}</p>
      </div>
      <div class="rounded-2xl border border-line bg-white p-5">
        <p class="text-xs font-bold tracking-wide text-muted uppercase">Kuota</p>
        <p class="mt-2 text-2xl font-extrabold text-primary">{scheme.quota}</p>
        <p class="text-xs text-muted">+ {scheme.reserve_count} cadangan · verifikasi {scheme.requires_verification ? 'wajib' : 'tidak wajib'}</p>
      </div>
      <div class="rounded-2xl border border-line bg-white p-5">
        <p class="text-xs font-bold tracking-wide text-muted uppercase">Versi Aktif</p>
        <p class="mt-2 text-2xl font-extrabold text-ink">v{scheme.current_version ?? '-'}</p>
        <p class="text-xs text-muted">{scheme.variables?.length ?? 0} variabel · {scheme.rules?.length ?? 0} rule · {scheme.criteria?.length ?? 0} kriteria</p>
      </div>
    </div>
    {#if scheme.requirements}
      <div class="mt-4 rounded-2xl border border-line bg-white p-5">
        <p class="text-xs font-bold tracking-wide text-muted uppercase">Persyaratan</p>
        <p class="mt-2 whitespace-pre-line text-sm text-ink">{scheme.requirements}</p>
      </div>
    {/if}

  {:else if tab === 'kriteria'}
    <div class="rounded-2xl border border-line bg-white">
      <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
        <h3 class="text-sm font-bold text-ink">Kriteria Penilaian</h3>
        {#if auth.can('scheme-edit')}<Button size="sm" variant="soft" onclick={() => openCriterion()}><Plus class="size-3.5" /> Tambah</Button>{/if}
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead><tr class="border-b border-line text-left text-xs text-muted">
            <th class="px-5 py-2.5">Kode</th><th class="px-3 py-2.5">Nama</th><th class="px-3 py-2.5">Tipe</th><th class="px-3 py-2.5">Sumber</th><th class="px-3 py-2.5">Fuzzy</th><th class="px-3 py-2.5">Wajib</th><th class="px-5 py-2.5 text-right">Aksi</th>
          </tr></thead>
          <tbody>
            {#each scheme.criteria ?? [] as c}
              <tr class="border-b border-line/60 last:border-0">
                <td class="px-5 py-3 font-mono text-xs font-bold text-primary">{c.code}</td>
                <td class="px-3 py-3 font-semibold text-ink">{c.name}</td>
                <td class="px-3 py-3 text-xs text-muted">{c.data_type}{c.unit ? ` · ${c.unit}` : ''}</td>
                <td class="px-3 py-3 text-xs text-muted">{c.source}</td>
                <td class="px-3 py-3">{#if c.is_fuzzy_input}<span class="rounded bg-primary-50 px-1.5 py-0.5 text-[10px] font-bold text-primary">FUZZY</span>{/if}</td>
                <td class="px-3 py-3 text-xs">{c.is_required ? 'Ya' : '—'}</td>
                <td class="px-5 py-3 text-right">
                  {#if auth.can('scheme-edit')}
                    <button class="text-xs font-semibold text-primary hover:underline" onclick={() => openCriterion(c)}>Ubah</button>
                    <button class="ml-2 text-xs font-semibold text-danger hover:underline" onclick={() => deleteCriterion(c)}>Hapus</button>
                  {/if}
                </td>
              </tr>
            {:else}
              <tr><td colspan="7" class="px-5 py-8 text-center text-sm text-muted">Belum ada kriteria.</td></tr>
            {/each}
          </tbody>
        </table>
      </div>
    </div>

  {:else if tab === 'variabel'}
    <div class="space-y-4">
      {#if auth.can('fuzzy-config')}
        <div class="flex justify-end"><Button size="sm" variant="soft" onclick={() => openVariable()}><Plus class="size-3.5" /> Variabel Baru</Button></div>
      {/if}
      {#each scheme.variables ?? [] as v}
        <div class="rounded-2xl border border-line bg-white">
          <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-3.5">
            <div>
              <p class="text-sm font-bold text-ink">{v.name} <span class="font-mono text-xs text-primary">({v.code})</span></p>
              <p class="text-xs text-muted">
                {v.role === 'output' ? 'OUTPUT' : 'INPUT'} · domain {v.domain_min}–{v.domain_max}{v.unit ? ` ${v.unit}` : ''}
                {v.criteria_id ? ` · kriteria #${v.criteria_id}` : ''}
              </p>
            </div>
            <div class="flex items-center gap-2">
              {#if v.role === 'input' && auth.can('fuzzy-config')}
                <Button size="sm" variant="outline" onclick={() => openMf(v)}>+ MF</Button>
              {/if}
              {#if auth.can('fuzzy-config')}
                <Button size="sm" variant="ghost" onclick={() => openVariable(v)}>Ubah</Button>
                <Button size="sm" variant="ghost" class="text-danger" onclick={() => deleteVariable(v)}><Trash2 class="size-3.5" /></Button>
              {/if}
            </div>
          </div>
          <div class="grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-3">
            {#each v.membership_functions ?? [] as mf}
              <div class="rounded-xl border border-line bg-canvas/50 p-3">
                <div class="flex items-center justify-between">
                  <p class="text-sm font-bold text-ink">{mf.label} <span class="font-mono text-[10px] text-muted">{mf.type}</span></p>
                  <button class="text-xs font-semibold text-primary hover:underline" onclick={() => openChart(mf)}>Grafik</button>
                </div>
                <p class="mt-1 font-mono text-[11px] text-muted">{JSON.stringify(mf.parameters)}</p>
                {#if auth.can('fuzzy-config')}
                  <div class="mt-2 flex gap-2">
                    <button class="text-xs font-semibold text-primary hover:underline" onclick={() => openMf(v, mf)}>Ubah</button>
                    <button class="text-xs font-semibold text-danger hover:underline" onclick={() => deleteMf(mf)}>Hapus</button>
                  </div>
                {/if}
              </div>
            {:else}
              <p class="text-sm text-muted sm:col-span-2 xl:col-span-3">Belum ada membership function.</p>
            {/each}
          </div>
        </div>
      {:else}
        <EmptyState title="Belum ada variabel fuzzy" />
      {/each}
    </div>

  {:else if tab === 'rules'}
    <div class="rounded-2xl border border-line bg-white">
      <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
        <h3 class="text-sm font-bold text-ink">Rule Base <span class="text-xs font-normal text-muted">(IF … AND/OR … THEN output)</span></h3>
        {#if auth.can('rule-manage')}<Button size="sm" variant="soft" onclick={() => openRule()}><Plus class="size-3.5" /> Rule Baru</Button>{/if}
      </div>
      <div class="divide-y divide-line/60">
        {#each scheme.rules ?? [] as r}
          <div class="flex items-start justify-between gap-3 px-5 py-3.5 {r.is_active ? '' : 'opacity-50'}">
            <div class="min-w-0">
              <p class="text-sm font-bold text-ink"><span class="font-mono text-xs text-primary">{r.code}</span> {r.name}</p>
              <p class="mt-1 text-xs text-muted">
                IF {#each r.conditions ?? [] as c, i}{#if i > 0} {r.operator === 'OR' ? 'OR' : 'AND'} {/if}{c.variable?.code}={c.membership_function?.label ?? c.membership_function?.code}{/each}
                → {r.output_membership_function?.variable?.code}/{r.output_membership_function?.code}
              </p>
            </div>
            {#if auth.can('rule-manage')}
              <div class="flex shrink-0 items-center gap-2">
                <button class="rounded-full px-2 py-0.5 text-[10px] font-bold {r.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'}" onclick={() => toggleRule(r)}>{r.is_active ? 'AKTIF' : 'NONAKTIF'}</button>
                <button class="text-xs font-semibold text-primary hover:underline" onclick={() => openRule(r)}>Ubah</button>
                <button class="text-xs font-semibold text-danger hover:underline" onclick={() => deleteRule(r)}>Hapus</button>
              </div>
            {/if}
          </div>
        {:else}
          <p class="px-5 py-8 text-center text-sm text-muted">Belum ada rule.</p>
        {/each}
      </div>
    </div>

  {:else if tab === 'kuota'}
    <div class="rounded-2xl border border-line bg-white">
      <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
        <div>
          <h3 class="text-sm font-bold text-ink">Alokasi Kuota</h3>
          <p class="text-xs text-muted">Total {scheme.quota} · cadangan {scheme.reserve_count}</p>
        </div>
        {#if auth.can('scheme-edit')}<Button size="sm" variant="soft" onclick={() => openQuota()}><Plus class="size-3.5" /> Kuota Scope</Button>{/if}
      </div>
      <table class="w-full text-sm">
        <thead><tr class="border-b border-line text-left text-xs text-muted"><th class="px-5 py-2.5">Scope</th><th class="px-3 py-2.5">Nilai</th><th class="px-3 py-2.5">Kuota</th><th class="px-5 py-2.5 text-right">Aksi</th></tr></thead>
        <tbody>
          <tr class="border-b border-line/60"><td class="px-5 py-3 font-semibold">Total (skema)</td><td class="px-3 py-3 text-muted">—</td><td class="px-3 py-3 font-bold text-primary">{scheme.quota}</td><td></td></tr>
          {#each scheme.quotas ?? [] as q}
            <tr class="border-b border-line/60 last:border-0">
              <td class="px-5 py-3 text-xs font-bold uppercase text-muted">{q.scope}</td>
              <td class="px-3 py-3 text-sm">{q.scope_value ?? '—'}</td>
              <td class="px-3 py-3 font-bold">{q.quota}</td>
              <td class="px-5 py-3 text-right">
                {#if auth.can('scheme-edit')}
                  <button class="text-xs font-semibold text-primary hover:underline" onclick={() => openQuota(q)}>Ubah</button>
                  <button class="ml-2 text-xs font-semibold text-danger hover:underline" onclick={() => deleteQuota(q)}>Hapus</button>
                {/if}
              </td>
            </tr>
          {/each}
        </tbody>
      </table>
    </div>

  {:else if tab === 'pendaftaran'}
    <div class="rounded-2xl border border-line bg-white">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5">
        <h3 class="text-sm font-bold text-ink">Aplikasi Pendaftar</h3>
        <Select bind:value={appStatus} options={[
          { value: '', label: 'Semua status' },
          { value: 'draft', label: 'Draft' }, { value: 'submitted', label: 'Diajukan' },
          { value: 'under_verification', label: 'Verifikasi' }, { value: 'revision_required', label: 'Revisi' },
          { value: 'approved', label: 'Terverifikasi' }, { value: 'rejected', label: 'Ditolak' },
        ]} class="w-44" onchange={loadApplications} />
      </div>
      {#if appsLoading}
        <TableSkeleton rows={5} />
      {:else}
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted">
              <th class="px-5 py-2.5">No. Aplikasi</th><th class="px-3 py-2.5">Mahasiswa</th><th class="px-3 py-2.5">Fakultas/Prodi</th><th class="px-3 py-2.5">Status</th><th class="px-5 py-2.5 text-right">Aksi</th>
            </tr></thead>
            <tbody>
              {#each applications as app}
                <tr class="border-b border-line/60 last:border-0">
                  <td class="px-5 py-3 font-mono text-xs">{app.application_number}</td>
                  <td class="px-3 py-3"><p class="font-semibold text-ink">{app.mahasiswa?.nama}</p><p class="text-xs text-muted">{app.mahasiswa?.nim}</p></td>
                  <td class="px-3 py-3 text-xs text-muted">{app.mahasiswa?.fakultas}<br />{app.mahasiswa?.program_studi}</td>
                  <td class="px-3 py-3"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">{app.status_label ?? app.status}</span></td>
                  <td class="px-5 py-3 text-right"><button class="text-xs font-semibold text-primary hover:underline" onclick={() => openAppDetail(app.id)}>Detail</button></td>
                </tr>
              {:else}
                <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-muted">Belum ada pendaftar.</td></tr>
              {/each}
            </tbody>
          </table>
        </div>
        {#if appsMeta}<div class="border-t border-line px-5 py-3 text-xs text-muted">Halaman {appsMeta.current_page} / {appsMeta.last_page} · {appsMeta.total} aplikasi</div>{/if}
      {/if}
    </div>

  {:else if tab === 'simulasi'}
    <div class="rounded-2xl border border-line bg-white p-5">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h3 class="text-sm font-bold text-ink">Jalankan Simulasi</h3>
          <p class="text-xs text-muted">Simulasi tidak mengubah hasil seleksi resmi.</p>
        </div>
        <div class="flex items-end gap-2">
          <NumberInput label="Kuota simulasi (opsional)" bind:value={simQuota} class="w-44" />
          {#if auth.can('simulation-run')}<Button onclick={runSimulation} disabled={simsLoading}><Play class="size-4" /> Simulasikan</Button>{/if}
        </div>
      </div>
      <div class="mt-4 space-y-2">
        {#each simulations as s}
          <div class="flex items-center justify-between rounded-xl border border-line px-4 py-3 text-sm">
            <div>
              <p class="font-semibold text-ink">{s.name}</p>
              <p class="text-xs text-muted">{s.candidate_count} kandidat · {formatDateTime(s.created_at)}</p>
            </div>
            <div class="text-right text-xs text-muted">
              <p>Lolos: <b class="text-emerald-700">{s.summary?.recommended ?? 0}</b> · Cadangan: <b>{s.summary?.reserve ?? 0}</b></p>
            </div>
          </div>
        {:else}
          <p class="py-6 text-center text-sm text-muted">Belum ada simulasi.</p>
        {/each}
      </div>
    </div>

  {:else if tab === 'assessment'}
    <div class="rounded-2xl border border-line bg-white">
      <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
        <div>
          <h3 class="text-sm font-bold text-ink">Assessment Resmi</h3>
          <p class="text-xs text-muted">Hasil immutable, tersimpan sebagai snapshot konfigurasi.</p>
        </div>
        {#if auth.can('assessment-run')}<Button size="sm" onclick={runAssessment} disabled={assessLoading}><BadgeCheck class="size-4" /> Jalankan Assessment</Button>{/if}
      </div>
      <div class="divide-y divide-line/60">
        {#each assessments as a}
          <button type="button" class="flex w-full items-center justify-between px-5 py-3.5 text-left hover:bg-canvas/50" onclick={() => openAssessment(a)}>
            <div>
              <p class="text-sm font-bold text-ink">Assessment v{a.version} <span class="text-xs font-normal text-muted">· konfigurasi v{a.scheme_version?.version ?? '-'}</span></p>
              <p class="text-xs text-muted">{a.candidate_count} kandidat · {formatDateTime(a.completed_at ?? a.created_at)}</p>
            </div>
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600">{a.status_label ?? a.status}</span>
          </button>
        {:else}
          <p class="px-5 py-8 text-center text-sm text-muted">Belum ada assessment.</p>
        {/each}
      </div>
    </div>

  {:else if tab === 'komite'}
    {#if assessDetail}
      <div class="rounded-2xl border border-line bg-white">
        <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
          <h3 class="text-sm font-bold text-ink">Review Komite — Assessment v{assessDetail.version}</h3>
          <div class="flex gap-2">
            {#if auth.can('committee-decide') && assessDetail.status === 'completed'}
              <Button size="sm" variant="soft" onclick={finalizeAssessment}>Finalisasi</Button>
            {/if}
            <Button size="sm" variant="outline" onclick={() => (assessDetail = null)}>Tutup</Button>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead><tr class="border-b border-line text-left text-xs text-muted">
              <th class="px-5 py-2.5">Peringkat</th><th class="px-3 py-2.5">Mahasiswa</th><th class="px-3 py-2.5">Skor</th><th class="px-3 py-2.5">Status Sistem</th><th class="px-3 py-2.5">Keputusan</th><th class="px-5 py-2.5 text-right">Aksi</th>
            </tr></thead>
            <tbody>
              {#each assessDetail.rankings ?? [] as rk}
                {@const app = rk.application}
                <tr class="border-b border-line/60 last:border-0">
                  <td class="px-5 py-3 font-bold">#{rk.rank || '—'}{#if rk.is_tie}<span class="ml-1 text-[10px] text-amber-600">(seri)</span>{/if}</td>
                  <td class="px-3 py-3"><p class="font-semibold">{app?.mahasiswa?.nama ?? rk.application_id}</p><p class="text-xs text-muted">{app?.mahasiswa?.nim}</p></td>
                  <td class="px-3 py-3 font-mono">{rk.score === null ? '—' : formatScore(rk.score)}</td>
                  <td class="px-3 py-3 text-xs">{rk.status}</td>
                  <td class="px-3 py-3 text-xs">{rk.application?.decisions?.[0]?.final_status ?? '—'}</td>
                  <td class="px-5 py-3 text-right">
                    <div class="flex justify-end gap-2">
                      <button class="text-xs font-semibold text-primary hover:underline" onclick={() => explain(rk.application_id)}>Detail</button>
                      {#if auth.can('committee-decide') && assessDetail.status === 'completed'}
                        <button class="text-xs font-semibold text-ink hover:underline" onclick={() => committeeDecide(rk.application_id, rk.status)}>Putuskan</button>
                      {/if}
                    </div>
                  </td>
                </tr>
              {/each}
            </tbody>
          </table>
        </div>
      </div>
    {:else}
      <div class="rounded-2xl border border-line bg-white p-5">
        <h3 class="text-sm font-bold text-ink">Pilih assessment untuk direview</h3>
        <p class="mt-1 text-xs text-muted">Buka tab "Assessment & Ranking" untuk memilih assessment yang sudah completed.</p>
        <div class="mt-4 space-y-2">
          {#each assessments.filter((a) => ['completed', 'finalized'].includes(a.status)) as a}
            <button type="button" class="w-full rounded-xl border border-line px-4 py-3 text-left text-sm hover:bg-canvas/50" onclick={() => openAssessment(a)}>
              <span class="font-semibold">Assessment v{a.version}</span> · {a.candidate_count} kandidat · {a.status_label ?? a.status}
            </button>
          {/each}
        </div>
      </div>
    {/if}

  {:else if tab === 'versi'}
    <div class="rounded-2xl border border-line bg-white">
      <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
        <h3 class="text-sm font-bold text-ink">Versi Konfigurasi</h3>
        {#if auth.can('scheme-edit')}<Button size="sm" variant="soft" onclick={createVersion}><Plus class="size-3.5" /> Versi Baru</Button>{/if}
      </div>
      <div class="divide-y divide-line/60">
        {#each versions as v}
          <div class="flex items-center justify-between px-5 py-3.5 text-sm">
            <div>
              <p class="font-bold text-ink">v{v.version} <span class="text-xs font-normal text-muted">· {v.status}</span></p>
              <p class="font-mono text-[10px] text-muted">{v.checksum?.slice(0, 16)}…</p>
            </div>
            <div class="flex items-center gap-2">
              {#if auth.can('scheme-approve') && v.status === 'draft'}
                <Button size="sm" variant="soft" onclick={() => approveVersion(v)}>Setujui</Button>
              {/if}
              {#if auth.can('scheme-approve') && v.status === 'approved'}
                <Button size="sm" variant="danger-soft" onclick={() => lockVersion(v)}>Kunci</Button>
              {/if}
            </div>
          </div>
        {:else}
          <p class="px-5 py-8 text-center text-sm text-muted">Belum ada versi. Buat versi untuk mengunci konfigurasi.</p>
        {/each}
      </div>
    </div>
  {/if}
{/if}

<!-- Modals -->
<Modal open={critOpen} title={critForm?.id ? 'Ubah Kriteria' : 'Kriteria Baru'} size="lg" onclose={() => (critOpen = false)}>
    <div class="grid gap-4 sm:grid-cols-2">
      <Input label="Kode" bind:value={critForm.code} required />
      <Input label="Nama" bind:value={critForm.name} required />
      <Select label="Tipe Data" bind:value={critForm.data_type} options={[
        { value: 'decimal', label: 'Decimal' }, { value: 'integer', label: 'Integer' },
        { value: 'currency', label: 'Currency' }, { value: 'category', label: 'Kategori' }, { value: 'text', label: 'Text' },
      ]} />
      <Input label="Satuan" bind:value={critForm.unit} />
      <NumberInput label="Nilai Min" allowDecimal decimals={4} bind:value={critForm.min_value} />
      <NumberInput label="Nilai Max" allowDecimal decimals={4} bind:value={critForm.max_value} />
      <Select label="Sumber Data" bind:value={critForm.source} options={[
        { value: 'application', label: 'Input aplikasi' }, { value: 'mahasiswa', label: 'Data mahasiswa' }, { value: 'system', label: 'Sistem' },
      ]} />
      <NumberInput label="Urutan" bind:value={critForm.sort_order} />
      {#if critForm.data_type === 'category'}
        <div class="sm:col-span-2">
          <label for="criterion-category-options" class="field-label">Opsi Kategori <span class="text-muted">(satu per baris: value|label)</span></label>
          <textarea id="criterion-category-options" bind:value={critForm.category_options} rows="4" class="field-input font-mono text-xs" placeholder="lengkap|Transkrip lengkap&#10;belum|Belum diunggah"></textarea>
        </div>
      {/if}
      <div class="flex flex-wrap gap-4 sm:col-span-2">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" bind:checked={critForm.is_required} class="accent-primary" /> Wajib</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" bind:checked={critForm.is_fuzzy_input} class="accent-primary" /> Input fuzzy</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" bind:checked={critForm.is_eligibility_filter} class="accent-primary" /> Filter eligibility</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" bind:checked={critForm.requires_document} class="accent-primary" /> Butuh dokumen</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" bind:checked={critForm.visible_to_student} class="accent-primary" /> Tampil ke mahasiswa</label>
      </div>
    </div>
    <svelte:fragment slot="footer">
      <Button variant="outline" onclick={() => (critOpen = false)}>Batal</Button>
      <Button loading={critSaving} onclick={saveCriterion}>Simpan</Button>
    </svelte:fragment>
</Modal>

<Modal open={varOpen} title={varForm?.id ? 'Ubah Variabel' : 'Variabel Fuzzy Baru'} onclose={() => (varOpen = false)}>
    <div class="grid gap-4 sm:grid-cols-2">
      <Select label="Peran" bind:value={varForm.role} options={[{ value: 'input', label: 'Input' }, { value: 'output', label: 'Output' }]} />
      <Select label="Kriteria terkait" bind:value={varForm.criteria_id} options={[
        { value: '', label: '— tidak ada —' },
        ...(scheme.criteria ?? []).map((c) => ({ value: String(c.id), label: `${c.code} — ${c.name}` })),
      ]} />
      <Input label="Kode" bind:value={varForm.code} required />
      <Input label="Nama" bind:value={varForm.name} required />
      <NumberInput label="Domain Min" allowDecimal decimals={4} bind:value={varForm.domain_min} required />
      <NumberInput label="Domain Max" allowDecimal decimals={4} bind:value={varForm.domain_max} required />
      <Input label="Satuan" bind:value={varForm.unit} />
      <Select label="Normalisasi" bind:value={varForm.normalization} options={[
        { value: '', label: 'Tidak ada' }, { value: 'millions', label: 'Rupiah → juta' },
        { value: 'thousands', label: 'Ribuan' }, { value: 'percent', label: 'Persen' },
      ]} />
    </div>
    <svelte:fragment slot="footer">
      <Button variant="outline" onclick={() => (varOpen = false)}>Batal</Button>
      <Button loading={varSaving} onclick={saveVariable}>Simpan</Button>
    </svelte:fragment>
</Modal>

<Modal open={mfOpen} title={mfForm?.id ? 'Ubah Membership Function' : 'Membership Function Baru'} onclose={() => (mfOpen = false)}>
    <div class="grid gap-4 sm:grid-cols-2">
      <Input label="Kode" bind:value={mfForm.code} required />
      <Input label="Label" bind:value={mfForm.label} required />
      <Select label="Tipe" bind:value={mfForm.type} options={mfTypes} />
      {#each mfParamKeys(mfForm.type) as key}
        <NumberInput label="Parameter {key.toUpperCase()}" allowDecimal decimals={4} bind:value={mfForm.parameters[key]} required />
      {/each}
      <p class="text-xs text-muted sm:col-span-2">
        {#if mfForm.type === 'linear_up'}μ naik 0→1 dari a ke b.
        {:else if mfForm.type === 'linear_down'}μ turun 1→0 dari a ke b.
        {:else if mfForm.type === 'triangular'}Puncak di b; kaki di a dan c.
        {:else}Plateau antara b–c; kaki di a dan d.{/if}
        Output fuzzy <b>harus</b> linear_up/linear_down agar inverse Tsukamoto valid.
      </p>
    </div>
    <svelte:fragment slot="footer">
      <Button variant="outline" onclick={() => (mfOpen = false)}>Batal</Button>
      <Button loading={mfSaving} onclick={saveMf}>Simpan</Button>
    </svelte:fragment>
</Modal>

<Modal open={!!chartMf} title={`Kurva: ${chartMf?.label ?? ''}`} size="lg" onclose={() => (chartMf = null)}>
  {#if chartData}
    <MembershipChart series={chartData.series} domainMin={chartData.variable.domain_min} domainMax={chartData.variable.domain_max} label={`${chartData.variable.name} · ${chartData.membership_function.type}`} />
  {:else}
    <p class="py-8 text-center text-sm text-muted">Memuat grafik…</p>
  {/if}
</Modal>

<Modal open={ruleOpen} title={ruleForm?.id ? 'Ubah Rule' : 'Rule Baru'} size="xl" onclose={() => (ruleOpen = false)}>
    <div class="grid gap-4 sm:grid-cols-3">
      <Input label="Kode Rule" bind:value={ruleForm.code} required />
      <Input label="Nama" bind:value={ruleForm.name} class="sm:col-span-2" />
      <Select label="Operator" bind:value={ruleForm.operator} options={[{ value: 'AND', label: 'AND (semua)' }, { value: 'OR', label: 'OR (salah satu)' }]} />
      <Select label="Prioritas" bind:value={ruleForm.priority} options={[0,1,2,3,4,5,6,7,8,9,10].map((n) => ({ value: String(n), label: String(n) }))} />
      <Select label="Output — Variabel" bind:value={ruleForm.output_variable_code} options={outputVariables.map((v) => ({ value: v.code, label: v.name }))} />
      <Select label="Output — Fuzzy Set" bind:value={ruleForm.output_membership_code} options={outputSets.map((mf) => ({ value: mf.code, label: mf.label }))} />
    </div>

    <div class="mt-4">
      <p class="field-label">Kondisi (IF)</p>
      <div class="space-y-2">
        {#each ruleForm.conditions as cond, i}
          <div class="flex items-center gap-2">
            {#if i > 0}
              <span class="w-10 shrink-0 text-center text-xs font-black {ruleForm.operator === 'OR' ? 'text-amber-600' : 'text-primary'}">{ruleForm.operator}</span>
            {:else}
              <span class="w-10 shrink-0 text-center text-xs font-black text-muted">IF</span>
            {/if}
            <Select bind:value={cond.variable_code} options={[
              { value: '', label: 'Pilih variabel…' },
              ...(scheme.variables ?? []).filter((v) => v.role === 'input').map((v) => ({ value: v.code, label: v.name })),
            ]} class="flex-1" onchange={() => { cond.membership_code = ruleSetsFor(cond.variable_code)[0]?.code ?? '' }} />
            <Select bind:value={cond.membership_code} options={ruleSetsFor(cond.variable_code).map((mf) => ({ value: mf.code, label: mf.label }))} class="flex-1" />
            <button type="button" class="text-danger hover:opacity-70" onclick={() => ruleForm.conditions.splice(i, 1)} aria-label="Hapus kondisi"><Trash2 class="size-4" /></button>
          </div>
        {/each}
      </div>
      <Button size="sm" variant="ghost" class="mt-2" onclick={() => ruleForm.conditions.push({ variable_code: '', membership_code: '' })}><Plus class="size-3.5" /> Tambah kondisi</Button>
    </div>

    <svelte:fragment slot="footer">
      <Button variant="outline" onclick={() => (ruleOpen = false)}>Batal</Button>
      <Button loading={ruleSaving} onclick={saveRule}>Simpan Rule</Button>
    </svelte:fragment>
</Modal>

<Modal open={quotaOpen} title={quotaForm?.id ? 'Ubah Kuota' : 'Kuota Scope Baru'} onclose={() => (quotaOpen = false)}>
    <div class="grid gap-4 sm:grid-cols-2">
      <Select label="Scope" bind:value={quotaForm.scope} options={[
        { value: 'fakultas', label: 'Fakultas' }, { value: 'prodi', label: 'Program Studi' },
        { value: 'kategori', label: 'Kategori' },
      ]} />
      <Input label="Nilai Scope" bind:value={quotaForm.scope_value} placeholder="mis. Fakultas Teknik" required />
      <NumberInput label="Jumlah Kuota" bind:value={quotaForm.quota} required />
    </div>
    <svelte:fragment slot="footer">
      <Button variant="outline" onclick={() => (quotaOpen = false)}>Batal</Button>
      <Button loading={quotaSaving} onclick={saveQuota}>Simpan</Button>
    </svelte:fragment>
</Modal>

<!-- Detail aplikasi + verifikasi -->
<Modal open={!!appDetail} title="Detail Aplikasi" size="xl" onclose={() => (appDetail = null)}>
    {@const app = appDetail.application}
    <div class="grid gap-4 md:grid-cols-2">
      <div>
        <p class="text-xs font-bold tracking-wide text-muted uppercase">Mahasiswa</p>
        <p class="mt-1 text-sm font-bold text-ink">{app.mahasiswa?.nama} <span class="font-normal text-muted">({app.mahasiswa?.nim})</span></p>
        <p class="text-xs text-muted">{app.mahasiswa?.fakultas} · {app.mahasiswa?.program_studi} · semester {app.mahasiswa?.semester ?? '—'}</p>
        <p class="mt-2 text-xs">IPK: <b>{app.mahasiswa?.ipk}</b> · Penghasilan: <b>{formatNumber(app.mahasiswa?.penghasilan_ortu)}</b></p>
      </div>
      <div>
        <p class="text-xs font-bold tracking-wide text-muted uppercase">Status</p>
        <p class="mt-1 text-sm font-semibold">{app.status_label ?? app.status} · {app.application_number}</p>
        {#if app.verification_notes}<p class="mt-1 text-xs text-muted">Catatan: {app.verification_notes}</p>{/if}
      </div>
    </div>

    {#if app.documents?.length}
      <div class="mt-4">
        <p class="text-xs font-bold tracking-wide text-muted uppercase">Dokumen</p>
        <div class="mt-2 space-y-2">
          {#each app.documents as doc}
            <div class="flex items-center justify-between rounded-xl border border-line px-3 py-2 text-sm">
              <div>
                <p class="font-semibold text-ink">{doc.document_type}</p>
                <p class="text-xs text-muted">{doc.original_name} · {doc.status_label ?? doc.status}{doc.rejection_reason ? ` — ${doc.rejection_reason}` : ''}</p>
              </div>
              <div class="flex items-center gap-2">
                {#if auth.can('verification-verify') && !['verified', 'rejected'].includes(doc.status)}
                  <button class="text-xs font-semibold text-emerald-700 hover:underline" onclick={() => verifyDoc(doc, 'verified')}>Verifikasi</button>
                  <button class="text-xs font-semibold text-danger hover:underline" onclick={() => verifyDoc(doc, 'rejected')}>Tolak</button>
                {/if}
              </div>
            </div>
          {/each}
        </div>
      </div>
    {/if}

    {#if app.values?.length}
      <div class="mt-4">
        <p class="text-xs font-bold tracking-wide text-muted uppercase">Nilai Kriteria</p>
        <div class="mt-2 flex flex-wrap gap-2">
          {#each app.values as v}
            <span class="rounded-lg bg-canvas px-2.5 py-1 text-xs text-ink">{v.criterion?.name ?? v.criteria_id}: <b>{v.value_numeric ?? v.value_category ?? v.value_text ?? '—'}</b></span>
          {/each}
        </div>
      </div>
    {/if}

    {#if appDetail.assessment_result}
      <div class="mt-4 rounded-xl bg-primary-50 p-3 text-sm">
        Hasil fuzzy terakhir: <b>{appDetail.assessment_result.score === null ? '—' : formatScore(appDetail.assessment_result.score)}</b> · peringkat #{appDetail.assessment_result.rank ?? '—'}
      </div>
    {/if}

    {#if auth.can('verification-verify') && ['submitted', 'under_verification', 'revision_required'].includes(app.status)}
      <div class="mt-4 flex gap-2 border-t border-line pt-4">
        <Button size="sm" onclick={() => verifyApp(true)}>Setujui</Button>
        <Button size="sm" variant="outline" onclick={() => verifyApp(false)}>Minta Revisi</Button>
        <Button size="sm" variant="danger-soft" onclick={rejectApp}>Tolak</Button>
      </div>
    {/if}
</Modal>
