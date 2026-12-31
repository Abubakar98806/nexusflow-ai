# NexusFlow AI, API

REST API of [NexusFlow AI](../README.md): workspaces, sign-in, knowledge base, Copilot, leads, workflows and analytics. Laravel 13 on PHP 8.3, with MySQL 8 or TiDB Cloud.

## Run it locally

Create a MySQL database named `nexusflow`, then:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8010
```

The [main README](../README.md#local-accounts) lists the seeded accounts. To start over, run `php artisan migrate:fresh --seed`. It deletes everything in the database.

## Requests

Sign in with `POST /api/login` and send the token with every other call:

```
Authorization: Bearer <token>
X-Workspace-Slug: vanguard-logistics
```

Members always work in their own workspace, so the workspace header is optional for them. If they send one that isn't theirs, they get 403. A platform owner uses it to choose a workspace. Without it they read across all workspaces, and calls that change something answer 422.

Sign-in tokens last 12 hours, impersonation tokens 60 minutes.

| Endpoint | Who | Purpose |
| --- | --- | --- |
| `GET /api/ping` | Anyone | Health check, without database access |
| `POST /api/login` | Anyone | Sign in |
| `POST /api/register` | Anyone | Create a workspace and its admin |
| `POST /api/hooks/{token}` | Whoever has the address | Start a webhook workflow with JSON or form data. Answers 202 and runs afterwards. |
| `POST /api/logout` | Signed in | End the current token |
| `GET /api/me` | Everyone | Account, workspace and impersonation |
| `GET /api/knowledge` | Everyone | List and search documents |
| `GET /api/knowledge/{document}` | Everyone | One document with the text of its passages |
| `POST /api/knowledge` | Admin, agent | Add a document as text, or as a `.pdf`, `.docx`, `.md` or `.txt` file up to 8 MB |
| `DELETE /api/knowledge/{document}` | Admin | Delete a document |
| `POST /api/ai/ask` | Admin, agent | Ask a question, optionally in an existing conversation |
| `GET /api/ai/conversations` | Admin, agent | Your own conversations |
| `GET /api/ai/conversations/{conversation}` | Admin, agent | One of your conversations with its messages |
| `GET /api/leads` | Everyone | List, filter and sort leads |
| `POST /api/leads` | Admin, agent | Add a lead, which is scored at once |
| `PATCH /api/leads/{lead}` | Admin, agent | Update or assign a lead |
| `GET /api/team` | Admin, agent | People in the workspace |
| `GET /api/workflows` | Everyone | List workflows with their last run |
| `POST /api/workflows` | Admin | Create a workflow |
| `PUT /api/workflows/{workflow}` | Admin | Change a workflow |
| `POST /api/workflows/{workflow}/webhook` | Admin | Replace the webhook address; the old one stops working |
| `GET /api/workflows/{workflow}/runs` | Everyone | Runs of a workflow with their traces, newest first |
| `POST /api/workflows/{workflow}/execute` | Admin, agent | Run a workflow now |
| `GET /api/analytics/overview` | Everyone | Figures for the last days, and revenue for platform owners |
| `POST /api/admin/impersonate` | Platform owner | Open a session as a member |
| `POST /api/admin/stop-impersonation` | Platform owner | End it, called with the platform owner's own token |

"Everyone" means every signed-in member, viewers included. Platform owners can call every endpoint.

| Status | Meaning |
| --- | --- |
| 401 | The token is missing or has expired |
| 402 | The workspace is suspended |
| 403 | The role or workspace doesn't allow this |
| 404 | The record doesn't exist in this workspace |
| 409 | The workflow is turned off |
| 422 | Invalid input, or a platform owner hasn't chosen a workspace |
| 429 | Too many requests; `Retry-After` says how many seconds to wait |
| 508 | A workflow called the webhook of a workflow |

Limits per minute: 120 calls per person, of which 30 can be questions or workflow runs, and 10 sign-in attempts per email address. A webhook address accepts 60 calls per minute.

### Webhooks

A workflow that starts on a webhook has its own address, shown to admins in the builder:

```bash
curl -X POST http://localhost:8010/api/hooks/<token> \
  -H 'Content-Type: application/json' \
  -d '{"name": "Ada Moss", "email": "ada@moss.example", "company": "Moss Ltd", "message": "Please send a quote for 40 pallets."}'
```

The fields are available to the steps as `{{trigger.name}}` and so on. The token is the permission, so treat the address like a password. A paused workflow answers 409.

## How a request is handled

```
route -> Form Request -> controller -> service -> repository interface -> Eloquent repository
```

- **Form Requests** (`app/Http/Requests`) validate the input. Every endpoint that accepts input has its own class.
- **Controllers** pass the validated input to one service and turn the result into an API resource.
- **Services** (`app/Services`) hold the rules: what happens, in which order, inside which transaction, and what goes into the audit log.
- **Repositories** hold the database queries. Services ask for an interface from `app/Repositories/Contracts`; `RepositoryServiceProvider` ties it to the class in `app/Repositories/Eloquent`.

A new repository needs an interface, an Eloquent class and a line in `RepositoryServiceProvider`. Records named in the URL, such as `{lead}`, are loaded by Laravel's route model binding, already limited to the workspace.

## Where things are

| Folder | Contents |
| --- | --- |
| `routes/api.php` | Every endpoint, grouped by who may call it |
| `app/Services/Auth` | Sign-in, registration, sign-out, impersonation |
| `app/Services/Workspaces` | New workspaces with their starter documents, team list |
| `app/Services/Knowledge` | Documents: reading PDF and Word files, splitting, indexing, text analysis, BM25 retrieval |
| `app/Services/Ai` | Conversations, answer engine, OpenAI and Gemini clients, built-in engine |
| `app/Services/Workflows` | Workflows: graph validation, engine, automatic starts in `AutomationService`, and one class per step in `Nodes` |
| `app/Services/Leads`, `app/Services/Analytics` | Leads with their scoring, and reporting |
| `app/Services/Audit` | Audit log entries |
| `app/Repositories` | Database queries, one repository per model |
| `app/Support/WorkspaceContext.php` | The workspace of the current request |
| `database/seeders` | The two seeded companies and their history |
| `docker/`, `Dockerfile`, `docker-entrypoint.sh` | Production image |

- **Isolation:** models with a `workspace_id` use the `BelongsToWorkspace` trait, which limits their queries and fills in the workspace on new rows. `User` doesn't have it, so repository methods about colleagues take a workspace id.
- **New workflow step:** add a class that implements `NodeHandler` and register it in `NodeRegistry`. The web app needs a matching entry in `frontend/src/features/workflows/node-catalog.ts`.
- **MySQL and TiDB reorder the keys of JSON objects.** Compare them with `assertEquals`, not `assertSame`.

## Settings

[`.env.example`](.env.example) explains every setting. The ones you are most likely to change:

| Variable | Default | Purpose |
| --- | --- | --- |
| `AI_PROVIDER` | `auto` | `auto` uses OpenAI, then Gemini, depending on which key is set, and otherwise the built-in engine. `openai`, `gemini` and `local` choose one. |
| `OPENAI_API_KEY`, `GEMINI_API_KEY` | empty | Provider keys |
| `AI_CONFIDENCE_THRESHOLD` | `0.45` | How sure the built-in engine must be to answer instead of escalating |
| `CORS_ALLOWED_ORIGINS` | `*` | Addresses of the web app, separated by commas |
| `SEED_OWNER_PASSWORD` | same as below | Password of the seeded platform owner |
| `SEED_USER_PASSWORD` | `password` | Password of the other seeded accounts. The default is for local use only; in production the seeder needs two different passwords of at least 12 characters. |

Limits for documents and workflows are in `config/nexusflow.php`.

## Tests

```bash
php artisan test
vendor/bin/pint --test
```

Tests run on in-memory SQLite. To run them on MySQL, use a separate database, because everything in it is deleted:

```bash
DB_CONNECTION=mysql DB_DATABASE=nexusflow_scratch php artisan test
```

## Deploy

```bash
docker build -t nexusflow-api .
docker run -p 10000:10000 --env-file .env.production nexusflow-api
```

`.env.production` is ignored by git; keep it that way. The container waits for the database, runs the migrations and seeds an empty database (if the two seed passwords are set) before it starts serving. Set `RUN_MIGRATIONS` or `SEED_WORKSPACES` to `false` to skip those steps. The seeder is what creates the platform owner account.

The variables that production needs, including `APP_KEY`, the database credentials with their SSL CA, and the two seed passwords, are in the [main README](../README.md#deploy).
