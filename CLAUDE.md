# rcmaker Project Instructions

@AGENTS.md
@.agents/skills/rcmaker-development/SKILL.md

Treat the imported files as mandatory project instructions. Before implementation, read the task-specific Skill references and corresponding `.agents/doc/` pages they identify. Do not replace an existing rcmaker capability with native PHP or another package.

Read the project's `./PROJECT_CONTEXT.md` before starting or resuming work. Create it for substantive development if absent and update it at milestones and before final responses or handoffs, following the Skill's `references/project-context.md`. Keep this shared file at the project root; preserve project-specific contents and never store secrets or raw conversations.

Use PHP only for project tests and diagnostic scripts; never Python/py/pytest. Database adapter startup is framework-owned: configure bootstrap instead of calling `Medoo::start()` / `Think::start()` / `Laravel::start()` or aliases in application code.
