<script>
  import { ArrowLeft, ArrowRight, Mail, MailCheck } from 'lucide-svelte'
  import AuthLayout from '../components/layout/AuthLayout.svelte'
  import Button from '../components/ui/Button.svelte'
  import Input from '../components/ui/Input.svelte'
  import Link from '../components/ui/Link.svelte'
  import { api } from '../api/client.js'
  import { fieldErrors } from '../utils/format.js'

  let email = $state('')
  let errors = $state({})
  let submitting = $state(false)
  let sent = $state(false)
  let feedback = $state('')
  let requestError = $state('')

  async function handleSubmit(event) {
    event.preventDefault()

    const next = {}
    if (!email.trim()) next.email = 'Email wajib diisi.'
    else if (!/^\S+@\S+\.\S+$/.test(email.trim())) next.email = 'Format email tidak valid.'

    errors = next
    if (Object.keys(next).length > 0) return

    submitting = true
    requestError = ''

    try {
      const response = await api.post('/auth/forgot-password', { email: email.trim() })
      feedback = response.message
      sent = true
    } catch (error) {
      if (error.errors && Object.keys(error.errors).length > 0) {
        errors = fieldErrors(error.errors)
      } else {
        requestError = error.message
      }
    } finally {
      submitting = false
    }
  }
</script>

<AuthLayout
  eyebrow="Lupa password"
  title="Atur ulang kata sandi"
  subtitle="Masukkan email akun Anda. Kami akan mengirimkan tautan untuk membuat kata sandi baru."
>
  {#if sent}
    <div
      class="flex flex-col items-center rounded-2xl border border-line bg-white/80 px-6 py-8 text-center"
    >
      <span class="flex size-14 items-center justify-center rounded-2xl bg-primary-50 text-primary">
        <MailCheck class="size-6" aria-hidden="true" />
      </span>
      <h3 class="mt-4 text-base font-bold text-ink">Periksa kotak masuk Anda</h3>
      <p class="mt-1.5 text-sm leading-relaxed text-muted">{feedback}</p>
      <p class="mt-3 text-[11px] leading-relaxed text-muted">
        Tautan berlaku 60 menit dan hanya dapat digunakan satu kali. Periksa folder spam bila email
        belum diterima.
      </p>

      <Link
        href="/login"
        class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-primary hover:text-primary-700"
      >
        <ArrowLeft class="size-4" aria-hidden="true" />
        Kembali ke halaman masuk
      </Link>
    </div>
  {:else}
    <form class="space-y-4" onsubmit={handleSubmit} novalidate>
      <Input
        id="forgot-email"
        label="Email terdaftar"
        type="email"
        placeholder="nama@institusi.ac.id"
        autocomplete="email"
        icon={Mail}
        bind:value={email}
        error={errors.email ?? ''}
        hint="Gunakan email yang terdaftar pada akun Anda."
        required
      />

      {#if requestError}
        <div class="rounded-xl border border-rose-100 bg-rose-50 px-3.5 py-3 text-xs text-rose-700">
          {requestError}
        </div>
      {/if}

      <Button type="submit" loading={submitting} class="w-full py-3">
        Kirim tautan reset
        {#if !submitting}
          <ArrowRight class="size-4" aria-hidden="true" />
        {/if}
      </Button>
    </form>

    <div class="mt-6 text-center">
      <Link
        href="/login"
        class="inline-flex items-center gap-2 text-xs font-bold text-primary hover:text-primary-700"
      >
        <ArrowLeft class="size-3.5" aria-hidden="true" />
        Kembali ke halaman masuk
      </Link>
    </div>
  {/if}
</AuthLayout>
