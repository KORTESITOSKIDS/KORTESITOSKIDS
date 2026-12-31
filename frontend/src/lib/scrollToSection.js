// The router does not scroll to anchors: buttons like «Ver trabajos» bring their section into view.
export function scrollToSection(id) {
  const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches
  document.getElementById(id)?.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto' })
}
