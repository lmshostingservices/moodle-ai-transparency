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

/**
 * Choice lists for the AI use record model (UC profile).
 *
 * Every declaration is built from these lists rather than free text, so teachers
 * and students describe AI use in the same structured way.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class vocab {
    /** Student AI use levels from the UC GenAI guide. */
    const LEVELS = ['permitted', 'guided', 'restricted'];

    /** Stages of a student's work. */
    const STUDENT_STAGES = ['understanding', 'planning', 'finding', 'drafting', 'revising', 'language', 'media', 'datacode'];

    /** Stages of a teacher's assessment work. */
    const TEACHER_STAGES = ['design', 'instructions', 'rubric', 'exemplars', 'questions', 'tmedia', 'accessibility',
        'feedback', 'marking'];

    /** Purposes a student can declare. These are also the uses a teacher allows or not. */
    const PURPOSES = ['definitions', 'understandq', 'brainstorm', 'explain', 'structure', 'compare', 'findinfo',
        'summarise', 'generatetext', 'paraphrase', 'editwriting', 'detectspelling', 'translate', 'speech', 'image', 'code'];

    /** Purposes a teacher can declare. */
    const TEACHER_PURPOSES = ['draftwording', 'suggestcriteria', 'scenario', 'writequestions', 'timage', 'ttranslate',
        'feedbackdraft', 'markingsupport'];

    /** Ways a student checked AI output. */
    const STUDENT_CHECKS = ['facts', 'references', 'unitmaterials', 'ownwords', 'testedcode', 'nocheck'];

    /** Ways a teacher checked AI output. */
    const TEACHER_CHECKS = ['accuracy', 'outcomes', 'bias', 'peer', 'reviewedfeedback'];

    /** Parts of the work a student can claim as fully their own. */
    const CONTRIBUTIONS = ['ideas', 'structure', 'research', 'analysis', 'writing', 'conclusions', 'visuals', 'code'];

    /** How AI is used in marking and feedback. AI never marks without review. */
    const MARKING = ['none', 'feedback', 'marking'];

    /** Uses still allowed under Restricted (UC "Examples for each category"). */
    const RESTRICTED_ALLOWED = ['definitions', 'understandq', 'translate', 'speech', 'detectspelling'];

    /** Default allowed uses for a new Guided assessment. */
    const GUIDED_DEFAULT = ['definitions', 'understandq', 'translate', 'speech', 'detectspelling', 'brainstorm',
        'explain', 'structure'];

    /** Teacher disclosure templates. Each one becomes a full AI use record. */
    const TEMPLATES = [
        'noai' => null,
        'instructions' => ['stage' => 'instructions', 'purposes' => ['draftwording'], 'extent' => 2,
            'checks' => ['accuracy', 'outcomes']],
        'exemplar' => ['stage' => 'exemplars', 'purposes' => ['scenario'], 'extent' => 2,
            'checks' => ['accuracy', 'outcomes']],
        'questions' => ['stage' => 'questions', 'purposes' => ['writequestions'], 'extent' => 2,
            'checks' => ['accuracy', 'outcomes']],
        'feedback' => ['stage' => 'feedback', 'purposes' => ['feedbackdraft'], 'extent' => 2,
            'checks' => ['reviewedfeedback'], 'markingmode' => 'feedback'],
    ];

    /**
     * Built-in tool catalogue: key => [name, vendor, url, exempt, group].
     *
     * Covers chat assistants, writing and paraphrasing tools, research tools, and image, audio, video and
     * code generators. Admins add more in the "Extra AI tools" setting, and students can always pick Other.
     */
    const BUILTIN_TOOLS = [
        // Chat assistants.
        'chatgpt' => ['ChatGPT', 'OpenAI', 'https://chatgpt.com', false, 'chat'],
        'claude' => ['Claude', 'Anthropic', 'https://claude.ai', false, 'chat'],
        'gemini' => ['Gemini', 'Google', 'https://gemini.google.com', false, 'chat'],
        'copilot' => ['Microsoft Copilot', 'Microsoft', 'https://copilot.microsoft.com', false, 'chat'],
        'm365copilot' => ['Copilot in Word, PowerPoint or Excel', 'Microsoft', 'https://www.microsoft.com/microsoft-365/copilot',
            false, 'chat'],
        'grok' => ['Grok', 'xAI', 'https://grok.com', false, 'chat'],
        'metaai' => ['Meta AI', 'Meta', 'https://www.meta.ai', false, 'chat'],
        'deepseek' => ['DeepSeek', 'DeepSeek', 'https://chat.deepseek.com', false, 'chat'],
        'mistral' => ['Le Chat', 'Mistral AI', 'https://chat.mistral.ai', false, 'chat'],
        'qwen' => ['Qwen Chat', 'Alibaba', 'https://chat.qwen.ai', false, 'chat'],
        'snapmyai' => ['My AI', 'Snap', 'https://www.snapchat.com', false, 'chat'],
        // Research and search.
        'perplexity' => ['Perplexity', 'Perplexity AI', 'https://www.perplexity.ai', false, 'research'],
        'notebooklm' => ['NotebookLM', 'Google', 'https://notebooklm.google.com', false, 'research'],
        'elicit' => ['Elicit', 'Elicit', 'https://elicit.com', false, 'research'],
        'consensus' => ['Consensus', 'Consensus', 'https://consensus.app', false, 'research'],
        'scite' => ['scite', 'Research Solutions', 'https://scite.ai', false, 'research'],
        // Writing, editing and paraphrasing.
        'grammarly' => ['Grammarly', 'Grammarly', 'https://www.grammarly.com', false, 'writing'],
        'quillbot' => ['QuillBot', 'QuillBot', 'https://quillbot.com', false, 'writing'],
        'wordtune' => ['Wordtune', 'AI21 Labs', 'https://www.wordtune.com', false, 'writing'],
        'notionai' => ['Notion AI', 'Notion', 'https://www.notion.com/product/ai', false, 'writing'],
        'deepl' => ['DeepL', 'DeepL', 'https://www.deepl.com', false, 'writing'],
        'googletranslate' => ['Google Translate', 'Google', 'https://translate.google.com', false, 'writing'],
        'studiosity' => ['Studiosity', 'Studiosity', 'https://www.studiosity.com', true, 'writing'],
        // Images, design and video.
        'firefly' => ['Adobe Firefly', 'Adobe', 'https://firefly.adobe.com', false, 'media'],
        'adobeexpress' => ['Adobe Express', 'Adobe', 'https://new.express.adobe.com', false, 'media'],
        'midjourney' => ['Midjourney', 'Midjourney', 'https://www.midjourney.com', false, 'media'],
        'dalle' => ['ChatGPT image generation (DALL-E)', 'OpenAI', 'https://chatgpt.com', false, 'media'],
        'canvaai' => ['Canva Magic Studio', 'Canva', 'https://www.canva.com', false, 'media'],
        'msdesigner' => ['Microsoft Designer', 'Microsoft', 'https://designer.microsoft.com', false, 'media'],
        'gamma' => ['Gamma', 'Gamma', 'https://gamma.app', false, 'media'],
        'runway' => ['Runway', 'Runway', 'https://runwayml.com', false, 'media'],
        'sora' => ['Sora', 'OpenAI', 'https://sora.com', false, 'media'],
        'veo' => ['Veo', 'Google', 'https://deepmind.google/models/veo', false, 'media'],
        // Audio and voice.
        'elevenlabs' => ['ElevenLabs', 'ElevenLabs', 'https://elevenlabs.io', false, 'audio'],
        'suno' => ['Suno', 'Suno', 'https://suno.com', false, 'audio'],
        'otter' => ['Otter.ai', 'Otter.ai', 'https://otter.ai', false, 'audio'],
        // Code and data.
        'githubcopilot' => ['GitHub Copilot', 'GitHub', 'https://github.com/features/copilot', false, 'code'],
        'cursor' => ['Cursor', 'Anysphere', 'https://cursor.com', false, 'code'],
        'claudecode' => ['Claude Code', 'Anthropic', 'https://claude.com/claude-code', false, 'code'],
        'codex' => ['Codex', 'OpenAI', 'https://openai.com/codex', false, 'code'],
        'replit' => ['Replit AI', 'Replit', 'https://replit.com', false, 'code'],
        'juliusai' => ['Julius AI', 'Julius AI', 'https://julius.ai', false, 'code'],
    ];

    /**
     * Tool catalogue: built-in tools, admin extras, then Other.
     *
     * Admins add tools in the "Extra AI tools" setting, one per line: key|Name|Vendor|URL
     *
     * @return array tool key => [name, vendor, url, exempt, group]
     */
    public static function tools(): array {
        static $cache = null;
        if ($cache !== null && !PHPUNIT_TEST) {
            return $cache;
        }
        $tools = self::BUILTIN_TOOLS;
        $disabled = array_filter(array_map('trim', explode(',', (string)get_config('local_aitransparency', 'disabledtools'))));
        foreach ($disabled as $key) {
            unset($tools[$key]);
        }
        $extra = (string)get_config('local_aitransparency', 'extratools');
        foreach (preg_split('/\R/', $extra) as $line) {
            $bits = array_map('trim', explode('|', $line));
            if (count($bits) < 2 || !preg_match('/^[a-z0-9_]{2,40}$/', $bits[0]) || $bits[0] === 'other') {
                continue;
            }
            $tools[$bits[0]] = [
                clean_param($bits[1], PARAM_TEXT),
                clean_param($bits[2] ?? '', PARAM_TEXT),
                clean_param($bits[3] ?? '', PARAM_URL),
                false,
                'extra',
            ];
        }
        $tools['other'] = [get_string('tool_other', 'local_aitransparency'), '', '', false, 'other'];
        $cache = $tools;
        return $tools;
    }

    /**
     * Tool options for a select, sorted by name with Other last.
     *
     * @return array key => name
     */
    public static function tool_options(): array {
        $out = [];
        foreach (self::tools() as $key => $t) {
            if ($key !== 'other') {
                $out[$key] = $t[0];
            }
        }
        \core_collator::asort($out);
        $out['other'] = get_string('tool_other', 'local_aitransparency');
        return $out;
    }

    /**
     * Tool display name.
     *
     * @param string $tool tool key
     * @param string $other free name when tool is "other"
     * @return string
     */
    public static function tool_name(string $tool, string $other = ''): string {
        $tools = self::tools();
        if ($tool === 'other' && $other !== '') {
            return $other;
        }
        return $tools[$tool][0] ?? $tool;
    }

    /**
     * Options list for a select, keyed by value with localised labels.
     *
     * @param array $keys keys
     * @param string $prefix lang string prefix
     * @return array
     */
    public static function options(array $keys, string $prefix): array {
        $out = [];
        foreach ($keys as $k) {
            $out[$k] = get_string($prefix . '_' . $k, 'local_aitransparency');
        }
        return $out;
    }

    /**
     * Default allowed uses for a level.
     *
     * @param string $level
     * @return array
     */
    public static function default_allowed(string $level): array {
        switch ($level) {
            case 'permitted':
                return self::PURPOSES;
            case 'restricted':
                return self::RESTRICTED_ALLOWED;
            default:
                return self::GUIDED_DEFAULT;
        }
    }

    /**
     * Moodle Design System badge variant for a level, check status or AI-smart band.
     *
     * @param string $key
     * @return string primary, secondary, success, warning or danger
     */
    public static function badge_variant(string $key): string {
        $map = ['permitted' => 'success', 'guided' => 'primary', 'restricted' => 'warning', 'stated' => 'success',
            'missing' => 'danger', 'conflict' => 'danger', 'unclear' => 'warning', 'nodisclosure' => 'secondary',
            'smart' => 'success', 'getting' => 'warning', 'needswork' => 'danger'];
        return $map[$key] ?? 'secondary';
    }
}
