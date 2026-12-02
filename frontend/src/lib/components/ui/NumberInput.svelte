<script>
  import { tick } from 'svelte'
  import { formatThousands, parseNumericInput } from '../../utils/format.js'

  /**
   * Input angka dengan pemisah ribuan Indonesia (1.000.000).
   *
   * Nilai yang di-bind (`value`) selalu berupa string mentah tanpa pemisah
   * dan dengan titik sebagai desimal, sehingga aman dikirim ke backend.
   * Posisi kursor dipertahankan saat formatting berjalan.
   */
  let {
    label = '',
    error = '',
    hint = '',
    id,
    value = $bindable(''),
    allowDecimal = false,
    decimals = 2,
    prefix = '',
    suffix = '',
    placeholder = '',
    class: className = '',
    required = false,
    disabled = false,
    oninput,
    ...rest
  } = $props()

  const fallbackId = `number-${Math.random().toString(36).slice(2, 9)}`
  const fieldId = $derived(id ?? fallbackId)
  const errorId = $derived(`${fieldId}-error`)
  const hintId = $derived(`${fieldId}-hint`)
  const describedBy = $derived(error ? errorId : hint ? hintId : undefined)
  const hasAffix = $derived(Boolean(prefix) || Boolean(suffix))

  let inputEl = $state(null)
  let display = $state(formatThousands(normalize(value)))

  function normalize(input) {
    return input === null || input === undefined ? '' : String(input)
  }

  // Sinkronkan tampilan ketika nilai dari luar berubah (mis. hasil load API).
  $effect(() => {
    const incoming = normalize(value)
    const current = parseNumericInput(display, { allowDecimal, decimals })

    if (incoming !== current) {
      display = formatThousands(incoming)
    }
  })

  function significantLength(text) {
    let count = 0
    for (const char of text) {
      if ((char >= '0' && char <= '9') || char === '.') count++
    }
    return count
  }

  function caretFromRaw(text, raw) {
    const target = significantLength(raw)
    if (target === 0) return 0

    let count = 0
    for (let index = 0; index < text.length; index++) {
      const char = text[index]
      if ((char >= '0' && char <= '9') || char === ',') {
        count++
        if (count === target) return index + 1
      }
    }

    return text.length
  }

  function handleInput(event) {
    const el = event.currentTarget
    const caret = el.selectionStart ?? el.value.length
    const typed = el.value
    const leftRaw = parseNumericInput(typed.slice(0, caret), { allowDecimal, decimals })
    const nextRaw = parseNumericInput(typed, { allowDecimal, decimals })
    const nextDisplay = formatThousands(nextRaw)
    const nextCaret = caretFromRaw(nextDisplay, leftRaw)

    display = nextDisplay
    value = nextRaw

    tick().then(() => {
      if (!inputEl) return
      inputEl.value = nextDisplay
      inputEl.setSelectionRange(nextCaret, nextCaret)
    })

    oninput?.(event)
  }
</script>

<label class="block" for={fieldId}>
  {#if label}
    <span class="field-label">
      {label}{#if required}<span class="text-danger" aria-hidden="true"> *</span>{/if}
    </span>
  {/if}

  <div class="relative">
    {#if prefix}
      <span
        class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs font-semibold text-muted"
        aria-hidden="true">{prefix}</span>
    {/if}

    <input
      bind:this={inputEl}
      id={fieldId}
      type="text"
      inputmode={allowDecimal ? 'decimal' : 'numeric'}
      autocomplete="off"
      value={display}
      oninput={handleInput}
      class="field-input tabular-nums {prefix ? 'pl-11' : ''} {suffix || hasAffix ? 'pr-14' : ''} {error
        ? 'field-input-error'
        : ''} {className}"
      aria-invalid={error ? 'true' : undefined}
      aria-describedby={describedBy}
      {placeholder}
      {required}
      {disabled}
      {...rest}
    />

    {#if suffix}
      <span
        class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-semibold text-muted"
        aria-hidden="true">{suffix}</span>
    {/if}
  </div>

  {#if error}
    <span id={errorId} class="mt-1.5 block text-xs font-medium text-danger">{error}</span>
  {:else if hint}
    <span id={hintId} class="mt-1.5 block text-xs text-muted">{hint}</span>
  {/if}
</label>
