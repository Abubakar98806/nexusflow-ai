# NexusFlow AI

A multi-tenant AI CRM. Each company gets its own workspace with a knowledge base, a Copilot that answers from it and shows its sources, a board of scored leads, and a visual builder for workflows that start by themselves.

| Folder | What it is |
| --- | --- |
| [`backend/`](backend/README.md) | REST API: Laravel 13, PHP 8.3, MySQL 8 or TiDB Cloud |
| [`frontend/`](frontend/README.md) | Web app: React 19, TypeScript, Vite, Tailwind CSS 4 |

## What it does

### Answers with citations

Documents are added as PDF, Word (`.docx`), Markdown or plain text, up to 8 MB. They are split into passages of up to 900 characters that keep the heading they belong to. A question is matched against the passages of the current workspace with BM25 ranking, and the best four go to the answer engine.

```mermaid
flowchart LR
    Q[Question] --> R[Rank passages in this workspace]
    R --> E{Answered by the documents?}
    E -->|yes| A[Answer with numbered citations]
    E -->|no| T[Flagged for a teammate]
```

- Every citation names the document, the passage and the quoted statement. In the app, clicking it opens the passage with that statement highlighted.
- When the documents don't cover a question, the conversation is escalated instead of answered with a guess. That can start a workflow, for example to tell the managers.
- OpenAI or Gemini writes the answer when a key is set. Without a key, or when the provider fails, a built-in engine composes it from the documents' own sentences, so the app also runs without a paid service.
- Conversations are saved. People can read and continue only their own.
- Scanned PDFs hold pictures of text, not text, so they are refused with an explanation.

### Workflows that start by themselves

Workflows are drawn as a graph and saved as nodes and edges. The API checks each graph before saving it: one trigger, no loops, and valid settings on every step.

| Step | What it does |
| --- | --- |
| Trigger | Starts the run and names the data it needs |
| Condition | Splits the path into yes and no |
| AI answer | Answers a question from the knowledge base |
| AI classify | Reads sentiment and intent from a message |
| Create lead | Adds a scored lead, or updates the one with the same email address |
| Update lead | Changes the status or adds a note |
| Assign lead | Gives the lead to a named person, or to the agent with the fewest open leads |
| Notify team | Emails members of the workspace |
| HTTP request | Calls a public HTTPS address; private and internal addresses are refused |

Settings can use earlier results, for example `{{lead.company}}`. Every run stores a trace with the input, output, duration and error of each step, and the builder replays it on the canvas.

| Starts on | When |
| --- | --- |
| New lead | A lead is added in the app |
| Lead updated | Someone changes a lead |
| Escalated question | The Copilot hands a question to a teammate |
| Webhook | Another system, such as a website form, posts JSON or form data to the workflow's own address |
| Manual | Someone starts it in the builder. Every other workflow can be started this way too. |

Runs that start by themselves happen after the response is sent, so nobody waits for them. Changes made by a workflow don't start other workflows, which rules out endless loops. The builder lists the latest runs and who or what started each one.

### Workspaces, roles and impersonation

The API keeps companies apart. Every query a member makes is limited to their own workspace, and a record that belongs to another one is answered with 404.

| | Admin | Agent | Viewer |
| --- | :---: | :---: | :---: |
| Read documents, leads, workflows and analytics | ✓ | ✓ | ✓ |
| Ask the Copilot, add documents, update leads, run workflows | ✓ | ✓ | |
| Delete documents, build workflows | ✓ | | |

A platform owner (`super_admin`) sits above the workspaces. They see revenue and usage across all of them, can work inside any one, and can impersonate a member to see what that person sees:

- An impersonation session has the rights of the impersonated person, never more, and ends after 60 minutes.
- The app shows a banner for as long as it lasts.
- Its start and end, and every change made during it, are recorded in the audit log together with the platform owner behind them.

### Leads and analytics

Leads are shown on a board with one column per status, where cards are moved by dragging, or as a table. They get a score from 0 to 100 with the reasons listed, based on what they wrote, their role, company size and deal value. Analytics cover conversations resolved by AI, response times, token use, workflow runs and the open pipeline, each compared with the period before.

## Tech stack

| Area | Used |
| --- | --- |
| API | Laravel 13, PHP 8.3, Sanctum bearer tokens |
| Database | MySQL 8 or TiDB Cloud |
| Web app | React 19, TypeScript, Vite 8, Tailwind CSS 4, React Query, React Router |
| Workflow canvas and charts | React Flow, Recharts |
| Language models | OpenAI or Gemini, both optional |
| Quality | PHPUnit, including roles and workspace isolation, Laravel Pint, ESLint |
| Hosting | Docker image for the API (Nginx, PHP-FPM), static hosting for the web app |

## Run it locally

You need PHP 8.3 or newer with `pdo_mysql`, Composer, MySQL 8, and Node.js 24 (or 22.22 and newer in the 22 line).

**1. Database**

```sql
CREATE DATABASE nexusflow CHARACTER SET utf8mb4;
```

**2. API**, in one terminal:

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8010
```

`.env.example` expects MySQL on `127.0.0.1:3306` with the user `root` and no password. Change the `DB_` values in `.env` if yours differ.

**3. Web app**, in a second terminal:

```bash
cd frontend
npm install
npm run dev
```

Open <http://localhost:5174>.

### Local accounts

The seeder creates the platform owner and two companies with documents, leads, workflows and 60 days of activity. On your machine every account uses the password `password`.

| Email | Role |
| --- | --- |
| `admin@nexusflow.example` | Platform owner |
| `marcus.reyes@vanguard-logistics.example` | Admin, Vanguard Logistics |
| `priya.nair@vanguard-logistics.example` | Agent, Vanguard Logistics |
| `elena.petrova@vanguard-logistics.example` | Viewer, Vanguard Logistics |
| `victoria.langford@finbridge-capital.example` | Admin, FinBridge Capital |

You can also register a new company at `/register`.

### Checks

```bash
# in backend/
php artisan test

# in frontend/
npm run lint
npm run build
```

The API tests use an in-memory SQLite database and leave your own data alone.

## Deploy

> [!IMPORTANT]
> The settings in this repository are for local development only. `frontend/.env.development` holds local defaults, is read by `npm run dev` and never by `npm run build`, and must not be used as a template for production. A public deployment needs its own values for everything in the table below, above all strong, separate values for `SEED_OWNER_PASSWORD` and `SEED_USER_PASSWORD`. Set them in your host's dashboard and never commit them.

### API

Build the image from [`backend/Dockerfile`](backend/Dockerfile). It is sized for a small container such as Render's free web service. On start it runs the migrations, seeds an empty database, and listens on `PORT`.

On Render, create a Docker web service with the root directory `backend` and the health check path `/api/ping`.

| Variable | Value |
| --- | --- |
| `APP_KEY` | Output of `php artisan key:generate --show`. Don't reuse your local key. |
| `APP_URL` | Public address of the API |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Your MySQL or TiDB Cloud credentials. TiDB Cloud uses port `4000`. |
| `MYSQL_ATTR_SSL_CA` | CA file for an encrypted database connection, required by TiDB Cloud. In the image: `/etc/ssl/certs/ca-certificates.crt` |
| `SEED_OWNER_PASSWORD` | Password of the platform owner. At least 12 characters, used nowhere else. **Set it before the first start.** |
| `SEED_USER_PASSWORD` | Password of the members of the two seeded companies. At least 12 characters and different from the owner's. **Set it before the first start.** |
| `CORS_ALLOWED_ORIGINS` | Address of the web app, for example `https://app.example.com` |
| `OPENAI_API_KEY` or `GEMINI_API_KEY` | Optional |
| `MAIL_*` | Optional. Until a mailer is set, workflow emails are only written to the log. |

About the two passwords:

- They are used once, when the empty database is seeded. Changing them later doesn't change existing accounts.
- In production the seeder refuses to run when one is missing, shorter than 12 characters, or the same as the other. The API still starts, without the seeded accounts, and the container logs a warning. Set both and restart to seed.
- The members share `SEED_USER_PASSWORD`, so whoever knows it can sign in as an admin of either company. The platform owner reaches every workspace, so keep `SEED_OWNER_PASSWORD` to yourself.

### Web app

Build `frontend/` on any static host. On Vercel, set the root directory to `frontend`; the redirect rule is already in `vercel.json`.

| Variable | Value |
| --- | --- |
| `VITE_API_BASE_URL` | Public address of the API, ending in `/api` |

Never put a secret in a `VITE_` variable, because its value ends up in the published JavaScript. The sign-in shortcut (`VITE_DEV_AUTOFILL_EMAIL` and `VITE_DEV_AUTOFILL_PASSWORD`) works only with `npm run dev`; production builds leave it out.
