# Samass Market engineering team

Status: configuration and actual configured-role activation verified, 2026-10-23;
Stage 15 planning evidence supersedes the initial activation limitation below.
Stage 14B/14C checkpoint
f0236448fb3e15b196380234ef259a57ef2b25b6 was committed and pushed before this setup.
This workflow/configuration requires a reviewed Git checkpoint; inspect Git status
and log for its publication state. Stage 15 implementation is not authorized by
this document.

## Current owner workflow: direct work, zero subagents by default

Owner decision, 2026-11-27: Codex implements directly with ZERO subagents by
default. The previous automatic-delegation workflow is superseded. Read AGENTS.md,
engineering state, roadmap and handoff before work; use installed UI skills when
appropriate after reading their SKILL.md instructions. The approved milestone
defines scope and acceptance checks. Perform safe checks and ordinary in-scope
fixes directly; invoke agents only with explicit current owner authorization.
Configured specialist roles and historical activation evidence below are retained.
Roadmap entries and role availability do not authorize delegation or another stage.

When delegation is explicitly authorized: at most three concurrent subagents across the whole team, excluding the main
coordinator. Only the coordinator spawns agents; specialists do not spawn descendants
or create sidebar chats. Use fewer agents for small/dependent tasks. Do not start
a second coordinator in parallel. Stop/wait for specialists before final reporting.

## Roles and ownership

| Role | Responsibility | Candidate write scope, only when explicitly assigned |
| --- | --- | --- |
| samass_coordinator | Plan, integrate, resolve conflicts, verify and report | Shared files listed below |
| samass_backend | Laravel 13/PHP 8.4 controllers, models, services and mail | Exact app/** files |
| samass_database | MariaDB schema, preservation and migration design | Exact database/** or schema-design docs; no implicit SQL execution |
| samass_frontend | Blade/jQuery, localization, media and popup interactions | Exact resources/views, resources/lang, frontend resources or public/assets files |
| samass_security | Independent security review | Read-only findings; coordinator assigns any later repair |
| samass_qa | Independent test design and verification | Exact tests/** files; approved runtime tests only |
| samass_docs | Evidence-based documentation and handoff drafts | Exact non-shared docs/** files; shared records are proposals by default |

All roles can read relevant source. Before an editing delegation, the coordinator
records exact file paths, acceptance tests, allowed commands, forbidden operations
and the owner in the delegation message. Directory scopes above are candidates,
not blanket write permissions. No file has two concurrent writers. Specialists
propose shared-file edits; coordinator integrates them serially. Ownership transfer
must be explicit, after the former owner stops editing.

Coordinator-owned shared files: AGENTS.md; docs/AGENT_TEAM.md; engineering state and
roadmap; .codex/**; dependency manifests/locks; common routes, configuration, Kernel
and bootstrap. Shared layout/tests require an exact single owner too. Documentation
specialists draft shared-record sections; the coordinator merges verified results.

## Milestone execution contract

1. Verify canonical Marketplace workspace, branch/HEAD/status, instructions and
   known evidence. Preserve existing changes; stop on unexpected work.
2. State the approved scope, acceptance checks, current risks and exact ownership.
3. Work directly by default. Only when explicitly authorized, delegate independent
   bounded tasks with exact ownership, operations and expected evidence.
4. Authorized specialists return confirmed facts versus assumptions, file/line/symbol evidence,
   exact edits, commands/exit codes, test limits, risks and handoff proposals.
5. Review source, security boundaries and QA evidence; integrate authorized results serially and fix
   ordinary failures inside the milestone. If the cause is outside scope, propose
   the concrete change and ask for approval rather than silently expanding scope.
6. Run meaningful approved tests. Inspect setup side effects first; do not blindly
   run scaffold tests, database reset traits or application scripts. PHP 8.4 is
   required. Keep static/HTTP/browser/runtime evidence separate.
7. Update affected engineering state, roadmap and ChatGPT handoff with actual
   evidence, limits, blockers, Git state and one exact next task. Distinguish
   sample-data visual fixtures from genuine functionality, backend-unconnected
   features and security-disabled operations. Update relevant design/asset records
   when changed; never mark untested or unauthenticated behavior PASS.
8. Verify file scope, secrets, data preservation and whitespace. Stop local test
   servers/restore temporary settings. Commit/push only when separately authorized.
9. Return one consolidated report: result, exact changes, checks with evidence and
   limits, severity-ranked risks, remaining approvals and next milestone.

## Approval and safety boundaries

Prefer built-in framework capabilities where practical. Before assigning further
expansion of a repeatedly failing custom development safeguard, compare supported
framework alternatives and choose the smallest reliable approach within owner
authorization. Review actual configuration lifecycle and failure boundaries;
independent agent review requires explicit owner authorization under the current
zero-subagent default. Preserve unused tooling, tests and historical
evidence. Simplification grants no broader access, destructive recovery or sensitive
operations; production, real customer information and financial transactions retain
stronger safeguards. Stage15's verified native Laravel route records this decision
in ENGINEERING_STATE.md; old protected runners remain preserved and unused.

Milestone approval covers routine reversible implementation and appropriate safe
tests inside its stated scope. Ask for explicit human approval for destructive
database changes, database execution not already specifically authorized, financial
operations/provider requests, production access, deployment, public exposure, major
architecture/business-model decisions, and publication not already approved.
For a database write proposal, identify the exact local target/operation, preservation
and backup/recovery approach before seeking approval. Do not broaden privileges.

Subagents inherit the host's tools, sandbox and approval policy. A role saying
"read-only" is an instruction, not an independent technical sandbox. File ownership
is a coordination rule, not OS isolation. Higher-priority host policies still apply;
these files cannot grant tools, alter permissions or override human restrictions.

Preserve the original marketsamassgroup project, existing samassmarketdb fixtures,
Laravel/Blade features and security controls. Do not print/commit secrets, .env,
dumps, uploads, session contents, caches or vendor. No Docker/WSL/VM requirement.
Never run live payments or real email because storefront tests passed.

## Runtime configuration and verification

.codex/config.toml registers seven named roles through documented config_file
entries and limits the team to three concurrent subagents using max_threads.
Each referenced .codex/agents/samass_*.toml contains explicit role metadata and
instructions. Models/reasoning inherit the user's current selection; no global
settings, provider, MCP connections or permissions are overwritten.

The compatibility registry is deliberate: the installed versions support named
config_file role layers, and the current official schema also supports standalone
role metadata. No model/provider/sandbox/approval/MCP override is included. Custom
agent instructions cannot enforce a separate sandbox or grant additional tools.

## Installation inventory and reuse decisions

Verified locally on 2026-10-23:

- Running app-server executable: Codex 0.163.0-alpha.10.2, under the user's local
  OpenAI/Codex installation. PATH resolves a separate Codex CLI 0.145.0. Windows
  package inventory reports OpenAI.Codex 26.1013.4894.0. No version was installed,
  updated, switched or added to PATH during this task.
- Official built-ins are default (general), worker (implementation) and explorer
  (read-heavy investigation). They are suitable execution foundations, not proof
  of Laravel or MariaDB expertise by themselves.
- No personal standalone agents were found in ~/.codex/agents, ~/.agents/agents
  or ~/.claude/agents, and this project initially had no .codex directory.
- ECC 2.2.3 contains reusable planner, architect, php-reviewer, security-reviewer,
  database-reviewer, e2e-runner, doc-updater and other Markdown templates. Its own
  .codex/agents includes explorer/reviewer/docs-researcher TOML examples. These
  reference files are not evidence that those names were registered in this
  project. No plugin template was edited or installed as a global agent.
- Reuse the installed Laravel patterns/security/verification, MySQL patterns,
  database migration, systematic debugging and verification skills when relevant.
  Adapt their workflow to the user's explicit scope. ECC's database-reviewer is
  PostgreSQL/Supabase-oriented, and some templates specify Claude model names or
  browser installation commands; do not import those assumptions into MariaDB/
  Codex. The seven project roles reuse useful responsibilities with explicit local
  technology, safety and ownership boundaries instead.
- Local visible model catalog and current tool interface advertise gpt-6.1-sol,
  gpt-6-astra, gpt-6-sol, gpt-6-luna, gpt-5.6-sol, gpt-5.6-terra and gpt-5.6-luna.
  The configured user default was gpt-6.1-sol/high. Catalog visibility is not a
  per-model inference test or a guarantee for another account. Keep the current
  parent selection inherited; this setup performs no model comparison/benchmark.
- Installed plugins include ECC, superpowers, GitHub, Codex Security, code review,
  browser/Chrome/computer-use, documents/PDF/spreadsheets/presentations, Figma,
  design, pages/sites and Neon tooling. Git credential-backed private push was
  verified for this repository; connector installation does not prove equivalent
  repository access. Figma/design/document tools are optional for later tasks.
- CLI MCP inventory reported chrome-devtools, cua_repl and node_repl enabled;
  code-review and codex_app MCP entries disabled in that CLI view. This chat also
  exposes app, review, security and connector tools through its host. Those are
  distinct surfaces: do not assume every tool will exist in every future agent.
  Neon targets PostgreSQL, not this XAMPP MariaDB database. No dedicated MariaDB
  MCP is required; existing PHP/PDO supports approved local checks.
- Missing capabilities addressed here: durable Laravel/MariaDB/Blade-specific
  roles, coordinator ownership/approval contract and a tested bounded handoff.
  Still missing: isolated automated database-test infrastructure and substantive
  marketplace regression coverage; this setup does not build those or certify
  authentication/payments. No extra software is required for the initial Stage 15
  source/schema reconciliation.

## Initial validation and activation boundary (historical)

All eight project TOML files parse, seven role references resolve, required role
metadata/instructions exist, and no model or permission overrides are present.
Both installed binaries' strict app-server config/read requests exited 0 in an
isolated temporary validation home with only an explicit trust marker. They loaded
the coordinator instructions and all seven role registrations and normalized
max_threads to max_concurrent_threads_per_session=3. No model inference or global
configuration edit was needed for this parser/loader check.

At initial setup, with the real unchanged user configuration, config/read detected .codex/config.toml
but skipped the project layer as untrusted; coordinator instructions were not
loaded. A command-line trust override did not activate that layer. This is an
observed activation requirement, not a reason to bypass trust or rewrite global
settings. The temporary validation home did not copy authentication or secrets;
the real global config remains byte-identical.

The initial activation procedure was: after reviewing this uncommitted setup, open the canonical Marketplace project in
Codex, approve project trust through its normal trust flow, and use a fresh session
so project instructions/roles are loaded. This chat originally started in the old
workspace; every development command and specialist probe explicitly selected
Marketplace. Verify effective configuration and the three-subagent limit in the
new canonical session. Do not use the old backup as the development workspace.

The real delegation test below used this chat's actual collaboration tools with
three independent subagents, each explicitly reading the project role instructions.
It proves delegation, role-directed work, result collection and conflict avoidance.
It does not prove that this already-open chat hot-loaded the new registry or that
all seven named roles were individually invoked by a fresh native role picker.
Automatic native activation was still pending at the end of that initial probe.
The current mission's successful named-role invocations supersede that limitation.

## Current configured-role evidence (2026-10-23 UTC)

The user approved Stage 15 planning in canonical
C:\Users\Nana Kwadwo\Documents\Marketplace, main at
f0236448fb3e15b196380234ef259a57ef2b25b6. The runtime registry exposes all seven
samass_* roles. The coordinator invoked samass_database, samass_backend and
samass_security through their actual agent_type values concurrently as
/root/stage15_database, /root/stage15_backend and /root/stage15_security. All three
completed read-only; the configured samass_qa was then invoked as /root/stage15_qa
to review the consolidated test strategy. No generic agent was relabelled to
simulate custom-role activation. The other three advertised roles are not claimed
individually invocation-tested. Final QA and verification evidence is in
ENGINEERING_STATE.md's Stage 15 planning closeout.

Project max_threads=3 matches four available runtime slots including the main
coordinator. No more than three subagents ran concurrently and none spawned
children. Host permissions are workspace-write with restricted network and
user-reviewed escalation support; managed .git/.codex paths are read-only. These
facts do not grant any role independent OS isolation. No global settings changed.

Configuration/instruction review found no executable hooks, credentials or
provider/MCP/model/sandbox/approval overrides in the checkpoint files. New team
configuration and planning records remain subject to exact-file Git review and
the normal protected-Git approval flow, with no automatic publication.

The complete Stage 15 source/Blade inventory corrects the initial probe's count:
ten source-referenced tables lack migrations, including role queried by permission
templates. Nine have proposed compatibility definitions; offre remains undefined.
Detailed columns, proposed files, decisions, safety gates and tests are in
ENGINEERING_STATE.md. Planning does not authorize database implementation or
customer/payment enablement.

## Initial read-only delegation acceptance test and consolidated findings

Coordinator collected all three completed results before documenting conclusions:

| Actual subagent | Role instructions read | Assignment / result |
| --- | --- | --- |
| samass_database_probe | samass_database | Source/migration/column reconciliation; completed read-only |
| samass_security_probe | samass_security | Independent schema-related security risks; completed read-only |
| samass_backend_qa_probe | samass_backend and samass_qa | Query expectations and test side effects; completed read-only |

All three independently inspected canonical main at checkpoint f0236448fb3e15b196380234ef259a57ef2b25b6.
No subagent edited files, executed PHP/application tests, connected to a database,
read secrets/dumps, contacted providers, changed Git, or spawned descendants.
Their return messages distinguish static evidence from unverified runtime behavior.
The coordinator spot-checked source/migration/test evidence and retained one
consolidated set of findings; no conflicting edits occurred.

1. **Schema coverage:** six business migrations exist. Source refers to nine more
   tables without matching repository migrations: commande, ligne_commande,
   transaction, singular user, permission, ligne_permission, type_permission, vue
   and offre. The legacy dictionary also includes role; its intended relationship
   still needs reconciliation. Evidence: ProduitController.php:631/639,
   PaymentController.php:34, AuthentificationController.php:667/831,
   PermissionController.php:19/21/89/106 and app/Models/Permission.php:18–25.
2. **Column gaps:** transaction writes need tel, tx_reference, message and updated_at,
   absent from its sanitized legacy definition (PaymentController.php:34–75,
   :155–166). offre has only a produit_id lookup and no supplied schema definition;
   do not invent its lifecycle. Earlier storefront column gaps are already repaired.
3. **Ownership/identity gate:** scaffold users differs from singular user login;
   legacy vendors use client.profil=Vendeur. Product creation/payment routing uses
   fou_id while the publications dashboard uses client_id (ProduitController.php:781,
   PaymentController.php:656–674, AuthentificationController.php:815). Preserve both
   fields and profil/profile until an authoritative model is approved.
4. **Critical security gates:** ownership-free MD5 reset, browser-trusted payment
   amounts/status and repeatable order finalization remain in source
   (AuthentificationController.php:69; PaymentController.php:400/:554/:718).
   Database design must support secure identity/recovery, trusted order totals,
   separate payment attempts/provider event identities and idempotent transitions.
   Static code findings are not a live exploit test; no provider flow was executed.
5. **Money/state/concurrency decisions:** preserve signed INT and existing DECIMAL
   product storage. Currency units, rounding, payment versus fulfillment states,
   counter granularity, positive quantities and atomic order creation need review
   before constraints or backfills. Do not bake unsafe current status/currency
   assumptions into new enums, uniqueness or foreign keys.
6. **Test isolation:** phpunit.xml:24–25 comments out database overrides; APP_ENV=testing
   does not isolate existing fixtures. Feature ExampleTest imports RefreshDatabase
   but does NOT use the trait; do not claim it currently resets data. Its only
   assertion is homepage status 200, while the unit example asserts true. Blind
   migrations/rollback could introduce unrelated scaffold tables or drop business
   tables. No test suite, migration or seeder was run in this acceptance probe.

At that initial probe, the next Stage 15 task was a full read-only controller/model table-column-ownership
matrix, approved local metadata comparison and reviewed migration/recovery proposal.
This small delegation probe was not completion of that reconciliation; the current
Stage 15 planning section in ENGINEERING_STATE.md supersedes its next-task wording. Before any
later write tests, obtain target-specific approval, establish an isolated disposable
database and a verified backup/restore rehearsal, then check fixture preservation,
constraints, money boundaries, concurrency and recovery. Do not use the existing
samassmarketdb as a disposable test database or blindly import the old SQL.

## Evidence and official references

The approved two-document checkpoint push exited 0; local HEAD and origin/main
matched f0236448fb3e15b196380234ef259a57ef2b25b6. New team configuration/docs are
uncommitted and must not be pushed automatically. Parser schema, loader summaries
and baseline hashes were saved outside Git under
C:\Users\Nana Kwadwo\.codex\backups\samassmarket\agent-team-2026-10-23T18-46-14-037Z.
The audit/test here is static and organizational; no application business or data
change, production access or runtime-readiness claim is made.

Official OpenAI documentation consulted on 2026-10-23:

- [Subagents](https://learn.chatgpt.com/docs/agent-configuration/subagents)
- [Configuration reference](https://learn.chatgpt.com/docs/config-file/config-reference)
- [Project configuration and trust](https://learn.chatgpt.com/docs/config-file/config-basic)

Installed parser results, rather than an assumed format, establish compatibility.
The concurrency setting uses the documented max_threads alias; permission and
trust boundaries remain controlled by the host and the human.
