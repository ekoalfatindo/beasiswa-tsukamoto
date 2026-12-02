<script>
  import { ShieldCheck } from 'lucide-svelte'
  import Link from '../components/ui/Link.svelte'

  let { permission = false } = $props()
</script>

<div class="surface-card mx-auto mt-10 max-w-xl p-8 text-center sm:p-10">
  <div class="mx-auto flex size-16 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
    <ShieldCheck class="size-8" aria-hidden="true" />
  </div>
  <h1 class="mt-5 text-xl font-extrabold text-ink">Akses dibatasi</h1>
  <p class="mt-2 text-sm leading-relaxed text-muted">
    {#if permission}
      Role Anda tidak memiliki izin untuk membuka halaman ini. Hubungi administrator bila akses
      diperlukan.
    {:else}
      Anda tidak memiliki izin untuk melakukan tindakan ini.
    {/if}
  </p>
  <div class="mt-6">
    <Link
      href="/"
      class="inline-flex items-center justify-center rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-soft transition hover:bg-primary-700"
    >
      Kembali ke dashboard
    </Link>
  </div>
</div>