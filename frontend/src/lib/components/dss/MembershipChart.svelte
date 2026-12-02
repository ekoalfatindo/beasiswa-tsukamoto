<script>
  /**
   * Visualisasi membership function — SVG line chart interaktif.
   * Data berasal dari endpoint sampling aktual (bukan statis).
   */
  let { series = [], domainMin = 0, domainMax = 1, height = 220, color = '#0F766E', label = '' } = $props()

  const W = 640
  const H = $derived(height)
  const PAD = { top: 16, right: 16, bottom: 34, left: 44 }

  let points = $derived.by(() => {
    if (!series.length) return ''
    const span = domainMax - domainMin || 1
    return series
      .map((p) => {
        const x = PAD.left + ((p.x - domainMin) / span) * (W - PAD.left - PAD.right)
        const y = PAD.top + (1 - p.y) * (H - PAD.top - PAD.bottom)
        return `${x.toFixed(1)},${y.toFixed(1)}`
      })
      .join(' ')
  })

  let areaPoints = $derived.by(() => {
    if (!series.length) return ''
    const span = domainMax - domainMin || 1
    const pts = series.map((p) => {
      const x = PAD.left + ((p.x - domainMin) / span) * (W - PAD.left - PAD.right)
      const y = PAD.top + (1 - p.y) * (H - PAD.top - PAD.bottom)
      return [x, y]
    })
    const base = H - PAD.bottom
    return `${pts.map(([x, y]) => `${x.toFixed(1)},${y.toFixed(1)}`).join(' ')} ${pts[pts.length - 1][0].toFixed(1)},${base} ${pts[0][0].toFixed(1)},${base}`
  })

  let ticks = $derived.by(() => {
    const count = 5
    const arr = []
    for (let i = 0; i <= count; i++) {
      arr.push(domainMin + ((domainMax - domainMin) * i) / count)
    }
    return arr
  })
</script>

<div class="rounded-2xl border border-line bg-white p-4">
  {#if label}
    <p class="mb-2 text-xs font-bold tracking-wide text-muted uppercase">{label}</p>
  {/if}

  {#if !series.length}
    <p class="py-10 text-center text-sm text-muted">Tidak ada data kurva.</p>
  {:else}
    <svg viewBox="0 0 {W} {H}" class="w-full" role="img" aria-label="Grafik membership function">
      <!-- grid y -->
      {#each [0, 0.25, 0.5, 0.75, 1] as gy}
        {@const y = PAD.top + (1 - gy) * (H - PAD.top - PAD.bottom)}
        <line x1={PAD.left} y1={y} x2={W - PAD.right} y2={y} stroke="#DCEAE8" stroke-width="1" />
        <text x={PAD.left - 8} y={y} text-anchor="end" dominant-baseline="middle" font-size="10" fill="#64748B">{gy.toFixed(2)}</text>
      {/each}

      <!-- axis x ticks -->
      {#each ticks as t}
        {@const x = PAD.left + ((t - domainMin) / (domainMax - domainMin || 1)) * (W - PAD.left - PAD.right)}
        <text x={x} y={H - 10} text-anchor="middle" font-size="10" fill="#64748B">{Math.round(t * 100) / 100}</text>
      {/each}

      <polygon points={areaPoints} fill={color} opacity="0.08" />
      <polyline points={points} fill="none" stroke={color} stroke-width="2.5" stroke-linejoin="round" />
    </svg>
  {/if}
</div>
