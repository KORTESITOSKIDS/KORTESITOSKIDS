const FIELD_NAMES = {
  name: 'el nombre',
  email: 'el correo',
  current_password: 'la contraseña actual',
  password: 'la contraseña',
  password_confirmation: 'la confirmación de la contraseña',
  phone_country_id: 'el WhatsApp',
  phone: 'el WhatsApp',
  terms: 'la autorización',
  code: 'el código',
}

const joinNames = (names) => (names.length > 1 ? `${names.slice(0, -1).join(', ')} y ${names.at(-1)}` : names[0])

export const hasErrors = (errors) => Object.keys(errors ?? {}).length > 0

// One error keeps its own text; several become a single message.
export function errorSummary(errors, names = FIELD_NAMES) {
  const fields = Object.keys(errors)
  const labels = [...new Set(fields.map((field) => names[field] ?? field))]

  return labels.length === 1 ? errors[fields[0]][0] : `Revisa ${joinNames(labels)}.`
}
