// Browser-only image helpers (canvas). ADR-0006 D7: photos at most 1600 px on the long edge, JPEG quality 0.75;
// signatures PNG at most 600 x 300 px.

export const PHOTO_LONG_EDGE = 1600
export const PHOTO_QUALITY = 0.75
export const SIGNATURE_SIZE = { width: 600, height: 300 }

/** Target size keeping the aspect ratio, never upscaled. */
export function fitWithin(width, height, longEdge = PHOTO_LONG_EDGE) {
  const scale = Math.min(1, longEdge / Math.max(width, height))
  return { width: Math.max(1, Math.round(width * scale)), height: Math.max(1, Math.round(height * scale)) }
}

const toBlob = (canvas, type, quality) => new Promise((resolve, reject) => canvas.toBlob((b) => (b ? resolve(b) : reject(new Error('Gambar tidak dapat diproses'))), type, quality))

/** Camera or gallery file → `{bytes, type}` JPEG, resized; EXIF orientation applied, metadata dropped. */
export async function compressPhoto(file) {
  const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' })
  const { width, height } = fitWithin(bitmap.width, bitmap.height)
  const canvas = document.createElement('canvas')
  canvas.width = width
  canvas.height = height
  const ctx = canvas.getContext('2d')
  ctx.fillStyle = '#fff' // transparent PNGs become white, not black, in JPEG
  ctx.fillRect(0, 0, width, height)
  ctx.drawImage(bitmap, 0, 0, width, height)
  bitmap.close?.()
  const blob = await toBlob(canvas, 'image/jpeg', PHOTO_QUALITY)
  return { bytes: await blob.arrayBuffer(), type: 'image/jpeg' }
}

/** Signature canvas → `{bytes, type}` PNG. */
export async function signaturePng(canvas) {
  const blob = await toBlob(canvas, 'image/png')
  return { bytes: await blob.arrayBuffer(), type: 'image/png' }
}
