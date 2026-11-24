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
 * A student's AI declaration as a PDF, in Moodle Design System colours and type, for "Download all submissions".
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pdf_export {
    /** @var array MDS colour primitives used in the PDF */
    const C = [
        'text' => '#1d2125', 'subtle' => '#495057', 'muted' => '#6a737b', 'border' => '#dee2e6', 'bordersubtle' => '#e9ecef',
        'surface' => '#f8f9fa', 'blue' => '#0f6cbf', 'bluebg' => '#cfe2f2', 'bluetext' => '#062b4c', 'bluelight' => '#e7f0f9',
        'greenbg' => '#d7e4d6', 'greentext' => '#153114', 'redbg' => '#f4d6d2', 'redtext' => '#51140d',
        'yellowbg' => '#fcefdc', 'yellowtext' => '#60451f', 'yellowlight' => '#fdf7ed', 'yellowborder' => '#f9deb8',
        'graybg' => '#e9ecef', 'graytext' => '#343a40', 'white' => '#ffffff',
    ];

    /**
     * Badge as a table cell, since TCPDF has no inline padding.
     *
     * @param string $label
     * @param string $variant success, danger, warning, primary or secondary
     * @return string
     */
    protected static function badge(string $label, string $variant): string {
        $map = ['success' => ['greenbg', 'greentext'], 'danger' => ['redbg', 'redtext'], 'warning' => ['yellowbg', 'yellowtext'],
            'primary' => ['bluebg', 'bluetext'], 'secondary' => ['graybg', 'graytext']];
        [$bg, $fg] = $map[$variant] ?? $map['secondary'];
        $style = 'background-color:' . self::C[$bg] . ';color:' . self::C[$fg] . ';font-size:8.5pt;font-weight:bold;';
        return '<span style="' . $style . '">&nbsp;&nbsp;' .
            s($label) . '&nbsp;&nbsp;</span>';
    }

    /**
     * Build the PDF.
     *
     * @param stdClass|null $decl from manager::get_item_decl
     * @param string $studentname
     * @param string $assessment
     * @param string $course
     * @param stdClass|null $setting
     * @return string PDF bytes
     */
    public static function declaration(
        ?stdClass $decl,
        string $studentname,
        string $assessment,
        string $course,
        ?stdClass $setting
    ): string {
        global $CFG;
        require_once($CFG->libdir . '/pdflib.php');
        $c = 'local_aitransparency';
        $k = self::C;
        $pdf = new \pdf('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('AI Transparency for Moodle');
        $pdf->SetTitle(get_string('pdf_title', $c) . ': ' . $studentname);
        $pdf->SetAuthor($studentname);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(18, 18, 18);
        $pdf->SetAutoPageBreak(true, 18);
        $dir = $CFG->dirroot . '/local/aitransparency/fonts/pdf/';
        $pdf->AddFont('notosans', '', $dir . 'notosans.php');
        $pdf->AddFont('notosans', 'B', $dir . 'notosansb.php');
        $pdf->SetFont('notosans', '', 10);
        $pdf->SetTextColor(29, 33, 37);
        $pdf->AddPage();
        // Header band: MDS primary accent bar, eyebrow, title, meta.
        $pdf->SetFillColor(15, 108, 191);
        $pdf->Rect(18, 14, 24, 1.2, 'F');
        $level = ($setting && $setting->level) ? get_string('level_' . $setting->level, $c) : '';
        $html = '<div style="font-size:7.5pt;color:' . $k['muted'] . ';font-weight:bold;letter-spacing:1px;">' .
            s(\core_text::strtoupper(get_string('pluginname', $c))) . '</div>' .
            '<div style="font-size:19pt;font-weight:bold;color:' . $k['text'] . ';">' . s(get_string('pdf_title', $c)) . '</div>' .
            '<table cellpadding="4" cellspacing="0" width="99.6%" style="border:1px solid ' . $k['border'] .
            ';background-color:' . $k['surface'] . ';">' .
            '<tr><td width="25%" style="color:' . $k['muted'] . ';font-size:8.5pt;">' . s(get_string('student', $c)) . '</td>' .
            '<td width="75%">' . s($studentname) . '</td></tr>' .
            '<tr><td style="color:' . $k['muted'] . ';font-size:8.5pt;">' . s(get_string('pdf_assessment', $c)) . '</td>' .
            '<td>' . s($assessment) . ' · ' . s($course) . '</td></tr>' .
            ($level ? '<tr><td style="color:' . $k['muted'] . ';font-size:8.5pt;">' . s(get_string('pdf_level', $c)) . '</td><td>' .
                s($level) . '</td></tr>' : '') .
            '<tr><td style="color:' . $k['muted'] . ';font-size:8.5pt;">' . s(get_string('pdf_date', $c)) . '</td><td>' .
            ($decl ? userdate($decl->timemodified, get_string('strftimedatetime', 'langconfig')) : '-') . '</td></tr></table>';
        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Ln(3);
        if (!$decl) {
            $pdf->writeHTML(self::badge(get_string('badge_notdeclared', $c), 'warning'));
            return $pdf->Output('', 'S');
        }
        // Statement.
        $html = '<div style="font-size:12pt;font-weight:bold;">' . s(get_string('pdf_statement', $c)) . '</div>' .
            '<table cellpadding="6" cellspacing="0" width="99.6%" style="border:1px solid ' . $k['bluebg'] .
            ';background-color:' . $k['bluelight'] . ';color:' . $k['bluetext'] . ';"><tr><td>' .
            s(manager::acknowledgement($decl)) . '</td></tr></table>';
        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Ln(2);
        // One card per AI use.
        foreach (array_values($decl->uses) as $i => $u) {
            $within = (bool)$u->withinrules;
            $rows = [
                [get_string('stage', $c), get_string('stage_' . $u->stage, $c)],
                [get_string('purposes', $c), implode(', ', array_map(fn($p) => get_string('purpose_' . $p, $c), $u->purposes))],
                [get_string('extent', $c), get_string('extent_' . $u->extent, $c)],
                [get_string('location', $c), $u->location !== '' ? $u->location : get_string('notstated', $c)],
                [get_string('pdf_cited', $c), $u->cited ? get_string('yes') : get_string('no')],
                [
                    get_string('checks', $c),
                    $u->checks ? implode(', ', array_map(fn($x) => get_string('check_' . $x, $c), $u->checks)) : get_string('none'),
                ],
            ];
            if (trim((string)$u->evidenceurl) !== '') {
                $rows[] = [get_string('evidenceurl', $c), $u->evidenceurl];
            }
            if (trim((string)$u->evidence) !== '') {
                $rows[] = [get_string('evidence', $c), $u->evidence];
            }
            $body = '';
            foreach ($rows as [$label, $value]) {
                $line = 'border-top:1px solid ' . $k['bordersubtle'] . ';';
                $body .= '<tr><td width="28%" style="color:' . $k['muted'] . ';font-size:8.5pt;' . $line .
                    '">' . s($label) . '</td><td width="72%" style="border-top:1px solid ' . $k['bordersubtle'] . ';">' .
                    nl2br(s($value)) . '</td></tr>';
            }
            $head = '<table cellpadding="0" cellspacing="0"><tr><td width="70%" style="font-size:11pt;font-weight:bold;">' .
                s(get_string('record_n', $c, $i + 1)) . ' · ' . s(vocab::tool_name($u->tool, $u->toolother)) .
                '</td><td width="30%" align="right">' .
                self::badge(
                    $within ? get_string('withinrules', $c) : get_string('outsiderules', $c),
                    $within ? 'success' : 'danger'
                ) .
                '</td></tr></table>';
            $html = '<table cellpadding="7" cellspacing="0" nobr="true" width="99.6%">' .
                '<tr><td style="border:1px solid ' . ($within ? $k['border'] : $k['yellowborder']) . ';background-color:' .
                ($within ? $k['white'] : $k['yellowlight']) . ';">' . $head .
                '<table cellpadding="4" cellspacing="0">' . $body . '</table></td></tr></table>';
            $pdf->writeHTML($html, true, false, true, false, '');
            $pdf->Ln(2);
        }
        if ($decl->contribution) {
            $pdf->writeHTML(
                '<div style="font-size:12pt;font-weight:bold;">' . s(get_string('contribution', $c)) . '</div><div>' .
                s(implode(', ', array_map(fn($x) => get_string('contribution_' . $x, $c), $decl->contribution))) . '</div>',
                true,
                false,
                true,
                false,
                ''
            );
            $pdf->Ln(2);
        }
        $refs = manager::apa_references($decl);
        if ($refs) {
            $list = '';
            foreach ($refs as $r) {
                $list .= '<div style="font-size:9pt;color:' . $k['subtle'] . ';">' . s($r) . '</div>';
            }
            $pdf->writeHTML(
                '<div style="font-size:12pt;font-weight:bold;">' . s(get_string('pdf_references', $c)) . '</div>' . $list,
                true,
                false,
                true,
                false,
                ''
            );
            $pdf->Ln(2);
        }
        $conf = $decl->confirmed ? get_string('pdf_confirmed', $c) : get_string('pdf_notconfirmed', $c);
        $pdf->writeHTML('<div style="font-size:8.5pt;color:' . $k['muted'] . ';">' . s($conf) . '</div>', true, false, true);
        return $pdf->Output('', 'S');
    }
}
