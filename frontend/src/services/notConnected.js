// Placeholder until a requirement connects its endpoint: reads return empty data and writes reject.
export function notConnected() {
  return Promise.reject(new Error('Todavía no está conectado al servidor.'))
}
