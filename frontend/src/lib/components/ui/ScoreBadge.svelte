<script>
  import { formatScore } from '../../utils/format.js'

  let { score = null, showLabel = false, size = 'md' } = $props()

  let tone = $derived.by(() => {
    if (score === null || score === undefined) {
      return { label: 'Belum dihitung', class: 'bg-slate-100 text-slate-500', bar: 'bg-slate-300' }
    }

    const value = Number(score)

    if (value >= 80) {
      return {
        label: 'Sangat Baik',
        class: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100',
        bar: 'bg-emerald-500',
      }
    }
    if (value >= 60) {
      return {
        label: 'Baik',
        class: 'bg-primary-50 text-primary ring-1 ring-secondary-100',
        bar: 'bg-primary',
      }
    }
    if (value >= 40) {
      return {
        label: 'Cukup',
        class: 'bg-amber-50 text-amber-700 ring-1 ring-amber-100',
        bar: 'bg-amber-500',
      }
    }

    return {
      label: 'Rendah',
      class: 'bg-rose-50 text-rose-700 ring-1 ring-rose-100',
      bar: 'bg-rose-500',
    }
  })

  const sizes = { sm: 'px-2 py-0.5 text-[11px]', md: 'px-2.5 py-1 text-xs' }
</script>

<span class="chip {tone.class} {sizes[size] ?? sizes.md}">
  <span class="size-1.5 rounded-full {tone.bar}" aria-hidden="true"></span>
  {formatScore(score)}{#if showLabel && score !== null && score !== undefined}
    <span class="font-medium opacity-75">· {tone.label}</span>
  {/if}
</span>