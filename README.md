# Samass Market

An existing Laravel/Blade general multi-vendor marketplace, modernized to Laravel 13 with English/French storefronts. The public local storefront has targeted test evidence; authentication, authorization, checkout, payments and operational security still block production use.

Canonical repository: https://github.com/deblackpolo-lab/Marketplace (private).

Start here:

- [AGENTS.md](AGENTS.md): permanent Codex workflow and safety instructions.
- [ChatGPT project handoff](docs/CHATGPT_PROJECT_HANDOFF.md): current checkpoint, full stage map, database and authentication boundaries, and continuation from another ChatGPT account.
- [Engineering state](docs/ENGINEERING_STATE.md): canonical handoff, verified evidence, defects, schema reference and exact next task.
- [Production roadmap](docs/PRODUCTION_ROADMAP.md): stage objectives, acceptance gates and dependencies.

## Local development

Windows, standalone PHP 8.4, Composer, Git and XAMPP MariaDB; no Docker/WSL required. Keep XAMPP's PHP separate. Dependencies and credentials are intentionally absent from Git. The sanitized .env.example starts with database access disabled and blank secrets. Install only the locked dependencies and configure a fresh private local environment under an approved bootstrap task. Never blindly import the original SQL or run all scaffold migrations against existing data.

Canonical Marketplace has verified local bootstrap, targeted English/French guest storefront and isolated Stage16B authentication acceptance evidence. Persistent authentication and notifications remain OFF; the development database has not received the three authentication migrations. See the handoff for exact current commits, test limits and the separate Stage16C approval gate. Preserve the existing Blade/jQuery UI, layouts, assets, popups and bilingual routes; no redesign is approved. Do not execute payment integrations or expose this application publicly.

## Framework references and attribution

The application preserves Laravel's MVC, Blade, routing, validation and database tooling. Useful upstream documentation: [Laravel](https://laravel.com/docs), [Laracasts](https://laracasts.com), and Laravel's [MIT license](https://opensource.org/licenses/MIT). Third-party source notices are retained; this does not assert ownership or licensing of every legacy application/marketing asset. Asset licensing and application licensing remain a production-readiness review item.
