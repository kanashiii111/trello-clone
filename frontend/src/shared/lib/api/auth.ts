import type { User } from '../../types'
import { ApiError } from './ApiError'
import { request } from './api'

export async function getCurrentUser(): Promise<User | null> {
  try {
    return (await request<{ user: User }>('/api/auth/me')).user
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) return null
    throw error
  }
}

export async function login(email: string, password: string): Promise<User> {
  return (
    await request<{ user: User }>('/api/auth/login', {
      method: 'POST',
      body: { email, password },
    })
  ).user
}

export async function register(name: string, email: string, password: string): Promise<User> {
  return (
    await request<{ user: User }>('/api/auth/register', {
      method: 'POST',
      body: { name, email, password },
    })
  ).user
}

export async function logout(): Promise<void> {
  await request('/api/auth/logout', { method: 'POST', body: {} })
}
