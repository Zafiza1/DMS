import { tr } from './i18n'
/** Cargo classes per request line (APR-0004, provisional pending HSE). Mirrors backend CargoClass enum. */
const option = (value, id, en) => Object.defineProperty([value], 1, { enumerable: true, get: () => tr(id, en) })

export const CARGO_CLASSES = [
  option('general', 'Umum', 'General'),
  option('pressurized_gas', 'Gas bertekanan (tabung)', 'Pressurized gas (cylinders)'),
  option('liquid_gas', 'Gas cair', 'Liquid gas'),
  option('hazardous', 'Berbahaya / B3', 'Hazardous / B3'),
  option('fragile', 'Mudah pecah', 'Fragile'),
]

/** Cargo class label in the current language; unknown codes are shown as they are. */
export const cargoClassLabel = (code) => CARGO_CLASSES.find(([v]) => v === code)?.[1] || code
