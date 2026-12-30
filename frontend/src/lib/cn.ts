/** Joins class names. It does not resolve Tailwind conflicts. */
export const cn = (...parts: Array<string | false | null | undefined>): string => parts.filter(Boolean).join(' ')
