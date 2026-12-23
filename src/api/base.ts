// Base URL for the Laravel API, from VITE_API_ROUTE in .env (no trailing slash).
// Empty means same-origin, so the Vite dev proxy in vite.config.ts handles /api.
export const API_BASE: string = (import.meta.env.VITE_API_ROUTE ?? '').replace(/\/+$/, '')

/** Build a full API URL from a path such as '/api/books'. */
export const apiUrl = (path: string): string => `${API_BASE}${path}`
