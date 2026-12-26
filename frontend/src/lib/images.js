// Shrinks an uploaded photo in the browser before saving it, so the demo data stays small.
// The real app will upload the file to Cloudflare R2 through the API instead.
export const MAX_IMAGE_BYTES = 10 * 1024 * 1024

export const DEFAULT_CATEGORY_IMAGE = '/categories/default.svg'

export const categoryImage = (category) => category?.image || DEFAULT_CATEGORY_IMAGE

// Images to try in order, ending with the default one.
export const withDefault = (...images) => [...images, DEFAULT_CATEGORY_IMAGE]

function loadImage(src) {
  return new Promise((resolve, reject) => {
    const img = new Image()
    img.onload = () => resolve(img)
    img.onerror = () => reject(new Error('No pudimos leer la imagen. Prueba con otra.'))
    img.src = src
  })
}

export async function resizeImage(file, maxSide = 800, quality = 0.8) {
  if (!file.type.startsWith('image/')) throw new Error('El archivo debe ser una imagen (JPG, PNG o WebP).')
  if (file.size > MAX_IMAGE_BYTES) throw new Error('La imagen pesa más de 10 MB. Elige una más liviana.')
  const url = URL.createObjectURL(file)
  try {
    const img = await loadImage(url)
    const scale = Math.min(1, maxSide / Math.max(img.width, img.height))
    const canvas = document.createElement('canvas')
    canvas.width = Math.round(img.width * scale)
    canvas.height = Math.round(img.height * scale)
    const ctx = canvas.getContext('2d')
    ctx.fillStyle = '#fff' // JPEG has no transparency: avoid black backgrounds on PNGs
    ctx.fillRect(0, 0, canvas.width, canvas.height)
    ctx.drawImage(img, 0, 0, canvas.width, canvas.height)
    return canvas.toDataURL('image/jpeg', quality)
  } finally {
    URL.revokeObjectURL(url)
  }
}
