import { useEffect } from 'react'
import { Route, Routes } from 'react-router'
import { useWorkspaceStore } from '../entities/workspace'
import { BoardPage } from '../pages/board'
import { LoginPage } from '../pages/login'
import { MainPage } from '../pages/main'
import { NotFoundPage } from '../pages/not-found'
import { RegisterPage } from '../pages/register'
import { Header } from '../widgets/header'
import { useAuth } from '../shared/lib/auth'
import { RequireAuth } from './RequireAuth'

export function App() {
  const { user, isLoading } = useAuth()
  useEffect(() => {
    if (!user && !isLoading) useWorkspaceStore.getState().reset()
  }, [user, isLoading])

  return (
    <div className="flex min-h-screen flex-col bg-slate-50">
      <Header />

      <main className="mx-auto w-full max-w-7xl flex-1 px-4 py-8">
        <Routes>
          <Route element={<RequireAuth />}>
            <Route index element={<MainPage />} />
            <Route path="boards/:boardId" element={<BoardPage />} />
          </Route>

          <Route path="login" element={<LoginPage />} />
          <Route path="register" element={<RegisterPage />} />
          <Route path="*" element={<NotFoundPage />} />
        </Routes>
      </main>
      <footer className="border-t border-slate-200 bg-white py-4 text-center text-sm text-slate-500">
        © 2026 Учебный проект
      </footer>
    </div>
  )
}
