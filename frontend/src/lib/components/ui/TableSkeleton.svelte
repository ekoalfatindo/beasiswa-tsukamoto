<script>
  let { rows = 5, columns = 5 } = $props()

  const widths = ['w-32', 'w-40', 'w-24', 'w-28', 'w-20', 'w-36']
</script>

{#each Array.from({ length: rows }) as _, row}
  <tr class="border-b border-line/60">
    {#each Array.from({ length: columns }) as _, column}
      <td class="px-4 py-4">
        <div
          class="h-3.5 animate-pulse rounded-full bg-line/80 {widths[(row + column) % widths.length]}"
        ></div>
      </td>
    {/each}
  </tr>
{/each}