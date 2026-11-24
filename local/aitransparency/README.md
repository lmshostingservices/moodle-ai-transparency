# AI Transparency (local_aitransparency)

Two-way AI transparency for Moodle assessments, based on the University of Canberra "GenAI for Students" guidance.

- **Teachers tell students** the AI level for each assessment (Permitted, Guided or Restricted), which uses are allowed, and how the teacher used AI to build the task, feedback and marking.
- **Students tell teachers** how they used AI, using a structured AI use record (tool, stage, purpose, extent, where, cited, how checked, evidence). See the companion plugin `assignsubmission_aideclaration`.
- **Students have a say** through an anonymous poll on each assessment. Teachers reply with "You said, we did".

## Features

- **Check AI statements** (Course > More): scans every assessment's description and instructions, flags Missing, Unclear, Conflict and No teacher disclosure, and offers a suggestion for each. Use Accept, Reject or **Accept all**. Every change can be undone in one click.
- Inline level and disclosure dropdowns, templates (No AI used, AI-assisted instructions, exemplar, questions, feedback) and "apply to all" on the same page.
- An **AI in this assessment** card on each assessment page with allowed and not-allowed uses, the teacher's AI use in plain sentences, and a link to the guide.
- Optional written statement added to the activity description, between markers, so it can be updated or removed cleanly.
- 40+ AI tools built in (ChatGPT, Claude, Gemini, Copilot, Microsoft 365 Copilot, Grok, Meta AI, DeepSeek, Mistral, Perplexity, NotebookLM, Grammarly, QuillBot, Studiosity, Firefly, Midjourney, GitHub Copilot, Cursor and more). Admins can add or hide tools.
- **AI-smart assessment check**: analyses each assessment's instructions against design criteria that make students learn more with AI instead of banning it or inviting them to outsource the task. It shows a green tick or red cross for each: explains why the task matters, says clearly how AI may be used, asks for process evidence, asks students to check and critique AI output, connects to personal or local context, includes reflection, requires checked and referenced sources, has students explain their work (UC Learning Validation Conversation) and, where AI is allowed, builds AI skills on purpose. Each cross comes with student-facing wording matched to the AI level. Teachers can Add one, hide one, Add all for an assessment, or "Make every assessment AI-smart" for the whole course, with one-click undo. Criteria draw on the UC GenAI for Students guide, the AI Assessment Scale (Perkins et al., 2024), TEQSA's "Assessment reform for the age of artificial intelligence" (2023) and UNESCO's AI competency framework for students (2024).
- Nightly scan task (optional), privacy provider, and clean-up when an activity is deleted.
- Backup, restore and duplicate keep each assessment's AI settings and "You said, we did" replies, and (with user data) student declarations and poll responses.
- Built with the Moodle Design System (buttons, badges, alerts, radio, checkbox and choicebox), Noto Sans and Boost light and dark mode.

## Companion plugins

- `assignsubmission_aideclaration`: the AI use record on assignment submissions, with a PDF of each declaration in "Download all submissions".
- `quizaccess_aideclaration`: shows the AI rules and a pledge before each quiz attempt (also in the Moodle app), and asks for a declaration afterwards.

## Requirements

Moodle 4.5 LTS to 5.3. PHP 8.1+. PostgreSQL, MariaDB or MySQL. No outside services: nothing is sent outside your site.

## Install

1. Install `local_aitransparency` first (Site administration > Plugins > Install plugins, or unzip into `local/aitransparency`).
2. Install the companions into `mod/assign/submission/aideclaration` and `mod/quiz/accessrule/aideclaration` if you want declarations on assignments and quizzes.
3. Visit Site administration > Notifications.
4. Configure at Site administration > Plugins > Local plugins > AI transparency.

## Capabilities

`local/aitransparency:configure`, `:scancourse`, `:viewdeclarations`, `:declare`, `:answerpoll`, `:viewpollresults`.

## Privacy

Declarations are personal data and are covered by the Privacy API (export and delete). Poll answers are stored without a user id and with the date rounded to the day. A separate table records only that a student voted, so each student can vote once. Results show only after a minimum number of responses (default 5).

## Tested on

Moodle 4.5, 5.2 and 5.3 on PostgreSQL, and 4.5 and 5.2 on MariaDB 10.11.

## Third-party code

Moodle Design System CSS (GPL v3) and Noto Sans fonts (SIL OFL 1.1). See `thirdpartylibs.xml`.

## Licence

GNU GPL v3 or later. See `LICENSE`.

Moodle™ is a registered trademark of Moodle Pty Ltd.
