import { useCallback, useEffect, useState } from 'react'

/** Seconds left after start(seconds), counting down to 0. Used to hold a form back after a 429. */
export function useCountdown(): [number, (seconds: number) => void] {
  const [left, setLeft] = useState(0)

  useEffect(() => {
    if (left <= 0) {
      return
    }
    const timer = window.setTimeout(() => setLeft(left - 1), 1000)
    return () => window.clearTimeout(timer)
  }, [left])

  return [left, useCallback((seconds: number) => setLeft(Math.ceil(seconds)), [])]
}
