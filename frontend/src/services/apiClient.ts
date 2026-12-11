export class ApiClientError extends Error {
  code: string
  status: number
  details?: Record<string, unknown>

  constructor(code: string, message: string, status: number, details?: Record<string, unknown>) {
    super(message)
    this.code = code
    this.status = status
    this.details = details
  }
}

const TOKEN_KEY = 'inislite_auth_token'

export function getStoredToken(): string | null {
  return localStorage.getItem(TOKEN_KEY)
}

export function setStoredToken(token: string | null): void {
  if (token) {
    localStorage.setItem(TOKEN_KEY, token)
  } else {
    localStorage.removeItem(TOKEN_KEY)
  }
}

const API_BASE = import.meta.env.VITE_API_BASE_URL ?? '/api/v2'

export async function apiRequest<T>(path: string, options: RequestInit = {}): Promise<T> {
  const token = getStoredToken()
  const headers = new Headers(options.headers)
  headers.set('Accept', 'application/json')

  if (options.body && !headers.has('Content-Type')) {
    headers.set('Content-Type', 'application/json')
  }

  if (token) {
    headers.set('Authorization', `Bearer ${token}`)
  }

  const response = await fetch(`${API_BASE}${path}`, {
    ...options,
    headers,
  })

  const body = await response.json().catch(() => null)

  if (!response.ok) {
    if (response.status === 401) {
      setStoredToken(null)
    }

    const code = body?.error?.code ?? 'REQUEST_FAILED'
    const message = body?.error?.message ?? body?.message ?? 'Terjadi kesalahan saat memproses permintaan.'
    throw new ApiClientError(code, message, response.status, body?.error?.details ?? body?.errors)
  }

  return body as T
}
