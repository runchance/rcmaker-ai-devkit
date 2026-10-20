# rcmaker Project Instructions

Before changing this project, read and follow `AGENTS.md` and `.agents/skills/rcmaker-development/SKILL.md`. Then open the task-specific references selected by the Skill and the corresponding framework documentation in `.agents/doc/`.

The framework reuse rules are mandatory: do not duplicate existing rcmaker components, and keep Windows development code compatible with the configured Linux multi-process production environment.

Read the project's `./PROJECT_CONTEXT.md` before starting or resuming work. Create it for substantive development if absent and update it at milestones and before final responses or handoffs, following the Skill's `references/project-context.md`. Keep this shared file at the project root; preserve project-specific contents and never store secrets or raw conversations.

Use PHP only for project tests and diagnostic scripts; never Python/py/pytest. Database adapter startup is framework-owned: configure bootstrap instead of calling `Medoo::start()` / `Think::start()` / `Laravel::start()` or aliases in application code.
