# Contributing to Parlora Hub

Thanks for your interest in Parlora Hub. This guide explains how work is
planned, how to set up the project, and what a pull request needs before it
can be merged.

Parlora Hub is **source-available under the PolyForm Noncommercial License
1.0.0**, not open source. Contributions are accepted under a
[Contributor Licence Agreement](CLA.md) (see [below](#contributor-licence-agreement)).

## Before you start

- **Open or pick an issue first.** Every change is tracked by an issue, and
  the issue is the specification: it carries the context and the acceptance
  criteria. Use the issue forms (feature, bug, content, chore, spike).
- **Security problems** go through private vulnerability reporting, never a
  public issue: see [SECURITY.md](SECURITY.md).
- **Questions** go through the channels in [Getting help](#getting-help), not
  in issues.
- Comment on the issue before starting larger work, so effort is not
  duplicated.

## Getting help

Parlora Hub is maintained by one person in their spare time. Support is
best-effort.

| You want to…                      | Go to                                                                         |
| --------------------------------- | ----------------------------------------------------------------------------- |
| Report a bug                      | [New issue → Bug](https://github.com/Mvh18/parlora-hub/issues/new/choose)     |
| Report an error in course content | [New issue → Content](https://github.com/Mvh18/parlora-hub/issues/new/choose) |
| Propose a feature                 | [New issue → Feature](https://github.com/Mvh18/parlora-hub/issues/new/choose) |
| Report a security vulnerability   | Private vulnerability reporting — see [SECURITY.md](SECURITY.md)              |
| Report a Code of Conduct concern  | team.parlora@gmail.com — see [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md)         |
| Ask about commercial licensing    | team.parlora@gmail.com                                                        |

Before opening an issue, search the existing ones; a 👍 reaction on an
existing issue is more useful than a duplicate. In a report, include:

- what you tried, what happened and what you expected;
- your environment: OS, browser, Docker Desktop version, PHP version, and the
  Parlora Hub version or commit;
- logs with personal data removed. Never attach voice recordings, passwords or
  other learners' data.

## Development setup

Start with the quick start in the [README](README.md). On top of git and
Docker, contributors need [pre-commit](https://pre-commit.com/) for the git
hooks, installed for example with [uv](https://docs.astral.sh/uv/):

```sh
uv tool install pre-commit
pre-commit install --install-hooks   # secret scanning, hygiene and commit-msg checks
pre-commit run --all-files
```

### Local runtime

PHP, Composer and Node run in the Compose `app` service; PostgreSQL, Valkey
and Mailpit run next to it. You need Docker Desktop (or Docker Engine with
Compose v2).

```sh
docker compose up -d --wait          # first start installs packages, creates .env and migrates
docker compose exec app composer check
docker compose exec app pnpm check
```

| Service                 | URL on the host               |
| ----------------------- | ----------------------------- |
| Parlora Hub             | http://127.0.0.1:8000         |
| Horizon (queues)        | http://127.0.0.1:8000/horizon |
| Mailpit (captured mail) | http://127.0.0.1:8025         |
| Vite dev server         | http://127.0.0.1:5173         |

`composer dev` (the `app` command) runs the web server, Horizon, the log tail
and Vite together; follow them with `docker compose logs -f app`. Every port
is published on `127.0.0.1` only, except the app port when you opt in to LAN
access ([below](#use-hub-from-your-phone)). If a port is taken (a native PostgreSQL on
5432, for example), change `APP_PORT`, `VITE_PORT` or the matching
`FORWARD_*` variable in `.env`. `docker compose down -v` removes the database
and the package volumes.

Horizon is admin-only. Register an account, then grant yourself the flag:

```sh
docker compose exec app php artisan hub:make-admin you@example.com  # --revoke removes it
```

Set `HUB_REGISTRATION_ENABLED=false` in `.env` once your account exists; the
sign-up page then returns 404.

Two more settings shape exercise grading:

| Variable                           | Default | Meaning                                                      |
| ---------------------------------- | ------- | ------------------------------------------------------------ |
| `HUB_EXERCISE_ATTEMPTS_PER_MINUTE` | `30`    | Answers and self-assessments a learner may submit per minute |
| `HUB_LEARNER_AUDIO_MAX_KB`         | `10240` | Largest speaking recording accepted, in kilobytes            |

Keep `HUB_LEARNER_AUDIO_MAX_KB` below PHP's upload limits in
`docker/php/uploads.ini` (12M per file); raising those needs
`docker compose build app`. See
[Exercise grading](docs/architecture.md#exercise-grading).

#### Use Hub from your phone

By default Hub is reachable from this computer only. To check the study screens
on a real phone, opt in to LAN access for a while:

1. Find the computer's LAN IP address (`ipconfig` on Windows, look for the IPv4
   address of your Wi-Fi or Ethernet adapter, for example `192.168.1.20`). The
   phone must be on the same network.
2. In `.env`, set both variables, using that address:

   ```dotenv
   HUB_BIND_ADDRESS=192.168.1.20
   APP_URL=http://192.168.1.20:8000
   ```

3. Build the assets, because the Vite dev server stays on `127.0.0.1` and a
   phone cannot reach it, then recreate the stack so the new binding applies:

   ```sh
   docker compose exec app pnpm build
   docker compose up -d
   ```

4. Open `http://192.168.1.20:8000` on the phone.
5. If the phone cannot connect, allow inbound TCP on the app port (8000) in
   Windows Defender Firewall for the **Private** profile only, never Public.

Read these before you turn it on:

- Use it only on a network you trust. The app port serves plain HTTP, and anyone
  who can reach the address can reach the sign-in page.
- Never use `0.0.0.0` or a public address, and never forward the port from your
  router.
- Set `HUB_REGISTRATION_ENABLED=false` first, so nobody else can sign up.
- Browsers expose the microphone only over HTTPS (or `localhost`). To record
  from the phone, also follow [HTTPS for the phone](#https-for-the-phone).
- Passkeys need a domain name, so they are not available over the LAN address,
  with or without HTTPS. Sign in with your password.
- Only the app port is opened, plus the HTTPS port if you turn it on. The database, Valkey, Mailpit and Vite stay on
  `127.0.0.1`.

When you are done, remove `HUB_BIND_ADDRESS` (or set it back to `127.0.0.1`),
restore `APP_URL=http://127.0.0.1:8000`, run `docker compose up -d` again and
delete the firewall rule.

#### HTTPS for the phone

The Compose profile `https` adds a proxy that serves Hub over HTTPS with a
certificate made on your computer by [mkcert](https://github.com/FiloSottile/mkcert).
Set up LAN access as above first, then:

1. Install mkcert (`winget install FiloSottile.mkcert` on Windows,
   `brew install mkcert` on macOS) and create the certificate for your LAN
   address, from the root of the repository:

   ```sh
   mkdir .certs
   mkcert -cert-file .certs/hub.pem -key-file .certs/hub-key.pem 192.168.1.20 127.0.0.1 localhost
   ```

   Git ignores `.certs/`. Repeat this step when the LAN address changes or the
   certificate expires. To trust it on the computer as well, run
   `mkcert -install`.

2. Trust the root certificate on the phone. `mkcert -CAROOT` prints its folder;
   send **only `rootCA.pem`** to the phone, never `rootCA-key.pem`.
   - **iPhone:** open the file and install the profile in Settings, then turn it
     on in Settings → General → About → Certificate Trust Settings.
   - **Android:** rename the file to `rootCA.crt`, then install it as a CA
     certificate from the security settings (search for "CA certificate").

3. In `.env`, point `APP_URL` to the HTTPS port and trust the proxy:

   ```dotenv
   APP_URL=https://192.168.1.20:8443
   HUB_TRUSTED_PROXIES=https-proxy
   ```

4. Build the assets and start the stack with the profile:

   ```sh
   docker compose exec app pnpm build
   docker compose --profile https up -d
   ```

5. Open `https://192.168.1.20:8443` on the phone. If it cannot connect, allow
   inbound TCP on 8443 for the **Private** firewall profile only.

Pages opened through the proxy always use the built assets, so run `pnpm build`
again after a front-end change.

Whoever holds `rootCA-key.pem` can impersonate any site to a phone that trusts
the root certificate: never copy or share that file.

When you are done, run `docker compose --profile https stop https-proxy`, empty
`HUB_TRUSTED_PROXIES`, undo the LAN access as described above and remove the
root certificate from the phone.

#### Content panel

The content panel at http://127.0.0.1:8000/admin edits the imported content.
It opens only for an admin with a verified email and confirmed two-factor
authentication; anyone else gets a 403. To open it locally:

1. Register an account and grant it the flag with
   `docker compose exec app php artisan hub:make-admin you@example.com`.
2. Verify the email: open the message in Mailpit (http://127.0.0.1:8025) and
   follow its link.
3. Enable two-factor authentication in your account settings and confirm it
   with an authenticator app.
4. Open `/admin`. Hub's login handles the sign-in and returns you there.

Panel edits are overwritten by the next `content:import`; use _Copy as JSON_
to move a change into `content/`.

#### Test database

The suite runs on PostgreSQL, never on SQLite: `phpunit.xml` selects the
`hub_test` database, and `composer check` needs no overrides. Compose creates
`hub_test` when it builds a fresh volume. On a volume that already exists,
create it once:

```sh
docker compose exec postgres createdb -U hub hub_test
```

A guard in `tests/TestCase.php` stops the run unless the connection is
PostgreSQL and the database name ends in `_test`, so the tests can never wipe
your development database.

### JavaScript packages: pnpm only

PHP and Node run inside the project's Docker image
([ADR 0002](docs/adr/0002-php-environment.md)), so you do not need Node on the
host. The JavaScript package manager is **pnpm**, pinned through the
`packageManager` field of `package.json` and enabled with corepack. npm and
yarn are not used, and `package-lock.json` or `yarn.lock` must never be
committed.

Two settings in `pnpm-workspace.yaml` protect the supply chain:

- `minimumReleaseAge: 10080`: pnpm only installs versions that were published
  at least seven days ago, which leaves time for a compromised release to be
  found and pulled. A fresh resolution picks the newest version that is old
  enough. An existing lockfile with a newer entry is rejected; do not relax
  the setting to get around that.
- `strictDepBuilds: true`: dependencies may not run install or build scripts
  unless they are on the allow-list, and an unapproved script fails the
  install. The starter kit needs no build scripts (its native Rolldown and
  Tailwind binaries ship as prebuilt optional packages), so the allow-list is
  empty. Adding a package to it needs a reason in the pull request.

Install with the lockfile as it is, the same way CI does:

```sh
pnpm install --frozen-lockfile
```

`pnpm install` warns about unmet `vite` peer dependencies. That is expected:
the starter kit replaces `vite` with the Vite+ core package
(`npm:@voidzero-dev/vite-plus-core`), and the Vite plugins still declare
`vite` 7 or 8 as their peer.

Both versions live in the `catalog` of `pnpm-workspace.yaml`, and
`package.json` refers to them as `catalog:`. `vp` refuses to run when
`vite-plus` and the core package it expects differ, so update them together,
and let `vp migrate` align the alias when a `vite-plus` release moves the core
to a new version line.

### JavaScript checks

The starter kit ships [Vite+](https://viteplus.dev/), which bundles the
JavaScript quality tools: Oxfmt (Prettier-compatible formatter), Oxlint
(typescript-eslint and React hooks rules, type-aware) and Vitest. All of them
read their settings from `vite.config.ts`. TypeScript runs in `strict` mode.

```sh
pnpm check       # Oxfmt check, Oxlint, tsc --noEmit, Vitest
pnpm check:fix   # apply formatting and auto-fixable lint fixes
pnpm test        # Vitest only
```

Component tests live next to the component as `*.test.tsx` and use React
Testing Library with jsdom; import the test API from `vite-plus/test`.

The pre-commit configuration runs Oxfmt and Oxlint on staged files through
`pnpm exec` on the host, so run `pnpm install` on the host before committing.
The Pint hook runs in the `app` container, so keep it running.

### Interface copy

Every piece of interface text lives in `lang/en/<group>.php`; never write copy
in JSX. Oxlint's `react/jsx-no-literals` rule fails the check on literal text
nodes, and only punctuation is allowed. Props such as `title`, `placeholder`
and `aria-label` are not caught by the rule, so translate them as well.

```tsx
const { t, choice } = useTrans();

t('settings.profile.title'); // lang/en/settings.php → profile.title
t('auth.throttle', { seconds: 30 }); // ":seconds" placeholder
choice('home.streak', days); // "{0} …|{1} :count day|[2,*] :count days"
```

- The active locale's groups reach React as the shared `translations` prop,
  sent once per visit. `validation`, `pagination` and `passwords` stay on the
  server.
- Static objects that live outside components (`Page.layout`, breadcrumbs,
  `NavItem` lists) hold translation keys; the layout or navigation component
  translates them.
- A missing key throws in development and tests and falls back to the key in
  a production build. `TranslationsTest` also checks that every key the front
  end mentions exists.

### Styling and design tokens

Colours, radii and type come from `resources/css/tokens.css`; components use
only the Tailwind utilities mapped from it in `resources/css/app.css`.

- Brand utilities: `bg-canvas`, `bg-surface`, `text-ink`, `text-ink-muted`,
  `bg-inverse`, `text-success`, `rounded-card`, `text-h2`, `font-display`, …
  shadcn/ui utilities (`bg-background`, `text-primary`, …) map to the same
  tokens. `accent` in a class name is shadcn's hover surface; the brand blue
  is `primary`.
- Speech-bubble corners: `bubble-bl` (hero cards), `bubble-bl-sm` (small
  cards), `bubble-bl-xs` (logo), `bubble-br` (learner bubble).
- No hex values, colour functions or Tailwind palette colours (`bg-white`,
  `text-red-600`, …) in `resources/js`: a Vitest scan fails on them.
- Every text/background pair is listed in `resources/js/design/tokens.test.ts`
  and must meet WCAG 2.2 AA in light and dark. A new pair goes into that list.
- Interactive targets are at least 44 px high (`min-h-11`, buttons `h-11`,
  primary call-to-action `h-12`) with a `focus-visible:ring-ring` focus ring.
- Fonts (Bricolage Grotesque, Figtree) are npm packages bundled by Vite; never
  link a font CDN. `pnpm check:build` verifies the built assets.

## How we work

1. **Branch** from `main` as `<type>/<issue>-<slug>`, for example
   `feat/42-level-map`.
2. **Test first.** Grading, unlock rules and policies are written test-first;
   every change includes its tests.
3. **Commit** with [Conventional Commits](https://www.conventionalcommits.org/):
   `<type>(<scope>): <description>`, imperative and lowercase, with a body that
   explains _why_. Types: `feat`, `fix`, `perf`, `refactor`, `docs`, `test`,
   `build`, `ci`, `style`, `chore`, `revert`. Scopes: `backend`, `web`,
   `content`, `admin`, `exams`, `integration`, `infra`, `ci`, `docs`, `deps`,
   `repo`. The commit-msg hook checks this.
4. **Open a pull request** using the template. The title follows the same
   format (it becomes the commit on `main`, because pull requests are
   squash-merged) and the body links the issue with `Closes #N`.
5. **CI must be green**: the single required check is `ci-ok`.

Versions and the changelog are generated by release-please from the commit
history; never bump versions by hand.

## Privacy and security rules

- Never commit personal data: learner accounts, answers, voice recordings or
  database dumps. Test audio must be synthetic and live under a
  `fixtures/synthetic/` folder.
- Never commit secrets, credentials or local absolute paths. The gitleaks hook
  and CI scan for secrets.
- Exercise and exam solutions must never be sent to the browser before the
  learner answers — not even inside page props. Shape unanswered exercises
  with `LearnerExercise` and cover every such response with
  `toRevealNoSolutionOf()`.
- New dependencies must have a licence compatible with the project: no GPL or
  AGPL code. CI checks every dependency change.

## Course content

Lessons, exercises and exams live as JSON under `content/`. When you fix or
add content, cite your source if it is not your own work, and never paste
copyrighted material (textbooks, exam papers) you are not allowed to share.

### Validate and import content

The layout and row shape are described in
[docs/architecture.md](docs/architecture.md#content-files). Each file may start
with a `$schema` member pointing at `resources/schemas/content/`, so your
editor checks it as you type.

```sh
docker compose exec app php artisan content:validate            # every error at once, no database needed
docker compose exec app php artisan content:import --dry-run    # what would change, nothing written
docker compose exec app php artisan content:import              # write it
```

Both commands take `--path=<folder>` to work on another tree (for example
`tests/Fixtures/content`). An import archives every row whose key is no longer
in any file and restores archived rows whose key comes back; nothing is ever
deleted. Edits made in the admin panel are overwritten by the next import, so
carry them into the files with _Copy as JSON_ first. CI runs
`content:validate` on every pull request that has a `content/` folder.

A1 content also follows the course rules in
[docs/architecture.md](docs/architecture.md#a1-course) (unit template,
minimum exercises per lesson, English and Spanish); run
`docker compose exec app php artisan test --filter=A1` before you push.

## Contributor licence agreement

Before your first pull request can be merged you must accept the
[Contributor Licence Agreement](CLA.md). It lets the copyright holder keep
licensing Parlora Hub, including under other terms, with your contribution in
it; you keep the copyright of your work. You accept it once, and it covers all
your future contributions.

## Code of conduct

Everyone taking part in this project follows the
[Code of Conduct](CODE_OF_CONDUCT.md).
