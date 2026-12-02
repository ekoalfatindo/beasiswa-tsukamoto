<script>
  let {
    label = '',
    error = '',
    hint = '',
    id,
    value = $bindable(''),
    options = [],
    placeholder = '',
    class: className = '',
    required = false,
    ...rest
  } = $props()

  const fallbackId = `select-${Math.random().toString(36).slice(2, 9)}`
  const fieldId = $derived(id ?? fallbackId)
  const errorId = $derived(`${fieldId}-error`)
</script>

<label class="block" for={fieldId}>
  {#if label}
    <span class="field-label">
      {label}{#if required}<span class="text-danger" aria-hidden="true"> *</span>{/if}
    </span>
  {/if}

  <select
    id={fieldId}
    bind:value
    class="field-input {error ? 'field-input-error' : ''} {className}"
    aria-invalid={error ? 'true' : undefined}
    aria-describedby={error ? errorId : undefined}
    {required}
    {...rest}
  >
    {#if placeholder}
      <option value="">{placeholder}</option>
    {/if}
    {#each options as option}
      <option value={option.value}>{option.label}</option>
    {/each}
  </select>

  {#if error}
    <span id={errorId} class="mt-1.5 block text-xs font-medium text-danger">{error}</span>
  {:else if hint}
    <span class="mt-1.5 block text-xs text-muted">{hint}</span>
  {/if}
</label>