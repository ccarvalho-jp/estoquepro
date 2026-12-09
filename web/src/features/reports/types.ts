export interface PageMeta { current_page: number; last_page: number; total: number; per_page: number }
export interface ReportPage<T> { data: T[]; meta: PageMeta }
export interface ReportProduct { id: number; sku: string; name: string }
export interface StockRow { sku: string; name: string; category: {id:number;name:string}|null; supplier:{id:number;name:string}|null; cost_price_cents:number; sale_price_cents:number; min_stock:number; stock_balance:number; stock_value_cents:number; status:'OK'|'BAIXO'; is_active:boolean; updated_at:string }
export interface MovementRow { id:number; created_at:string; product:ReportProduct; product_id:number; type:'entrada'|'saida'; quantity:number; delta:number; user:{id:number;name:string}; user_id:number; reason:string|null; reversal_of_id:number|null; balance_after:number }
export interface MovementMeta extends PageMeta { entradas_qty:number; saidas_qty:number; entradas_count:number; saidas_count:number; saldo_liquido:number }
export interface BelowRow { id:number; sku:string; name:string; category:{id:number;name:string}|null; supplier:{id:number;name:string}|null; stock_balance:number; min_stock:number; deficit:number }
export interface TopExitRow { product_id:number; product:string; sku:string; saidas_brutas:number; estornos:number; saidas_liquidas:number; num_saidas:number }
