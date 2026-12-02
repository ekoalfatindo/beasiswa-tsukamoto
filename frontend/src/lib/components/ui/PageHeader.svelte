<script>
  let { title = '', subtitle = '', eyebrow = '', children } = $props()
</script>

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
  <div class="min-w-0">
    {#if eyebrow}
      <p class="text-[11px] font-bold tracking-[0.14em] text-secondary uppercase">{eyebrow}</p>
    {/if}
    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink sm:text-[28px]">{title}</h1>
    {#if subtitle}
      <p class="mt-1 max-w-2xl text-sm leading-relaxed text-muted">{subtitle}</p>
    {/if}
  </div>

  {#if children}
    <div class="flex flex-wrap items-center gap-2">
      {@render children()}
    </div>
  {/if}
</div>