<script>
  import { LoaderCircle } from 'lucide-svelte'

  let {
    variant = 'primary',
    size = 'md',
    type = 'button',
    loading = false,
    disabled = false,
    class: className = '',
    children,
    onclick,
    ...rest
  } = $props()

  const base =
    'inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition select-none focus-visible:outline-none focus-visible:ring-4'

  const variants = {
    primary: 'bg-primary text-white shadow-soft hover:bg-primary-700 focus-visible:ring-primary/20',
    soft: 'bg-primary-50 text-primary hover:bg-secondary-100 focus-visible:ring-primary/15',
    outline:
      'border border-line bg-white text-ink hover:border-primary/30 hover:bg-primary-50 hover:text-primary focus-visible:ring-primary/10',
    ghost: 'text-muted hover:bg-primary-50 hover:text-primary focus-visible:ring-primary/10',
    danger: 'bg-danger text-white hover:bg-red-700 focus-visible:ring-danger/20',
    'danger-soft': 'bg-red-50 text-danger hover:bg-red-100 focus-visible:ring-danger/15',
  }

  const sizes = {
    sm: 'px-3 py-2 text-xs',
    md: 'px-4 py-2.5 text-sm',
    lg: 'px-5 py-3 text-sm',
    icon: 'size-10 px-0 py-0 text-sm',
  }
</script>

<button
  {type}
  class="{base} {variants[variant] ?? variants.primary} {sizes[size] ?? sizes.md} {className}"
  disabled={disabled || loading}
  {onclick}
  {...rest}
>
  {#if loading}
    <LoaderCircle class="size-4 animate-spin" aria-hidden="true" />
  {/if}
  {@render children?.()}
</button>