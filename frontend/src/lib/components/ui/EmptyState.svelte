<script>
  import { Inbox } from 'lucide-svelte'

  let { icon: Icon = Inbox, title = 'Belum ada data', description = '', children } = $props()
</script>

<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
  <div class="flex size-16 items-center justify-center rounded-2xl bg-primary-50 text-primary">
    <Icon class="size-7" aria-hidden="true" />
  </div>
  <h3 class="mt-4 text-base font-bold text-ink">{title}</h3>
  {#if description}
    <p class="mt-1 max-w-md text-sm text-muted">{description}</p>
  {/if}
  {#if children}
    <div class="mt-5">{@render children()}</div>
  {/if}
</div>