<script>
  import { CircleAlert, RefreshCw } from 'lucide-svelte'
  import Button from './Button.svelte'

  let { message = 'Terjadi kesalahan saat memuat data.', onretry = () => {} } = $props()
</script>

<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
  <div class="flex size-16 items-center justify-center rounded-2xl bg-red-50 text-danger">
    <CircleAlert class="size-7" aria-hidden="true" />
  </div>
  <h3 class="mt-4 text-base font-bold text-ink">Data gagal dimuat</h3>
  <p class="mt-1 max-w-md text-sm text-muted">{message}</p>
  <div class="mt-5">
    <Button variant="outline" onclick={onretry}>
      <RefreshCw class="size-4" aria-hidden="true" />
      Coba lagi
    </Button>
  </div>
</div>