# Moodle™ Marketplace listings: AI Transparency 1.0.0

Three listings, one per plugin. The long descriptions use the same chapters as the full tutorial video and the docs, so a reader can jump from the listing to the matching video chapter or docs section.

Links used in all three listings:

- **Source code:** https://github.com/lmshostingservices/moodle-ai-transparency
- **Issue tracker:** https://github.com/lmshostingservices/moodle-ai-transparency/issues
- **Documentation:** https://github.com/lmshostingservices/moodle-ai-transparency/blob/main/docs/README.md (replace with the lms-labs.com docs page once it is live)
- **Website:** https://lms-labs.com

The source and tracker links work for reviewers only once the repository is public.

---

## 1. local_aitransparency

**Name:** AI Transparency for Moodle™

**Component:** local_aitransparency · **Release:** 1.0.0 (2026112602) · **Maturity:** Stable · **Supports:** Moodle™ 4.5 to 5.3

**Short description**

Two-way AI transparency for every assessment. Teachers state the AI rules and their own AI use, students declare theirs in a structured record, and an anonymous poll gives students a say. No AI inside and no AI credits.

**Long description**

AI Transparency makes AI use clear on both sides of every assessment. It is built on the University of Canberra GenAI for Students guide and works with any AI tool your students use.

*1. Welcome.* Teachers say what AI use is allowed and how they used AI themselves. Students say how they used it. Everyone gets an anonymous say. Every check is a fixed rule that runs inside your own Moodle™: no AI calls, no AI credits and no data leaving your site.

*2. Install and set up.* Install this plugin first, then the two companion plugins for assignments and quizzes. Choose a default AI level and add links to your student guide and integrity policy.

*3. Check AI statements.* One course page lists every assessment with a status: Stated, Missing, Unclear, Conflict or No teacher disclosure. Suggestions are ready to accept one by one, or all at once with Accept all. Set levels and disclosures inline, apply one to every assessment, and undo the last change in one click.

*4. AI-smart check.* Reads each assessment against nine design ideas that make students learn more with AI around: purpose, clear AI rules, process evidence, critique of AI output, real-world context, reflection, checked sources, explaining your work, and building AI skills. Add the suggested student-facing wording for one idea, a whole assessment, or every assessment in the course.

*5. What students see.* An "AI in this assessment" card on every assessment: the AI level (Permitted, Guided or Restricted), allowed and not-allowed uses, and the teacher's own AI use in plain sentences. Works on phones.

*6. The AI use record.* With the assignment companion, students declare each AI use at submission: tool (40+ built in, including ChatGPT, Claude, Gemini, Copilot, Grok and Grammarly), stage, purpose, extent, where, cited and how checked.

*7. Reviewing declarations.* One page per assessment shows who declared, who used no AI and whose use falls outside the rules, with Learning Validation Conversation prompts, APA references and CSV export. Separate groups are respected.

*8. Student voice.* An anonymous four-question poll on each assessment. Results show only after a minimum number of responses. Teachers reply with "You said, we did", and students see the reply on the card.

*9. Quizzes.* With the quiz companion, students see the AI rules and tick a pledge before each attempt, also in the Moodle™ app.

*10. Settings.* Site settings for the default level, required levels, covered activity types, display mode, poll defaults, a nightly check and your own AI tool list. Six capabilities with sensible defaults.

*11. Wrap-up.* Full Privacy API support, backup and restore, clean uninstall, Moodle Design System styling and dark mode.

**Requirements:** Moodle™ 4.5 LTS to 5.3, PHP 8.1+, PostgreSQL, MariaDB or MySQL. No outside services or subscriptions.

**Companion plugins:** assignsubmission_aideclaration (assignment declarations), quizaccess_aideclaration (quiz pledge and declarations).

**Privacy:** stores declarations, AI use records, teacher replies and anonymous poll answers in your Moodle™ database. Nothing is sent outside your site. Declarations are covered by privacy export and delete. Poll answers have no user id.

**Screenshots** (in `docs/marketplace/local_aitransparency/`)

1. `01-check_before.jpg`: Check AI statements: every assessment on one page
2. `02-check_after.jpg`: Accept all suggestions, with one-click undo
3. `03-smart_check.jpg`: AI-smart check: nine design ideas, ticks and crosses
4. `04-student_card.jpg`: What students see: the AI in this assessment card
5. `05-declarations.jpg`: Reviewing declarations: who used AI, and how
6. `06-poll_results.jpg`: Student voice: anonymous poll and "You said, we did"

---

## 2. assignsubmission_aideclaration

**Name:** AI use declaration for assignments

**Component:** assignsubmission_aideclaration · **Release:** 1.0.0 (2026112600) · **Maturity:** Stable · **Supports:** Moodle™ 4.5 to 5.3 · **Requires:** local_aitransparency 1.0.0

**Short description**

Students declare their AI use when they submit an assignment, with a short structured record per tool instead of a blank comment box. Part of AI Transparency for Moodle™. No AI inside.

**Long description**

*1. Welcome.* An assignment submission plugin that adds a structured AI use declaration to every submission. It is the student side of AI Transparency for Moodle™.

*2. Install and set up.* Install local_aitransparency first, then this plugin. Turn on "AI use declaration" in an assignment's submission types.

*5. What students see.* Before they start, students see the assignment's AI rules on the AI card.

*6. The AI use record.* At submission, students confirm they used no AI or add one record for each tool: tool, stage of work, what it was used for, how much, where in the work, whether it was cited, how they checked it, and evidence such as a chat link or prompt log. Records outside the rules are flagged before submission so students can explain them.

*7. Reviewing declarations.* Markers see each declaration in the grading table and on the AI declarations page, with Learning Validation Conversation prompts and APA references. "Download all submissions" includes an AI declaration PDF in each student's folder for moderation and audit.

*11. Wrap-up.* Privacy export and delete, backup and restore with the assignment, and Moodle Design System styling.

**Requirements:** Moodle™ 4.5 LTS to 5.3 and local_aitransparency 1.0.0.

**Privacy:** declarations are stored in local_aitransparency's tables and covered by its privacy provider. Nothing leaves your site.

**Screenshots** (in `docs/marketplace/assignsubmission_aideclaration/`)

1. `01-record_form.jpg`: The AI use record at submission
2. `02-record_form2.jpg`: One record per AI tool: stage, purpose, extent, where, checked
3. `03-grading.jpg`: The AI use declaration column in the grading table
4. `04-declaration_detail.jpg`: A full declaration with references and conversation prompts
5. `05-declarations.jpg`: Every student's declaration on one page
6. `06-student_card.jpg`: The rules students see before they start

---

## 3. quizaccess_aideclaration

**Name:** AI rules and pledge for quizzes

**Component:** quizaccess_aideclaration · **Release:** 1.0.0 (2026112600) · **Maturity:** Stable · **Supports:** Moodle™ 4.5 to 5.3 · **Requires:** local_aitransparency 1.0.0

**Short description**

Shows a quiz's AI rules before every attempt and asks students to pledge to follow them, in the browser and the Moodle™ app. Part of AI Transparency for Moodle™. No AI inside.

**Long description**

*1. Welcome.* A quiz access rule that brings AI Transparency to quizzes.

*2. Install and set up.* Install local_aitransparency first, then this plugin. The rule applies to every quiz that has an AI level. Site administrators can switch it off in the plugin settings.

*9. Quizzes.* Before each attempt, students see the quiz's AI level and allowed and not-allowed uses, and tick "I will only use GenAI in the ways allowed above" to start. The pledge also appears in the Moodle™ app's Start attempt form. When the quiz asks for a declaration, students declare their AI use after the attempt with the same structured record as assignments, and teachers review it on the AI declarations page.

*10. Settings.* One site setting to turn the rule on or off. Quiz AI levels are set on the course AI page or in the quiz settings.

**Requirements:** Moodle™ 4.5 LTS to 5.3 and local_aitransparency 1.0.0.

**Privacy:** the rule stores nothing itself (null provider). Quiz declarations are stored and covered by local_aitransparency.

**Screenshots** (in `docs/marketplace/quizaccess_aideclaration/`)

1. `01-quiz_pledge.jpg`: The AI rules and pledge before each attempt
2. `02-quiz_declarations.jpg`: Quiz declarations on one page
3. `03-activity_settings.jpg`: AI settings on the quiz
4. `04-check_before.jpg`: Quizzes appear on the course AI page

---

Moodle™ is a registered trademark of Moodle Pty Ltd. LMS Labs (LMS Hosting Services) is not affiliated with or endorsed by Moodle Pty Ltd.
