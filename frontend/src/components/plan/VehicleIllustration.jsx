/**
 * A drawing of the trip's vehicle whose cargo space fills with the goods loaded on it: one block per
 * shipment, as wide as its share of the vehicle's capacity. The shape follows the vehicle type
 * (box truck, wingbox, pickup, van, tanker, gas-cylinder truck); no vehicle yet shows an outline.
 */

/** Cargo space per drawing, in the 400×160 view box. */
const CARGO = {
  box: { x: 20, y: 28, w: 262, h: 90, rx: 6 },
  wingbox: { x: 20, y: 28, w: 262, h: 90, rx: 4 },
  cylinder: { x: 20, y: 50, w: 262, h: 68, rx: 3 },
  tanker: { x: 20, y: 40, w: 262, h: 78, rx: 38 },
  pickup: { x: 34, y: 66, w: 176, h: 52, rx: 3 },
  van: { x: 44, y: 44, w: 214, h: 72, rx: 10 },
  none: { x: 20, y: 28, w: 262, h: 90, rx: 6 },
}

function Wheel({ cx }) {
  return (
    <g>
      <circle cx={cx} cy={130} r={16} fill="#1e293b" />
      <circle cx={cx} cy={130} r={7} fill="#94a3b8" />
      <circle cx={cx} cy={130} r={2.5} fill="#1e293b" />
    </g>
  )
}

/** Truck cab facing right, starting at x. */
function Cab({ x = 290, top = 40, muted }) {
  const body = muted ? '#e2e8f0' : '#2563eb'
  return (
    <g>
      <path d={`M${x} 120 V${top + 8} Q${x} ${top} ${x + 8} ${top} H${x + 50} Q${x + 62} ${top} ${x + 68} ${top + 12} L${x + 80} ${top + 40} Q${x + 82} ${top + 44} ${x + 82} ${top + 50} V120 Z`}
        fill={body} stroke={muted ? '#94a3b8' : 'none'} strokeDasharray={muted ? '5 4' : undefined} />
      <path d={`M${x + 10} ${top + 10} H${x + 48} Q${x + 56} ${top + 10} ${x + 60} ${top + 18} L${x + 70} ${top + 40} H${x + 10} Z`} fill={muted ? '#f8fafc' : '#bfdbfe'} />
      {!muted && <rect x={x + 76} y={102} width={8} height={8} rx={2} fill="#fde68a" />}
    </g>
  )
}

function Body({ kind, muted }) {
  const c = CARGO[kind]
  const shell = muted ? '#f8fafc' : '#f1f5f9'
  const edge = muted ? '#94a3b8' : '#64748b'
  const dash = muted ? '6 5' : undefined
  switch (kind) {
    case 'pickup':
      return (
        <g>
          <rect x={14} y={116} width={340} height={10} rx={3} fill="#334155" />
          <path d="M210 120 V58 Q210 48 220 48 H262 Q274 48 280 60 L294 88 Q296 92 296 98 V120 Z" fill="#2563eb" />
          <path d="M220 58 H260 Q266 58 270 66 L280 88 H220 Z" fill="#bfdbfe" />
          <path d="M30 120 V84 H210 V120 Z" fill="#1d4ed8" opacity="0.18" />
          <path d="M30 84 V120 M210 84 V120" stroke={edge} strokeWidth="3" />
          <rect x={292} y={104} width={8} height={7} rx={2} fill="#fde68a" />
          <Wheel cx={82} /><Wheel cx={262} />
        </g>
      )
    case 'van':
      return (
        <g>
          <path d="M34 120 V48 Q34 34 50 34 H300 Q318 34 330 52 L352 86 Q356 92 356 100 V120 Z" fill={muted ? shell : '#2563eb'} stroke={muted ? edge : 'none'} strokeDasharray={dash} />
          <path d="M272 46 H300 Q312 46 320 58 L338 86 H272 Z" fill={muted ? '#f8fafc' : '#bfdbfe'} />
          <rect x={14} y={116} width={350} height={8} rx={3} fill="#334155" />
          <rect x={350} y={102} width={8} height={7} rx={2} fill="#fde68a" />
          <Wheel cx={96} /><Wheel cx={300} />
        </g>
      )
    case 'tanker':
      return (
        <g>
          <rect x={14} y={118} width={362} height={8} rx={2} fill="#334155" />
          <rect x={c.x - 4} y={c.y - 4} width={c.w + 8} height={c.h + 8} rx={c.rx + 4} fill={shell} stroke={edge} strokeWidth="2" strokeDasharray={dash} />
          <rect x={140} y={c.y - 12} width={22} height={9} rx={2} fill={edge} />
          <Cab x={290} top={44} muted={muted} />
          <Wheel cx={62} /><Wheel cx={110} /><Wheel cx={330} />
        </g>
      )
    case 'cylinder':
      return (
        <g>
          <rect x={14} y={118} width={362} height={8} rx={2} fill="#334155" />
          <path d={`M${c.x - 4} 120 V${c.y - 6} M${c.x + c.w + 4} 120 V${c.y - 6} M${c.x - 4} ${c.y - 6} H${c.x + c.w + 4}`} stroke={edge} strokeWidth="3" fill="none" strokeDasharray={dash} />
          {[0.25, 0.5, 0.75].map((f) => <path key={f} d={`M${c.x + c.w * f} ${c.y - 6} V120`} stroke={edge} strokeWidth="1.5" opacity="0.5" />)}
          <Cab x={290} top={40} muted={muted} />
          <Wheel cx={62} /><Wheel cx={110} /><Wheel cx={330} />
        </g>
      )
    default: // box, wingbox, none
      return (
        <g>
          <rect x={14} y={118} width={362} height={8} rx={2} fill="#334155" />
          <rect x={c.x - 4} y={c.y - 4} width={c.w + 8} height={c.h + 8} rx={c.rx + 2} fill={shell} stroke={edge} strokeWidth="2" strokeDasharray={dash} />
          {kind === 'wingbox' && <path d={`M${c.x - 4} ${c.y + 10} H${c.x + c.w + 4}`} stroke={edge} strokeWidth="1.5" />}
          <Cab x={290} top={40} muted={muted} />
          <Wheel cx={62} /><Wheel cx={110} /><Wheel cx={330} />
        </g>
      )
  }
}

/**
 * @param {{ kind: string, blocks: Array<{key: string, label: string, sub?: string, share: number, color: string}>,
 *   fillPct: number|null, dragging?: boolean, over?: boolean, title: string }} props
 * `share` is each block's fraction of the vehicle capacity (0..1); with no capacity known the blocks
 * share the cargo space by their own weights.
 */
export default function VehicleIllustration({ kind, blocks, fillPct, dragging = false, over = false, title }) {
  const c = CARGO[kind] || CARGO.box
  const muted = kind === 'none'
  const overloaded = fillPct != null && fillPct > 100
  const total = blocks.reduce((sum, b) => sum + b.share, 0)
  // Overloaded: squeeze the blocks into the space and mark it red.
  const scale = total > 1 ? 1 / total : 1
  const pad = 3
  const inner = { x: c.x + pad, y: c.y + pad, w: c.w - pad * 2, h: c.h - pad * 2 }
  // Blocks sit side by side from the front of the cargo space.
  const placed = blocks.reduce((acc, b) => {
    const w = Math.max(0, b.share * scale * inner.w)
    const x = acc.length ? acc[acc.length - 1].x + acc[acc.length - 1].w : inner.x
    return [...acc, { ...b, x, w }]
  }, [])
  const clipId = `cargo-${kind}-${title.replace(/\W+/g, '')}`

  return (
    <svg viewBox="0 0 400 160" role="img" aria-label={title} className="h-auto w-full max-w-xl select-none">
      <defs>
        <clipPath id={clipId}><rect x={c.x} y={c.y} width={c.w} height={c.h} rx={c.rx} /></clipPath>
      </defs>
      <Body kind={kind} muted={muted} />
      <rect x={c.x} y={c.y} width={c.w} height={c.h} rx={c.rx}
        fill={over ? '#dbeafe' : dragging ? '#eff6ff' : '#ffffff'}
        stroke={overloaded ? '#dc2626' : over || dragging ? '#2563eb' : '#cbd5e1'} strokeWidth={overloaded || over ? 3 : 2}
        strokeDasharray={dragging && !over ? '7 5' : undefined} />
      <g clipPath={`url(#${clipId})`}>
        {placed.map((b) => {
          const { x, w } = b
          const wide = w > 52
          return (
            <g key={b.key}>
              <rect x={x} y={inner.y} width={Math.max(0, w - 2)} height={inner.h} rx={3} fill={overloaded ? '#ef4444' : b.color} opacity="0.88" />
              {wide && (
                <text x={x + w / 2} y={inner.y + inner.h / 2 - (b.sub ? 4 : -4)} textAnchor="middle" fontSize="11" fontWeight="600" fill="#fff" style={{ fontFamily: 'var(--font-mono)' }}>
                  {b.label}
                </text>
              )}
              {wide && b.sub && (
                <text x={x + w / 2} y={inner.y + inner.h / 2 + 11} textAnchor="middle" fontSize="10" fill="#fff" opacity="0.9">{b.sub}</text>
              )}
            </g>
          )
        })}
      </g>
      {blocks.length === 0 && (
        <text x={c.x + c.w / 2} y={c.y + c.h / 2 + 4} textAnchor="middle" fontSize={dragging ? 14 : 12} fontWeight={dragging ? 600 : 400} fill={dragging ? '#1d4ed8' : '#94a3b8'}>
          {dragging ? 'Drop goods here' : muted ? 'Choose a vehicle' : 'Empty — drag goods here'}
        </text>
      )}
      {blocks.length > 0 && dragging && (
        <text x={c.x + c.w / 2} y={c.y - 9} textAnchor="middle" fontSize="12" fontWeight="600" fill={over ? '#1d4ed8' : '#2563eb'}>
          {over ? 'Release to load' : 'Drop to add more'}
        </text>
      )}
      {fillPct != null && (
        <text x={c.x + c.w - 6} y={c.y + c.h - 7} textAnchor="end" fontSize="11" fontWeight="700" fill={overloaded ? '#b91c1c' : '#475569'}
          stroke="#fff" strokeWidth="3" paintOrder="stroke">
          {overloaded ? `Overloaded ${fillPct}%` : `${fillPct}%`}
        </text>
      )}
    </svg>
  )
}
