<script>
  let { icon: Icon, label, value, hint = '', tone = 'primary' } = $props()

  const tones = {
    primary: 'bg-primary-50 text-primary',
    secondary: 'bg-secondary-100 text-primary',
    emerald: 'bg-emerald-50 text-emerald-600',
    amber: 'bg-amber-50 text-amber-600',
  }
</script>

<article class="surface-card p-5">
  <div class="flex items-start justify-between gap-3">
    <div class="min-w-0">
      <p class="text-[11px] font-bold tracking-[0.08em] text-muted uppercase">{label}</p>
      <p class="mt-2 truncate text-3xl font-extrabold tracking-tight text-ink">{value}</p>
    </div>
    <div class="flex size-11 shrink-0 items-center justify-center rounded-2xl {tones[tone] ?? tones.primary}">
      <Icon class="size-5" aria-hidden="true" />
    </div>
  </div>

  {#if hint}
    <p class="mt-3 text-xs leading-relaxed text-muted">{hint}</p>
  {/if}
</article>