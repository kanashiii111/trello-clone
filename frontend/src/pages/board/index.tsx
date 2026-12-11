import { useState } from 'react'
import type { DragEvent } from 'react'
import { Link, useParams } from 'react-router'
import { useWorkspace, workspaceApi } from '../../entities/workspace'
import type { Card, Column } from '../../entities/workspace'
import { useAuth } from '../../shared/lib/auth'
import { Button } from '../../shared/ui'
import { Editor, editorInput } from '../../shared/ui/Editor'

type Edit =
  | { kind: 'column'; column?: Column }
  | { kind: 'card'; columnId: number; card?: Card }
  | { kind: 'move'; card: Card }

const cardTransfer = 'application/x-trello-card'
const actionClass =
  'rounded px-1.5 py-1 text-xs text-indigo-700 hover:bg-indigo-50 disabled:text-slate-400'
const colorValue = (color?: string | null) => (color ? '#' + color.replace(/^#/, '') : undefined)

export function BoardPage() {
  const { boardId } = useParams()
  const id = Number(boardId)
  if (!Number.isInteger(id) || id < 1 || id > 2147483647) {
    return (
      <p>
        Доска не найдена.{' '}
        <Link to="/" className="underline">
          К списку досок
        </Link>
      </p>
    )
  }
  return <BoardContent key={id} boardId={id} />
}

function BoardContent({ boardId }: { boardId: number }) {
  const { user } = useAuth()
  const { boards, columns, cards, loading, saving, error, change, reload } = useWorkspace(
    user?.user_id,
    boardId,
  )
  const [editing, setEditing] = useState<Edit | null>(null)
  const board = boards.find((item) => item.board_id === boardId)
  const busy = loading || saving

  function drop(event: DragEvent, columnId: number, before?: number) {
    if (busy || !event.dataTransfer.types.includes(cardTransfer)) return
    event.preventDefault()
    event.stopPropagation()
    const cardId = Number(event.dataTransfer.getData(cardTransfer))
    if (cardId === before || !cards.some((card) => card.card_id === cardId)) return
    const list = cards.filter((card) => card.column_id === columnId && card.card_id !== cardId)
    const index =
      before === undefined ? list.length : list.findIndex((card) => card.card_id === before)
    if (index >= 0) void change(() => workspaceApi.moveCard(boardId, cardId, columnId, index))
  }

  function allowDrop(event: DragEvent) {
    if (!busy && event.dataTransfer.types.includes(cardTransfer)) {
      event.preventDefault()
      event.dataTransfer.dropEffect = 'move'
    }
  }

  function save(fields: FormData): Promise<boolean> {
    if (!editing) return Promise.resolve(false)
    if (editing.kind === 'move') {
      return change(() =>
        workspaceApi.moveCard(
          boardId,
          editing.card.card_id,
          Number(fields.get('destination')),
          Number(fields.get('position')) - 1,
        ),
      )
    }
    const title = String(fields.get('title'))
    const color = String(fields.get('color')).trim() || null
    if (editing.kind === 'column') {
      return change(() =>
        workspaceApi.saveColumn(boardId, { title, color }, editing.column?.column_id),
      )
    }
    const payload = {
      title,
      color,
      content: String(fields.get('content')) || null,
      is_archived: fields.has('archived'),
    }
    const card = editing.card
    return change(() =>
      card
        ? workspaceApi.editCard(boardId, card.card_id, payload)
        : workspaceApi.createCard(boardId, editing.columnId, payload),
    )
  }

  return (
    <section className="space-y-5">
      <Link to="/" className="text-sm font-medium text-indigo-700 hover:underline">
        ← Мои доски
      </Link>
      <header className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="break-words text-2xl font-semibold">{board?.title ?? 'Доска'}</h1>
        {board && (
          <Button disabled={busy} onClick={() => setEditing({ kind: 'column' })}>
            Новая колонка
          </Button>
        )}
      </header>
      {loading && <p role="status">Загружаем доску…</p>}
      {error && !editing && (
        <p role="alert" className="text-red-700">
          {error}{' '}
          <button className="underline" disabled={busy} onClick={reload}>
            Обновить
          </button>
        </p>
      )}
      {!busy && !error && !board && <p>Доска не найдена или доступ к ней закрыт.</p>}
      {!busy && !error && board && columns.length === 0 && (
        <p className="text-slate-600">На доске пока нет колонок.</p>
      )}
      <div className="flex items-start gap-4 overflow-x-auto pb-4">
        {columns.map((column, index) => (
          <section
            key={column.column_id}
            onDragOver={allowDrop}
            onDrop={(event) => drop(event, column.column_id)}
            className="w-72 shrink-0 rounded-xl border border-slate-200 bg-slate-100 p-3"
          >
            <h2 className="flex items-center gap-2 break-all font-semibold">
              {column.color && (
                <span
                  aria-hidden
                  className="size-2.5 shrink-0 rounded-full"
                  style={{ backgroundColor: colorValue(column.color) }}
                />
              )}
              {column.title}
            </h2>
            <div className="my-2 flex flex-wrap">
              <button
                className={actionClass}
                disabled={busy || index === 0}
                aria-label={'Сдвинуть влево: ' + column.title}
                onClick={() =>
                  void change(() => workspaceApi.moveColumn(boardId, column.column_id, 'left'))
                }
              >
                ←
              </button>
              <button
                className={actionClass}
                disabled={busy || index === columns.length - 1}
                aria-label={'Сдвинуть вправо: ' + column.title}
                onClick={() =>
                  void change(() => workspaceApi.moveColumn(boardId, column.column_id, 'right'))
                }
              >
                →
              </button>
              <button
                className={actionClass}
                disabled={busy}
                onClick={() => setEditing({ kind: 'column', column })}
              >
                Изменить колонку
              </button>
              <button
                className={actionClass}
                disabled={busy}
                onClick={() => {
                  if (window.confirm('Удалить колонку вместе с карточками?'))
                    void change(() => workspaceApi.deleteColumn(boardId, column.column_id))
                }}
              >
                Удалить
              </button>
            </div>
            <ul className="space-y-2">
              {cards
                .filter((card) => card.column_id === column.column_id)
                .map((card) => (
                  <li
                    key={card.card_id}
                    draggable={!busy}
                    onDragOver={allowDrop}
                    onDrop={(event) => drop(event, column.column_id, card.card_id)}
                    onDragStart={(event) => {
                      event.dataTransfer.effectAllowed = 'move'
                      event.dataTransfer.setData(cardTransfer, String(card.card_id))
                    }}
                    className="rounded-lg border border-slate-200 bg-white p-3 shadow-sm"
                    style={
                      card.color ? { borderLeft: '4px solid ' + colorValue(card.color) } : undefined
                    }
                  >
                    <h3 className="break-words font-medium">{card.title}</h3>
                    {card.is_archived && <span className="text-xs text-slate-500">В архиве</span>}
                    {card.content && (
                      <p className="my-1 whitespace-pre-wrap break-words text-sm text-slate-600">
                        {card.content}
                      </p>
                    )}
                    <div className="flex flex-wrap">
                      <button
                        className={actionClass}
                        disabled={busy}
                        onClick={() =>
                          setEditing({ kind: 'card', columnId: column.column_id, card })
                        }
                      >
                        Изменить
                      </button>
                      <button
                        className={actionClass}
                        disabled={busy}
                        onClick={() => setEditing({ kind: 'move', card })}
                      >
                        Переместить
                      </button>
                      <button
                        className={actionClass}
                        disabled={busy}
                        onClick={() => {
                          if (window.confirm('Удалить карточку?'))
                            void change(() => workspaceApi.deleteCard(boardId, card.card_id))
                        }}
                      >
                        Удалить
                      </button>
                    </div>
                  </li>
                ))}
            </ul>
            <button
              disabled={busy}
              className="mt-3 w-full rounded-md bg-white px-2 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-50"
              onClick={() => setEditing({ kind: 'card', columnId: column.column_id })}
            >
              Добавить карточку
            </button>
          </section>
        ))}
      </div>
      {editing && (
        <BoardEditor
          edit={editing}
          columns={columns}
          busy={busy}
          error={error}
          onClose={() => setEditing(null)}
          onSave={save}
        />
      )}
    </section>
  )
}

function BoardEditor({
  edit,
  columns,
  busy,
  error,
  onClose,
  onSave,
}: {
  edit: Edit
  columns: Column[]
  busy: boolean
  error: string
  onClose: () => void
  onSave: (fields: FormData) => Promise<boolean>
}) {
  if (edit.kind === 'move') {
    return (
      <Editor title="Переместить карточку" {...{ busy, error, onClose, onSave }}>
        <label className="block">
          Колонка назначения
          <select name="destination" defaultValue={edit.card.column_id} className={editorInput}>
            {columns.map((column) => (
              <option key={column.column_id} value={column.column_id}>
                {column.title}
              </option>
            ))}
          </select>
        </label>
        <label className="block">
          Позиция с начала колонки
          <input
            name="position"
            type="number"
            min={1}
            defaultValue={edit.card.sort_index + 1}
            required
            className={editorInput}
          />
        </label>
      </Editor>
    )
  }

  const item = edit.kind === 'column' ? edit.column : edit.card
  const title =
    edit.kind === 'column'
      ? item
        ? 'Изменить колонку'
        : 'Новая колонка'
      : item
        ? 'Изменить карточку'
        : 'Новая карточка'
  return (
    <Editor title={title} {...{ busy, error, onClose, onSave }}>
      <label className="block">
        Название
        <input
          name="title"
          defaultValue={item?.title}
          required
          maxLength={255}
          className={editorInput}
        />
      </label>
      <label className="block">
        Цвет
        <input
          name="color"
          defaultValue={item?.color ?? ''}
          placeholder="#6366f1"
          pattern="#?[0-9a-fA-F]{6}"
          className={editorInput}
        />
      </label>
      {edit.kind === 'card' && (
        <>
          <label className="block">
            Описание
            <textarea
              name="content"
              defaultValue={edit.card?.content ?? ''}
              rows={4}
              className={editorInput}
            />
          </label>
          {edit.card && (
            <label className="flex gap-2">
              <input type="checkbox" name="archived" defaultChecked={edit.card.is_archived} /> В
              архиве
            </label>
          )}
        </>
      )}
    </Editor>
  )
}
