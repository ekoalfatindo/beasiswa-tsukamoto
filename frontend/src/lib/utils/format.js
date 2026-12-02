const currency = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0,
})

const number = new Intl.NumberFormat('id-ID')

const scoreFormat = new Intl.NumberFormat('id-ID', {
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
})

const dateTime = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
  timeStyle: 'short',
})

const dateOnly = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
})

const longDate = new Intl.DateTimeFormat('id-ID', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
})

export function formatRupiah(value) {
  return currency.format(Number(value) || 0)
}

export function formatNumber(value) {
  return number.format(Number(value) || 0)
}

export function formatScore(value) {
  if (value === null || value === undefined) return '—'
  return scoreFormat.format(Number(value))
}

export function formatDecimal(value, digits = 4) {
  if (value === null || value === undefined) return '—'
  return new Intl.NumberFormat('id-ID', {
    minimumFractionDigits: 0,
    maximumFractionDigits: digits,
  }).format(Number(value))
}

export function formatDateTime(value) {
  if (!value) return '—'
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '—' : dateTime.format(date)
}

export function formatDate(value) {
  if (!value) return '—'
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '—' : dateOnly.format(date)
}

export function formatLongDate(value = new Date()) {
  return longDate.format(value instanceof Date ? value : new Date(value))
}

export function initials(name = '') {
  return name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join('')
}

/**
 * Format nilai mentah (mis. "3250000" atau "3.25") menjadi tampilan
 * Indonesia dengan pemisah ribuan titik dan desimal koma.
 * Nilai mentah tetap memakai titik sebagai pemisah desimal agar aman
 * dikirim ke backend.
 */
export function formatThousands(value, decimalSeparator = ',') {
  if (value === null || value === undefined || value === '') return ''

  let text = String(value)
  let sign = ''

  if (text.startsWith('-') || text.startsWith('+')) {
    if (text[0] === '-') sign = '-'
    text = text.slice(1)
  }

  const [integer = '', fraction] = text.split('.')
  const grouped = integer.replace(/\B(?=(\d{3})+(?!\d))/g, '.')

  if (fraction === undefined) return `${sign}${grouped}`
  return `${sign}${grouped}${decimalSeparator}${fraction}`
}

/**
 * Bersihkan input pengguna menjadi nilai mentah numerik yang aman dikirim
 * ke backend (tanpa pemisah ribuan, desimal memakai titik).
 */
export function parseNumericInput(text, { allowDecimal = false, decimals = 2 } = {}) {
  if (text === null || text === undefined) return ''

  const raw = String(text).trim()
  if (raw === '') return ''

  let sign = ''
  let body = raw
  if (body.startsWith('-') || body.startsWith('+')) {
    if (body[0] === '-') sign = '-'
    body = body.slice(1)
  }

  let integer = ''
  let fraction = ''
  let seenSeparator = false

  for (const char of body) {
    if (char >= '0' && char <= '9') {
      if (seenSeparator) {
        if (fraction.length < decimals) fraction += char
      } else {
        integer += char
      }
    } else if (allowDecimal && !seenSeparator && (char === '.' || char === ',')) {
      seenSeparator = true
    }
  }

  integer = integer.replace(/^0+(?=\d)/, '')

  if (integer === '' && fraction === '') return ''
  if (integer === '') integer = '0'

  return fraction === '' ? `${sign}${integer}` : `${sign}${integer}.${fraction}`
}

export function fieldErrors(errors = {}) {
  const map = {}

  for (const [key, messages] of Object.entries(errors)) {
    const field = key.split('.')[0]
    if (!map[field]) {
      map[field] = Array.isArray(messages) ? messages[0] : String(messages)
    }
  }

  return map
}