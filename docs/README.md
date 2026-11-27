# AI Transparency for Moodle™: documentation

Version 1.0.0. The chapters follow the full tutorial video. A visual version of this guide with enlargeable screenshots is in `docs/site/index.html`.

<img src="img/lmslabs-logo.png" width="240" alt="LMS Labs by LMS Hosting Services" />

## Chapters

1.  [Welcome](#1-welcome) (0:00)
2.  [Install and set up](#2-install-and-set-up) (0:50)
3.  [Check AI statements](#3-check-ai-statements) (1:27)
4.  [AI-smart check](#4-ai-smart-check) (2:30)
5.  [What students see](#5-what-students-see) (3:22)
6.  [The AI use record](#6-the-ai-use-record) (3:54)
7.  [Reviewing declarations](#7-reviewing-declarations) (4:41)
8.  [Student voice](#8-student-voice) (5:22)
9.  [Quizzes](#9-quizzes) (5:53)
10. [Settings](#10-settings) (6:19)
11. [Wrap-up](#11-wrap-up) (6:41)

## 1. Welcome

**Video chapter 0:00**

AI Transparency for Moodle™ makes AI use clear on both sides of every assessment. Teachers say what AI use is allowed and how they used AI themselves. Students say how they used it, in a short structured record instead of a blank comment box. Students also get an anonymous say, and teachers reply with "You said, we did".

### Teachers say it

An AI level for every assessment (Permitted, Guided or Restricted), the allowed and not-allowed uses, and the teacher's own AI use in plain sentences.

### Students say it

A structured AI use record at submission: tool, stage of work, purpose, how much, where, cited or not, and how it was checked.

### Everyone gets a say

An anonymous poll on each assessment. Teachers answer in the open, so students see their feedback acted on.

### No AI inside. No AI credits. No ChatGPT.

Every check is a fixed rule written by people and runs entirely inside your own Moodle™. Nothing is sent to an AI service, to LMS Labs or anywhere else. There is nothing to subscribe to and no student data leaves your site. The plugins help you be open about AI that people use elsewhere. They are not an AI system themselves, so they bring no EU AI Act provider duties.

### Three plugins

| Plugin                           | What it adds                                                                                        | Folder                                |
|----------------------------------|-----------------------------------------------------------------------------------------------------|---------------------------------------|
| `local_aitransparency`           | The core: course AI page, AI-smart check, AI card, declarations page, PDF, poll, backup and privacy | `local/aitransparency`                |
| `assignsubmission_aideclaration` | The AI use record on assignment submissions, and PDFs in Download all submissions                   | `mod/assign/submission/aideclaration` |
| `quizaccess_aideclaration`       | AI rules and a pledge before each quiz attempt (also in the Moodle™ app)                            | `mod/quiz/accessrule/aideclaration`   |

## 2. Install and set up

**Video chapter 0:50**

Works with Moodle™ 4.5 LTS, 5.0, 5.1, 5.2 and 5.3, PHP 8.1 or later, on PostgreSQL, MariaDB or MySQL. No Composer, no build step and no outside services.

1.  **Install the core plugin first.** Go to Site administration \> Plugins \> Install plugins and upload `local_aitransparency_v1.0.0.zip`. Then install `assignsubmission_aideclaration_v1.0.0.zip` and `quizaccess_aideclaration_v1.0.0.zip`. Both need the core plugin.
2.  **Upgrade the database.** Moodle™ shows the three plugins on the Notifications page. Select Upgrade Moodle database now.
3.  **Purge all caches.** Site administration \> Development \> Purge caches \> Purge all caches. This makes every browser pick up the plugin's styles straight away.
4.  **Choose your institution profile.** Open Site administration \> Plugins \> Local plugins \> AI transparency. Set the default AI level, which assessment types are covered, and links to your student guide and academic integrity policy.
5.  **Tell your teachers.** Each course now has an AI transparency page under More. That is where they start.

<img src="img/site_settings.jpg" width="800" alt="Site settings: Site administration &gt; Plugins &gt; Local plugins &gt; AI transparency." />

*Site settings. Site administration \> Plugins \> Local plugins \> AI transparency.*

## 3. Check AI statements

**Video chapter 1:27**

Open a course, then More \> AI transparency. The page reads every assessment's description and instructions and gives each one a status. Suggestions are ready for every assessment that needs one.

<img src="img/check_before.jpg" width="800" alt="Course AI page: Every assessment in the course on one page, with a status for each and suggestions ready to accept." />

*Course AI page. Every assessment in the course on one page, with a status for each and suggestions ready to accept.*

| Status                    | What it means                                                                                                       | What to do                                     |
|---------------------------|---------------------------------------------------------------------------------------------------------------------|------------------------------------------------|
| **Stated**                | Level set, disclosure complete.                                                                                     | Nothing.                                       |
| **Missing**               | No AI level and no AI wording.                                                                                      | Accept the suggested level, or pick one.       |
| **Unclear**               | Mentions AI but states no level.                                                                                    | Read the quoted sentence, then choose a level. |
| **Conflict**              | The instructions and the setting disagree, for example "Do not use any AI tools" and "You may use AI to summarise". | Fix the wording or the level so they match.    |
| **No teacher disclosure** | Level set, but your own AI use is not stated yet.                                                                   | Pick a disclosure, such as "No AI used".       |

<img src="img/check_table.jpg" width="800" alt="Inline level and disclosure: Set the student AI level and your own AI disclosure for each assessment without opening its settings." />

*Inline level and disclosure. Set the student AI level and your own AI disclosure for each assessment without opening its settings.*

### Accept all, then undo if you need to

Accept suggestions one at a time, or select Accept all suggestions to apply every safe one at once. Suggestions that need your judgement, such as conflicts, are skipped and stay on the list. Apply to all sets one level or one disclosure for every assessment. Every change is logged, and Undo puts the last change back in one click.

<img src="img/check_after.jpg" width="800" alt="After Accept all: Suggestions are applied in one click. The amber bar keeps the last change, so Undo puts everything back." />

*After Accept all. Suggestions are applied in one click. The amber bar keeps the last change, so Undo puts everything back.*

**Tip.** Turn on the nightly check in site settings and the page stays up to date as teachers add new assessments.

## 4. AI-smart check

**Video chapter 2:30**

Banning AI rarely works, and an assessment that AI can complete in one prompt teaches little. The AI-smart check reads each assessment against nine design ideas that make students learn more when AI is around. Open it from the AI-smart column on the course page, or from Improve on the AI card.

<img src="img/smart_check.jpg" width="800" alt="AI-smart check: A score for the task, then a tick or cross for each design idea, with wording you can add in one click." />

*AI-smart check. A score for the task, then a tick or cross for each design idea, with wording you can add in one click.*

| Design idea                                                 | Why it helps                                                     |
|-------------------------------------------------------------|------------------------------------------------------------------|
| Explains why the task matters                               | Students who know the purpose are less likely to outsource it.   |
| Says clearly how AI may be used                             | Removes guessing about what is allowed.                          |
| Asks for the working, not just the final product            | Drafts and process notes show learning that AI cannot fake.      |
| Asks students to check and critique AI output               | Builds judgement instead of copying.                             |
| Connects to personal, local or real-world context           | Workplace and placement detail is hard to generate.              |
| Includes reflection on learning and AI use                  | Students think about how they learned.                           |
| Requires checked, referenced sources                        | Catches invented references.                                     |
| Students explain their work in their own words              | A short Learning Validation Conversation confirms understanding. |
| Builds students' AI skills on purpose (where AI is allowed) | Turns AI use into a skill that is taught and assessed.           |

<img src="img/smart_criteria.jpg" width="800" alt="Suggested wording: Each cross comes with student-facing wording that matches the assessment&#39;s AI level. Add it, or mark it &quot;Not for this task&quot;." />

*Suggested wording. Each cross comes with student-facing wording that matches the assessment's AI level. Add it, or mark it "Not for this task".*

Select Add for one idea, Add all for the assessment, or Make every assessment AI-smart on the course page. The added wording sits in its own block in the description, so you can edit it, and Undo removes it cleanly. The ideas draw on the University of Canberra GenAI for Students guide, the AI Assessment Scale (Perkins et al., 2024), TEQSA's assessment reform guidance (2023) and UNESCO's AI competency framework for students (2024).

## 5. What students see

**Video chapter 3:22**

Every assessment with an AI level shows an **AI in this assessment** card at the top of the activity page. It tells students what is allowed, what is not, how their teacher used AI, and that they will declare their own use when they submit. It links to your student guide and integrity policy.

<img src="img/student_card.jpg" width="800" alt="AI in this assessment: Students see what AI use is allowed and not allowed, and how their teacher used AI, before they start." />

*AI in this assessment. Students see what AI use is allowed and not allowed, and how their teacher used AI, before they start.*

<img src="img/student_phone.jpg" width="800" alt="On a phone: The card stacks into one column on small screens." />

*On a phone. The card stacks into one column on small screens.*

The three levels follow the University of Canberra model, and you can rename them for your institution.

| Level              | In short                                                                          |
|--------------------|-----------------------------------------------------------------------------------|
| **Permitted use**  | AI may be used throughout, as long as it is declared and checked.                 |
| **Guided use**     | Only the listed uses, such as brainstorming or spelling checks.                   |
| **Restricted use** | No AI, apart from any tools the assessment names, such as Grammarly for spelling. |

<img src="img/teacher_card.jpg" width="800" alt="The card teachers see: Teachers see the same card as students, plus links to declarations, poll results and the AI-smart check." />

*The card teachers see. Teachers see the same card as students, plus links to declarations, poll results and the AI-smart check.*

## 6. The AI use record

**Video chapter 3:54**

When students submit an assignment, they either confirm they used no AI or add one short record for each AI tool. It takes about a minute, and it tells the marker far more than a free-text comment.

<img src="img/record_form.jpg" width="800" alt="Declaring AI use: At submission, students choose &quot;No AI&quot; or add a short AI use record for each tool they used." />

*Declaring AI use. At submission, students choose "No AI" or add a short AI use record for each tool they used.*

<img src="img/record_form2.jpg" width="800" alt="One AI use record: Tool, stage of work, what it was used for, how much, where in the work, whether it was cited, and how it was checked." />

*One AI use record. Tool, stage of work, what it was used for, how much, where in the work, whether it was cited, and how it was checked.*

| Field                | What students choose                                                                                                                                                                                                                 |
|----------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Tool                 | One of 40+ tools, including ChatGPT, Claude, Gemini, Microsoft Copilot, Grok, Meta AI, DeepSeek, Mistral, Perplexity, NotebookLM, Grammarly, QuillBot, Firefly, Midjourney, GitHub Copilot and Cursor. Admins can add or hide tools. |
| Stage of work        | Understanding the task, planning, finding information, drafting, revising and editing, language support, data or code, or images and media.                                                                                          |
| What it was used for | Each purpose is checked against the assessment's allowed uses.                                                                                                                                                                       |
| How much             | From "Learning only, nothing in my work" to "Included largely unchanged".                                                                                                                                                            |
| Where in the work    | A short note, such as "Email 2, first paragraph".                                                                                                                                                                                    |
| Cited and checked    | Whether the use is cited, and how the student checked the output.                                                                                                                                                                    |
| Evidence             | A link to the chat or transcript, or a pasted prompt log.                                                                                                                                                                            |

Students finish with what is fully their own work and two confirmations. If a record falls outside the rules, they see it before they submit and can explain why.

## 7. Reviewing declarations

**Video chapter 4:41**

Open AI declarations from the AI card or the activity's More menu. Tiles show how many students declared, how many used no AI and how many fall outside the rules. Separate groups are respected, so tutors see only their own students.

<img src="img/declarations.jpg" width="800" alt="AI declarations page: Every student in one list: who declared, who used no AI and whose use falls outside the rules." />

*AI declarations page. Every student in one list: who declared, who used no AI and whose use falls outside the rules.*

<img src="img/declaration_detail.jpg" width="800" alt="A full declaration: The acknowledgement statement, each AI use, APA references and Learning Validation Conversation prompts." />

*A full declaration. The acknowledgement statement, each AI use, APA references and Learning Validation Conversation prompts.*

- **Learning Validation Conversation prompts** suggest a question to ask about each AI use, so a short chat confirms the student understands their work.
- **Grading table.** The AI use declaration column shows each student's record next to their submission.
- **PDF in Download all submissions.** Each student's folder includes *AI declaration.pdf* for moderation and audit.
- **Export CSV.** One row per AI use, using your site's identity fields.

<img src="img/grading.jpg" width="800" alt="Grading table: The AI use declaration column sits beside each submission, so markers see it without opening anything." />

*Grading table. The AI use declaration column sits beside each submission, so markers see it without opening anything.*

## 8. Student voice

**Video chapter 5:22**

Each assessment can run a short anonymous poll: is the AI level right, how comfortable are students with how the teacher used AI, are the rules clear, and which uses should be allowed. Answers are stored without a user id. Results show only after 5 responses, so no one can be identified.

<img src="img/student_poll.jpg" width="800" alt="Have your say: An anonymous four-question poll on each assessment. Results show only after 5 responses." />

*Have your say. An anonymous four-question poll on each assessment. Results show only after 5 responses.*

<img src="img/poll_results.jpg" width="800" alt="Student voice results: Answers as bars and tiles, and a reply box for &quot;You said, we did&quot;." />

*Student voice results. Answers as bars and tiles, and a reply box for "You said, we did".*

Reply with "You said, we did": pick what changed (kept the rules, clarified them, changed the level, changed allowed uses, or will review next term) and add a short message. Students see the reply on the AI card.

<img src="img/student_response.jpg" width="800" alt="&quot;You said, we did&quot; on the card: Students see the teacher&#39;s reply right on the assessment." />

*"You said, we did" on the card. Students see the teacher's reply right on the assessment.*

## 9. Quizzes

**Video chapter 5:53**

With `quizaccess_aideclaration` installed, a quiz with an AI level shows its rules and a pledge before every attempt. Students tick "I will only use GenAI in the ways allowed above" to start. The pledge also appears in the Moodle™ app's Start attempt form. When the quiz asks for a declaration, students declare after the attempt using the same AI use record.

<img src="img/quiz_pledge.jpg" width="800" alt="Quiz pledge: Before each attempt, students see the quiz&#39;s AI rules and tick a pledge to follow them." />

*Quiz pledge. Before each attempt, students see the quiz's AI rules and tick a pledge to follow them.*

<img src="img/quiz_declarations.jpg" width="800" alt="Quiz declarations: Quiz declarations use the same page and records as assignments." />

*Quiz declarations. Quiz declarations use the same page and records as assignments.*

## 10. Settings

**Video chapter 6:19**

### Activity settings

Each assessment's settings have an AI transparency section: the student AI level, allowed uses, your AI disclosure, AI in marking and feedback, whether a declaration is required, whether evidence is required when AI output is in the work, and whether the student poll runs. The course page sets the same things for every assessment at once.

<img src="img/activity_settings.jpg" width="800" alt="Activity settings: The AI transparency section in each activity&#39;s settings." />

*Activity settings. The AI transparency section in each activity's settings.*

### Site settings

| Setting                          | What it changes                                                                                                    |
|----------------------------------|--------------------------------------------------------------------------------------------------------------------|
| Default level                    | The level suggested for assessments that state none.                                                               |
| Require a level on assessments   | Teachers cannot save an assessment without choosing an AI level.                                                   |
| Assessment types                 | Which activities get an AI level, appear on the course page and are checked (default: Assignment, Quiz, Workshop). |
| Show statement as                | The AI card only, or the card plus a written statement in the description for exports and printing.                |
| Student voice poll on by default | New assessments include the anonymous poll.                                                                        |
| Minimum responses                | Results stay hidden until this many students answer (default 5).                                                   |
| Nightly check                    | Checks every visible course each night and refreshes suggestions.                                                  |
| Extra AI tools                   | Add tools, one per line: key\|Name\|Vendor\|URL.                                                                   |
| Hidden built-in tools            | Hide built-in tools your institution does not allow.                                                               |
| Student guide and policy links   | Shown on every AI card.                                                                                            |

### Permissions

| Capability                              | Lets a user                                       | Given to                          |
|-----------------------------------------|---------------------------------------------------|-----------------------------------|
| `local/aitransparency:scancourse`       | Use the course AI transparency page               | Editing teacher, manager          |
| `local/aitransparency:configure`        | Set AI rules and disclose AI use on an assessment | Editing teacher, manager          |
| `local/aitransparency:viewdeclarations` | View student AI declarations                      | Teacher, editing teacher, manager |
| `local/aitransparency:viewpollresults`  | View poll results and reply                       | Teacher, editing teacher, manager |
| `local/aitransparency:declare`          | Declare AI use                                    | Student                           |
| `local/aitransparency:answerpoll`       | Answer the student voice poll                     | Student                           |

## 11. Wrap-up

**Video chapter 6:41**

That is AI Transparency: teachers say it, students say it, and everyone gets a say. Clear on both sides.

<img src="img/course_dark.jpg" width="800" alt="Dark mode: Every screen follows Moodle™ 5.x dark mode." />

*Dark mode. Every screen follows Moodle™ 5.x dark mode.*

### Privacy, backup and data

- **Privacy API.** Declarations, AI use records and teacher replies are covered by export and delete. Poll answers have no user id. A separate table records only that a student voted, so each student votes once.
- **Backup and restore.** Course backup, restore and activity duplicate keep each assessment's AI settings and replies, and, with user data, declarations and poll responses.
- **Clean removal.** Uninstalling leaves no tables, settings, capabilities or tasks behind.
- **Accessibility.** Built with Moodle Design System components, keyboard and screen-reader friendly, and checked with axe in light and dark mode.

### Questions

Does it detect AI-written work?

No. Detectors are unreliable and unfair to students. AI Transparency makes the rules clear and asks students to declare their use, so the conversation starts from honesty.

Does it use AI or need AI credits?

No. Every check is a fixed rule that runs in your own Moodle™. There are no AI calls and no credits.

Can we use our own AI levels instead of Permitted, Guided and Restricted?

Yes. Rename the levels and wording with Moodle™'s language customisation. The default profile follows the University of Canberra guide.

Does it work in the Moodle™ app?

The quiz pledge works in the app. Assignment declarations are made in the browser.

Will it change my assessment descriptions?

Only if you choose to. The AI card leaves descriptions untouched. Added AI-smart wording and written statements sit between markers, so they can be updated or removed cleanly.

Which Moodle™ versions are supported?

4.5 LTS to 5.3. The plugins are tested on 4.5 and 5.3 with PostgreSQL and MariaDB, and release-tested on 4.5, 5.2 and 5.3.

### Changelog

| Version | Date        | Changes                                                                                                                                                                                                    |
|---------|-------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| 1.0.0   | 26 Nov 2026 | First stable release of all three plugins. Group-aware declarations page, faster loading on large courses, CSV identity fields, Moodle Design System styling on the plugin's form fields, and Behat tests. |
| 0.3.0   | 24 Nov 2026 | Backup and restore, PDF in Download all submissions, quiz support and full Moodle Design System styling.                                                                                                   |
| 0.2.0   | 24 Nov 2026 | AI-smart assessment check.                                                                                                                                                                                 |
| 0.1.0   | 23 Nov 2026 | Course AI page with Accept all, AI card, student declarations and anonymous poll.                                                                                                                          |

Moodle™ is a registered trademark of Moodle Pty Ltd. LMS Labs is not affiliated with or endorsed by Moodle Pty Ltd.

