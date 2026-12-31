// Texts of the Google reviews: the rating with a comma, the count and the author's initial.

export const formatRating = (rating) => Number(rating).toLocaleString('es-CO', { minimumFractionDigits: 1, maximumFractionDigits: 1 })

export const reviewCount = (total) => `${Number(total).toLocaleString('es-CO')} ${total === 1 ? 'reseña' : 'reseñas'} en Google`

export const initialOf = (name) => (name ?? '').trim().charAt(0).toUpperCase() || 'G'

const TONES = ['bg-lavender', 'bg-sage', 'bg-butter', 'bg-peach']

export const toneOf = (index) => TONES[index % TONES.length]
