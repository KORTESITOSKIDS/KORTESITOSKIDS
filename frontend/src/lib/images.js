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

export const DEFAULT_CROP = Object.freeze({ zoom: 1, x: 0, y: 0, rotation: 0 })
export const MAX_CROP_ZOOM = 4
const MAX_CROP_SIDE = 1200 // the server shrinks it again to its own size

// A crop frames a square: x and y move the photo's center, as a share of the square's side.
function coverScale(width, height, zoom) {
  return zoom / Math.min(width, height)
}

// Keeps the zoom in range and the photo covering the whole square.
export function clampCrop(width, height, crop) {
  const zoom = Math.min(MAX_CROP_ZOOM, Math.max(1, crop.zoom))
  const [shownWidth, shownHeight] = crop.rotation % 180 ? [height, width] : [width, height]
  const scale = coverScale(width, height, zoom)
  const limitX = Math.max(0, (shownWidth * scale - 1) / 2)
  const limitY = Math.max(0, (shownHeight * scale - 1) / 2)
  const clamp = (value, limit) => Math.min(limit, Math.max(-limit, value))
  return { ...crop, zoom, x: clamp(crop.x, limitX), y: clamp(crop.y, limitY) }
}

// Size of the photo inside the square, as a share of its side.
export function cropBox(width, height, zoom) {
  const scale = coverScale(width, height, zoom)
  return { width: width * scale, height: height * scale }
}

// Draws the framed square of a photo and returns it as a JPG ready to upload.
export async function cropImage(file, crop) {
  const url = URL.createObjectURL(file)
  try {
    const img = await loadImage(url)
    const { naturalWidth: width, naturalHeight: height } = img
    const side = Math.max(1, Math.min(MAX_CROP_SIDE, Math.round(Math.min(width, height) / crop.zoom)))
    const scale = side * coverScale(width, height, crop.zoom)
    const canvas = document.createElement('canvas')
    canvas.width = side
    canvas.height = side
    const ctx = canvas.getContext('2d')
    ctx.fillStyle = '#fff' // JPEG has no transparency: avoid black backgrounds on PNGs
    ctx.fillRect(0, 0, side, side)
    ctx.imageSmoothingQuality = 'high'
    ctx.translate(side * (0.5 + crop.x), side * (0.5 + crop.y))
    ctx.rotate((crop.rotation * Math.PI) / 180)
    ctx.scale(scale, scale)
    ctx.drawImage(img, -width / 2, -height / 2)
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.92))
    if (!blob) throw new Error('No pudimos preparar la foto. Prueba con otra.')
    return new File([blob], 'foto.jpg', { type: 'image/jpeg' })
  } finally {
    URL.revokeObjectURL(url)
  }
}

export const isGooglePhoto = (url) => /\.googleusercontent\.com\//.test(url ?? '')

// The server sends a saved photo as a data URL; the editor works with files.
export function dataUrlToFile(dataUrl, name = 'foto') {
  const [header, base64] = dataUrl.split(',')
  const type = header.match(/^data:([^;]+);base64$/)?.[1] ?? 'image/webp'
  const bytes = Uint8Array.from(atob(base64), (char) => char.charCodeAt(0))
  return new File([bytes], `${name}.${type.split('/')[1]}`, { type })
}
