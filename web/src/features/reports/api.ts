import { ApiError, apiClient } from '../../api/client'
import { listCategories } from '../products/api'
import type { ReportPage, StockRow, MovementRow, MovementMeta, BelowRow, TopExitRow } from './types'
export { listCategories }
export const APP_TIMEZONE = import.meta.env.VITE_APP_TIMEZONE || 'America/Fortaleza'
export function appDateISO(date = new Date()): string {
  const parts = new Intl.DateTimeFormat('en-US', { timeZone: APP_TIMEZONE, year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(date)
  const value = (type: string) => parts.find((part) => part.type === type)?.value ?? ''
  return `${value('year')}-${value('month')}-${value('day')}`
}
const query = (params:Record<string,string|number|boolean|undefined>) => { const q=new URLSearchParams(); Object.entries(params).forEach(([k,v])=>{if(v!==undefined&&v!==''&&v!==false)q.set(k,String(v===true?1:v))}); return q.toString() }
export const listStock = (p:Record<string,string|number|boolean|undefined>) => apiClient.request<ReportPage<StockRow>>(`/reports/stock-position?${query(p)}`)
export const listMovements = (p:Record<string,string|number|undefined>) => apiClient.request<ReportPage<MovementRow>&{meta:MovementMeta}>(`/reports/movements?${query(p)}`)
export const listBelow = (page:number) => apiClient.request<ReportPage<BelowRow>>(`/reports/below-min?page=${page}`)
export const listTop = (month:string,limit:number) => apiClient.request<{data:TopExitRow[];meta:{month:string;limit:number;total:number}}>(`/reports/top-exits?${query({month,limit})}`)
export async function listUsers():Promise<{id:number;name:string}[]> { try { const result:{data:{id:number;name:string}[];meta:{last_page:number}}=await apiClient.request('/users?page=1'); const last=Math.min(10,result.meta.last_page); const rest=await Promise.all(Array.from({length:Math.max(0,last-1)},(_,i)=>apiClient.request<{data:{id:number;name:string}[]}>(`/users?page=${i+2}`))); return [...result.data,...rest.flatMap(page=>page.data)] } catch(e) {if(e instanceof ApiError&&e.status===403)return []; throw e} }
export async function fetchReportCsv(path:string,params:Record<string,string|number|boolean|undefined>):Promise<{blob:Blob;filename:string}> { const qs=query({...params,format:'csv'}); const response=await apiClient.requestResponse(`${path}?${qs}`,{headers:{Accept:'text/csv'}}); const disposition=response.headers.get('content-disposition'); const match=disposition?.match(/filename="?([^";]+)"?/i); const date=appDateISO(); const fallback=`${({ '/reports/stock-position':'posicao-estoque','/reports/movements':'movimentacoes','/reports/below-min':'abaixo-do-minimo','/reports/top-exits':'mais-saidas'} as Record<string,string>)[path]??'relatorio'}-${date}.csv`; const filename=(match?.[1]??fallback).replace(/[^A-Za-z0-9._-]/g,'_'); return {blob:await response.blob(),filename} }
export function triggerDownload(blob:Blob,filename:string):void { const url=URL.createObjectURL(blob); const a=document.createElement('a'); a.href=url;a.download=filename;document.body.appendChild(a);a.click();a.remove();window.setTimeout(()=>URL.revokeObjectURL(url),1000) }
export function reportError(error:unknown):string { if(error instanceof ApiError){if(error.status===401)return 'Sua sessão expirou. Entre novamente.';if(error.status===403)return 'Você não tem permissão para acessar este relatório.';if(error.code==='DATA_INVALIDA')return error.message;return error.message} return 'Não foi possível conectar ao servidor. Verifique sua conexão e tente novamente.' }
