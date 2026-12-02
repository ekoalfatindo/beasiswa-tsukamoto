<script>
  import { CalendarDays, ChevronRight, Menu } from 'lucide-svelte'
  import ThemeToggle from '../ui/ThemeToggle.svelte'
  import { auth } from '../../stores/auth.svelte.js'
  import { formatLongDate, initials } from '../../utils/format.js'

  let { route, onmenu = () => {} } = $props()

  const today = formatLongDate()
</script>

<header class="sticky top-0 z-20 shrink-0 border-b border-line/70 bg-canvas/85 backdrop-blur-md">
  <div class="flex h-[72px] items-center gap-3 px-4 sm:px-6 lg:px-8">
    <button
      type="button"
      class="icon-button"
      aria-label="Lipat atau lebarkan menu navigasi"
      title="Lipat/lebarkan menu"
      onclick={onmenu}
    >
      <Menu class="size-4" aria-hidden="true" />
    </button>

    <div class="hidden min-w-0 items-center gap-2 text-xs font-semibold text-muted sm:flex">
      <span class="text-secondary">e-Beasiswa</span>
      <ChevronRight class="size-3.5 shrink-0" aria-hidden="true" />
      <span class="truncate text-ink">{route.title ?? 'Dashboard'}</span>
    </div>

    <div class="ml-auto flex items-center gap-2 sm:gap-3">
      <ThemeToggle />

      <span
        class="hidden items-center gap-2 rounded-full border border-line bg-white px-3 py-1.5 text-[11px] font-semibold text-muted md:inline-flex"
      >
        <CalendarDays class="size-3.5 text-primary" aria-hidden="true" />
        {today}
      </span>

      <div class="flex items-center gap-2.5 rounded-full border border-line bg-white py-1.5 pr-3 pl-1.5">
        <div
          class="flex size-8 items-center justify-center rounded-full bg-gradient-to-br from-[#0f766e] to-[#5faeaa] text-[11px] font-extrabold text-white"
        >
          {initials(auth.user?.name)}
        </div>
        <div class="hidden text-left sm:block">
          <p class="max-w-[150px] truncate text-xs leading-tight font-bold text-ink">
            {auth.user?.name ?? 'Pengguna'}
          </p>
          <p class="text-[10px] leading-tight font-medium text-muted">
            {auth.user?.roles?.join(', ') ?? 'Tanpa role'}
          </p>
        </div>
      </div>
    </div>
  </div>
</header>