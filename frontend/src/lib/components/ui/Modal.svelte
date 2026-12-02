<script>
  import { fade, fly } from 'svelte/transition'
  import { X } from 'lucide-svelte'

  let {
    open = false,
    title = '',
    description = '',
    size = 'md',
    onclose = () => {},
    children,
    footer,
  } = $props()

  const sizes = {
    sm: 'max-w-md',
    md: 'max-w-xl',
    lg: 'max-w-3xl',
    xl: 'max-w-5xl',
  }

  const titleId = `modal-title-${Math.random().toString(36).slice(2, 8)}`
  const descId = `modal-desc-${Math.random().toString(36).slice(2, 8)}`

  function handleKeydown(event) {
    if (open && event.key === 'Escape') {
      event.preventDefault()
      onclose()
    }
  }
</script>

<svelte:window onkeydown={handleKeydown} />

{#if open}
  <div class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6">
    <button
      type="button"
      class="absolute inset-0 cursor-default bg-ink/45 backdrop-blur-[2px]"
      aria-label="Tutup dialog"
      onclick={onclose}
      transition:fade={{ duration: 150 }}
    ></button>

    <div
      role="dialog"
      aria-modal="true"
      aria-labelledby={titleId}
      aria-describedby={description ? descId : undefined}
      class="relative z-10 flex max-h-[calc(100vh-2rem)] w-full flex-col overflow-hidden rounded-3xl border border-line bg-white shadow-float {sizes[
        size
      ] ?? sizes.md}"
      transition:fly={{ y: 18, duration: 240 }}
    >
      <header class="flex items-start justify-between gap-4 border-b border-line px-5 py-4 sm:px-6">
        <div class="min-w-0">
          <h2 id={titleId} class="text-lg font-bold text-ink">{title}</h2>
          {#if description}
            <p id={descId} class="mt-1 text-sm text-muted">{description}</p>
          {/if}
        </div>
        <button type="button" class="icon-button shrink-0" aria-label="Tutup dialog" onclick={onclose}>
          <X class="size-4" aria-hidden="true" />
        </button>
      </header>

      <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
        {@render children?.()}
      </div>

      {#if footer}
        <div
          class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-canvas/40 px-5 py-4 sm:px-6"
        >
          {@render footer()}
        </div>
      {/if}
    </div>
  </div>
{/if}