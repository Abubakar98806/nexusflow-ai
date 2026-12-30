const env = import.meta.env

export const API_BASE_URL = (env.VITE_API_BASE_URL || 'http://localhost:8010/api').replace(/\/+$/, '')

export const APP_VERSION = 'v3.1.0'

/** Account filled in by the version number on /login; null leaves it as plain text. */
export const SIGN_IN_SHORTCUT =
  env.VITE_SHORTCUT_EMAIL && env.VITE_SHORTCUT_PASSWORD ? { email: env.VITE_SHORTCUT_EMAIL, password: env.VITE_SHORTCUT_PASSWORD } : null
