// Lowercase and remove accents so "Niños" matches "ninos".
export const normalize = (text) =>
  text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '')

// Initial letter for avatar circles.
export const initial = (name) => name.trim().charAt(0).toUpperCase()
