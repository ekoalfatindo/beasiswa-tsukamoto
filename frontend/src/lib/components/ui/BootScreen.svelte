<script>
  import { LoaderCircle } from 'lucide-svelte'
  import Brand from './Brand.svelte'
</script>

<div class="flex min-h-screen flex-col items-center justify-center gap-6 px-6">
  <Brand />
  <div class="flex items-center gap-2 text-sm font-medium text-muted">
    <LoaderCircle class="size-4 animate-spin text-primary" aria-hidden="true" />
    Menyiapkan ruang kerja…
  </div>
</div>