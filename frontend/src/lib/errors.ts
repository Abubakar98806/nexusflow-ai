import { ApiError } from './api'

export interface ErrorCopy {
  title: string
  detail: string
}

/** What to tell people about a failed call, and what they can do next. */
export function describeError(error: unknown): ErrorCopy {
  if (!(error instanceof ApiError)) {
    return { title: 'Something went wrong', detail: 'Reload the page and try again.' }
  }

  switch (error.status) {
    case 0:
      return { title: "Can't reach the server", detail: error.message }
    case 401:
      return { title: 'Your session has ended', detail: 'Sign in again to continue.' }
    case 402:
      return { title: 'This workspace is suspended', detail: 'Ask the workspace owner to settle the subscription.' }
    case 403:
      return { title: "You don't have access to this", detail: error.message }
    case 404:
      return { title: 'Not found', detail: 'It may have been deleted, or it belongs to another workspace.' }
    case 409:
      return { title: "That isn't possible right now", detail: error.message }
    case 422:
      return { title: 'Check the details', detail: error.message }
    case 429:
      return { title: 'Too many requests', detail: `Wait ${error.retryAfter} seconds, then try again.` }
    default:
      return { title: 'The server had a problem', detail: 'Nothing was changed on your side. Try again in a moment.' }
  }
}
