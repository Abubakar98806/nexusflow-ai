# NexusFlow AI, web app

React 19, TypeScript, Vite, Tailwind CSS 4, React Query, Recharts and React Flow, on top of the Laravel API in `../backend`.

## Run it locally

```bash
# API, from ../backend
php artisan serve --port=8010

# Web app, from this folder
npm install
npm run dev        # http://localhost:5174
```

The development settings are in `.env.development`. That file is committed, so put personal values in `.env.development.local`, which git ignores. Ports 8010 and 5174 are used so the app can run next to other Laravel and Vite projects.

To sign in faster during development, set `VITE_DEV_AUTOFILL_EMAIL` and `VITE_DEV_AUTOFILL_PASSWORD` in `.env.development.local`. Clicking the version number on `/login` then fills in that account. Production builds contain neither the shortcut nor its values.

## Build

```bash
npm run lint
npm run build      # type-checks, then writes dist/
```

Set this where you build:

| Variable | Purpose |
| --- | --- |
| `VITE_API_BASE_URL` | API address ending in `/api` |

`vercel.json` sends every path to `index.html`. Other hosts need the same rule. The API must allow the site's origin in `CORS_ALLOWED_ORIGINS`.

## Where things are

| Folder | Contents |
| --- | --- |
| `src/lib` | API client and types, roles, formatting, passage splitting |
| `src/state` | Session, impersonation and toasts |
| `src/components` | Shared controls and charts |
| `src/features` | One folder per screen, `app` holds the shell |

- `src/lib/api.ts` is the only place that talks to the API. It adds `Authorization` and `X-Workspace-Slug` to every signed-in request.
- `src/lib/roles.ts` mirrors the role middleware in `backend/routes/api.php`. Change them together.
- `src/lib/chunker.ts` mirrors `backend/app/Services/Knowledge/DocumentChunker.php`, for the upload preview.
- Copilot conversations are read from the API and each has its own address, `/app/copilot?conversation=ID`. People see only their own.
