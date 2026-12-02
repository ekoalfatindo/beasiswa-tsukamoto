const STORAGE_KEY = 'tsukamoto-theme'

let mode = $state('light')

function applyClass(next) {
  if (typeof document === 'undefined') return

  document.documentElement.classList.toggle('dark', next === 'dark')
  document.documentElement.style.colorScheme = next
}

export const theme = {
  get mode() {
    return mode
  },

  get isDark() {
    return mode === 'dark'
  },

  set(next, { persist = true } = {}) {
    mode = next === 'dark' ? 'dark' : 'light'
    applyClass(mode)

    if (persist) {
      try {
        localStorage.setItem(STORAGE_KEY, mode)
      } catch {
        // Penyimpanan lokal tidak tersedia (mode privat); tema tetap berlaku di sesi ini.
      }
    }
  },

  toggle() {
    theme.set(theme.isDark ? 'light' : 'dark')
  },

  init() {
    let stored = null

    try {
      stored = localStorage.getItem(STORAGE_KEY)
    } catch {
      stored = null
    }

    const prefersDark =
      typeof window !== 'undefined' &&
      typeof window.matchMedia === 'function' &&
      window.matchMedia('(prefers-color-scheme: dark)').matches

    theme.set(stored ?? (prefersDark ? 'dark' : 'light'))
  },
}
