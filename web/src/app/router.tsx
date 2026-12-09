import { BrowserRouter, Route, Routes } from 'react-router-dom'
import { RequireAuth, RequireRole } from './guards'
import { AppLayout } from '../components/layout/AppLayout'
import { DashboardPage } from '../pages/DashboardPage'
import { LoginPage } from '../pages/LoginPage'
import { MovementsPage } from '../pages/MovementsPage'
import { NotFoundPage } from '../pages/NotFoundPage'
import { ProductsPage } from '../pages/ProductsPage'
import { ProductFormPage } from '../pages/ProductFormPage'
import { ReportsPage } from '../pages/ReportsPage'
import { UsersPage } from '../pages/UsersPage'

export function AppRouter() {
  return <BrowserRouter><Routes>
    <Route path="/login" element={<LoginPage />} />
    <Route element={<RequireAuth />}>
      <Route path="/" element={<AppLayout />}>
        <Route index element={<DashboardPage />} />
        <Route path="products" element={<ProductsPage />} />
        <Route path="products/new" element={<RequireRole role="admin"><ProductFormPage /></RequireRole>} />
        <Route path="products/:id/edit" element={<RequireRole role="admin"><ProductFormPage /></RequireRole>} />
        <Route path="movements" element={<MovementsPage />} />
        <Route path="reports" element={<ReportsPage />} />
        <Route path="users" element={<RequireRole role="admin"><UsersPage /></RequireRole>} />
      </Route>
    </Route>
    <Route path="*" element={<NotFoundPage />} />
  </Routes></BrowserRouter>
}
