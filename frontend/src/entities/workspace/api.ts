import { request } from '../../shared/lib/api'

export type Board = { board_id: number; title: string; is_public: boolean }
export type Column = {
  column_id: number
  board_id: number
  title: string
  ordinal_position: number
  color: string | null
}
export type Card = {
  card_id: number
  column_id: number
  title: string
  content: string | null
  color: string | null
  sort_index: number
  is_archived: boolean
}

type BoardFields = Pick<Board, 'title' | 'is_public'>
type ColumnFields = Pick<Column, 'title' | 'color'>
type CardFields = Pick<Card, 'title' | 'content' | 'color' | 'is_archived'>

const prefix = '/api/frontend/'
async function get<T>(path: string): Promise<T> {
  return (await request<{ data: T }>(prefix + path)).data
}
async function post<T>(path: string, body: object): Promise<T> {
  return (await request<{ data: T }>(prefix + path, { method: 'POST', body })).data
}

export const workspaceApi = {
  boards: () => get<Board[]>('boards'),
  columns: (boardId: number) => get<Column[]>('board-columns?board_id=' + boardId),
  cards: (boardId: number) => get<Card[]>('board-cards?board_id=' + boardId),
  saveBoard: (fields: BoardFields, boardId?: number) =>
    boardId === undefined
      ? post<Board>('create-board', fields)
      : post<Board>('edit-board', { ...fields, board_id: boardId }),
  deleteBoard: (boardId: number) => post('delete-board', { board_id: boardId }),
  saveColumn: (boardId: number, fields: ColumnFields, columnId?: number) =>
    columnId === undefined
      ? post<Column>('create-board-column', { ...fields, board_id: boardId })
      : post<Column>('edit-board-column', { ...fields, board_id: boardId, column_id: columnId }),
  deleteColumn: (boardId: number, columnId: number) =>
    post('delete-board-column', { board_id: boardId, column_id: columnId }),
  moveColumn: (boardId: number, columnId: number, direction: 'left' | 'right') =>
    post('move-board-column-' + direction, { board_id: boardId, column_id: columnId }),
  createCard: (boardId: number, columnId: number, fields: CardFields) =>
    post<Card>('create-card', { ...fields, board_id: boardId, column_id: columnId }),
  editCard: (boardId: number, cardId: number, fields: CardFields) =>
    post<Card>('edit-card', { ...fields, board_id: boardId, card_id: cardId }),
  deleteCard: (boardId: number, cardId: number) =>
    post('delete-card', { board_id: boardId, card_id: cardId }),
  moveCard: (boardId: number, cardId: number, columnId: number, index: number) =>
    post<Card>('move-card', {
      board_id: boardId,
      card_id: cardId,
      column_id: columnId,
      sort_index: index,
    }),
}
