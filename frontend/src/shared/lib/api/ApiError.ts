export class ApiError extends Error {
  readonly status: number
  readonly parameterErrors: Record<string, string>

  constructor(message: string, status: number, parameterErrors: Record<string, string> = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.parameterErrors = parameterErrors
  }
}
