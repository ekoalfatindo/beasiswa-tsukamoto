<script>
  import { CheckCircle2, Eye, EyeOff, KeyRound, Lock, ShieldAlert, ShieldCheck } from 'lucide-svelte'
  import Button from '../components/ui/Button.svelte'
  import Input from '../components/ui/Input.svelte'
  import PageHeader from '../components/ui/PageHeader.svelte'
  import { api } from '../api/client.js'
  import { auth } from '../stores/auth.svelte.js'
  import { toast } from '../stores/toast.svelte.js'
  import { router } from '../router.svelte.js'
  import { fieldErrors } from '../utils/format.js'

  // True bila kata sandi akun masih berupa kata sandi default dari admin.
  const forced = $derived(Boolean(auth.user?.must_change_password))

  let form = $state({ current_password: '', password: '', password_confirmation: '' })
  let errors = $state({})
  let requestError = $state('')
  let submitting = $state(false)
  let showCurrent = $state(false)
  let showNew = $state(false)
  let successMessage = $state('')

  function validate() {
    const next = {}

    if (!form.current_password) next.current_password = 'Kata sandi saat ini wajib diisi.'

    if (!form.password) next.password = 'Kata sandi baru wajib diisi.'
    else if (form.password.length < 8) next.password = 'Kata sandi minimal 8 karakter.'
    else if (!/[A-Za-z]/.test(form.password) || !/\d/.test(form.password)) {
      next.password = 'Kata sandi harus memuat huruf dan angka.'
    } else if (form.password === form.current_password) {
      next.password = 'Kata sandi baru harus berbeda dari kata sandi saat ini.'
    }

    if (!form.password_confirmation) {
      next.password_confirmation = 'Konfirmasi kata sandi wajib diisi.'
    } else if (form.password !== form.password_confirmation) {
      next.password_confirmation = 'Konfirmasi kata sandi tidak cocok.'
    }

    return next
  }

  async function handleSubmit(event) {
    event.preventDefault()

    errors = validate()
    successMessage = ''
    if (Object.keys(errors).length > 0) return

    submitting = true
    requestError = ''

    try {
      const response = await api.post('/auth/change-password', {
        current_password: form.current_password,
        password: form.password,
        password_confirmation: form.password_confirmation,
      })

      successMessage = response.message
      toast.success(response.message, 'Kata sandi diperbarui')
      form = { current_password: '', password: '', password_confirmation: '' }
      errors = {}
      showCurrent = false
      showNew = false

      // Kewajiban mengganti kata sandi default selesai; buka kembali akses menu.
      if (auth.user) {
        auth.user = { ...auth.user, must_change_password: false }
      }
      if (forced) {
        router.navigate('/')
      }
    } catch (error) {
      const fieldMessages = fieldErrors(error.errors)
      errors = fieldMessages
      requestError = Object.keys(fieldMessages).length ? '' : error.message
    } finally {
      submitting = false
    }
  }
</script>

<PageHeader
  eyebrow="Akun saya"
  title="Ubah Password"
  subtitle={forced
    ? 'Ganti kata sandi default terlebih dahulu sebelum menggunakan sistem.'
    : 'Perbarui kata sandi akun Anda. Gunakan kombinasi huruf dan angka yang tidak mudah ditebak.'}
/>

{#if forced}
  <div
    class="mb-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-xs leading-relaxed text-amber-900"
    role="alert"
  >
    <ShieldAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
    <div>
      <p class="font-bold">Kata sandi akun Anda masih berupa kata sandi default.</p>
      <p class="mt-1">
        Gunakan kata sandi default dari administrator sebagai kata sandi saat ini, lalu tetapkan
        kata sandi baru. Menu lain akan terbuka otomatis setelah kata sandi berhasil diganti.
      </p>
    </div>
  </div>
{/if}

<div class="grid gap-4 lg:grid-cols-[1.4fr_1fr]">
  <section class="surface-card p-5 sm:p-6">
    <div class="flex items-start gap-3">
      <span
        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary"
      >
        <KeyRound class="size-5" aria-hidden="true" />
      </span>
      <div class="min-w-0">
        <h2 class="text-base font-bold text-ink">Kata sandi baru</h2>
        <p class="mt-0.5 text-xs leading-relaxed text-muted">
          Akun yang sedang dipakai: <span class="font-semibold text-ink">{auth.user?.email}</span>
        </p>
      </div>
    </div>

    {#if successMessage}
      <div
        class="mt-5 flex items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50 px-3.5 py-3 text-xs leading-relaxed text-emerald-800"
      >
        <CheckCircle2 class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <span>{successMessage}</span>
      </div>
    {/if}

    {#if requestError}
      <div class="mt-5 rounded-xl border border-rose-100 bg-rose-50 px-3.5 py-3 text-xs text-rose-700">
        {requestError}
      </div>
    {/if}

    <form class="mt-5 space-y-4" onsubmit={handleSubmit} novalidate>
      <Input
        id="current-password"
        label="Kata sandi saat ini"
        type={showCurrent ? 'text' : 'password'}
        placeholder={forced ? 'Kata sandi default dari administrator' : 'Kata sandi yang sedang digunakan'}
        autocomplete="current-password"
        icon={Lock}
        bind:value={form.current_password}
        error={errors.current_password ?? ''}
        required
      >
        {#snippet trailing()}
          <button
            type="button"
            class="rounded-lg p-1.5 text-muted transition hover:bg-canvas hover:text-ink"
            aria-label={showCurrent ? 'Sembunyikan kata sandi saat ini' : 'Tampilkan kata sandi saat ini'}
            onclick={() => (showCurrent = !showCurrent)}
          >
            {#if showCurrent}
              <EyeOff class="size-4" aria-hidden="true" />
            {:else}
              <Eye class="size-4" aria-hidden="true" />
            {/if}
          </button>
        {/snippet}
      </Input>

      <Input
        id="new-password"
        label="Kata sandi baru"
        type={showNew ? 'text' : 'password'}
        placeholder="Minimal 8 karakter"
        autocomplete="new-password"
        icon={Lock}
        bind:value={form.password}
        error={errors.password ?? ''}
        hint="Minimal 8 karakter serta memuat huruf dan angka."
        required
      >
        {#snippet trailing()}
          <button
            type="button"
            class="rounded-lg p-1.5 text-muted transition hover:bg-canvas hover:text-ink"
            aria-label={showNew ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru'}
            onclick={() => (showNew = !showNew)}
          >
            {#if showNew}
              <EyeOff class="size-4" aria-hidden="true" />
            {:else}
              <Eye class="size-4" aria-hidden="true" />
            {/if}
          </button>
        {/snippet}
      </Input>

      <Input
        id="confirm-new-password"
        label="Konfirmasi kata sandi baru"
        type={showNew ? 'text' : 'password'}
        placeholder="Ulangi kata sandi baru"
        autocomplete="new-password"
        icon={Lock}
        bind:value={form.password_confirmation}
        error={errors.password_confirmation ?? ''}
        required
      />

      <div class="flex flex-wrap items-center gap-2 pt-1">
        <Button type="submit" loading={submitting}>
          {#if !submitting}
            <KeyRound class="size-4" aria-hidden="true" />
          {/if}
          Simpan kata sandi baru
        </Button>
        <Button
          variant="ghost"
          disabled={submitting}
          onclick={() => {
            form = { current_password: '', password: '', password_confirmation: '' }
            errors = {}
            requestError = ''
          }}
        >
          Bersihkan
        </Button>
      </div>
    </form>
  </section>

  <aside class="space-y-4">
    <section class="surface-card p-5">
      <h2 class="flex items-center gap-2 text-sm font-bold text-ink">
        <ShieldCheck class="size-4 text-primary" aria-hidden="true" />
        Keamanan akun
      </h2>
      <ul class="mt-3 space-y-2.5 text-xs leading-relaxed text-muted">
        <li class="flex items-start gap-2">
          <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
          <span>Sesi di perangkat lain otomatis diakhiri setelah kata sandi berubah.</span>
        </li>
        <li class="flex items-start gap-2">
          <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
          <span>Sesi yang sedang Anda gunakan tetap aktif, jadi Anda tidak perlu login ulang.</span>
        </li>
        <li class="flex items-start gap-2">
          <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
          <span>Gunakan kata sandi yang tidak dipakai pada layanan lain.</span>
        </li>
      </ul>
    </section>

    <section class="surface-card p-5">
      <h2 class="text-sm font-bold text-ink">Lupa kata sandi saat ini?</h2>
      <p class="mt-1 text-xs leading-relaxed text-muted">
        Keluar dari akun, lalu gunakan tautan “Lupa password?” pada halaman masuk untuk memperoleh
        tautan reset melalui email.
      </p>
    </section>
  </aside>
</div>
