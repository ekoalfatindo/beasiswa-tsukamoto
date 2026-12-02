<script>
  import { Moon, Sun } from 'lucide-svelte'
  import Tooltip from './Tooltip.svelte'
  import { theme } from '../../stores/theme.svelte.js'
</script>

<Tooltip label={theme.isDark ? 'Mode terang' : 'Mode gelap'}>
  <button
    type="button"
    class="icon-button"
    aria-label={theme.isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'}
    aria-pressed={theme.isDark}
    onclick={() => theme.toggle()}
  >
    {#if theme.isDark}
      <Sun class="size-4" aria-hidden="true" />
    {:else}
      <Moon class="size-4" aria-hidden="true" />
    {/if}
  </button>
</Tooltip>
