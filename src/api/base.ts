// Base URL for the Laravel API, from VITE_API_ROUTE in .env (no trailing slash).
// Paths passed to apiUrl() leave out /api, so the base must end in /api
// (e.g. http://127.0.0.1:8000/api).
export const API_BASE: string = (import.meta.env.VITE_API_ROUTE ?? '').replace(/\/+$/, '')

/** Build a full API URL from a path such as '/books'. */
export const apiUrl = (path: string): string => `${API_BASE}${path}`
