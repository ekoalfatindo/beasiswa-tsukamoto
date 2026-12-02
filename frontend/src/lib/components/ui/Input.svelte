<script>
  let {
    label = '',
    error = '',
    hint = '',
    id,
    value = $bindable(''),
    icon: Icon = null,
    class: className = '',
    required = false,
    trailing,
    ...rest
  } = $props()

  const fallbackId = `field-${Math.random().toString(36).slice(2, 9)}`
  const fieldId = $derived(id ?? fallbackId)
  const errorId = $derived(`${fieldId}-error`)
  const hintId = $derived(`${fieldId}-hint`)

  let describedBy = $derived(error ? errorId : hint ? hintId : undefined)
</script>

<label class="block" for={fieldId}>
  {#if label}
    <span class="field-label">
      {label}{#if required}<span class="text-danger" aria-hidden="true"> *</span>{/if}
    </span>
  {/if}

  <div class="relative">
    {#if Icon}
      <Icon
        class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted"
        aria-hidden="true"
      />
    {/if}

    <input
      id={fieldId}
      bind:value
      class="field-input {Icon ? 'pl-10' : ''} {trailing ? 'pr-11' : ''} {error
        ? 'field-input-error'
        : ''} {className}"
      aria-invalid={error ? 'true' : undefined}
      aria-describedby={describedBy}
      {required}
      {...rest}
    />

    {#if trailing}
      <div class="absolute inset-y-0 right-2 flex items-center">
        {@render trailing()}
      </div>
    {/if}
  </div>

  {#if error}
    <span id={errorId} class="mt-1.5 block text-xs font-medium text-danger">{error}</span>
  {:else if hint}
    <span id={hintId} class="mt-1.5 block text-xs text-muted">{hint}</span>
  {/if}
</label>