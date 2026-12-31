// Lowercase and remove accents so "Niños" matches "ninos".
export const normalize = (text) =>
  text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '')

// Initial letter for avatar circles.
export const initial = (name) => String(name ?? '').trim().charAt(0).toUpperCase()

// First available profile image URL from user or worker objects.
export const avatarOf = (person) => person?.avatar || person?.photo || null

// Google sends a small profile photo; the viewer asks for a bigger copy of it.
export const largePhoto = (url) => url.replace(/=s\d+-c$/, '=s640-c')
