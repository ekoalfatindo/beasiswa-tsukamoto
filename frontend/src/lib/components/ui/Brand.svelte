<script>
  let { inverse = false, compact = false } = $props()
</script>

<div class="flex items-center gap-3">
  <div
    class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#0f766e] to-[#5faeaa] text-white shadow-soft"
  >
    <svg viewBox="0 0 24 24" class="size-6" fill="none" aria-hidden="true">
      <path d="M12 4 21 8.5 12 13 3 8.5Z" fill="currentColor" opacity="0.95" />
      <path
        d="M6.5 11v4.2c0 1.8 2.5 3.3 5.5 3.3s5.5-1.5 5.5-3.3V11L12 13.6Z"
        fill="currentColor"
        opacity="0.65"
      />
      <path d="M21 8.5v5.3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
    </svg>
  </div>

  {#if !compact}
    <div class="min-w-0">
      <p class="truncate text-[17px] font-extrabold tracking-tight {inverse ? 'text-white' : 'text-ink'}">
        e-Beasiswa
      </p>
      <p
        class="text-[10px] font-bold tracking-[0.18em] uppercase {inverse
          ? 'text-white/60'
          : 'text-secondary'}"
      >
        Fuzzy Tsukamoto
      </p>
    </div>
  {/if}
</div>