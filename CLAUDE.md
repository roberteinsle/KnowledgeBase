# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

@docs/STANDARDS.md

# Knowledgebase

Self-hosted knowledge base for teams: workspace → spaces → nested pages with versions, labels, attachments, full-text search and Markdown import/export.

The shared standards above apply in full. This file only lists what this project adds or deliberately does differently.

## Project

- Visibility: public
- UI languages: German (default), English, French, Italian, Spanish
- Reachability: public → admin area `/admin` behind Cloudflare Access
- Deploy: automatic via webhook (`AUTO_DEPLOY=true`); every push to `main` tags the image `latest` and `sha-<commit>`
- Queue and scheduler: none (`QUEUE_CONNECTION=sync`)
- Documentation language: **English** for `handbuch/`, the wiki, `README.md` and this file
- Wiki: `.github/workflows/wiki.yml` runs `scripts/build-wiki.py --push` whenever `handbuch/` changes on `main` (also startable by hand); it writes to `<origin>.wiki.git`. Cloud sessions cannot push to the wiki themselves

## Commands

```bash
docker compose up -d db                        # PostgreSQL 18 (starts automatically in the devcontainer)
php artisan serve                              # app on :8000 (plus: npm run dev for Vite on :5173)
vendor/bin/pest                                # all tests (PostgreSQL, database app_test)
vendor/bin/pest tests/Feature/Pages/PageTest.php
vendor/bin/pest --filter="moves pages"         # single test
vendor/bin/pint                                # code style
vendor/bin/phpstan analyse --memory-limit=2G   # Larastan level 5
npm run build                                  # assets (the editor bundle is loaded lazily)
python3 scripts/build-wiki.py [--push]         # wiki from handbuch/
```

Xdebug in the devcontainer is slow and noisy: `export XDEBUG_MODE=off`. Locally, sign-in links end up in `storage/logs/laravel.log` (`MAIL_MAILER=log`).

Slash commands: `/login-audit` checks and hardens the login flow.

## Architecture

```
app/Core/             registries, activity log, middleware (SecurityHeaders, SetLocale), legacy redirects, rate limits
app/Modules/<Module>/ per module: Models, Services, Contracts, Policies, Http, Sidebar, routes.php, <Module>ServiceProvider
app/Filament/         admin UI (/admin) – writes only through the module services
resources/views/      frontend (Blade, no Livewire); layouts as anonymous components x-layouts.app / x-layouts.guest
resources/js/         app.js (Alpine), tree.js (sidebar tree, menu, drag & drop), editor.js (TipTap + live preview), passkeys.js
```

Modules: `Workspace` (settings, users, home page), `Auth` (magic link, passkeys, TOTP, account, avatars), `Groups`, `Spaces`, `Pages` (pages, versions, labels, attachments, favorites, trash, space overview, page tree), `Search`, `ImportExport`, `Mcp` (MCP server, OAuth via Passport, connected apps). Provider order in `bootstrap/providers.php`.

**Module boundaries** – modules never touch other modules' internals, only:
- **Registries in `app/Core`** (singletons): `NavigationRegistry` (main navigation in the header, account menu, mobile tab bar), `SidebarRegistry` (sections of the left sidebar: Spaces adds the space switcher, Pages the page tree), `MenuRegistry` (context menus `space`, `space.pages`, `page` – e.g. ImportExport adds the export entries to the page menu), `DashboardRegistry` (home page widgets), `AccountSectionRegistry` (extra sections on the account page, e.g. connected AI apps), `AdminMetricRegistry` and `HealthCheckRegistry` (key figures and status checks on the admin dashboard – each module adds its own; checks must be cheap, expensive tests like SMTP belong in an explicit action), `McpToolRegistry` (MCP tools – each module registers the tools for its own content, the `Mcp` module only exposes them), `SearchRegistry` (`SearchProvider` per content type), `ImportRegistry`/`ExportRegistry` (formats). New features hook in there, not in the layout or in other modules' controllers.
- **Menus:** `MenuItem` visibility is decided per space (`visible(User, Space)`), not per page – the `page` menu is rendered once per space as a `<template>` with the placeholder `__PAGE__` and filled in `resources/js/tree.js`. URL closures get the slug for the `space` menu and the page id for the `page` menu. Kinds: link, download (a link that shows "The download is being prepared …"), post, delete, copy (the URL), copy-content (fetches the URL and copies the text, e.g. `pages.markdown`).
- **Contracts**: `Spaces\Contracts\CurrentSpace` provides the space of the sidebar (explicitly set or via resolvers – Spaces for `{space}`, Pages for the current page); outside a space it is null and the sidebar lists all spaces – no "last visited" fallback. State lives in request attributes, never in the service. `Spaces\Contracts\SpaceAccess` is the only place that answers "what may this user do in this space". `Groups\Contracts\GroupMembership`; `Pages\Contracts\PageWriter` for page changes from other modules (import, later MCP/Bases).
- **Events**: `Spaces\Events\SpaceDeleting` – Pages removes attachment files there. `Workspace\Events\UserDeleting` – Auth removes the profile picture, Mcp the OAuth tokens; a module that stores personal data without a foreign key to `users` cleans up there.
- Other modules' models may be read (relations, queries); writes only go through their services.

**Rules that are easy to break:**
- Every query over pages/attachments filters with `SpaceAccess::spaceIdsFor($user)` – also search, labels, dashboard widgets, exports. Spaces without permission are invisible.
- Roles: `SpaceRole` reader < editor < admin (policy abilities `view`, `contribute`, `moderate`); workspace admins are space admins everywhere. The group *Everyone* (`groups.system_key = 'everyone'`) has no stored members, it applies to everybody implicitly.
- Page content is **Markdown** and the single source (editor, search, import, export, diff). Rendered only through `MarkdownRenderer` (`html_input => escape`, table of contents for `[TOC]`/`\[TOC\]`/`[[_TOC_]]`, heading anchors `#h-<slug>`). Editors: `resources/js/tiptap.js` is the shared TipTap setup (prose styling, "/" block menu via @tiptap/suggestion, `markdownOf()` trims trailing empty paragraphs); `inline-editor.js` edits on the page itself (click into the article, saves via JSON PUT to `pages.update` with the version, 409 on conflict). The full editor (`resources/js/editor.js`) opens in the Markdown source with live preview (posts to `pages.preview`, same renderer); the toolbar inserts Markdown there. TipTap is optional and only loads the content when switched to – never write TipTap output back without an edit, it would rewrite unchanged Markdown and create versions.
- Every content change creates a `PageVersion` via `PageService`; the controller checks the submitted `version` (no silent overwrite). `amendLatestVersion()` only for machine fix-ups right after creation (link rewriting on import).
- Trash = SoftDeletes, always including sub-pages (`descendantIds`). Permanent delete only from the trash.
- Tree order: `PageService::place()` (drag & drop: before/after/inside) renumbers siblings without gaps; `duplicate()` copies sub-pages, labels and attachments (files are copied, links in the content rewritten).
- Full-text search: generated `tsvector` columns (`'simple'` config, language-neutral) with GIN index; search terms only via `SearchQuery::toTsQuery()` as bound parameter.
- Attachments on the private disk, delivered only via `AttachmentController` (inline only `attachments.inline_mimes`). Import only creates attachments with allowed extensions.
- Avatars: `App\Core\Support\Avatar` generates the fallback (initials or emoji as SVG) and delivers uploads only if their content is a raster image. Users: `users.avatar_path`, route `avatars.user`, `$user->avatarUrl()` (also Filament's avatar via `HasAvatar` – Filament's default would call ui-avatars.com). Spaces: `spaces.icon_path` (upload via Filament), route `spaces.icon` with a permission check, `$space->iconUrl()`; always an image (upload → emoji → initials). Always same-origin URLs, never `data:` URIs or external services; replacing an upload deletes the old file.
- E-mails: own copy of Laravel's Markdown mail components in `resources/views/vendor/mail` – workspace name instead of `APP_NAME` in header, footer and title, no images, app colours (slate/indigo as hex) in `html/themes/default.css`. If the colours in the app change, change them there too.
- Accounts are deleted only through `UserService::delete()` (admin area and `/account/delete`), which also strips name and e-mail from the activity log (`ActivityLogger::forgetPerson()`). New log entries about a user must not put personal data under other keys than those in `ActivityLogger::PERSONAL`. `DELETE /account` checks the fresh confirmation itself.
- Legal texts (`/privacy`, `/terms`) are Markdown in the workspace settings, never in the repository; empty means 404 and no link (`<x-legal-links>`).
- `Workspace::current()` is cached per request (scoped binding) – never cache in static properties, otherwise tests leak into each other.
- No passwords: `password.confirm` (Laravel/passkey package) points to `/confirm` (passkey or confirmation link); every sign-in counts as fresh confirmation for 15 minutes (`Login` listener in `AuthServiceProvider`). Do not put POST/DELETE routes behind `password.confirm` (the redirect back would be a GET) – protect the GET page in front instead.
- Filament resources/pages use the trait `App\Filament\Concerns\AdminOnly` and write through the services in `handleRecordCreation`/`handleRecordUpdate`. Images from the private disk are shown via the app's own protected routes (e.g. `spaces.icon` as `ImageColumn` state), not via storage URLs.
- Livewire is only used by Filament: its update/upload/preview endpoints are moved below `/admin/livewire/…` (CoreServiceProvider; Livewire's own upload/preview routes are renamed so the name lookup – first route wins – points to ours) and the default `/livewire-<hash>/…` endpoints are closed by `BlockDefaultLivewireEndpoints`. Keep it that way so Cloudflare Access on `/admin` covers every admin request.
- Filament uses its own precompiled CSS: custom Blade views inside Filament (widgets) cannot rely on the app's Tailwind classes – use Filament components or inline styles.
- The visitor IP comes from the web server (`TRUSTED_PROXY` → `REMOTE_ADDR`); `bootstrap/app.php` deliberately does not trust `X-Forwarded-For` – adding it back breaks every per-IP rate limit.
- Workflow actions are pinned to commit SHAs with the version as comment (Dependabot updates both); never use a branch or moving tag.
- `/up` is a custom plain-text health check (DB ping), not Laravel's default page (which loads external fonts/scripts).
- The CSP is only sent outside `local`, so the dev server does not show CSP problems – check uploads and new frontend libraries against the production image (`docker build` + run) before shipping.
- Test data and examples only with invented names; never take names from screenshots or real systems.

**Forms and touch (resources/js):**
- `forms.js` handles every form in the frontend: `data-confirm` (question, up to the first "?" is the heading) with `data-confirm-action` (button label naming the action) and `data-confirm-danger` opens the app's own dialog (`confirm-dialog.js`), never `window.confirm`. POST forms are locked and show "Please wait …" (`data-busy-label` overrides it) so a second tap cannot submit twice.
- Validation errors belong at the field: `<x-field-error name="…" />` plus `aria-invalid`/`aria-describedby` on the field. `<x-flash>` only shows errors no field on the page has shown.
- Messages from JavaScript go through `toast()` (`toast.js`; errors stay until closed), never `window.alert` and never only the console. Copying uses `copyText()`/`data-copy-url`/`data-copy-fetch` (`clipboard.js`), which reports failures itself.
- Every action that takes a moment says so: buttons outside forms use `busyButton()` (`busy.js`, also behind `forms.js`), actions without a button (drag & drop, opening the inline editor) `busyToast()` (`toast.js`, appears after 300 ms). No skeleton screens or full-page loaders: pages are rendered by the server.
- `data-unsaved-guard` (`unsaved.js`) warns before leaving a form with unsaved changes; the server sets `data-unsaved` when it shows rejected input again, scripts that change a field without an `input` event set it themselves.
- `data-upload` (`upload.js`) uploads with a progress bar (`<x-upload-progress name="…" />` in the form; a hidden or empty file field means a normal submit); the controller answers JSON requests with the `url` to open next and flashes the status message.
- Text and search fields have a visible label (`label`); a placeholder is only an example.
- Long selects: `data-searchable` turns a `<select>` with more than 8 options into a searchable field (`searchable-select.js`).
- The `touch:` variant (coarse pointer or below 48rem) gives tap areas of at least 44 px (`btn`, `input`, `tap`, `tap-row`) and 16 px text in fields. Inline editing is off on touch screens.

**MCP / OAuth:**
- `/mcp` (laravel/mcp, `KnowledgebaseServer` takes its tools from the `McpToolRegistry`) behind `auth:api` (Passport), `EnsureActiveTokenUser` and `throttle:mcp`. Tools act as `$request->user()` and must check permissions with the module services/`SpaceAccess`; foreign or invisible content is reported as "not found". Write through the module services (`PageWriter`, `PageService`, `SpaceService`) so versions and the activity log stay intact.
- OAuth: Passport with dynamic client registration (`Mcp::oauthRoutes()` under `throttle:oauth`), PKCE, access tokens 1 h, refresh 30 days, consent view `mcp.authorize`. Callback origins are limited by `MCP_REDIRECT_DOMAINS` (config `mcp.redirect_domains`) – never `*`. The CSP adds the validated callback origin to `form-action` on the consent page only (browsers apply form-action to the redirect after approval).
- The sign-in detour stores the authorize URL as magic-link redirect (up to 2048 characters). `URL::forceRootUrl(APP_URL)` makes all generated URLs (OAuth metadata, links) independent of the Host header – outside `local` only (Codespaces/other ports differ from `APP_URL`).
- Passport keys: `PASSPORT_PRIVATE_KEY`/`PASSPORT_PUBLIC_KEY` env, otherwise generated once by `docker/entrypoint.d/45-passport-keys.sh` into the storage volume; tests that issue real tokens run `passport:keys`.

**URLs:** all paths and Filament slugs are **English**, whatever the UI language (`/spaces/{space}`, `/pages/{page}/edit`, `/admin/users/create`).
- Pages have readable URLs `/<space-slug>/<title-slug>-<id>` (route `pages.view`, built with `$page->url()` or `Pages\Support\PageUrl::to()`); the id at the end counts, stale space or title parts get a 301 to the canonical URL. The route has no prefix and is registered in `booted()` after all other routes; space slugs must not be in `Space::RESERVED_SLUGS` – add new first path segments there.
- `/pages/{id}` (route `pages.show`) is the permanent link and redirects to the readable URL. Links stored in content (import, link rewriting) use it, because it survives renames and moves.
- The former German paths redirect with 301 (`App\Core\Http\LegacyRedirects`, registered per module in its `routes.php`) – do not remove them: old sign-in links, bookmarks and links stored in content (`/seiten/…`, `/anhaenge/…`) depend on them; the ZIP export recognises both forms.

**Translations:** source strings in English in `__()`, translations in `lang/{de,en,fr,it,es}.json`. `tests/Feature/LocaleTest.php` fails if a `__('…')` key is missing in `de.json` or a language is incomplete – always add new strings to all five files. Labels translated indirectly (`NavigationItem::$label`, `MenuItem` labels/`activeLabel`/`confirm`, `label()` of importers/exporters/search providers) as well – the test also checks `new MenuItem('key', 'Label', …)`. The Laravel strings (`lang/<locale>/*.php`, the base set of the JSON files) came once from `laravel-lang/common`; the package is deliberately not installed (abandoned dependencies make `composer audit` fail) – to update, install it briefly, run `php artisan lang:update`, remove it again.

## Deviations from the standards

- URLs and Filament slugs in English instead of German: the UI has five languages, a single language in the addresses would be foreign to most users.
- Documentation (`handbuch/`, wiki, README, this file) in English instead of German, as requested for this project.
- `Referrer-Policy` is `same-origin` globally and `no-referrer` on the magic link page.
- The CSP allows `'unsafe-inline'`/`'unsafe-eval'` for scripts because Alpine/Livewire (Filament) evaluate expressions at runtime.
