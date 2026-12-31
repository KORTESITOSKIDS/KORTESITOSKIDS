// Texts of the Google reviews: the rating with a comma, the count, the stars and the author's initial.

export const formatRating = (rating) => Number(rating).toLocaleString('es-CO', { minimumFractionDigits: 1, maximumFractionDigits: 1 })

export const reviewCount = (total) => `${Number(total).toLocaleString('es-CO')} ${total === 1 ? 'reseña' : 'reseñas'} en Google`

export const initialOf = (name) => (name ?? '').trim().charAt(0).toUpperCase() || 'G'

// Five star shapes for a rating, to the nearest half: 4.5 -> four full and one half.
export const starShapes = (rating) =>
  [1, 2, 3, 4, 5].map((n) => (rating >= n - 0.25 ? 'full' : rating >= n - 0.75 ? 'half' : 'empty'))

const TONES = ['bg-lavender', 'bg-sage', 'bg-butter', 'bg-peach']

export const toneOf = (index) => TONES[index % TONES.length]
