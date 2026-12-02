<script>
  import { CheckCircle2, Eye, EyeOff, Lock, ShieldAlert } from 'lucide-svelte'
  import AuthLayout from '../components/layout/AuthLayout.svelte'
  import Button from '../components/ui/Button.svelte'
  import Input from '../components/ui/Input.svelte'
  import Link from '../components/ui/Link.svelte'
  import { api } from '../api/client.js'
  import { router } from '../router.svelte.js'
  import { auth } from '../stores/auth.svelte.js'
  import { fieldErrors } from '../utils/format.js'

  // Tautan dari email: /reset-password?token=...&email=...
  const params = new URLSearchParams(window.location.search)
  const token = params.get('token') ?? ''
  const email = params.get('email') ?? ''

  let password = $state('')
  let passwordConfirmation = $state('')
  let showPassword = $state(false)
  let errors = $state({})
  let submitting = $state(false)
  let done = $state(false)
  let linkInvalid = $state(!token || !email)
  let requestError = $state('')

  async function handleSubmit(event) {
    event.preventDefault()

    const next = {}

    if (!password) next.password = 'Kata sandi baru wajib diisi.'
    else if (password.length < 8) next.password = 'Kata sandi minimal 8 karakter.'
    else if (!/[A-Za-z]/.test(password) || !/\d/.test(password)) {
      next.password = 'Kata sandi harus memuat huruf dan angka.'
    }

    if (!passwordConfirmation) next.password_confirmation = 'Konfirmasi kata sandi wajib diisi.'
    else if (password !== passwordConfirmation) {
      next.password_confirmation = 'Konfirmasi kata sandi tidak cocok.'
    }

    errors = next
    if (Object.keys(next).length > 0) return

    submitting = true
    requestError = ''

    try {
      await api.post('/auth/reset-password', {
        email,
        token,
        password,
        password_confirmation: passwordConfirmation,
      })
      done = true
      password = ''
      passwordConfirmation = ''
    } catch (error) {
      const fieldMessages = fieldErrors(error.errors)

      if (fieldMessages.token) {
        linkInvalid = true
      }

      if (Object.keys(fieldMessages).length > 0) {
        errors = fieldMessages
      } else {
        requestError = error.message
      }
    } finally {
      submitting = false
    }
  }
</script>

<AuthLayout
  eyebrow="Keamanan akun"
  title={done ? 'Kata sandi diperbarui' : 'Buat kata sandi baru'}
  subtitle={done
    ? 'Kata sandi akun Anda telah diubah. Silakan masuk menggunakan kata sandi baru.'
    : 'Masukkan kata sandi baru untuk akun Anda, lalu konfirmasi.'}
>
  {#if done}
    <div
      class="flex flex-col items-center rounded-2xl border border-line bg-white/80 px-6 py-8 text-center"
    >
      <span class="flex size-14 items-center justify-center rounded-2xl bg-primary-50 text-primary">
        <CheckCircle2 class="size-6" aria-hidden="true" />
      </span>
      <h3 class="mt-4 text-base font-bold text-ink">Kata sandi berhasil diubah</h3>
      <p class="mt-1.5 text-sm leading-relaxed text-muted">
        Demi keamanan, sesi lama telah diakhiri. Masuk kembali dengan kata sandi baru Anda.
      </p>

      <Button
        class="mt-6 w-full"
        onclick={() => {
          // Sesi lama sudah dicabut server; bersihkan token lokal sebelum masuk.
          auth.clear()
          router.navigate('/login')
        }}
      >
        Masuk sekarang
      </Button>
    </div>
  {:else if linkInvalid}
    <div
      class="flex flex-col items-center rounded-2xl border border-amber-100 bg-amber-50/70 px-6 py-8 text-center"
    >
      <span class="flex size-14 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
        <ShieldAlert class="size-6" aria-hidden="true" />
      </span>
      <h3 class="mt-4 text-base font-bold text-ink">Tautan tidak valid atau kedaluwarsa</h3>
      <p class="mt-1.5 text-sm leading-relaxed text-muted">
        {errors.token ?? 'Tautan reset kata sandi sudah tidak berlaku.'} Minta tautan baru untuk
        melanjutkan.
      </p>

      <Button class="mt-6 w-full" onclick={() => router.navigate('/forgot-password')}>
        Minta tautan baru
      </Button>
      <Link
        href="/login"
        class="mt-4 text-xs font-bold text-primary hover:text-primary-700"
      >
        Kembali ke halaman masuk
      </Link>
    </div>
  {:else}
    <form class="space-y-4" onsubmit={handleSubmit} novalidate>
      <Input
        label="Email akun"
        type="email"
        value={email}
        readonly
        class="bg-canvas/60 text-muted"
      />

      <Input
        id="reset-password"
        label="Kata sandi baru"
        type={showPassword ? 'text' : 'password'}
        placeholder="Minimal 8 karakter"
        autocomplete="new-password"
        icon={Lock}
        bind:value={password}
        error={errors.password ?? ''}
        hint="Gunakan kombinasi huruf dan angka."
        required
      >
        {#snippet trailing()}
          <button
            type="button"
            class="rounded-lg p-1.5 text-muted transition hover:bg-primary-50 hover:text-primary"
            aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
            onclick={() => (showPassword = !showPassword)}
          >
            {#if showPassword}
              <EyeOff class="size-4" aria-hidden="true" />
            {:else}
              <Eye class="size-4" aria-hidden="true" />
            {/if}
          </button>
        {/snippet}
      </Input>

      <Input
        id="reset-password-confirmation"
        label="Konfirmasi kata sandi baru"
        type={showPassword ? 'text' : 'password'}
        placeholder="Ulangi kata sandi baru"
        autocomplete="new-password"
        icon={Lock}
        bind:value={passwordConfirmation}
        error={errors.password_confirmation ?? ''}
        required
      />

      {#if requestError}
        <div class="rounded-xl border border-rose-100 bg-rose-50 px-3.5 py-3 text-xs text-rose-700">
          {requestError}
        </div>
      {/if}

      <Button type="submit" loading={submitting} class="w-full py-3">
        Simpan kata sandi baru
      </Button>
    </form>

    <div class="mt-6 text-center">
      <Link href="/login" class="text-xs font-bold text-primary hover:text-primary-700">
        Kembali ke halaman masuk
      </Link>
    </div>
  {/if}
</AuthLayout>
