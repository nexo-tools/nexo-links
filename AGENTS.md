# Nexo Links

> Entry point for any AI/agent working on this project. It follows Alvaro's
> standards system (repo `alvaro`, alvarocdev.com). Keep this file updated:
> persist here any important context that comes up during work sessions.
> Written in English because this is a public open-source repo (deliberate
> exception to the standards system's Spanish-docs rule).

## What is this project

Open-source, self-hosted link-in-bio platform (Linktree alternative): each
user gets a public page at `/{username}` with links, cookieless analytics,
scheduling, themes, social icons, QR sharing and a report system. Multi-user,
multilingual (en/es/pt). **In production** at https://nexolinks.alvarocdev.com
(Alvaro's reference instance, Hostinger shared hosting).

## Stack

- Laravel 13 (framework `^13.8`) · PHP 8.4 in Sail, 8.5 in production
- MySQL 8 · SQLite in-memory for tests
- Blade + Alpine.js + Tailwind CSS v3 + Vite (server-rendered, minimal JS)
- Quality: Pest, Pint, Larastan level 6, GitHub Actions CI
- Hosting: Hostinger shared (LiteSpeed) · mail via smtp.hostinger.com

## How to run it

There is no local PHP/Composer — everything runs through Docker/Sail
(see README for first-time setup). Since 2026-07-26 the stateful services
(MySQL, Mailpit, phpMyAdmin) come from the shared dev environment
(`~/dev-environment`, compose project `nexo`): MySQL on host port **3307**
(db `nexo`, user/pass `dev`/`dev`), Mailpit SMTP 1025 / UI 8025, phpMyAdmin
8306. This repo's `compose.yaml` ships only the app runtime and reaches them
via `host.docker.internal`; `APP_PORT=8090` / `VITE_PORT=5174` /
`WWWUSER`/`WWWGROUP` are pinned in `.env`. Verified daily commands:

```bash
cd ~/dev-environment && docker compose up -d mysql mailpit  # shared services first
./vendor/bin/sail up -d                 # app at http://localhost:8090
./vendor/bin/sail artisan migrate --seed  # demo login: demo@nexo.test / password
./vendor/bin/sail npm run build         # or `npm run build` on the host
./vendor/bin/sail artisan test          # Pest suite (SQLite, no MySQL needed)
./vendor/bin/sail composer lint:check   # Pint (lint = auto-fix)
./vendor/bin/sail composer analyse      # Larastan
```

## Project conventions

- **One Conventional Commit per phase/feature, in English**; tests + Pint +
  Larastan must be green and the change verified end-to-end before committing.
- **Every user-facing string goes through `__()`**. New strings must be added
  (en → es + pt, canonical code `pt` sourced from laravel-lang `pt_BR`) to
  `scripts/generate-translations.mjs`, then run it.
  Custom rule messages need `$fail(...)->translate()`.
  `node scripts/generate-translations.mjs --check` verifies without writing
  (missing translations + lang files that no longer match the generator);
  `TranslationsSyncTest` and the CI i18n step both run it, so forgetting to
  re-generate is a red build, not a silently English UI.
- **Generated assets are scripted, never hand-edited**: brand/favicons/OG via
  `scripts/generate-brand-assets.mjs` (source: `resources/brand/mark.svg`),
  platform icons via `scripts/generate-social-icons.mjs`.
- **CSP lives in two synced places**: `SecurityHeaders` middleware and
  `public/.htaccess` (re-asserted there because the host overrides PHP-sent
  CSP). A test compares both — change them together.
- **Branding is env-driven, never hardcoded**: `NEXO_ATTRIBUTION_*` controls
  the public footer per instance. Do not hardcode alvarocdev.com in views —
  self-hosted instances must stay neutral (this is why the standards-system
  branding footer component is intentionally NOT installed here).
- New top-level routes need their path added to `reserved_usernames` in
  `config/nexo.php` (public pages are a root-level catch-all).
- Public pages are cached per locale; models that affect them must bust the
  cache (`$touches = ['page']` + `Page::flushCache()` via model events;
  query-builder writes need a manual `$page->touch()`).
- No external requests from any page (no CDNs, no font services) — privacy
  pitch and CSP both depend on it.

## Important decisions

- **2026-07-13** — Laravel + MySQL chosen because the deploy target is
  Hostinger shared hosting (PHP-native, no Node/Docker in production).
- **2026-07-14** — Rebranded "Nexo" → "Nexo Links" to differentiate from the
  Nexo crypto company; "nexolinks" only when a single token is required.
- **2026-07-14** — Attribution footer made configurable per instance by
  design (open source neutrality); Alvaro's instance sets
  "powered by alvarocdev.com" via env.
- **2026-07-19** — Standards-system validation: AGENTS.md created (in
  English, deliberate exception), branding-footer skill satisfied through the
  existing env attribution + UTM params instead of the shared component.

## Accumulated context

- **2026-11-28** — **The deploy waits for CI** (template `~/alvaro/templates/ci/deploy.yml` and
  `deploy.sh`, copied whole). Push to `main` → CI → if green, `deploy.yml` (`workflow_run` on `CI`)
  deploys exactly the commit CI tested, only if it is still the tip of `main` (first step of the
  single `deploy` job, which holds `concurrency: production`; if `main` moved on and the tip's CI
  is already green, it deploys the tip instead); a manual dispatch still deploys the tip of `main`
  without waiting for CI. `scripts/deploy.sh` does `git fetch` +
  `git merge --ff-only "${DEPLOY_SHA:-origin/main}"` instead of `git pull`: an older SHA is a no-op;
  an unknown SHA or a diverged server tree fails before `artisan down` (the app stays up), and a
  later failure brings the app back up (`trap`, as in nexoevents). The CI workflow's `name:` must
  stay `CI`.
- **2026-11-26** — **nexo-sso-client v2.3** (after the F3 deploy; copied whole, byte-identical to the
  template outside the adaptation points). `GET /auth/nexo/enter` answers a guest with a page of this origin that
  jumps to Nexo ID (`resources/views/nexo-sso/handoff.blade.php`: meta refresh + a «Continuar» link that
  shows after 3 s and goes back through `enter` with `direct=1`, a plain 302 with a state of its own; no
  script, no stylesheet; `no-store`) instead of a 302. WebKit mishandled that
  cross-origin redirect inside «atrás» after «Cerrar sesión»: between different sites it stalled; within
  one site and with COOP it showed Nexo ID's login under this address and CSP, unstyled — the only red
  of the F3 production e2e. Only an absolute http(s) authorize URL goes into the page (else the friendly
  «temporarily unavailable»). New strings «Iniciando sesión con Nexo ID…» and «Continuar» (es, pt).
  AC-ENTER-7 in the template suite; the template README («v2.3») has the why and
  `alvaro/inbox/experiencia-unificada/f3/safari-atras/` the reproduction and the verification.
  Here too: `TransitionModeTest` («Crea tu página» → Nexo ID's sign-up) reads the authorize URL with
  `nexoSsoAuthorizeUrl()` (it read the `Location`). In transition a guest deep link still goes to `/login`;
  the page is on the way of the switcher's entry and «Crear cuenta».
- **2026-11-26** — **Unified experience, F3 batch 3: templates v2.2** (`nexo-ui`, `nexo-sso-client`;
  reference consumers nexotools and nexoshort). Every identical file is byte-identical again,
  including the three that carried this app's «Perfil» patch (`NexoChrome`, account menu, sheet:
  the template took it as `account_route`). What v2.2 brings here:
  (a) **«Crear cuenta» comes back to Links**: the landing's «Crea tu página» and the sheet's
  «Crear cuenta» use `NexoChrome::signUpUrl()` = `/auth/nexo/enter?to=/dashboard&signup=1` →
  Nexo ID's sign-up (`prompt=create`, the flow waits 1 h) → «¿Primera vez en Nexo Links?» →
  «Crear mi cuenta» → the dashboard of a new, unpublished page. An old `GET /register` bookmark
  goes the same way in transition (`EnsureLocalAuth`). With a Nexo ID that predates
  `prompt=create` it degrades to its login, which offers «Crear cuenta» and keeps the way back.
  (b) **The password fold opens by itself** for whoever chose «Ya tengo una cuenta con otro
  email» (the login passes `NexoSsoNewAccount::awaitsPasswordSignIn(request())` to
  `<x-nexo-sign-in-options :password-open>`, and focuses the email field): the 15 real
  password accounts reach «¿Unir esta cuenta a Nexo ID?» without one more click.
  (c) The «Nexo ID was linked» mail says the template's reference text (pinned literally, every
  mode × way × language, in `NexoIdLinkedMailTest`). (d) AC-LINK-4 says what to do (write to
  `NEXO_SUPPORT_EMAIL` when it is real) and the screens name the tool with the chrome's brand
  (`NexoSsoApp`). (e) Menus: Enter/click focuses the first item, Tab leaves an open menu without
  losing the focus. (f) The public page: the identical `<x-nexo-public-footer>` now links Privacy
  and Terms, so the page's own row keeps only the attribution and «Report» (one «Privacy» per
  page); the page content and its cache are untouched. (g) `lang/es/legal.php` lost its two
  voseos («entrás», «aceptás»; `LegalToneTest`).

- **2026-11-26** — **Unified experience, F3 batch 2: session v2.1 (transition), chrome v2.1, D8,
  OperatorAlerts.** Copied from the standards templates (`~/alvaro/templates/nexo-sso-client`,
  `nexo-ui`, `nexo-ops`; references: nexoshort for the session, nexotools for the chrome,
  nexoevents for the alerts). Identical files are byte-identical to the templates; the adaptation
  points are listed here.
  (a) **Session v2.1** (Nexo ID controls the session: back-channel logout, 15-min re-validation,
  `/auth/nexo/enter`, signed-out screen, «Link my account», «First time in Nexo Links?», 419 on
  logout, JWKS rotation). Adaptation points: `config('nexo-sso.home') = '/dashboard'`; silent and
  re-validation exclusions `l/*`, `report/*`, routes `page.show` and `fallback`;
  `NexoSsoUserResolver` keeps `newUser()` provisioning the mandatory page (unpublished, handle from
  `generateUsername()` → `Page::handleIsTaken()`), `refreshFromClaims()` on every sign-in matched
  by `sub` (inside `find()`, the one edit outside the marked points: Nexo ID owns a linked
  account's name and email — NexoIdAccountProfileTest), and `linked()` queues `NexoIdLinked`
  (`$how` = by email / explicit; its text depends on the auth mode) to the account's own address.
  The three session screens wrap in `<x-chrome-layout>`. The `add_nexo_id_sub` migration keeps its
  own filename (`2026_07_23_…`, already run in production; same content as the template's
  `2026_01_01_…`). `EnsureLocalAuth` gates `POST /login`, registration (`:register`) and
  forgot/reset (`:password`) in `routes/auth.php`; `LoginRequest` refuses linked accounts in
  transition and only honours «remember» when `NexoAuthMode::allowsRemember()`; the reset link and
  the reset itself refuse linked accounts in transition (same answer as a sent link / an expired
  token). Prune is scheduled inline. **Production runs `NEXO_AUTH_MODE=transition` until
  `NEXO_AUTH_TRANSITION_UNTIL=2027-01-31`** (D2: 16 local accounts, 15 verified, with live pages):
  «Continuar con Nexo ID» first, password folded and only for unlinked accounts, no local
  sign-up, the panel banner offers «Unir mi cuenta» (POST, any email, confirmed on
  «¿Unir esta cuenta a Nexo ID?»); from 2027-02-01 it behaves as `sso`. `TransitionModeTest`
  walks both join paths on the real routes and pins that the public page is byte-identical after
  joining.
  (b) **Chrome v2.1**: one header for every layout (`partials/header` → `<x-nexo-header>` with the
  Links · Estadísticas · Diseño nav when signed in), account menu «Tus links · Perfil · Tu cuenta
  Nexo ID · Centro de ayuda · Cerrar sesión», one phone button and sheet (the old tab row and the
  name button that overflowed to 511px are gone, H-nexolinks-02), titles «<Página> — Nexo Links»,
  login through `<x-nexo-sign-in-options>`, landing CTAs from `NexoChrome`,
  `Route::fallback(...)->name('fallback')` as the last route (the `/{username}` catch-all only
  covers one segment), `NexoNoStore`, confirmations in `data-confirm`, beacon emitter v2.1. The
  local «Perfil» entry is the one addition to the template (proposed as a template fix):
  `NexoChrome::appAccountUrl()` from `config('nexo.chrome.account_route')` + `nexo.app.account`.
  (c) **D8**: `/{username}` has no tool header; `<x-nexo-public-footer>` (language, theme, «Hecho
  con Nexo Links», `data-ink` following the owner's background) below the page's own row
  (attribution, Privacy, Report). The «Editar» chip is rendered only on the owner's render, which
  never touches the page cache and goes out `no-store, private`; the shared cached render is made
  with the request's query string set aside (no visitor's `?fbclid=` baked into everybody's copy).
  The public page loads `resources/js/public.js` (Alpine + nexo-ui only). `PublicPageChromeTest`.
  (d) **Headers**: CSP `form-action 'self' <issuer origin>` with SSO on (the `.htaccess` carries
  `https://nexoid.alvarocdev.com`), `connect-src` from `NEXO_BEACON_ENDPOINT`, and
  `upgrade-insecure-requests` only when `$request->isSecure()` (the `.htaccess` keeps it) — a
  local http instance now loads in WebKit. `SecurityTest` compares the `.htaccess` with the
  production config (HTTPS, SSO on, default hub).
  (e) **OperatorAlerts** (nexo-ops): a queued job mails the operator only when it gives up.
  (f) **Independent review (same day)**: no security or production-data defect found; it pinned
  what mutation testing showed loose — `PublicSurfacesSsoTest` (a returning visitor of
  `/{username}`, `/l/*` and `/report/*` is never sent through the silent sign-in, nor the owner
  through the re-validation; the daily inline prune really prunes), standalone `form-action`
  stays `'self'` with an issuer left in the config — and fixed the public page's own row
  (attribution · Privacy · Report: neutral-500 was 4.35:1 in light, now neutral-600, and 44px
  targets) and the jargon of the «Nexo ID was linked» mail («proveedor de identidad» → Nexo ID,
  «vincular» → «unir» in Spanish, as in the UI).
  **Deploy notes**: migration `2026_11_26_000000_create_nexo_sso_revocations_table` (additive);
  env `NEXO_AUTH_MODE=transition`, `NEXO_AUTH_TRANSITION_UNTIL=2027-01-31`,
  `NEXO_SSO_POST_LOGOUT_REDIRECT_URI=` (empty = `<APP_URL>/auth/nexo/signed-out`),
  `NEXO_SSO_BACKCHANNEL=true`, `NEXO_SSO_RECHECK_MINUTES=15`; on Nexo ID:
  `php artisan nexo:sso-client:update <client_id> --backchannel=https://nexolinks.alvarocdev.com/auth/nexo/backchannel-logout --add-redirect=https://nexolinks.alvarocdev.com/auth/nexo/signed-out`;
  `php artisan cache:clear` (the cached public pages carry the old footer and asset hashes).

- **2026-11-26** — **Own fixes from the unified-experience review (F3, H-nexolinks-03/04/10/11/13/14/15).**
  (a) **Publishing**: `pages.published_at` (null = unpublished: 404 for visitors, the
  owner gets an uncached `noindex` preview with a notice). The column has **no default
  on purpose**, so registration and Nexo ID provisioning create unpublished pages
  without remembering to; the migration backfilled every existing page as published
  from its own `created_at` without touching `updated_at` (test in
  `PagePublishingTest`). Factories default to published (`->unpublished()` state).
  Publish/hide and "change address" live in the "Your page" card on top of the
  dashboard (`PATCH /dashboard/visibility`, `PATCH /dashboard/address` — under the
  reserved `/dashboard` segment, so no new reserved username). (b) **Address
  change**: `Page::changeUsername()` parks the old handle in `page_redirects` for
  `Page::REDIRECT_DAYS` (90) while the page is published — a **302**, never 301
  (the handle is freed later; a cached 301 could loop if the owner takes it back),
  max `Page::MAX_REDIRECTS` (3) per page. `Page::handleIsTaken()` /
  `UsernameAvailable` are the single availability check (registration, address
  change and `NexoSsoUserResolver::generateUsername()`). (c) Sitemap and `noindex`:
  only published pages that show something (a live/countdown link or a social icon).
  Click redirects and reports 404 on unpublished pages (the owner's preview clicks
  pass, uncounted). (d) **Nexo ID accounts** (`User::managedByNexoId()` = linked +
  SSO on): `/profile` shows name/email read-only with "Your Nexo ID account"
  (`<issuer>/profile`), no password forms (`PUT /password` and `PATCH /profile` are
  403), deletion confirmed by typing the page handle; the resolver refreshes name and
  email from the claims on every sign-in (email only if verified and free). (e)
  **Design** is a live editor (`resources/js/design-editor.js`, `Alpine.data`):
  preview that mirrors `pages/show` (same YIQ ink rule, pinned by a test) and a
  `beforeunload` guard + sticky save bar; first section renamed "Page header".
  Verified in Chromium and WebKit (43/43 each) against an isolated sqlite server.
  (f) Copy: landing pitch no longer says "you host yourself"; help in tuteo and
  updated for publishing; Email/Phone/Website translated; profile strings pinned in
  tuteo; analytics links to Reports; example URL breaks only at dots/slash.

- **2026-08-02** — **Ola de estandarización transversal.** Auth pasó al chrome de familia — era el único sin header, sin footer y **sin toggle de tema** en login. Los dos mails del framework son ahora clases propias encoladas con la plantilla de familia, más cuatro avisos nuevos: página denunciada (al dueño, sin identificar a quien denuncia), cambio de email (**a la dirección vieja**, que es la única que puede notar un robo de cuenta) con re-verificación automática de la nueva, contraseña cambiada y vínculo de Nexo ID. El POST de login tiene throttle de ruta (el lockout por credencial no ve una IP probando mil direcciones). 263 → 295 tests.
- **2026-07-28** — **Nexo standard: static pages, guardians, i18n drift check.**
  (a) **Error pages**: `resources/views/components/error-layout.blade.php` +
  `errors/{403,404,419,429,500,503}.blade.php`, copied from the standards repo
  (`~/alvaro/templates/nexo-ui/pages/`) and adapted — this repo has no
  `partials/head`, so the layout inlines its own head (brand-head + `<x-nexo-seo>`
  with `noindex` and no hreflang). Classes verified against **Tailwind 3** (the
  sibling tools are on TW4). (b) **Legal pages**: `/privacidad` + `/terminos`
  (route names `legal.privacy` / `legal.terms`), `LegalController` + `legal/show`,
  content in `lang/{es,en,pt}/legal.php` — Spanish is the source, en/pt are
  translations. Content describes what the code really does (VisitorHash's
  daily-rotating SHA-256, the sessions table storing IP+UA only while signed in,
  public avatar/banner files, the URL-scheme whitelist, reserved usernames); both
  segments added to `reserved_usernames` and linked from `nexo-footer`, the
  sitemap and the public page footer (privacy only there). (c) **Guardians**:
  `BrandAssetsPresentTest`, `DarkModeCoverageTest`, `StaticPagesTest` in
  `tests/Feature/Nexo/`. DarkMode scans the whole view tree with **one carve-out,
  `pages/show.blade.php`** — the storefront is themed by its owner and picks its
  ink from the owner's background brightness, not from `data-theme`; a companion
  test asserts that logic still exists so the exception cannot rot into a bug.
  Fixing it rather than weakening it: the leftover Breeze surfaces
  (`secondary-button`, `modal`, `responsive-nav-link`, the SSO button in
  `auth/login`, `profile/edit`) moved onto the token layer. (d) **i18n**:
  `--check` added to `scripts/generate-translations.mjs` (extracts `__()` /
  `trans_choice()` / `$fail()` literals from `app/` + `resources/views`, skipping
  lang-file and interpolated keys; fails on untranslated strings AND on lang files
  that differ from the generator's output), plus `TranslationsSyncTest` and a CI
  step. It immediately caught a pre-existing gap: `Avatar`, `Banner`, `Color`,
  `URL`, `Are you sure you want to delete your account?` and the account-deletion
  paragraph were never translated. (e) **SEO**: `/help` migrated from a hand-rolled
  head to `<x-nexo-seo>` (it was trilingual with no hreflang); the storefront keeps
  its own head **on purpose** — per-page title/description, the owner's avatar as
  `og:image`, `og:type=profile`, and no hreflang because there is no translated
  twin. 250 tests green (1 skipped: the sync test needs node, which the composer
  runner image lacks — CI runs the generator step directly).
- **2026-07-23** — **Nexo ID SSO client integrated** (ecosystem FASE 1; copied from the
  standards-repo template `~/alvaro/templates/nexo-sso-client`). Optional and **off by
  default** (`NEXO_SSO_ENABLED=false`) — standalone local auth is untouched and still the
  default (AC-CFG-1 asserts the SSO routes 404 when disabled). Files: `config/nexo-sso.php`,
  `routes/nexo-sso.php` (required in `web.php` **before** the `/{username}` catch-all),
  `app/Services/NexoSso/*`, `app/Http/Controllers/Auth/NexoSsoController.php`, migration
  `..._add_nexo_id_sub_to_users_table`. **Key adaptation (the blocker):**
  `NexoSsoUserResolver::newUser()` provisions the mandatory 1:1 `Page` (with a generated
  unique, reserved-safe, `Username`-rule-valid handle) inside the user-create transaction —
  a bare template insert would 404 every dashboard route (`pageOf()` → abort 404). Callback
  lands on `route('dashboard')`. Login view shows "Continue with Nexo ID" only when enabled.
  `phpunit.xml` sets `NEXO_SSO_ENABLED=true` (routes evaluate at boot). Register the prod
  client with redirect `{APP_URL}/auth/nexo/callback` (owner-gated). Also this pass:
  `reserved_usernames` now covers every top-level GET route segment (`analytics`, `design`,
  `auth`, `forgot-password`, `reset-password`, `verify-email`, `confirm-password`) with a
  **route-enumerating guardian** test (`tests/Feature/ReservedUsernamesTest.php`) replacing
  the old 2-URL check; `guzzlehttp/guzzle` bumped ≥7.15.1 (4 medium advisories, `composer
  audit` now clean) and `firebase/php-jwt` added; `DesignTest` made GD-independent
  (`createWithContent` + real PNG bytes) so it runs on the GD-less container runner;
  `deploy.sh` now `cache:clear`s (page cache bakes in @vite hashes); CI gained `composer
  audit`; the `alvarocdev` example handle genericised to `yourname`. 198 tests, pint +
  Larastan + audit + i18n all green. **Deferred to FASE 5** (bucket B/F): i18n `--check`
  drift guardian + CI node step, stricter public-page CSP, unique-visitor multi-day label,
  countdown reload guard. Source: `~/alvaro/inbox/ecosystem-audit`.
- **2026-07-19** — Retroactive open-source audit passed: full git history
  (37 commits) and HEAD checked — no secrets, no `.env` ever committed, no
  real credentials/IPs/server data; only intentional public info (docs use
  Alvaro's domain as the self-hosting example). Informational: commit author
  email is `alvaro@mc4pc.com`; sender mailbox appears in DEPLOYMENT.md's
  env template.
- **2026-07-19** — Standards validation session. Pending on the server:
  update `NEXO_ATTRIBUTION_URL` to
  `https://alvarocdev.com/?utm_source=nexo-links&utm_medium=powered-by`
  (+ `php artisan config:cache`) to match the standard component's UTM
  behavior.
- **2026-07-14** — Hostinger gotchas (all documented in
  `docs/DEPLOYMENT.md`): `proc_open`/`exec` disabled → composer runs with
  `--no-scripts` + manual `php artisan package:discover`; `storage:link`
  replaced by a manual `ln -s`; Force HTTPS replaces the PHP CSP header →
  `.htaccess` re-asserts it. Deploys: `bash scripts/deploy.sh` over SSH +
  upload `public/build` (built locally or by the deploy workflow, which
  since 2026-11-28 runs after a green CI on main, or by hand) — no Node on the server.
- **2026-07-14** — Laravel 13 gotchas hit during development: session
  validation errors are plain arrays (use `assertInvalid`), JSON error
  rendering defaults to `api/*` only (overridden in `bootstrap/app.php`),
  unordered `pluck` flaked under SQLite (always order before asserting).
- **2026-07-13** — The seeder is dev-only (demo account). Production's
  landing example comes from `NEXO_EXAMPLE_USERNAME` (set to `alvarocdev`);
  the CTA hides itself if that page doesn't exist.
