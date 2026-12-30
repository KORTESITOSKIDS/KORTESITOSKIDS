// Pastel of each category by its position in «Ordenar categorías» (styles.md 2.2); «Sin categoría» is linen.
const TONES = ['bg-lavender', 'bg-sage', 'bg-butter', 'bg-peach', 'bg-mist', 'bg-linen']

export const categoryTone = (index) => (index >= 0 ? TONES[index % TONES.length] : 'bg-linen')
