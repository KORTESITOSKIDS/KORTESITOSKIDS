// Demo of the WhatsApp bot: rule-based answers that only use the app data.
// The real bot (Claude Haiku) will receive this same data as context.
import { formatCOP } from '../lib/format'
import { normalize } from '../lib/text'
import { db, wait } from './db'

const has = (text, words) => words.some((w) => text.includes(w))
const priceLine = (s) => `• ${s.name}: ${formatCOP(s.price)} (${s.durationMin} min)`

// Services whose every word appears in the message; keeps the most specific ones.
function matchServices(text, services) {
  const scored = services
    .map((s) => {
      const words = normalize(s.name).split(/[^a-z]+/).filter((w) => w.length > 2)
      return { s, score: words.every((w) => text.includes(w)) ? words.length : 0 }
    })
    .filter((m) => m.score > 0)
  const best = Math.max(0, ...scored.map((m) => m.score))
  return scored.filter((m) => m.score === best).map((m) => m.s)
}

function matchCategory(text, categories) {
  return categories.find((c) => {
    const name = normalize(c.name)
    return text.includes(name) || text.includes(name.replace(/s$/, ''))
  })
}

export async function askBot(message) {
  await wait(600)
  const text = normalize(message)
  const { business, services: all, categories } = db()
  const services = all.filter((s) => s.active)

  if (has(text, ['reserv', 'cita', 'agend', 'turno', 'apart'])) {
    return {
      text: 'Puedes reservar con el peluquero que prefieras desde nuestra página. Eliges servicio, trabajador y horario en pocos pasos.',
      action: 'book',
    }
  }
  if (has(text, ['donde', 'ubica', 'direccion', 'llegar', 'queda'])) {
    return { text: `Estamos en ${business.address}. ${business.hours}.`, action: 'directions' }
  }
  if (has(text, ['horario', 'hora', 'abren', 'cierran', 'atienden', 'abierto'])) {
    return { text: `Nuestro horario: ${business.hours}.` }
  }

  const matched = matchServices(text, services)
  if (matched.length) {
    return { text: `Estos son los precios:\n${matched.map(priceLine).join('\n')}` }
  }
  const category = matchCategory(text, categories.filter((c) => c.active))
  if (category) {
    const list = services.filter((s) => s.categoryId === category.id)
    return { text: `Servicios para ${category.name.toLowerCase()}:\n${list.map(priceLine).join('\n')}` }
  }
  if (has(text, ['precio', 'cuanto', 'vale', 'cuesta', 'tarifa', 'servicio', 'cobran'])) {
    return { text: `Estos son nuestros servicios:\n${services.map(priceLine).join('\n')}` }
  }
  if (has(text, ['hola', 'buenas', 'buenos', 'hey'])) {
    return { text: `¡Hola! Bienvenido a ${business.name}. Puedo darte precios, servicios, ubicación y horario, o el enlace para reservar.` }
  }
  return {
    text: 'Puedo ayudarte con precios, servicios, ubicación y horario. Si quieres una cita, escribe "reservar" y te envío el enlace.',
  }
}
