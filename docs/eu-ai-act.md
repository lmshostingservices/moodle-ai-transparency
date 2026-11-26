# AI Transparency for Moodle and the EU AI Act

Provider's technical analysis by LMS Labs (LMS Hosting Services), 26 November 2026. This is not legal advice. It covers `local_aitransparency` 0.3.2, `assignsubmission_aideclaration` 0.2.0 and `quizaccess_aideclaration` 0.1.0.

## 1. Short answer

The three plugins contain no AI. They do not call any AI model, the Moodle AI subsystem (`core_ai`), an LMS Labs server or any other outside service. Every check is a fixed rule written by people (regular expressions and lookup tables in `classes/scanner.php`, `classes/smart.php` and `classes/vocab.php`). So the plugins are **not an AI system** under Article 3(1) of Regulation (EU) 2024/1689, and LMS Labs has no provider duties under the Act for them.

What the plugins do is help a school or RTO be open about AI that people use elsewhere (ChatGPT, Claude, Copilot and so on). That supports the deployer's own AI literacy measures (Art 4) and a culture of disclosure. It does not make anyone "compliant".

## 2. Why it is not an AI system

Article 3(1) defines an AI system as a machine-based system that, among other things, *infers* from its input how to generate outputs such as predictions, content, recommendations or decisions. The Commission's guidelines on the AI system definition (C(2025) 924, 6 February 2025) say that systems that only follow rules defined solely by natural persons to execute operations automatically do not have this capacity to infer, and so are outside the definition.

| Feature | How it works (checked in code) | AI system? |
|---|---|---|
| Course AI statement check | Regex for AI terms and restrictive phrases, sentence by sentence (`scanner::detect`) | No: fixed human-written rules |
| AI-smart assessment check | 9 criteria, each a fixed regex; wording from lang strings (`smart::analyse`, `smart::wording`) | No |
| AI card, levels, templates | Lookup tables and lang strings (`vocab`) | No |
| Student AI use record, quiz pledge | Structured form; stored as entered | No |
| "Within the rules" badge on a declaration | Compares declared purposes with the teacher's allowed list | No: set comparison |
| Anonymous poll and "You said, we did" | Counts and teacher-written replies | No |
| PDF and CSV export | TCPDF and CSV writer | No |

`local/aitransparency/tests/no_ai_calls_test.php` fails the build if anyone adds an AI or outbound HTTP call (`curl`, `core_ai`, Guzzle, `local_aiconfig`, AI vendor or LMS Labs hosts). If that test ever has to change, redo this analysis first.

## 3. Classification table

| Use case | Classification | Reason |
|---|---|---|
| Whole product today | Out of scope (not an AI system) | No inference; rules defined by people (Art 3(1), guidelines C(2025) 924) |
| Annex III 3(b) evaluating learning outcomes | Not applicable | Nothing is graded or scored by the plugin; teachers grade as usual |
| Annex III 3(d) monitoring prohibited behaviour in tests | Not applicable | No detection of AI-written work, no proctoring. Declarations are the student's own words |
| Article 5 prohibited practices (e.g. emotion recognition) | Not applicable | None present |
| Article 50 transparency (AI interaction, synthetic content) | Not applicable | The plugin generates no content with AI. Suggested wording comes from fixed lang strings |

## 4. Dates (re-checked 26 November 2026)

The Digital Omnibus on AI (Regulation (EU) 2026/1744) entered into force on 27 July 2026 and moved the high-risk dates. None of these bind the plugins as they stand, but they matter if AI features are added.

| Duty | Applies from |
|---|---|
| Prohibitions; AI literacy (Art 4, now "take measures") | 2 February 2025 |
| General-purpose AI model duties | 2 August 2025 |
| Article 50 transparency | 2 August 2026 |
| Art 50(2) machine-readable marking for systems already on the market | 2 December 2026 |
| Annex III high-risk duties (includes education, point 3) | 2 December 2027 |
| Annex I (product safety) high-risk | 2 August 2028 |

## 5. What this means for each party

- **LMS Labs (provider of the plugins):** no AI Act duties for these plugins. Keep the "No AI inside" claim true (the guard test) and keep this note up to date.
- **The school or RTO (deployer of other AI tools):** the AI tools students and staff use are covered by their own providers and by the school's own duties, such as AI literacy (Art 4). These plugins help with that by recording who used which AI tool, for what and how it was checked.
- **GDPR:** still applies to declarations and poll data. All three plugins implement the Moodle privacy API (export and delete), the poll is anonymous, and the CSV export uses the site's identity fields.

## 6. If AI is ever added

Any of these would change the analysis and need this document, the EU AI Act skill checklist and the Bring Your Own API Key rules applied before release:

- Detecting AI-written work or "AI likelihood" scores: likely **high-risk** under Annex III 3(d) (monitoring prohibited behaviour during tests) and possibly 3(b). Needs the full human-oversight feature set (Art 14), logging (Art 12), instructions for use (Art 13) and conformity work before 2 December 2027.
- AI-written AI statements or feedback for students: Article 50 transparency, plus a learner notice.
- Any call through LMS Labs credits: must also offer Bring Your Own API Key (yearly Stripe licence, US$500 + GST per plugin per year) through AI Grader Central Config.

## 7. Sources

- Regulation (EU) 2024/1689, Article 3(1), Article 4, Article 5, Article 50, Annex III point 3. EUR-Lex.
- European Commission, Guidelines on the definition of an artificial intelligence system, C(2025) 924, 6 February 2025: https://ai-act-service-desk.ec.europa.eu/sites/default/files/2025-08/commission_guidelines_on_the_definition_of_an_artificial_intelligence_system_established_by_regulation_eu_20241689_ai_actenglish_nf2skcqfrtjdfggjavcodopcwz4_112455.PDF
- Digital Omnibus on AI, in force 27 July 2026: https://www.lewissilkin.com/insights/2026/07/27/the-digital-omnibus-on-ai-enters-into-force-today-102nedo and https://www.orrick.com/en/Insights/2026/07/EU-AI-Act-Update-Digital-Omnibus-Finalizes-8-Compliance-Changes
- Future of Privacy Forum, AI Act implementation timeline under the AI Omnibus: https://fpf.org/?p=250371
