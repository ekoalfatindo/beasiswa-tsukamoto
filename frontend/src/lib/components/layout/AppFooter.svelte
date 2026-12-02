<script>
  import { FOOTER } from '../../constants/footer.js'

  const items = FOOTER.dashboard.items
</script>

<!-- Footer statis: menempel di bawah viewport (sticky bottom) dan berada di luar
     area konten/slider, sehingga tidak ikut bergeser saat konten dashboard
     di-scroll atau slider digeser. -->
<footer
  class="sticky bottom-0 z-20 shrink-0 border-t border-line/60 bg-canvas/95 px-4 py-3 backdrop-blur-md sm:px-6 lg:px-8"
>
  <div
    class="mx-auto flex w-full max-w-[1320px] flex-col items-center gap-1 text-center text-[11px] leading-relaxed text-muted lg:flex-row lg:flex-wrap lg:justify-center lg:gap-x-0 lg:gap-y-1 lg:text-[10px] xl:text-[11px]"
  >
    {#each items as item, index}
      {#if index > 0}
        <span class="hidden px-2 text-line lg:inline" aria-hidden="true">|</span>
      {/if}
      <span class="whitespace-nowrap {index === 0 ? 'font-semibold text-ink' : ''}">{item}</span>
    {/each}
  </div>
</footer>
