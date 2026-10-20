# rcmaker Repository Instructions

Before generating or changing production code, read `AGENTS.md` and `.agents/skills/rcmaker-development/SKILL.md`. Follow the task-specific references selected by the Skill and consult the matching local framework documentation under `.agents/doc/`.

Read the project's `./PROJECT_CONTEXT.md` before starting or resuming work. Create it for substantive development if absent and update it at milestones and before final responses or handoffs, following the Skill's `references/project-context.md`. Keep this shared file at the project root; preserve project-specific contents and never store secrets or raw conversations.

Existing rcmaker capabilities are mandatory. Do not replace them with native PHP implementations or overlapping packages. Preserve the Skill's Validator, AutoForm -> SDB -> complex SQL only DB, framework `curl()`, multi-application, process group, static preload and Windows-development-to-Linux-production compatibility rules.

Project tests and diagnostic scripts must use PHP only, never Python/py/pytest or a non-PHP test runner. Native-client test exceptions mean native PHP clients only. Database adapter startup belongs to framework bootstrap configuration: never call `Medoo::start()` / `Think::start()` / `Laravel::start()` or aliased equivalents from application code, including models and application bootstraps.
