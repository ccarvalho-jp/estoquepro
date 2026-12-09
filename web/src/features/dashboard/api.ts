import { apiClient } from '../../api/client'
import type { DashboardData } from './types'

export function getDashboard(): Promise<DashboardData> {
  return apiClient.request('/dashboard')
}
