# Samass Market: permanent engineering instructions

These instructions apply to this repository and all development stages. Explicit instructions from the current human user take precedence.

1. Before any development, read docs/AGENT_TEAM.md, docs/ENGINEERING_STATE.md, docs/PRODUCTION_ROADMAP.md and docs/CHATGPT_PROJECT_HANDOFF.md in full. Inspect current source, branch, HEAD, staged changes, working-tree changes, and relevant tests. Never rely solely on chat history or an old stage report.
2. Preserve useful existing Laravel/Blade features, the user's files, and data. Work on one explicitly approved development task at a time. Do not quietly expand the scope or rebuild the application.
3. Do not run destructive database operations, migrations, imports, seeders, rollback, schema changes, or production operations without explicit authorization for the target and operation. Verify local environment, host, database, existing schema/data, and backups before authorized writes. Never use reset/fresh/refresh/wipe as a repair shortcut.
4. Never print credentials, encryption keys, session contents, payment secrets, or real customer data. Never commit .env, credentials, database exports, customer uploads, logs, sessions, generated bootstrap manifests, compiled views, vendor, or node_modules. Ignore rules do not sanitize old history.
5. Do not contact production databases, payment providers, real mail services, or expose a local server publicly without explicit authorization. Sandbox mode is not permission to execute a payment.
6. Test every applicable implementation change. Use PHP 8.4 for this Laravel 13 project. Prefer targeted syntax/static checks, then approved runtime and integration tests. Distinguish passing static checks, historical evidence in another workspace, actual current-workspace runtime evidence, and untested behavior. Do not invent completion percentages or test outcomes.
7. Preserve middleware, CSRF, authorization, TLS, Composer platform/security checks, and validation. Do not weaken protections to make code run. Existing critical authentication/payment defects must remain visible as blockers until repaired and verified.
8. Record important architecture, schema, security, and business decisions in ENGINEERING_STATE.md. Update ENGINEERING_STATE.md, PRODUCTION_ROADMAP.md and CHATGPT_PROJECT_HANDOFF.md after every development prompt that authorizes file changes and every completed milestone. Keep the handoff's observed Git/publication status, remaining work, evidence limits and exact next task current; inspect Git rather than inventing a document's own future commit hash. Review code and corresponding documentation together. Strictly read-only tasks remain subject to instruction 9.
9. For strictly read-only tasks, do not change documentation or other files; propose documentation updates in the report instead.
10. Never mark a stage complete without supporting evidence, dates, workspace context, limitations, and a commit reference where available. Unfinished or blocked work stays explicitly unfinished. The handoff must always show the last verified result and one exact next task.
11. Commit/push only when the current user or established task authorization permits it and applicable security/review checks pass. Otherwise leave changes reviewable and request the required approval. Stage exact intended files, inspect the staged diff, scan for secrets/data, and run git diff --cached --check. Never force-push or import the legacy sensitive Git history.
12. Keep local test servers bound to 127.0.0.1 and stop them after testing unless the user requests otherwise. Inspect/backup existing runtime files: Laravel session garbage collection can delete expired files during browsing. Runtime artifacts must remain untracked.
13. End with a concise self-contained report: exact changed files, tests/results and their limits, commit/push status, blockers, and the smallest next action.
14. Prefer built-in framework capabilities where practical. If a custom development safeguard repeatedly blocks legitimate work because of its own defects, reconsider the approach with proportionate safeguards instead of continually expanding it. Preserve existing source, tests and evidence. Keep target, privilege, credential and task-approval boundaries; maintain stronger safeguards for production, real customer information and financial transactions.
15. The existing Samass Market UI is LOCKED. Do not redesign layouts, colors, typography, navigation, product cards, dashboards or branding without explicit owner authorization. Unavoidable functional form changes must preserve the existing visual design and receive Frontend and QA review.

## Permanent direct implementation and continuity workflow

Owner decision, 2026-11-27: Codex works directly with ZERO subagents by default.
This supersedes the previous automatic milestone-delegation rule. Use installed
UI skills when appropriate, reading their SKILL.md instructions before use;
approved design references remain the visual source of truth. Invoke specialists
only when the current owner explicitly requests or authorizes delegation. If
authorized, use at most three concurrent subagents, excluding the coordinator,
with no nested delegation. Configured roles are retained; availability does not
authorize invocation. Milestone approval covers its bounded implementation,
safe tests and ordinary in-scope fixes, not another milestone.

Before each delegation assign exact files, read/write scope, allowed operations,
test responsibilities and required evidence. Specialists read these project
instructions and their role file. No two agents edit the same file concurrently;
the coordinator owns shared configuration, manifests/locks, common routes/Kernel/
bootstrap and permanent handoff records. Security review is read-only and QA is
independent; shared-file changes and document drafts integrate serially through
the coordinator. Specialists do not change their own authority or spawn children.

Collect every delegated result, inspect source/diffs and reconcile contradictions.
Correct ordinary failures inside the approved milestone without repeatedly asking
for permission already given. Ask for specific human approval for destructive
database changes, SQL execution outside approved operations, financial/provider
operations, production access, deployments/public exposure, major architecture or
business decisions, and commits/pushes not already authorized. Prepare a concrete
reviewable proposal and preservation/recovery plan before such approval requests.
Never bypass host permissions or security controls to finish a milestone.

After every completed implementation milestone, update only affected permanent
Markdown records: ENGINEERING_STATE.md (implementation, verified tests, incomplete
features, blockers and preservation), PRODUCTION_ROADMAP.md (completed/upcoming
milestones and launch blockers), and CHATGPT_PROJECT_HANDOFF.md (continuation).
Update relevant design reviews and asset inventories only when designs/assets
change. Keep records concise, factual and current; preserve historical evidence.
Do not repeat completed investigations or label untested features PASS.

Before closing a major task, ensure the handoff can stand alone in a new chat:

- Distinguish working functionality, sample-data visual fixtures, backend-unconnected
  presentation and security-disabled features; visual evidence is not authenticated
  functionality or operational acceptance.
- Record approved designs and exact reference paths, owner decisions, existing
  database/catalogue state and what must not change. Date historical evidence;
  do not imply a fresh database/runtime check when none ran.
- Inspect and record Git branch, actual HEAD, pending/staged changes and publication
  status. Do not invent a future commit or publish without owner authorization.
- State verified results and their limits, incomplete work, blockers and one exact
  next development task. Preserve a paused goal until the owner resumes it.

Wait for any explicitly authorized specialists to finish, clean up owned test
processes as authorized, and return one consolidated report. Read-only subagent tasks make no
file changes: they return findings for the coordinator's authorized documentation
update. File ownership and read-only instructions are coordination rules, not
independent OS sandboxes; subagents inherit the host's actual permissions.

Use canonical C:\Users\Nana Kwadwo\Documents\Marketplace explicitly for commands;
the original marketsamassgroup folder is a preserved backup. Project configuration
is loaded only in the appropriate trusted workspace/session. Verify its loading
before claiming automatic role availability; see AGENT_TEAM.md for activation.

## Resuming in Codex or ChatGPT

The current source, engineering state, production roadmap and ChatGPT project handoff are the source of truth. A new session or different ChatGPT account must be able to resume without previous chat history. Read the handoff, then reconcile it with actual Git/source state and the detailed records; newer verified repository facts take precedence over older supplied handoffs. Preserve unexpected work and ask for missing facts when necessary. Access to the private repository does not transfer local credentials, native test evidence, configured agent availability or operation-specific approval. Never paste private secrets or historic sensitive Git history into a handoff. Read-only inspection is allowed; publication, new features, database writes, authentication/payment changes, and installations require scope-specific authorization.
