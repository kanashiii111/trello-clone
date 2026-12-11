import { useState } from 'react'
import { Link } from 'react-router'
import { useWorkspace, workspaceApi } from '../../entities/workspace'
import type { Board } from '../../entities/workspace'
import { useAuth } from '../../shared/lib/auth'
import { Button } from '../../shared/ui'
import { Editor, editorInput } from '../../shared/ui/Editor'

export function MainPage() {
  const { user } = useAuth()
  const { boards, loading, saving, error, change, reload } = useWorkspace(user?.user_id)
  const [editing, setEditing] = useState<Board | 'new' | null>(null)
  const selected = editing === 'new' ? null : editing
  const busy = loading || saving

  return (
    <section className="space-y-6">
      <header className="flex items-center justify-between gap-3">
        <h1 className="text-2xl font-semibold">Мои доски</h1>
        <Button disabled={busy} onClick={() => setEditing('new')}>
          Новая доска
        </Button>
      </header>
      {loading && <p role="status">Загружаем доски…</p>}
      {error && !editing && (
        <p role="alert" className="text-red-700">
          {error}{' '}
          <button className="underline" disabled={busy} onClick={reload}>
            Обновить
          </button>
        </p>
      )}
      {!loading && !error && boards.length === 0 && (
        <p className="text-slate-600">У вас пока нет досок.</p>
      )}
      <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {boards.map((board) => (
          <li
            key={board.board_id}
            className="space-y-4 rounded-xl border border-slate-200 bg-white p-5"
          >
            <Link
              to={'/boards/' + board.board_id}
              className="block break-words text-lg font-semibold text-indigo-700 hover:underline"
            >
              {board.title}
            </Link>
            <div className="flex flex-wrap gap-2">
              <Button variant="secondary" disabled={busy} onClick={() => setEditing(board)}>
                Изменить
              </Button>
              <Button
                variant="secondary"
                disabled={busy}
                onClick={() => {
                  if (window.confirm('Удалить доску вместе с колонками и карточками?'))
                    void change(() => workspaceApi.deleteBoard(board.board_id))
                }}
              >
                Удалить
              </Button>
            </div>
          </li>
        ))}
      </ul>
      {editing && (
        <Editor
          title={selected ? 'Изменить доску' : 'Новая доска'}
          error={error}
          busy={busy}
          onClose={() => setEditing(null)}
          onSave={(fields) =>
            change(() =>
              workspaceApi.saveBoard(
                {
                  title: String(fields.get('title')),
                  is_public: selected?.is_public ?? false,
                },
                selected?.board_id,
              ),
            )
          }
        >
          <label className="block">
            Название
            <input
              name="title"
              defaultValue={selected?.title}
              required
              maxLength={255}
              className={editorInput}
            />
          </label>
        </Editor>
      )}
    </section>
  )
}
