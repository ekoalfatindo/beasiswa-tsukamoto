<script>
  import { ChevronLeft, ChevronRight } from 'lucide-svelte'

  let { meta = null, onpage = () => {} } = $props()

  let pages = $derived.by(() => {
    if (!meta || meta.last_page <= 1) return []

    const current = meta.current_page
    const last = meta.last_page
    const wanted = [1, last, current - 1, current, current + 1]
      .filter((page) => page >= 1 && page <= last)
      .sort((a, b) => a - b)

    const unique = [...new Set(wanted)]
    const result = []

    unique.forEach((page, index) => {
      if (index > 0 && page - unique[index - 1] > 1) {
        result.push(`gap-${page}`)
      }
      result.push(page)
    })

    return result
  })

  let rangeLabel = $derived.by(() => {
    if (!meta || meta.total === 0) return 'Tidak ada data'
    return `Menampilkan ${meta.from ?? 0}–${meta.to ?? 0} dari ${meta.total} data`
  })
</script>

{#if meta && meta.last_page > 1}
  <div
    class="flex flex-col items-center justify-between gap-3 border-t border-line px-4 py-3.5 sm:flex-row sm:px-5"
  >
    <p class="text-xs font-medium text-muted">{rangeLabel}</p>

    <nav class="flex items-center gap-1" aria-label="Navigasi halaman">
      <button
        type="button"
        class="icon-button size-8"
        aria-label="Halaman sebelumnya"
        disabled={meta.current_page <= 1}
        onclick={() => onpage(meta.current_page - 1)}
      >
        <ChevronLeft class="size-4" aria-hidden="true" />
      </button>

      {#each pages as page}
        {#if typeof page === 'string'}
          <span class="px-1.5 text-xs text-muted" aria-hidden="true">…</span>
        {:else}
          <button
            type="button"
            class="inline-flex size-8 items-center justify-center rounded-lg text-xs font-semibold transition {page ===
            meta.current_page
              ? 'bg-primary text-white shadow-soft'
              : 'border border-line bg-white text-muted hover:border-primary/30 hover:text-primary'}"
            aria-current={page === meta.current_page ? 'page' : undefined}
            aria-label={`Halaman ${page}`}
            onclick={() => onpage(page)}
          >
            {page}
          </button>
        {/if}
      {/each}

      <button
        type="button"
        class="icon-button size-8"
        aria-label="Halaman berikutnya"
        disabled={meta.current_page >= meta.last_page}
        onclick={() => onpage(meta.current_page + 1)}
      >
        <ChevronRight class="size-4" aria-hidden="true" />
      </button>
    </nav>
  </div>
{/if}