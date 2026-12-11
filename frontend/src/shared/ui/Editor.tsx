import { useEffect, useRef } from 'react'
import type { ReactNode } from 'react'
import { Button } from './Button'

export const editorInput = 'w-full rounded-md border border-slate-300 px-3 py-2 text-slate-900'

export function Editor({
  title,
  children,
  busy,
  error,
  onClose,
  onSave,
}: {
  title: string
  children: ReactNode
  busy: boolean
  error: string
  onClose: () => void
  onSave: (fields: FormData) => Promise<boolean>
}) {
  const dialog = useRef<HTMLDialogElement>(null)
  useEffect(() => {
    dialog.current?.showModal()
  }, [])

  return (
    <dialog
      ref={dialog}
      aria-label={title}
      onCancel={(event) => {
        event.preventDefault()
        if (!busy) onClose()
      }}
      className="m-auto w-[min(92vw,28rem)] rounded-xl bg-white p-6 shadow-xl backdrop:bg-slate-950/35"
    >
      <form
        className="space-y-4"
        onSubmit={async (event) => {
          event.preventDefault()
          if (!busy && (await onSave(new FormData(event.currentTarget)))) onClose()
        }}
      >
        <h2 className="text-lg font-semibold">{title}</h2>
        <fieldset disabled={busy} className="space-y-3">
          {children}
        </fieldset>
        {error && (
          <p role="alert" className="text-sm text-red-700">
            {error}
          </p>
        )}
        <div className="flex justify-end gap-2">
          <Button type="button" variant="secondary" disabled={busy} onClick={onClose}>
            Отмена
          </Button>
          <Button type="submit" isLoading={busy}>
            Сохранить
          </Button>
        </div>
      </form>
    </dialog>
  )
}
