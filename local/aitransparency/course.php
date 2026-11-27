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

/**
 * One course page: set every assessment's AI level and teacher disclosure, and accept suggestions.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aitransparency\manager;
use local_aitransparency\scanner;
use local_aitransparency\smart;
use local_aitransparency\vocab;

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/aitransparency:scancourse', $context);

$url = new moodle_url('/local/aitransparency/course.php', ['id' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('coursepage', 'local_aitransparency') . ' | ' . format_string($course->shortname));
$PAGE->set_heading(format_string($course->fullname));

$action = optional_param('action', '', PARAM_ALPHA);
$accept = optional_param('accept', 0, PARAM_INT);
$reject = optional_param('reject', 0, PARAM_INT);

if (($action || $accept || $reject) && confirm_sesskey()) {
    $message = '';
    if ($accept || $reject) {
        $sugg = $DB->get_record(
            'local_aitransparency_sugg',
            ['id' => $accept ?: $reject, 'courseid' => $course->id],
            '*',
            MUST_EXIST
        );
        if ($accept) {
            scanner::accept($sugg, manager::new_batchid());
            $message = get_string('accepted_one', 'local_aitransparency');
        } else {
            scanner::reject($sugg);
            $message = get_string('rejected_one', 'local_aitransparency');
        }
    } else if ($action === 'acceptall') {
        [$count] = scanner::accept_all($course->id);
        $message = get_string('accepted_all', 'local_aitransparency', $count);
    } else if ($action === 'smartall') {
        [$added, $changed] = smart::add_all_course($course->id, manager::new_batchid());
        $message = get_string('smart_added_course', 'local_aitransparency', (object)['added' => $added, 'changed' => $changed]);
    } else if ($action === 'undo') {
        $batch = required_param('batch', PARAM_ALPHANUMEXT);
        $count = manager::undo_batch($course->id, $batch);
        $message = get_string('undone', 'local_aitransparency', $count);
    } else if (in_array($action, ['save', 'applylevel', 'applydisclosure'], true)) {
        $batchid = manager::new_batchid();
        $levels = optional_param_array('level', [], PARAM_ALPHA);
        $disclosures = optional_param_array('disclosure', [], PARAM_ALPHA);
        $tools = optional_param_array('tool', [], PARAM_ALPHANUMEXT);
        $bulklevel = optional_param('bulklevel', '', PARAM_ALPHA);
        $bulkdisclosure = optional_param('bulkdisclosure', '', PARAM_ALPHA);
        $bulktool = optional_param('bulktool', 'copilot', PARAM_ALPHANUMEXT);
        $modinfo = get_fast_modinfo($course);
        $changed = 0;
        foreach ($modinfo->get_cms() as $cm) {
            if (
                !manager::is_assessment($cm->modname) || $cm->deletioninprogress ||
                    !has_capability('local/aitransparency:configure', context_module::instance($cm->id))
            ) {
                continue;
            }
            $setting = manager::get_setting((int)$cm->id);
            $level = $action === 'applylevel' ? $bulklevel : ($levels[$cm->id] ?? '');
            if (in_array($level, vocab::LEVELS, true) && (!$setting || $setting->level !== $level)) {
                manager::save_setting($course->id, (int)$cm->id, ['level' => $level], $batchid);
                $changed++;
            }
            $template = $action === 'applydisclosure' ? $bulkdisclosure : ($disclosures[$cm->id] ?? '');
            $tool = $action === 'applydisclosure' ? $bulktool : ($tools[$cm->id] ?? 'copilot');
            if ($template !== '' && array_key_exists($template, vocab::TEMPLATES)) {
                if (!manager::get_setting((int)$cm->id)) {
                    manager::save_setting($course->id, (int)$cm->id, ['level' => manager::default_level()], $batchid);
                }
                manager::apply_template($course->id, (int)$cm->id, $template, $tool, $batchid);
                $changed++;
            }
        }
        $message = get_string('saved_n', 'local_aitransparency', $changed);
    }
    redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

$rows = scanner::scan_course($course->id);
$counts = array_fill_keys(['stated', 'missing', 'unclear', 'conflict', 'nodisclosure'], 0);
$levelnames = vocab::options(vocab::LEVELS, 'level');
$templatenames = vocab::options(array_keys(vocab::TEMPLATES), 'template');
$toolnames = vocab::tool_options();
$tablerows = [];
$openauto = 0;
$openchoice = 0;
$smartscore = 0;
$smarttotal = 0;
$smartopen = 0;
foreach ($rows as $r) {
    $counts[$r->status]++;
    $cm = $r->cm;
    $current = $r->setting->level ?? '';
    $levelopts = [['value' => '', 'label' => get_string('notset', 'local_aitransparency'), 'selected' => $current === '']];
    foreach ($levelnames as $k => $label) {
        $levelopts[] = ['value' => $k, 'label' => $label, 'selected' => $current === $k];
    }
    $discopts = [['value' => '', 'label' => $r->teacher ? get_string('keepdisclosure', 'local_aitransparency')
        : get_string('choosedisclosure', 'local_aitransparency'), 'selected' => true]];
    foreach ($templatenames as $k => $label) {
        $discopts[] = ['value' => $k, 'label' => $label, 'selected' => false];
    }
    $toolopts = [];
    $currenttool = $r->teacher->uses[0]->tool ?? 'copilot';
    foreach ($toolnames as $k => $label) {
        $toolopts[] = ['value' => $k, 'label' => $label, 'selected' => $k === $currenttool];
    }
    $finding = get_string('finding_' . $r->status, 'local_aitransparency');
    if (in_array($r->status, ['unclear', 'conflict'], true) && $r->found['evidence'] !== '') {
        $finding = get_string('finding_quote', 'local_aitransparency', s($r->found['evidence']));
    }
    $sugg = null;
    if ($r->suggestion && $r->suggestion->status === 'open') {
        $sugg = ['id' => $r->suggestion->id, 'text' => scanner::suggestion_text($r->suggestion),
            'needschoice' => (bool)$r->suggestion->needschoice];
        $r->suggestion->needschoice ? $openchoice++ : $openauto++;
    }
    $preview = '';
    if ($r->setting) {
        $sentences = manager::teacher_sentences($r->teacher, $r->setting);
        $preview = $levelnames[$r->setting->level] . ' · ' . ($r->teacher ? reset($sentences)
            : get_string('teacher_notstated', 'local_aitransparency'));
    }
    $sm = smart::analyse($cm, $r->setting);
    $smartscore += $sm->score;
    $smarttotal += $sm->total;
    $smartopen += count($sm->open);
    $tablerows[] = [
        'smart' => [
            'label' => get_string('smart_score', 'local_aitransparency', $sm),
            'band' => $sm->band,
            'bandvariant' => \local_aitransparency\vocab::badge_variant($sm->band),
            'bandlabel' => get_string('smart_band_' . $sm->band, 'local_aitransparency'),
            'url' => (new moodle_url('/local/aitransparency/smart.php', ['cmid' => $cm->id]))->out(false),
        ],
        'cmid' => $cm->id,
        'name' => $cm->get_formatted_name(),
        'url' => $cm->url ? $cm->url->out(false) : '',
        'icon' => $cm->get_icon_url()->out(false),
        'modname' => get_string('modulename', $cm->modname),
        'levelopts' => $levelopts,
        'discopts' => $discopts,
        'toolopts' => $toolopts,
        'status' => $r->status,
        'statusvariant' => \local_aitransparency\vocab::badge_variant($r->status),
        'statuslabel' => get_string('status_' . $r->status, 'local_aitransparency'),
        'finding' => $finding,
        'suggestion' => $sugg,
        'preview' => $preview,
        'canedit' => has_capability('local/aitransparency:configure', context_module::instance($cm->id)),
    ];
}
$bulklevels = [];
foreach ($levelnames as $k => $label) {
    $bulklevels[] = ['value' => $k, 'label' => $label, 'selected' => $k === manager::default_level()];
}
$bulktemplates = [];
foreach ($templatenames as $k => $label) {
    $bulktemplates[] = ['value' => $k, 'label' => $label];
}
$bulktools = [];
foreach ($toolnames as $k => $label) {
    $bulktools[] = ['value' => $k, 'label' => $label, 'selected' => $k === 'copilot'];
}
$last = manager::last_batch($course->id);

$data = [
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
    'total' => count($rows),
    'hasrows' => !empty($rows),
    'stated' => $counts['stated'],
    'missing' => $counts['missing'],
    'review' => $counts['unclear'] + $counts['conflict'],
    'nodisclosure' => $counts['nodisclosure'],
    'disclosed' => count($rows) - $counts['nodisclosure'] - $counts['missing'] - $counts['unclear'] - $counts['conflict'],
    'openauto' => $openauto,
    'openchoice' => $openchoice,
    'rows' => $tablerows,
    'bulklevels' => $bulklevels,
    'bulktemplates' => $bulktemplates,
    'bulktools' => $bulktools,
    'smartavg' => $smarttotal ? get_string('smart_avg', 'local_aitransparency', round(100 * $smartscore / $smarttotal)) : '',
    'smartopen' => $smartopen,
    'undo' => $last ? ['batch' => $last->batchid, 'items' => $last->items,
        'time' => userdate($last->timecreated, get_string('strftimedatetimeshort', 'langconfig'))] : null,
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_aitransparency/course', $data);
echo $OUTPUT->footer();
