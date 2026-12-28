import { useEffect, useState } from 'react'

/** Debounced copy of a value, so typing does not fire a request per key. */
export default function useDebounced(value, ms = 250) {
  const [v, setV] = useState(value)
  useEffect(() => {
    const t = setTimeout(() => setV(value), ms)
    return () => clearTimeout(t)
  }, [value, ms])
  return v
}
