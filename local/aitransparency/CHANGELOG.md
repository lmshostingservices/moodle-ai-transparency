# Changelog

## 1.0.1 - 2026-12-05

- First release on the LMS Labs store. Release packaging only: changelog headings now use the store's format. No functional changes.
- Tested on Moodle 4.5, 5.2 and 5.3. Nothing to do after upgrading.

## 1.0.0 - 2026-11-27

- Release pipeline checks: no PARAM_RAW left. Admin tool lists use PARAM_TEXT, extra tool names and vendors are cleaned, and undo batch ids use PARAM_ALPHANUMEXT.
- First stable release. Includes the 0.3.1 go-live fixes and the 0.3.2 design and responsible AI audit. Release-tested on Moodle 4.5, 5.2 and 5.3.

## 0.3.2 - 2026-11-26

- Moodle Design System styling now also covers the plugin's own fields on core Moodle forms: activity settings, the assignment AI declaration and the quiz pledge (MDS field, checkbox and radio styles, focus halo, dark mode, reduced motion).
- AI-smart check: "Restore" is now an MDS ghost button instead of a Bootstrap link button.
- Added: responsible AI (EU AI Act) notes in `docs/eu-ai-act.md`. The plugin makes no AI calls, so it is not an AI system under the Act; a new PHPUnit guard fails the build if an AI or outbound HTTP call is ever added without review.

## 0.3.1 - 2026-11-26

- The AI declarations page and its CSV export now respect separate groups: a tutor sees only students in their own groups.
- The AI declarations page loads all declarations in two queries instead of two per student (faster on large courses).
- The CSV export uses the site's user identity fields instead of always including email.
- Teachers can open the AI declarations page from assignments too (card link and activity More menu).
- No PHP warning when an assessment is created by a script or web service without a marking mode.
- Behat scenarios for declaring AI use, group visibility and the quiz pledge.

## 0.3.0 - 2026-11-24

- Backup, restore and duplicate of all plugin data.
- PDF export of a declaration, used by "Download all submissions".
- Quiz support through `quizaccess_aideclaration`.
- Full Moodle Design System styling, light and dark mode.
- Privacy export and delete tested; Moodle coding style clean for 4.5 and 5.x.

## 0.2.0 - AI-smart assessment check with Add one, Add all and undo.

## 0.1.0 - First release: check AI statements, Accept all, AI card, student declarations and anonymous poll.
