import { useState } from 'react'
import { Link } from 'react-router'
import { formatRequestError } from '../../shared/lib/api'
import { useAuth } from '../../shared/lib/auth'
import { Button } from '../../shared/ui'

export function Header() {
  const { user, logout } = useAuth()
  const [error, setError] = useState('')

  return (
    <header className="border-b border-slate-200 bg-white">
      <div className="mx-auto flex w-full max-w-5xl items-center justify-between px-4 py-3">
        <Link to="/" className="flex items-center gap-2 text-lg font-semibold text-slate-900">
          <span className="grid size-8 place-items-center rounded-md bg-indigo-600 text-sm font-bold text-white">
            T
          </span>
          ТреЛоЛо
        </Link>

        {user ? (
          <div className="flex items-center gap-3">
            <span className="text-sm text-slate-600">Здравствуйте, {user.name}</span>
            <Button
              variant="secondary"
              onClick={() => {
                setError('')
                void logout().catch((failure: unknown) => setError(formatRequestError(failure)))
              }}
            >
              Выйти
            </Button>
            {error && (
              <span role="alert" className="text-sm text-red-700">
                {error}
              </span>
            )}
          </div>
        ) : (
          <Link to="/login" className="text-sm font-medium text-indigo-600 hover:text-indigo-700">
            Войти
          </Link>
        )}
      </div>
    </header>
  )
}
