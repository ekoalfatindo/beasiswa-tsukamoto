const API_BASE = (import.meta.env.VITE_API_URL ?? 'http://127.0.0.1:8000/api/v1').replace(/\/$/, '')
export const TOKEN_KEY = 'tsukamoto.token'

let token = localStorage.getItem(TOKEN_KEY)
let unauthorizedHandler = null

export function setToken(value) {
  token = value ?? null
}

export function setUnauthorizedHandler(handler) {
  unauthorizedHandler = handler
}

export class ApiError extends Error {
  constructor(message, status = 0, errors = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
  }
}

function buildUrl(path, params) {
  const url = new URL(`${API_BASE}${path}`)

  if (params) {
    for (const [key, value] of Object.entries(params)) {
      if (value === undefined || value === null || value === '') continue
      url.searchParams.set(key, String(value))
    }
  }

  return url.toString()
}

async function parsePayload(response) {
  const text = await response.text()
  if (!text) return null

  try {
    return JSON.parse(text)
  } catch {
    return null
  }
}

async function request(method, path, { body, params } = {}) {
  const headers = { Accept: 'application/json' }

  if (body !== undefined) {
    headers['Content-Type'] = 'application/json'
  }

  if (token) {
    headers.Authorization = `Bearer ${token}`
  }

  let response

  try {
    response = await fetch(buildUrl(path, params), {
      method,
      headers,
      body: body === undefined ? undefined : JSON.stringify(body),
    })
  } catch {
    throw new ApiError('Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.', 0)
  }

  const payload = await parsePayload(response)

  if (!response.ok) {
    if (response.status === 401 && path !== '/auth/login') {
      unauthorizedHandler?.()
    }

    throw new ApiError(
      payload?.message ?? 'Terjadi kesalahan pada server. Silakan coba lagi.',
      response.status,
      payload?.errors ?? {},
    )
  }

  return payload
}

function filenameFrom(disposition) {
  if (!disposition) return null

  const encoded = /filename\*=UTF-8''([^;]+)/i.exec(disposition)
  if (encoded) return decodeURIComponent(encoded[1])

  const plain = /filename="?([^";]+)"?/i.exec(disposition)
  return plain ? plain[1] : null
}

export const api = {
  get: (path, params) => request('GET', path, { params }),
  post: (path, body) => request('POST', path, { body }),
  put: (path, body) => request('PUT', path, { body }),
  delete: (path) => request('DELETE', path),

  async download(path, params) {
    const headers = { Accept: 'application/json' }
    if (token) headers.Authorization = `Bearer ${token}`

    let response

    try {
      response = await fetch(buildUrl(path, params), { headers })
    } catch {
      throw new ApiError('Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.', 0)
    }

    if (!response.ok) {
      const payload = await parsePayload(response)

      if (response.status === 401) {
        unauthorizedHandler?.()
      }

      throw new ApiError(payload?.message ?? 'Berkas gagal diunduh.', response.status)
    }

    const blob = await response.blob()
    const filename = filenameFrom(response.headers.get('content-disposition')) ?? 'unduhan.xlsx'
    const objectUrl = URL.createObjectURL(blob)
    const anchor = document.createElement('a')

    anchor.href = objectUrl
    anchor.download = filename
    document.body.appendChild(anchor)
    anchor.click()
    anchor.remove()
    URL.revokeObjectURL(objectUrl)

    return filename
  },
}