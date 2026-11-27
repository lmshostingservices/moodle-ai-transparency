<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_aitransparency;

use stdClass;

/**
 * The student AI declaration form: one statement, up to six AI use records, own-work areas and confirmations.
 *
 * Shared by assignment submissions and quiz declarations so students always see the same model.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class declaration_form {
    /** Maximum AI use records on one declaration. */
    const MAXRECORDS = 6;

    /** @var string MDS subtle badge classes, completed with the variant */
    const BADGE = 'mds-badge badge mds-badge--subtle aitp-badge mds-badge--';

    /**
     * The assessment's AI setting, or a Permitted fallback when the teacher has not set one.
     *
     * @param int $cmid
     * @return stdClass
     */
    public static function setting(int $cmid): stdClass {
        return manager::get_setting($cmid) ?? (object)['level' => '', 'allowed' => vocab::PURPOSES, 'evidencerequired' => 1,
            'declrequired' => 1];
    }

    /**
     * Add the declaration fields to a form.
     *
     * @param \MoodleQuickForm $mform
     * @param stdClass $setting
     * @param stdClass|null $decl existing declaration
     */
    public static function add_elements(\MoodleQuickForm $mform, stdClass $setting, ?stdClass $decl): void {
        $c = 'local_aitransparency';

        $mform->addElement('header', 'aidecl_header', get_string('declare_title', $c));
        $mform->setExpanded('aidecl_header');
        if ($setting->level) {
            [$allowed] = manager::allowed_lists($setting);
            $intro = get_string('declare_intro_level', $c, (object)[
                'level' => get_string('level_' . $setting->level, $c),
                'allowed' => $setting->level === 'permitted' ? get_string('alluses', $c) : implode(', ', $allowed),
            ]);
        } else {
            $intro = get_string('declare_intro', $c);
        }
        $mform->addElement('html', '<div class="local-aitransparency mb-3">' . ui::alert('info', s($intro)) . '</div>');

        $mform->addElement(
            'radio',
            'aidecl_usedai',
            get_string('declare_statement', $c),
            get_string('declare_notused', $c),
            'no'
        );
        $mform->addElement('radio', 'aidecl_usedai', '', get_string('declare_used', $c), 'yes');
        if ($decl) {
            $mform->setDefault('aidecl_usedai', $decl->usedai ? 'yes' : 'no');
        }

        $counts = [];
        for ($n = 1; $n <= self::MAXRECORDS; $n++) {
            $counts[$n] = $n;
        }
        $mform->addElement('select', 'aidecl_count', get_string('declare_count', $c), $counts);
        $mform->setDefault('aidecl_count', $decl && $decl->uses ? min(self::MAXRECORDS, count($decl->uses)) : 1);
        $mform->hideIf('aidecl_count', 'aidecl_usedai', 'neq', 'yes');

        // Purposes, marked when not allowed so students see the rules while they fill in the record.
        $purposes = [];
        foreach (vocab::PURPOSES as $p) {
            $label = get_string('purpose_' . $p, $c);
            if (!in_array($p, $setting->allowed, true)) {
                $label .= ' ' . get_string('notallowedhere', $c);
            }
            $purposes[$p] = $label;
        }
        $tools = vocab::tool_options();
        $stages = vocab::options(vocab::STUDENT_STAGES, 'stage');
        $checks = vocab::options(vocab::STUDENT_CHECKS, 'check');
        $extents = vocab::options(['0', '1', '2', '3'], 'extent');

        for ($i = 0; $i < self::MAXRECORDS; $i++) {
            $u = $decl->uses[$i] ?? null;
            $els = [];
            $els[] = "aidecl_rechead[$i]";
            $mform->addElement(
                'static',
                "aidecl_rechead[$i]",
                \html_writer::tag('strong', get_string('record_n', $c, $i + 1)),
                \html_writer::tag('hr', '', ['class' => 'my-1'])
            );
            $els[] = "aidecl_tool[$i]";
            $mform->addElement('select', "aidecl_tool[$i]", get_string('tool', $c), $tools);
            $mform->setDefault("aidecl_tool[$i]", $u->tool ?? 'copilot');
            $els[] = "aidecl_toolother[$i]";
            $mform->addElement('text', "aidecl_toolother[$i]", get_string('toolother', $c), ['size' => 40]);
            $mform->setType("aidecl_toolother[$i]", PARAM_TEXT);
            $mform->setDefault("aidecl_toolother[$i]", $u->toolother ?? '');
            $mform->hideIf("aidecl_toolother[$i]", "aidecl_tool[$i]", 'neq', 'other');
            $els[] = "aidecl_stage[$i]";
            $mform->addElement('select', "aidecl_stage[$i]", get_string('stage', $c), $stages);
            $mform->setDefault("aidecl_stage[$i]", $u->stage ?? 'planning');
            $els[] = "aidecl_purposes[$i]";
            $mform->addElement(
                'autocomplete',
                "aidecl_purposes[$i]",
                get_string('purposes', $c),
                $purposes,
                ['multiple' => true, 'noselectionstring' => get_string('choosepurposes', $c)]
            );
            $mform->setDefault("aidecl_purposes[$i]", $u->purposes ?? []);
            $els[] = "aidecl_extent[$i]";
            $mform->addElement('select', "aidecl_extent[$i]", get_string('extent', $c), $extents);
            $mform->setDefault("aidecl_extent[$i]", (string)($u->extent ?? 1));
            $els[] = "aidecl_location[$i]";
            $mform->addElement(
                'text',
                "aidecl_location[$i]",
                get_string('location', $c),
                ['size' => 40,
                'placeholder' => get_string('location_example', $c)]
            );
            $mform->setType("aidecl_location[$i]", PARAM_TEXT);
            $mform->setDefault("aidecl_location[$i]", $u->location ?? '');
            $els[] = "aidecl_cited[$i]";
            $mform->addElement('advcheckbox', "aidecl_cited[$i]", '', get_string('cited', $c));
            $mform->setDefault("aidecl_cited[$i]", $u->cited ?? 0);
            $els[] = "aidecl_checks[$i]";
            $mform->addElement(
                'autocomplete',
                "aidecl_checks[$i]",
                get_string('checks', $c),
                $checks,
                ['multiple' => true, 'noselectionstring' => get_string('choosechecks', $c)]
            );
            $mform->setDefault("aidecl_checks[$i]", $u->checks ?? []);
            $els[] = "aidecl_evidenceurl[$i]";
            $mform->addElement('text', "aidecl_evidenceurl[$i]", get_string('evidenceurl', $c), ['size' => 60]);
            $mform->setType("aidecl_evidenceurl[$i]", PARAM_URL);
            $mform->setDefault("aidecl_evidenceurl[$i]", $u->evidenceurl ?? '');
            $els[] = "aidecl_evidence[$i]";
            $mform->addElement('textarea', "aidecl_evidence[$i]", get_string('evidence', $c), ['rows' => 4, 'cols' => 60]);
            $mform->setType("aidecl_evidence[$i]", PARAM_TEXT);
            $mform->setDefault("aidecl_evidence[$i]", $u->evidence ?? '');
            $mform->addHelpButton("aidecl_evidence[$i]", 'evidence', $c);

            $hidecounts = array_map('strval', range(1, max(1, $i)));
            foreach ($els as $el) {
                $mform->hideIf($el, 'aidecl_usedai', 'neq', 'yes');
                if ($i > 0) {
                    $mform->hideIf($el, 'aidecl_count', 'in', $hidecounts);
                }
            }
        }

        $contribution = [];
        foreach (vocab::CONTRIBUTIONS as $k) {
            $contribution[] = $mform->createElement(
                'advcheckbox',
                "aidecl_contrib[$k]",
                '',
                get_string('contribution_' . $k, $c)
            );
            $mform->setDefault("aidecl_contrib[$k]", $decl && in_array($k, $decl->contribution, true) ? 1 : 0);
        }
        $mform->addGroup($contribution, 'aidecl_contribgroup', get_string('contribution', $c), ' ', false);

        $mform->addElement('advcheckbox', 'aidecl_confirm1', get_string('confirmations', $c), get_string('confirm1', $c));
        $mform->addElement('advcheckbox', 'aidecl_confirm2', '', get_string('confirm2', $c));
        $mform->setDefault('aidecl_confirm1', $decl ? (int)$decl->confirmed : 0);
        $mform->setDefault('aidecl_confirm2', $decl ? (int)$decl->confirmed : 0);
        $mform->addElement('static', 'aidecl_conduct', '', get_string('conductwarning', $c));
    }

    /**
     * Collect submitted form data into AI use records.
     *
     * @param stdClass $data
     * @return array [usedai, uses, contribution, confirmed]
     */
    public static function parse(stdClass $data): array {
        $usedai = ($data->aidecl_usedai ?? '') === 'yes' || ($data->aidecl_usedai ?? '') === 1;
        $count = max(1, min(self::MAXRECORDS, (int)($data->aidecl_count ?? 1)));
        $uses = [];
        if ($usedai) {
            for ($i = 0; $i < $count; $i++) {
                $uses[] = [
                    'tool' => $data->aidecl_tool[$i] ?? 'other',
                    'toolother' => $data->aidecl_toolother[$i] ?? '',
                    'stage' => $data->aidecl_stage[$i] ?? 'planning',
                    'purposes' => (array)($data->aidecl_purposes[$i] ?? []),
                    'extent' => (int)($data->aidecl_extent[$i] ?? 0),
                    'location' => $data->aidecl_location[$i] ?? '',
                    'cited' => !empty($data->aidecl_cited[$i]),
                    'checks' => (array)($data->aidecl_checks[$i] ?? []),
                    'evidence' => $data->aidecl_evidence[$i] ?? '',
                    'evidenceurl' => $data->aidecl_evidenceurl[$i] ?? '',
                ];
            }
        }
        $contribution = [];
        foreach ((array)($data->aidecl_contrib ?? []) as $k => $v) {
            if ($v) {
                $contribution[] = $k;
            }
        }
        $confirmed = !empty($data->aidecl_confirm1) && !empty($data->aidecl_confirm2);
        return [$usedai, $uses, $contribution, $confirmed];
    }

    /**
     * Was the statement question answered?
     *
     * @param stdClass $data
     * @return bool
     */
    public static function answered(stdClass $data): bool {
        return isset($data->aidecl_usedai) && $data->aidecl_usedai !== '';
    }
    /**
     * Short badge for a declaration, for tables.
     *
     * @param stdClass|null $decl
     * @return string HTML
     */
    public static function badge(?stdClass $decl): string {
        $c = 'local_aitransparency';
        if (!$decl) {
            return \html_writer::span(get_string('badge_notdeclared', $c), self::BADGE . 'warning');
        }
        if (!$decl->usedai) {
            return \html_writer::span(get_string('badge_noai', $c), self::BADGE . 'secondary');
        }
        $out = count(array_filter($decl->uses, fn($u) => !$u->withinrules));
        $maxextent = $decl->uses ? max(array_map(fn($u) => (int)$u->extent, $decl->uses)) : 0;
        $n = count($decl->uses);
        $a = (object)['tools' => $n, 'toolstext' => $n === 1 ? get_string('badge_tool', $c) : get_string('badge_tools', $c, $n),
            'out' => $out, 'extent' => $maxextent];
        if ($out) {
            return \html_writer::span(get_string('badge_outside', $c, $a), self::BADGE . 'danger');
        }
        return \html_writer::span(get_string('badge_within', $c, $a), self::BADGE . 'success');
    }

    /**
     * Full declaration, with Learning Validation Conversation prompts for teachers.
     *
     * @param stdClass|null $decl
     * @param \context $context
     * @return string HTML
     */
    public static function render(?stdClass $decl, \context $context): string {
        $c = 'local_aitransparency';
        if (!$decl) {
            return get_string('badge_notdeclared', $c);
        }
        $html = \html_writer::start_div('local-aitransparency');
        $html .= \html_writer::tag('p', \html_writer::tag('strong', s(manager::acknowledgement($decl))));
        foreach ($decl->uses as $i => $u) {
            $a = (object)[
                'tool' => vocab::tool_name($u->tool, $u->toolother),
                'stage' => get_string('stage_' . $u->stage, $c),
                'purposes' => implode(', ', array_map(fn($p) => get_string('purpose_' . $p, $c), $u->purposes)),
                'extent' => get_string('extent_' . $u->extent, $c),
                'checks' => $u->checks ? implode(', ', array_map(fn($k) => get_string('check_' . $k, $c), $u->checks))
                    : get_string('none'),
                'location' => $u->location !== '' ? $u->location : get_string('notstated', $c),
                'cited' => $u->cited ? get_string('yes') : get_string('no'),
            ];
            $body = \html_writer::div(\html_writer::tag('strong', s($a->tool)) . ' ' .
                \html_writer::span(
                    $u->withinrules ? get_string('withinrules', $c) : get_string('outsiderules', $c),
                    'mds-badge badge mds-badge--subtle aitp-badge ' . ($u->withinrules ? 'mds-badge--success' : 'mds-badge--danger')
                ));
            $body .= \html_writer::div(s(get_string('record_line1', $c, $a)));
            $body .= \html_writer::div(s(get_string('record_line2', $c, $a)), 'small');
            if (trim((string)$u->evidenceurl) !== '') {
                $body .= \html_writer::div(\html_writer::link(
                    $u->evidenceurl,
                    get_string('evidenceurl', $c),
                    ['target' => '_blank', 'rel' => 'noopener']
                ), 'small');
            }
            if (trim((string)$u->evidence) !== '') {
                $body .= \print_collapsible_region(
                    format_text($u->evidence, FORMAT_PLAIN),
                    'small',
                    'aidecl-ev-' . $decl->id . '-' . $i,
                    get_string('evidence', $c),
                    '',
                    true,
                    true
                );
            }
            $html .= \html_writer::div($body, 'lxa-rec' . ($u->withinrules ? '' : ' lxa-out'));
        }
        if ($decl->contribution) {
            $html .= \html_writer::tag('p', \html_writer::tag('strong', get_string('contribution', $c)) . ': ' .
                s(implode(', ', array_map(fn($k) => get_string('contribution_' . $k, $c), $decl->contribution))));
        }
        foreach (manager::apa_references($decl) as $ref) {
            $html .= \html_writer::div(s($ref), 'small text-muted mb-1');
        }
        if ($decl->usedai && has_capability('local/aitransparency:viewdeclarations', $context)) {
            $prompts = [];
            foreach ($decl->uses as $u) {
                $prompts[] = \html_writer::tag('li', s(get_string($u->withinrules ? 'lvc_within' : 'lvc_outside', $c, (object)[
                    'tool' => vocab::tool_name($u->tool, $u->toolother),
                    'purposes' => implode(', ', array_map(
                        fn($p) => \core_text::strtolower(get_string('purpose_' . $p, $c)),
                        $u->purposes
                    )),
                ])));
            }
            $html .= \html_writer::div(ui::alert(
                'info',
                \html_writer::tag('ul', implode('', $prompts), ['class' => 'mb-0']),
                get_string('lvc_title', $c)
            ), 'mt-2');
        }
        $html .= \html_writer::end_div();
        return $html;
    }
}
