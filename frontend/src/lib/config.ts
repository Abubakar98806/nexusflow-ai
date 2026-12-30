// Name every variable in full. Reading import.meta.env as an object would copy all
// VITE_ values into the production bundle.
export const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || 'http://localhost:8010/api').replace(/\/+$/, '')

export const APP_VERSION = 'v3.1.0'

/**
 * Account filled in by the version number on /login; null leaves it as plain text.
 * Local development only: production builds contain neither the shortcut nor its values.
 */
export const SIGN_IN_SHORTCUT =
  import.meta.env.DEV && import.meta.env.VITE_DEV_AUTOFILL_EMAIL && import.meta.env.VITE_DEV_AUTOFILL_PASSWORD
    ? { email: import.meta.env.VITE_DEV_AUTOFILL_EMAIL, password: import.meta.env.VITE_DEV_AUTOFILL_PASSWORD }
    : null
