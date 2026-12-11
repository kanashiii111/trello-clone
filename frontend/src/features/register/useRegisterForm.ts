import { useState } from 'react'
import type { SubmitEvent } from 'react'
import { ApiError, formatRequestError } from '../../shared/lib/api'
import { useAuth } from '../../shared/lib/auth'
import type { User } from '../../shared/types'

const emptyValues = { name: '', email: '', password: '' }

export function useRegisterForm(onSuccess: (user: User) => void) {
  const { register } = useAuth()
  const [values, setValues] = useState(emptyValues)
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [formError, setFormError] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  const setValue = (name: string, value: string) => {
    setValues((previous) => ({ ...previous, [name]: value }))
    setErrors((previous) => ({ ...previous, [name]: '' }))
  }

  const submit = async (event: SubmitEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (isSubmitting) return
    setFormError('')
    setErrors({})
    setIsSubmitting(true)
    try {
      onSuccess(await register(values.name, values.email, values.password))
    } catch (error) {
      if (error instanceof ApiError && Object.keys(error.parameterErrors).length > 0) {
        setErrors(error.parameterErrors)
      } else {
        setFormError(formatRequestError(error))
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  return { values, errors, formError, isSubmitting, setValue, submit }
}
