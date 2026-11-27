First stable release of AI Transparency for Moodle™: two-way AI transparency for assessments.

## Plugins

| Plugin | Release | Version | Install into |
|---|---|---|---|
| `local_aitransparency` | 1.0.0 | 2026112700 | `local/aitransparency` |
| `assignsubmission_aideclaration` | 1.0.0 | 2026112600 | `mod/assign/submission/aideclaration` |
| `quizaccess_aideclaration` | 1.0.0 | 2026112600 | `mod/quiz/accessrule/aideclaration` |

Install `local_aitransparency` first. The two companions depend on it.

## What it does

- **Teachers tell students** the AI level for each assessment, what AI use is allowed, and how the teacher used AI. A course check flags missing or unclear AI statements and has **Accept all**.
- **Students tell teachers** how they used AI with a structured AI use record on assignments and quizzes. A PDF of each declaration is included in "Download all submissions".
- **Students have a say** through an anonymous poll that teachers answer with "You said, we did".
- **AI-smart assessment check** helps teachers redesign tasks so students learn more with AI.

## Supported

Moodle 4.5 LTS to 5.3, PHP 8.1+, PostgreSQL, MariaDB and MySQL. No outside services: nothing leaves your site.

## Tested

The moodle-plugin-ci checks pass on Moodle 4.5 and 5.3 with both PostgreSQL and MariaDB. The plugins also passed a go-live test on 4.5, 5.2 and 5.3 covering install, upgrade, uninstall, PHPUnit, Behat, privacy, backup and restore, permissions, and the full student and teacher flows.

Moodle™ is a registered trademark of Moodle Pty Ltd.
