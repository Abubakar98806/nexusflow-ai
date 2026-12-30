import { createContext, useContext } from 'react'

export interface ToastInput {
  tone: 'good' | 'info' | 'warn' | 'bad'
  title: string
  detail?: string
}

export const ToastContext = createContext<((toast: ToastInput) => void) | null>(null)

export function useToast() {
  const value = useContext(ToastContext)
  if (!value) {
    throw new Error('useToast must be used inside <ToastProvider>')
  }

  return value
}
