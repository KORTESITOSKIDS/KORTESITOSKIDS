// Business form (RQ-06): tabs, fields, required checks and the error summary for the toast.
export const BUSINESS_TABS = [
  {
    key: 'location',
    label: 'Ubicación',
    hint: 'En Google Maps, haz clic derecho sobre el local y copia las coordenadas: el primer número es la latitud y el segundo la longitud.',
    fields: [
      { key: 'address', label: 'Dirección', name: 'la dirección', maxlength: 255 },
      { key: 'google_place_id', label: 'Identificador de Google Maps (opcional)', name: 'el identificador de Google Maps', maxlength: 255, optional: true, hint: 'Muestra la calificación y las reseñas de Google, y mejora «Cómo llegar». Pega solo el identificador (empieza por ChIJ…).' },
      { key: 'latitude', label: 'Latitud', name: 'la latitud', type: 'number', step: 'any' },
      { key: 'longitude', label: 'Longitud', name: 'la longitud', type: 'number', step: 'any' },
    ],
  },
  // RQ-05: the week and the special dates, saved apart from the other tabs.
  { key: 'hours', label: 'Horario', fields: [] },
  {
    key: 'contact',
    label: 'Contacto y redes',
    shortLabel: 'Contacto',
    fields: [
      { key: 'phone', label: 'Teléfono', name: 'el teléfono', type: 'phone', icon: 'phone', countryKey: 'phone_country_id', countryError: 'Elige el país del teléfono.' },
      { key: 'whatsapp', label: 'WhatsApp', name: 'el WhatsApp', type: 'phone', countryKey: 'whatsapp_country_id', countryError: 'Elige el país del WhatsApp.' },
      { key: 'instagram_url', label: 'Perfil de Instagram (opcional)', name: 'el perfil de Instagram', maxlength: 255, optional: true, type: 'url', wide: true, hint: 'Copia la dirección del perfil. Ejemplo: https://www.instagram.com/kortesitoskidspeluqueria/' },
      { key: 'tiktok_url', label: 'Perfil de TikTok (opcional)', name: 'el perfil de TikTok', maxlength: 255, optional: true, type: 'url', wide: true, hint: 'Copia la dirección del perfil. Ejemplo: https://www.tiktok.com/@kortesitoskids1' },
      { key: 'facebook_url', label: 'Página de Facebook (opcional)', name: 'la página de Facebook', maxlength: 255, optional: true, type: 'url', wide: true, hint: 'Copia la dirección de la página. Ejemplo: https://www.facebook.com/profile.php?id=100078459033698' },
    ],
  },
  {
    key: 'about',
    label: 'Sobre nosotros',
    shortLabel: 'Nosotros',
    fields: [
      { key: 'description', label: 'Descripción', name: 'la descripción', maxlength: 2000, rows: 4 },
      { key: 'mission', label: 'Misión', name: 'la misión', maxlength: 2000, rows: 4 },
      { key: 'vision', label: 'Visión', name: 'la visión', maxlength: 2000, rows: 4 },
    ],
  },
]

export const VISIBILITY_FIELD = 'is_visible'

export const SCHEDULE_TAB = 'hours'

const FIELDS = BUSINESS_TABS.flatMap((tab) => tab.fields.map((field) => ({ ...field, tab })))
const ownsKey = (field, key) => key === field.key || key === field.countryKey

export const isTab = (key) => BUSINESS_TABS.some((tab) => tab.key === key)

// The phone and the WhatsApp arrive as { country_id, number } and are sent as two fields, like the client's phone.
export function toBusinessForm(business) {
  const form = { [VISIBILITY_FIELD]: business[VISIBILITY_FIELD] }
  for (const field of FIELDS) {
    if (field.countryKey) {
      form[field.countryKey] = business[field.key]?.country_id ?? null
      form[field.key] = business[field.key]?.number ?? ''
    } else {
      form[field.key] = business[field.key] ?? ''
    }
  }
  return form
}

export function validateBusiness(form) {
  const errors = {}
  for (const field of FIELDS) {
    if (field.countryKey && !form[field.countryKey]) errors[field.countryKey] = [field.countryError]
    if (!field.optional && String(form[field.key] ?? '').trim() === '') errors[field.key] = [`Escribe ${field.name}.`]
  }
  return errors
}

const joinNames = (names) => (names.length > 1 ? `${names.slice(0, -1).join(', ')} y ${names.at(-1)}` : names[0])

// One error keeps its own text; several are grouped by tab. Returns the tab to open.
export function businessErrorSummary(errors, activeTab) {
  const keys = Object.keys(errors)
  const known = FIELDS.filter((field) => keys.some((key) => ownsKey(field, key)))
  if (!known.length) return { message: errors[keys[0]]?.[0], tab: activeTab }

  const firstTab = known[0].tab
  if (keys.length === 1) {
    const where = firstTab.key === activeTab ? '' : ` Está en «${firstTab.label}».`
    return { message: `${errors[keys[0]][0]}${where}`, tab: firstTab.key }
  }

  const groups = BUSINESS_TABS
    .map((tab) => ({ tab, names: known.filter((field) => field.tab === tab).map((field) => field.name) }))
    .filter((group) => group.names.length)
    .map((group) => `${joinNames(group.names)} en «${group.tab.label}»`)

  return { message: `Revisa ${joinNames(groups)}.`, tab: firstTab.key }
}
