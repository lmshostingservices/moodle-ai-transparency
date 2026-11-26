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

#[\PHPUnit\Framework\Attributes\CoversNothing]
/**
 * Guards the "No AI inside" promise: no AI service, AI subsystem or outbound HTTP call in any of the three plugins.
 *
 * If this fails, the plugin may now be an AI system under the EU AI Act (see docs/eu-ai-act.md) and, if it uses
 * LMS Labs keys, needs the Bring Your Own API Key option. Review both before changing this test.
 *
 * @coversNothing
 * @package    local_aitransparency
 * @category   test
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class no_ai_calls_test extends \basic_testcase {
    /** @var string[] Patterns that mean an AI or outbound network call. */
    const FORBIDDEN = [
        '~\bnew\s+\\\\?curl\b~i',
        '~\bcurl_init\s*\(~i',
        '~\bdownload_file_content\s*\(~i',
        '~\\\\core_ai\\\\~i',
        '~\bGuzzleHttp\b~',
        '~\bfsockopen\s*\(~i',
        '~api\.(openai|anthropic)\.com~i',
        '~generativelanguage\.googleapis\.com~i',
        '~lms-labs\.com~i',
        '~\blocal_aiconfig\b~',
    ];

    /**
     * Every PHP and JS file of the three plugins is free of AI and network calls.
     */
    public function test_no_ai_or_network_calls(): void {
        global $CFG;
        $dirs = [
            $CFG->dirroot . '/local/aitransparency',
            $CFG->dirroot . '/mod/assign/submission/aideclaration',
            $CFG->dirroot . '/mod/quiz/accessrule/aideclaration',
        ];
        $checked = 0;
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                $path = $file->getPathname();
                if (!preg_match('~\.(php|js|mustache)$~', $path) || str_contains($path, '/tests/')) {
                    continue;
                }
                $code = file_get_contents($path);
                foreach (self::FORBIDDEN as $pattern) {
                    $this->assertDoesNotMatchRegularExpression($pattern, $code, "AI or network call in $path");
                }
                $checked++;
            }
        }
        $this->assertGreaterThan(20, $checked);
    }
}
