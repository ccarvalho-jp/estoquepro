import { apiClient, ApiError } from '../../api/client'
import type { Movement, MovementListResponse, MovementParams, MovementPayload } from './types'

export async function listMovements(params: MovementParams = {}): Promise<MovementListResponse> {
  const query = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) if (value !== undefined && value !== '') query.set(key, String(value))
  const suffix = query.toString()
  return apiClient.request(`/movements${suffix ? `?${suffix}` : ''}`)
}
export async function createMovement(payload: MovementPayload): Promise<{ movement: Movement; stock_balance: number }> {
  return apiClient.request('/movements', { method: 'POST', body: JSON.stringify(payload) })
}
export async function reverseMovement(id: number, reason: string): Promise<{ movement: Movement; stock_balance: number }> {
  return apiClient.request(`/movements/${id}/reversal`, { method: 'POST', body: JSON.stringify({ reason }) })
}
export function movementErrorMessage(error: unknown): string {
  if (!(error instanceof ApiError)) return 'Não foi possível conectar ao servidor.'
  if (error.status === 403) return 'Sem permissão para esta ação.'
  switch (error.code) {
    case 'SALDO_INSUFICIENTE': {
      const details = error.details as { stock_balance?: number; requested?: number } | undefined
      return `Saldo insuficiente: disponível ${details?.stock_balance ?? '?'}, solicitado ${details?.requested ?? '?'}.`
    }
    case 'MOTIVO_OBRIGATORIO': return 'Informe um motivo com pelo menos 3 caracteres.'
    case 'PRODUTO_INATIVO': return 'Não é possível movimentar um produto inativo.'
    case 'MOVIMENTO_JA_ESTORNADO': return 'Esta movimentação já foi estornada.'
    case 'ESTORNO_DE_ESTORNO': return 'Não é permitido estornar um estorno.'
    case 'DATA_INVALIDA': return 'A data inicial deve ser anterior ou igual à data final.'
    case 'VALIDACAO': {
      const first = Object.values(error.errors ?? {}).flat()[0]
      return first ?? error.message
    }
    default: return error.message || 'Não foi possível concluir a operação.'
  }
}
