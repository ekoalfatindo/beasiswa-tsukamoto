<script>
  import Swal from 'sweetalert2'
  import { Eye, EyeOff, KeyRound, ShieldAlert } from 'lucide-svelte'
  import Button from '../ui/Button.svelte'
  import Input from '../ui/Input.svelte'
  import { api } from '../../api/client.js'
  import { toast } from '../../stores/toast.svelte.js'
  import { fieldErrors } from '../../utils/format.js'

  // Satu implementasi formulir reset kata sandi oleh admin, dipakai pada modal
  // halaman Pengguna maupun halaman Reset Password Pengguna.
  let { user, onsuccess = () => {}, oncancel = null } = $props()

  let form = $state({ confirm_email: '', password: '', password_confirmation: '' })
  let errors = $state({})
  let requestError = $state('')
  let submitting = $state(false)
  let showPassword = $state(false)
  let successMessage = $state('')

  function validate() {
    const next = {}
    const targetEmail = (user?.email ?? '').trim().toLowerCase()
    const confirmEmail = form.confirm_email.trim().toLowerCase()

    if (!confirmEmail) next.confirm_email = 'Email konfirmasi wajib diisi.'
    else if (confirmEmail !== targetEmail) {
      next.confirm_email = 'Email konfirmasi tidak sesuai dengan akun tujuan.'
    }

    if (!form.password) next.password = 'Kata sandi baru wajib diisi.'
    else if (form.password.length < 8) next.password = 'Kata sandi minimal 8 karakter.'
    else if (!/[A-Za-z]/.test(form.password) || !/\d/.test(form.password)) {
      next.password = 'Kata sandi harus memuat huruf dan angka.'
    }

    if (!form.password_confirmation) {
      next.password_confirmation = 'Konfirmasi kata sandi wajib diisi.'
    } else if (form.password !== form.password_confirmation) {
      next.password_confirmation = 'Konfirmasi kata sandi tidak cocok.'
    }

    return next
  }

  async function submit() {
    if (!user || submitting) return

    errors = validate()
    successMessage = ''
    if (Object.keys(errors).length > 0) return

    const result = await Swal.fire({
      title: 'Reset kata sandi pengguna?',
      text: `Kata sandi akun ${user.name} (${user.email}) akan diganti dan sesi aktif pengguna tersebut diakhiri.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Ya, reset kata sandi',
      cancelButtonText: 'Batal',
      reverseButtons: true,
      confirmButtonColor: '#dc2626',
      focusCancel: true,
    })

    if (!result.isConfirmed) return

    submitting = true
    requestError = ''

    try {
      const response = await api.post(`/users/${user.id}/reset-password`, {
        confirm_email: form.confirm_email.trim(),
        password: form.password,
        password_confirmation: form.password_confirmation,
      })

      successMessage = response.message ?? 'Kata sandi pengguna berhasil direset.'
      toast.success(successMessage, 'Kata sandi direset')
      form = { confirm_email: '', password: '', password_confirmation: '' }
      errors = {}
      showPassword = false
      onsuccess(response)
    } catch (apiError) {
      const fieldMessages = fieldErrors(apiError.errors)
      errors = fieldMessages
      requestError = Object.keys(fieldMessages).length ? '' : apiError.message
    } finally {
      submitting = false
    }
  }
</script>

<div
  class="flex items-start gap-3 rounded-xl border border-amber-100 bg-amber-50 px-3.5 py-3 text-xs leading-relaxed text-amber-900"
>
  <ShieldAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
  <p>
    Kata sandi lama akan langsung tidak berlaku dan seluruh sesi aktif pengguna diakhiri. Pastikan
    akun tujuan sudah benar sebelum melanjutkan.
  </p>
</div>

{#if successMessage}
  <div class="mt-4 rounded-xl border border-emerald-100 bg-emerald-50 px-3.5 py-3 text-xs text-emerald-800">
    {successMessage}
  </div>
{/if}

{#if requestError}
  <div class="mt-4 rounded-xl border border-rose-100 bg-rose-50 px-3.5 py-3 text-xs text-rose-700">
    {requestError}
  </div>
{/if}

<form class="mt-4 space-y-4" onsubmit={(event) => event.preventDefault()}>
  <Input
    label="Ketik email akun tujuan"
    type="email"
    placeholder={user?.email ?? ''}
    autocomplete="off"
    bind:value={form.confirm_email}
    error={errors.confirm_email ?? ''}
    hint="Email harus sama dengan akun tujuan untuk mencegah reset pada akun yang salah."
    required
  />

  <Input
    label="Kata sandi baru"
    type={showPassword ? 'text' : 'password'}
    placeholder="Minimal 8 karakter"
    autocomplete="new-password"
    bind:value={form.password}
    error={errors.password ?? ''}
    hint="Gunakan kombinasi huruf dan angka."
    required
  >
    {#snippet trailing()}
      <button
        type="button"
        class="rounded-lg p-1.5 text-muted transition hover:bg-canvas hover:text-ink"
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
    label="Konfirmasi kata sandi baru"
    type={showPassword ? 'text' : 'password'}
    placeholder="Ulangi kata sandi baru"
    autocomplete="new-password"
    bind:value={form.password_confirmation}
    error={errors.password_confirmation ?? ''}
    required
  />

  <div class="flex flex-wrap items-center gap-2 pt-1">
    <Button variant="danger" loading={submitting} onclick={submit}>
      {#if !submitting}
        <KeyRound class="size-4" aria-hidden="true" />
      {/if}
      Reset kata sandi
    </Button>
    {#if oncancel}
      <Button variant="ghost" disabled={submitting} onclick={oncancel}>Batal</Button>
    {/if}
  </div>
</form>
