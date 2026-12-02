class Router {
  path = $state(window.location.pathname)
  search = $state(window.location.search)

  constructor() {
    window.addEventListener('popstate', () => this.sync())
  }

  sync() {
    this.path = window.location.pathname
    this.search = window.location.search
  }

  navigate(to, { replace = false } = {}) {
    const current = `${window.location.pathname}${window.location.search}`
    if (current === to) return

    if (replace) {
      history.replaceState({}, '', to)
    } else {
      history.pushState({}, '', to)
    }

    this.sync()
    window.scrollTo({ top: 0, behavior: 'instant' })
  }

  replace(to) {
    this.navigate(to, { replace: true })
  }
}

export const router = new Router()