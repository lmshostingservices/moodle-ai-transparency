# AI Transparency for Moodle™

Two-way AI transparency for Moodle assessments, based on the University of Canberra "GenAI for Students" guidance. Teachers tell students how AI may be used and how the teacher used it. Students tell teachers how they used AI with a structured AI use record, and give anonymous feedback that teachers answer with "You said, we did".

This repository holds three plugins. Each folder is laid out where it installs in Moodle.

| Plugin | Folder | Release | What it does |
|---|---|---|---|
| `local_aitransparency` | `local/aitransparency` | 1.0.0 | Core: AI levels, course AI statement check with Accept all, AI-smart assessment check, AI card, anonymous poll, declarations page, PDF export, backup and privacy |
| `assignsubmission_aideclaration` | `mod/assign/submission/aideclaration` | 1.0.0 | AI use record on assignment submissions, with PDFs in "Download all submissions" |
| `quizaccess_aideclaration` | `mod/quiz/accessrule/aideclaration` | 1.0.0 | AI rules and pledge before each quiz attempt (also in the Moodle app) |

Install `local_aitransparency` first, then the companions. See each plugin's README and CHANGELOG.

## No AI inside

None of the three plugins calls an AI service, the Moodle AI subsystem, an LMS Labs server or any other outside service. Every check is rule-based (fixed patterns written by people), so there are no API keys, no AI credits and no Bring Your Own API Key option to buy. `local/aitransparency/tests/no_ai_calls_test.php` keeps this true. See [docs/eu-ai-act.md](docs/eu-ai-act.md) for what this means under the EU AI Act.

## Supported

Moodle 4.5 LTS to 5.3, PHP 8.1+. Tested on 4.5, 5.2 and 5.3 with PostgreSQL, and on 4.5 and 5.2 with MariaDB 10.11.

## Development

- PHPUnit tests live in each plugin's `tests/` folder.
- Code style: `phpcs --standard=moodle` (moodle-cs), clean for branches 405 and 503.
- Styling follows the Moodle Design System (`@moodlehq/design-system` 5.5.0) with the LMS Labs premium layer, scoped to `.local-aitransparency` and to the plugins' own fields on core Moodle forms (`aitp_*`, `aidecl_*`).

## Documentation and support

- **Docs:** [docs/README.md](docs/README.md), in the same 11 chapters as the full tutorial video. A visual version is in [docs/index.html](docs/index.html).
- **Issues:** [GitHub Issues](https://github.com/lmshostingservices/moodle-ai-transparency/issues). Use the bug report or feature request form.
- **Marketplace listing copy and screenshots:** [docs/marketplace-listing.md](docs/marketplace-listing.md) and [docs/marketplace](docs/marketplace).
- **Release notes:** [docs/release-notes-1.0.0.md](docs/release-notes-1.0.0.md).

## Licence

GNU GPL v3 or later. LMS Labs by LMS Hosting Services.

Moodle™ is a registered trademark of Moodle Pty Ltd.
