import { useEffect } from 'react'
import { create } from 'zustand'
import { devtools } from 'zustand/middleware'
import { useShallow } from 'zustand/react/shallow'
import { formatRequestError } from '../../shared/lib/api'
import { workspaceApi } from './api'
import type { Board, Card, Column } from './api'

type Data = { boards: Board[]; columns: Column[]; cards: Card[] }
type State = Data & {
  scope: string | null
  boardId?: number
  loading: boolean
  saving: boolean
  error: string
  load: (scope: string, boardId?: number) => Promise<void>
  mutate: (scope: string, operation: () => Promise<unknown>) => Promise<boolean>
  reset: () => void
}

const empty: Data = { boards: [], columns: [], cards: [] }

export const useWorkspaceStore = create<State>()(
  devtools(
    (set, get) => {
      let revision = 0
      let sessionRevision = 0

      return {
        ...empty,
        scope: null,
        loading: false,
        saving: false,
        error: '',
        async load(scope, boardId) {
          const current = ++revision
          if (get().scope !== scope) set({ ...empty, scope, boardId }, false, 'workspace/switch')
          set({ loading: true, error: '' }, false, 'workspace/loading')
          try {
            const boards = await workspaceApi.boards()
            const [columns, cards] =
              boardId !== undefined && boards.some((board) => board.board_id === boardId)
                ? await Promise.all([workspaceApi.columns(boardId), workspaceApi.cards(boardId)])
                : [[], []]
            if (revision === current) set({ boards, columns, cards }, false, 'workspace/loaded')
          } catch (error) {
            if (revision === current)
              set({ error: formatRequestError(error) }, false, 'workspace/loadFailed')
          } finally {
            if (revision === current) set({ loading: false }, false, 'workspace/loadFinished')
          }
        },
        async mutate(scope, operation) {
          if (get().scope !== scope || get().saving || get().loading) return false

          const session = sessionRevision
          set({ saving: true, error: '' }, false, 'workspace/saving')
          try {
            await operation()
          } catch (error) {
            if (session === sessionRevision) {
              set(
                {
                  saving: false,
                  ...(get().scope === scope && { error: formatRequestError(error) }),
                },
                false,
                'workspace/saveFailed',
              )
            }
            return false
          }
          const active = get()
          if (session === sessionRevision && active.scope !== null) {
            set({ saving: false }, false, 'workspace/saved')
            await active.load(active.scope, active.boardId)
          }
          return true
        },
        reset() {
          revision++
          sessionRevision++
          set(
            { ...empty, scope: null, boardId: undefined, loading: false, saving: false, error: '' },
            false,
            'workspace/reset',
          )
        },
      }
    },
    { name: 'Trello workspace', enabled: import.meta.env.DEV },
  ),
)

export function useWorkspace(userId: number | undefined, boardId?: number) {
  const scope = userId === undefined ? null : [userId, boardId ?? 'boards'].join(':')
  const store = useWorkspaceStore(
    useShallow((state) => ({
      ...(state.scope === scope
        ? { boards: state.boards, columns: state.columns, cards: state.cards }
        : empty),
      loading: state.scope !== scope || state.loading,
      saving: state.scope === scope && state.saving,
      error: state.scope === scope ? state.error : '',
      load: state.load,
      mutate: state.mutate,
    })),
  )
  const { load, mutate } = store

  useEffect(() => {
    if (scope !== null) void load(scope, boardId)
  }, [scope, boardId, load])

  return {
    ...store,
    reload: () => {
      if (scope !== null) void load(scope, boardId)
    },
    change: (operation: () => Promise<unknown>) =>
      scope === null ? Promise.resolve(false) : mutate(scope, operation),
  }
}
