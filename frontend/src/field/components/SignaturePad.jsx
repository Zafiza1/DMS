import { useEffect, useRef, useState } from 'react'
import { SIGNATURE_SIZE } from '../media'

/**
 * Recipient signature (SCR-25): a 600 x 300 canvas scaled to the screen width, drawn with finger, pen or mouse.
 * `onChange(canvas | null)` reports whether something is drawn.
 */
export default function SignaturePad({ onChange, disabled }) {
  const ref = useRef(null)
  const drawing = useRef(false)
  const [empty, setEmpty] = useState(true)

  useEffect(() => {
    const ctx = ref.current.getContext('2d')
    ctx.fillStyle = '#fff'
    ctx.fillRect(0, 0, SIGNATURE_SIZE.width, SIGNATURE_SIZE.height)
    ctx.lineWidth = 3
    ctx.lineCap = 'round'
    ctx.lineJoin = 'round'
    ctx.strokeStyle = '#0b1f44'
  }, [])

  const point = (e) => {
    const r = ref.current.getBoundingClientRect()
    return [((e.clientX - r.left) / r.width) * SIGNATURE_SIZE.width, ((e.clientY - r.top) / r.height) * SIGNATURE_SIZE.height]
  }
  const down = (e) => {
    if (disabled) return
    e.currentTarget.setPointerCapture?.(e.pointerId)
    drawing.current = true
    const ctx = ref.current.getContext('2d')
    ctx.beginPath()
    ctx.moveTo(...point(e))
  }
  const move = (e) => {
    if (!drawing.current) return
    const ctx = ref.current.getContext('2d')
    ctx.lineTo(...point(e))
    ctx.stroke()
    if (empty) {
      setEmpty(false)
      onChange(ref.current)
    }
  }
  const up = () => { drawing.current = false }
  const clear = () => {
    const ctx = ref.current.getContext('2d')
    ctx.fillStyle = '#fff'
    ctx.fillRect(0, 0, SIGNATURE_SIZE.width, SIGNATURE_SIZE.height)
    setEmpty(true)
    onChange(null)
  }

  return (
    <div>
      <canvas ref={ref} width={SIGNATURE_SIZE.width} height={SIGNATURE_SIZE.height} aria-label="Area tanda tangan penerima" role="img"
        className="aspect-[2/1] w-full touch-none rounded-lg border border-line bg-white"
        onPointerDown={down} onPointerMove={move} onPointerUp={up} onPointerCancel={up} onPointerLeave={up} />
      <div className="mt-1 flex items-center justify-between text-xs text-slate-500">
        <span>{empty ? 'Minta penerima tanda tangan di kotak ini.' : 'Tanda tangan siap disimpan.'}</span>
        <button type="button" className="btn btn-ghost btn-sm min-h-10" onClick={clear} disabled={empty || disabled}>Hapus</button>
      </div>
    </div>
  )
}
