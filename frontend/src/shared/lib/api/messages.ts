import { ApiError } from './ApiError'

const messages: Record<number, string> = {
  401: 'Войдите снова, чтобы продолжить',
  404: 'Запись не найдена или доступ к ней закрыт',
  409: 'Данные конфликтуют с уже сохранёнными',
  422: 'Проверьте введённые данные',
  429: 'Слишком много запросов. Попробуйте позже',
}

export function formatRequestError(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.message === 'Invalid email or password.') return 'Неверный email или пароль'
    if (error.message === 'Unable to register with this email.')
      return 'Этот email уже зарегистрирован'
    return messages[error.status] ?? 'Не удалось выполнить запрос. Попробуйте ещё раз'
  }

  return 'Не удалось связаться с сервером. Попробуйте ещё раз'
}
