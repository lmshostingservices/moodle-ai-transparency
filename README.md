# AI Transparency for Moodle™

Two-way AI transparency for Moodle assessments, based on the University of Canberra "GenAI for Students" guidance. Teachers tell students how AI may be used and how the teacher used it. Students tell teachers how they used AI with a structured AI use record, and give anonymous feedback that teachers answer with "You said, we did".

This repository holds three plugins. Each folder is laid out where it installs in Moodle.

| Plugin | Folder | Release | What it does |
|---|---|---|---|
| `local_aitransparency` | `local/aitransparency` | 0.3.0 | Core: AI levels, course AI statement check with Accept all, AI-smart assessment check, AI card, anonymous poll, declarations page, PDF export, backup and privacy |
| `assignsubmission_aideclaration` | `mod/assign/submission/aideclaration` | 0.2.0 | AI use record on assignment submissions, with PDFs in "Download all submissions" |
| `quizaccess_aideclaration` | `mod/quiz/accessrule/aideclaration` | 0.1.0 | AI rules and pledge before each quiz attempt (also in the Moodle app) |

Install `local_aitransparency` first, then the companions. See each plugin's README and CHANGELOG.

## Supported

Moodle 4.5 LTS to 5.3, PHP 8.1+. Tested on 4.5, 5.2 and 5.3 with PostgreSQL, and on 4.5 and 5.2 with MariaDB 10.11.

## Development

- PHPUnit tests live in each plugin's `tests/` folder.
- Code style: `phpcs --standard=moodle` (moodle-cs), clean for branches 405 and 503.
- Styling follows the Moodle Design System (`@moodlehq/design-system` 5.5.0) with the LMS Labs premium layer, scoped to `.local-aitransparency`.

## Licence

GNU GPL v3 or later. LMS Labs by LMS Hosting Services.

Moodle™ is a registered trademark of Moodle Pty Ltd.
