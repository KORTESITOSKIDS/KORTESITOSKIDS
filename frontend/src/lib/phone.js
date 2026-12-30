import { formatPhone } from '@/lib/format'

export const onlyDigits = (value) => String(value ?? '').replace(/\D/g, '')

export function digitsHint(country) {
  if (!country) return ''

  return country.min_digits === country.max_digits
    ? `El número de ${country.name} tiene ${country.min_digits} dígitos.`
    : `El número de ${country.name} tiene entre ${country.min_digits} y ${country.max_digits} dígitos.`
}

export const fitsCountry = (number, country) =>
  Boolean(country) && number.length >= country.min_digits && number.length <= country.max_digits

// { dial_code: '+57', number: '3044505010' } -> "+57 304 450 5010"
export const fullPhone = (phone) => (phone ? `${phone.dial_code} ${formatPhone(phone.number)}` : '')
