// Rating summary per worker. Below MIN_RATINGS the public sees "Nuevo en el equipo",
// so one early bad rating doesn't define someone.
export const MIN_RATINGS = 5

export function ratingSummary(ratings, workerId) {
  const mine = ratings.filter((r) => r.workerId === workerId)
  const count = mine.length
  const average = count ? mine.reduce((sum, r) => sum + r.stars, 0) / count : 0
  return { average: Math.round(average * 10) / 10, count, isPublic: count >= MIN_RATINGS }
}
