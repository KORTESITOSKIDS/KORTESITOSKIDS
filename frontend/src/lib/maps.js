// Google Maps URLs (no API key needed): an embeddable map and a "directions" link.
export const mapEmbedUrl = ({ lat, lng }) =>
  `https://www.google.com/maps?q=${lat},${lng}&z=17&hl=es&output=embed`

export const directionsUrl = ({ lat, lng, placeId }) =>
  `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}` +
  (placeId ? `&destination_place_id=${encodeURIComponent(placeId)}` : '')
