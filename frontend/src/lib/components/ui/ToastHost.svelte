<script>
  import { fly } from 'svelte/transition'
  import { CircleAlert, CircleCheck, Info, X } from 'lucide-svelte'
  import { toast } from '../../stores/toast.svelte.js'

  const tones = {
    success: {
      wrap: 'border-emerald-100',
      icon: 'bg-emerald-50 text-emerald-600',
      Icon: CircleCheck,
    },
    error: {
      wrap: 'border-rose-100',
      icon: 'bg-rose-50 text-rose-600',
      Icon: CircleAlert,
    },
    info: {
      wrap: 'border-secondary-100',
      icon: 'bg-primary-50 text-primary',
      Icon: Info,
    },
  }
</script>

<div
  class="pointer-events-none fixed inset-x-4 bottom-4 z-[70] flex flex-col items-end gap-2 sm:inset-x-auto sm:right-6 sm:bottom-6"
  aria-live="polite"
>
  {#each toast.items as item (item.id)}
    {@const tone = tones[item.type] ?? tones.info}
    <div
      class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl border bg-white p-4 shadow-float {tone.wrap}"
      role="status"
      transition:fly={{ y: 12, duration: 200 }}
    >
      <div class="flex size-9 shrink-0 items-center justify-center rounded-xl {tone.icon}">
        <tone.Icon class="size-4" aria-hidden="true" />
      </div>

      <div class="min-w-0 flex-1">
        {#if item.title}
          <p class="text-sm font-bold text-ink">{item.title}</p>
        {/if}
        {#if item.message}
          <p class="mt-0.5 text-xs leading-relaxed text-muted">{item.message}</p>
        {/if}
      </div>

      <button
        type="button"
        class="-mt-1 -mr-1 rounded-lg p-1 text-muted transition hover:bg-slate-100 hover:text-ink"
        aria-label="Tutup notifikasi"
        onclick={() => toast.remove(item.id)}
      >
        <X class="size-3.5" aria-hidden="true" />
      </button>
    </div>
  {/each}
</div>