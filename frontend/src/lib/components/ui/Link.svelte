<script>
  import { router } from '../../router.svelte.js'

  let { href, class: className = '', children, onclick, ...rest } = $props()

  function handleClick(event) {
    onclick?.(event)

    if (
      event.defaultPrevented ||
      event.button !== 0 ||
      event.metaKey ||
      event.ctrlKey ||
      event.shiftKey ||
      event.altKey
    ) {
      return
    }

    event.preventDefault()
    router.navigate(href)
  }
</script>

<a {href} class={className} onclick={handleClick} {...rest}>
  {@render children?.()}
</a>