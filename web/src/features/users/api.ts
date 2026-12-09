import { apiClient } from '../../api/client'
import type { CreateUserPayload, PaginatedUsers, UpdateUserPayload, User } from './types'

export async function listUsers(page: number): Promise<PaginatedUsers> {
  return apiClient.request(`/users?page=${page}`)
}

export async function getUser(id: number): Promise<User> {
  return (await apiClient.request<{ user: User }>(`/users/${id}`)).user
}

export async function createUser(payload: CreateUserPayload): Promise<User> {
  return (await apiClient.request<{ user: User }>('/users', { method: 'POST', body: JSON.stringify(payload) })).user
}

export async function updateUser(id: number, payload: UpdateUserPayload): Promise<User> {
  return (await apiClient.request<{ user: User }>(`/users/${id}`, { method: 'PUT', body: JSON.stringify(payload) })).user
}
