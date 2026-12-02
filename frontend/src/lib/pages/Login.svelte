<script>
  import { onMount } from 'svelte'
  import Swal from 'sweetalert2'
  import { ArrowRight, Eye, EyeOff, Lock, Mail } from 'lucide-svelte'
  import AuthLayout from '../components/layout/AuthLayout.svelte'
  import Button from '../components/ui/Button.svelte'
  import Input from '../components/ui/Input.svelte'
  import Link from '../components/ui/Link.svelte'
  import { auth } from '../stores/auth.svelte.js'
  import { toast } from '../stores/toast.svelte.js'
  import { router } from '../router.svelte.js'
  import { fieldErrors } from '../utils/format.js'

  let email = $state('')
  let password = $state('')
  let showPassword = $state(false)
  let errors = $state({})
  let submitting = $state(false)

  onMount(() => {
    document.getElementById('login-email')?.focus()
  })

  const demoAccounts = [
    { role: 'Administrator', email: 'admin@tsukamoto.test', password: 'Admin#12345' },
    { role: 'Operator', email: 'operator@tsukamoto.test', password: 'Operator#12345' },
    { role: 'Mahasiswa', email: 'mahasiswa@tsukamoto.test', password: 'Mahasiswa#12345' },
  ]

  function useDemo(account) {
    email = account.email
    password = account.password
    errors = {}
  }

  async function handleSubmit(event) {
    event.preventDefault()

    const next = {}
    if (!email.trim()) next.email = 'Email wajib diisi.'
    else if (!/^\S+@\S+\.\S+$/.test(email.trim())) next.email = 'Format email tidak valid.'
    if (!password) next.password = 'Password wajib diisi.'

    errors = next
    if (Object.keys(next).length > 0) return

    submitting = true

    try {
      await auth.login(email.trim(), password)
      toast.success('Selamat datang kembali di e-Beasiswa.', 'Login berhasil')
      router.navigate('/')
    } catch (error) {
      if (error.errors && Object.keys(error.errors).length > 0) {
        errors = fieldErrors(error.errors)
      } else {
        errors = {}
        Swal.fire({
          icon: 'error',
          title: 'Login gagal',
          text: error.message,
        })
      }
    } finally {
      submitting = false
    }
  }
</script>

<AuthLayout
  eyebrow="Selamat datang"
  title="Masuk ke akun Anda"
  subtitle="Gunakan email dan password yang diberikan administrator."
>
  <form class="space-y-4" onsubmit={handleSubmit} novalidate>
    <Input
      id="login-email"
      label="Email"
      type="email"
      placeholder="nama@institusi.ac.id"
      autocomplete="username"
      icon={Mail}
      bind:value={email}
      error={errors.email ?? ''}
      required
    />

    <Input
      id="login-password"
      label="Password"
      type={showPassword ? 'text' : 'password'}
      placeholder="Masukkan password"
      autocomplete="current-password"
      icon={Lock}
      bind:value={password}
      error={errors.password ?? ''}
      required
    >
      {#snippet trailing()}
        <button
          type="button"
          class="rounded-lg p-1.5 text-muted transition hover:bg-primary-50 hover:text-primary"
          aria-label={showPassword ? 'Sembunyikan password' : 'Tampilkan password'}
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

    <div class="flex justify-end">
      <Link
        href="/forgot-password"
        class="text-xs font-bold text-primary transition hover:text-primary-700"
      >
        Lupa password?
      </Link>
    </div>

    <Button type="submit" loading={submitting} class="w-full py-3">
      Masuk
      {#if !submitting}
        <ArrowRight class="size-4" aria-hidden="true" />
      {/if}
    </Button>
  </form>

  <div class="mt-8 rounded-2xl border border-line bg-white/70 p-4">
    <p class="text-[11px] font-bold tracking-[0.08em] text-muted uppercase">Akun demo</p>
    <div class="mt-3 space-y-2">
      {#each demoAccounts as account}
        <div
          class="flex items-center justify-between gap-3 rounded-xl border border-line/80 bg-canvas/50 px-3 py-2.5"
        >
          <div class="min-w-0">
            <p class="text-xs font-bold text-ink">{account.role}</p>
            <p class="truncate text-[11px] text-muted">{account.email}</p>
          </div>
          <button
            type="button"
            class="shrink-0 rounded-lg px-2.5 py-1.5 text-[11px] font-bold text-primary transition hover:bg-primary-50"
            onclick={() => useDemo(account)}
          >
            Gunakan
          </button>
        </div>
      {/each}
    </div>
  </div>
</AuthLayout>
