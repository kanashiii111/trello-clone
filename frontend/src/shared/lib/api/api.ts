import { ApiError } from './ApiError'

type RequestOptions = { method?: 'GET' | 'POST'; body?: unknown }

type Envelope = {
  is_successful?: boolean
  error?: { message?: string; fields?: Record<string, string> }
}

export async function request<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const response = await fetch(path, {
    method: options.method ?? 'GET',
    headers: options.body === undefined ? undefined : { 'Content-Type': 'application/json' },
    credentials: 'same-origin',
    body: options.body === undefined ? undefined : JSON.stringify(options.body),
  })
  const data = (await response.json().catch(() => null)) as Envelope | null

  if (!response.ok || data?.is_successful === false || data === null) {
    throw new ApiError(
      data?.error?.message ?? 'Сервер не смог обработать запрос',
      response.status,
      data?.error?.fields,
    )
  }

  return data as T
}
