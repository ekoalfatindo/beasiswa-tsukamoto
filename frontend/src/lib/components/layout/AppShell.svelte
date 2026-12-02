<script>
  import AppFooter from './AppFooter.svelte'
  import Sidebar from './Sidebar.svelte'
  import Topbar from './Topbar.svelte'

  let { route, children } = $props()

  let mobileOpen = $state(false)
  let collapsed = $state(false)

  $effect(() => {
    route.path
    mobileOpen = false
  })

  function toggleSidebar() {
    // Mobile: buka drawer. Desktop: lipat/lebarkan sidebar.
    if (typeof window !== 'undefined' && window.matchMedia('(min-width: 1024px)').matches) {
      collapsed = !collapsed
    } else {
      mobileOpen = true
    }
  }
</script>

<div class="min-h-screen">
  <Sidebar {mobileOpen} {collapsed} onclose={() => (mobileOpen = false)} />

  <div
    class="flex min-h-screen flex-col transition-[padding] duration-300 {collapsed
      ? 'lg:pl-[76px]'
      : 'lg:pl-[280px]'}"
  >
    <Topbar {route} onmenu={toggleSidebar} />

    <main class="flex-1 px-4 pt-6 pb-10 sm:px-6 lg:px-8">
      <div class="mx-auto w-full max-w-[1320px]">
        {@render children?.()}
      </div>
    </main>

    <AppFooter />
  </div>
</div>
