// Single entry point for the data layer. Views and components import from here only.
// Later, each function becomes a fetch() to the Laravel API with the same shape.
export * from './admin'
export * from './auth'
export * from './booking'
export * from './bot'
export * from './catalog'
export * from './floor'
export * from './worker'
export { onExternalChange, resetDemo } from './db'
