const files = import.meta.glob('@/assets/flags/*.webp', { eager: true, import: 'default' })

const flags = Object.fromEntries(
  Object.entries(files).map(([path, url]) => [path.split('/').pop().replace('.webp', ''), url]),
)

export const flagUrl = (isoCode) => (isoCode ? (flags[isoCode.toLowerCase()] ?? null) : null)
