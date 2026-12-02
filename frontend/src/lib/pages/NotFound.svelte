<script>
  import { Compass } from 'lucide-svelte'
  import Link from '../components/ui/Link.svelte'
  import { router } from '../router.svelte.js'
</script>

<div class="surface-card mx-auto mt-10 max-w-xl p-8 text-center sm:p-10">
  <div class="mx-auto flex size-16 items-center justify-center rounded-2xl bg-primary-50 text-primary">
    <Compass class="size-8" aria-hidden="true" />
  </div>
  <p class="mt-5 text-4xl font-extrabold tracking-tight text-primary">404</p>
  <h1 class="mt-2 text-xl font-extrabold text-ink">Halaman tidak ditemukan</h1>
  <p class="mt-2 text-sm leading-relaxed text-muted">
    Alamat <span class="font-semibold text-ink">{router.path}</span> tidak tersedia. Periksa kembali
    tautan atau kembali ke dashboard.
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