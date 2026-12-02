<script>
  // Tooltip ringan berbasis CSS: tampil saat hover dan saat elemen di dalamnya fokus.
  // Teks tooltip murni visual (aria-hidden); aksesibilitas memakai aria-label pada kontrol.
  let { label = '', placement = 'top', children } = $props()

  const placements = {
    top: 'bottom-full left-1/2 mb-2 -translate-x-1/2',
    bottom: 'top-full left-1/2 mt-2 -translate-x-1/2',
    right: 'left-full top-1/2 ml-2 -translate-y-1/2',
  }
</script>

<span class="group relative inline-flex">
  {@render children?.()}

  <span
    aria-hidden="true"
    class="pointer-events-none absolute z-50 rounded-lg bg-[#0f172a] px-2.5 py-1.5 text-[11px] font-semibold whitespace-nowrap text-white opacity-0 shadow-float transition-opacity duration-150 group-hover:opacity-100 group-focus-within:opacity-100 {placements[
      placement
    ] ?? placements.top}"
  >
    {label}
  </span>
</span>
