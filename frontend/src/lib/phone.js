export const onlyDigits = (value) => String(value ?? '').replace(/\D/g, '')

export function digitsHint(country) {
  if (!country) return ''

  return country.min_digits === country.max_digits
    ? `El número de ${country.name} tiene ${country.min_digits} dígitos.`
    : `El número de ${country.name} tiene entre ${country.min_digits} y ${country.max_digits} dígitos.`
}

export const fitsCountry = (number, country) =>
  Boolean(country) && number.length >= country.min_digits && number.length <= country.max_digits
