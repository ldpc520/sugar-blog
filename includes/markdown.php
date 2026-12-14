<?php
/**
 * 轻量 Markdown 解析器（无依赖）
 * 支持：标题/锚点、粗斜体、删除线、高亮、行内代码、代码块、引用、列表、任务列表、
 *       表格、分割线、链接、图片、自动链接、HTML 片段
 */

class Markdown
{
    /** 允许原样输出的安全标签，其余 HTML 一律转义为可见文本，防止存储型 XSS */
    private const ALLOWED_TAGS = [
        'b', 'strong', 'i', 'em', 'u', 's', 'del', 'mark', 'code', 'pre', 'br', 'hr',
        'p', 'div', 'span', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'blockquote', 'a', 'img',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'sup', 'sub', 'small', 'figure', 'figcaption', 'abbr', 'details', 'summary',
        'kbd', 'cite', 'q', 'time',
    ];

    /** @var array */
    private $toc = [];
    /** @var array */
    private $codeBlocks = [];
    /** @var int */
    private $anchorIndex = 0;

    public function render(string $text): string
    {
        $this->toc = [];
        $this->codeBlocks = [];
        $this->anchorIndex = 0;
        return $this->renderInner(str_replace(["\r\n", "\r"], "\n", $text));
    }

    private function renderInner(string $text, bool $inQuote = false): string
    {
        // 抽出代码块
        $text = preg_replace_callback('/^```([^\n`]*)\n([\s\S]*?)^```\s*$/m', function ($m) {
            $lang = strtolower(trim($m[1]));
            $code = rtrim($m[2], "\n");
            $key = "\x00CODEBLOCK" . count($this->codeBlocks) . "END\x00";
            $label = $lang ? '<span class="code-lang">' . e($lang) . '</span>' : '';
            $this->codeBlocks[$key] = '<div class="code-wrap"><div class="code-actions">' . $label . '<button class="copy-btn" type="button" title="复制代码" aria-label="复制代码">复制</button></div><pre><code' . ($lang ? ' class="language-' . e($lang) . '"' : '') . '>' . e($code) . '</code></pre></div>';
            return "\n\n" . $key . "\n\n";
        }, $text) ?? $text;

        $lines = explode("\n", $text);
        $out = [];
        $i = 0;
        $total = count($lines);

        while ($i < $total) {
            $line = $lines[$i];

            // 空行
            if (trim($line) === '') { $i++; continue; }

            // 代码块占位
            if (preg_match('/^\x00CODEBLOCK(\d+)END\x00$/', trim($line), $m)) {
                $key = trim($line);
                $out[] = $this->codeBlocks[$key] ?? '';
                $i++;
                continue;
            }

            // 标题
            if (preg_match('/^(#{1,6})\s+(.+?)\s*#*\s*$/', $line, $m)) {
                $level = strlen($m[1]);
                $content = $this->inline(trim($m[2]));
                $plain = trim(strip_tags($content));
                $this->anchorIndex++;
                $id = 'sec-' . $this->anchorIndex;
                if (!$inQuote) $this->toc[] = ['id' => $id, 'text' => $plain, 'level' => $level];
                $out[] = '<h' . $level . ' id="' . $id . '">' . $content . '<a class="heading-anchor" href="#' . $id . '" aria-label="锚点">#</a></h' . $level . '>';
                $i++;
                continue;
            }

            // 分割线
            if (preg_match('/^\s*(?:---+|\*\*\*+|___+)\s*$/', $line)) {
                $out[] = '<hr>';
                $i++;
                continue;
            }

            // 表格
            if (str_contains($line, '|') && $i + 1 < $total && preg_match('/^\s*\|?[\s:|-]*-[\s:|-]*\|?\s*$/', $lines[$i + 1])) {
                [$table, $i] = $this->parseTable($lines, $i);
                $out[] = $table;
                continue;
            }

            // 引用（连续 > 行）
            if (preg_match('/^\s*>\s?/', $line)) {
                $quoted = [];
                while ($i < $total && preg_match('/^\s*>\s?(.*)$/', $lines[$i], $m)) {
                    $quoted[] = $m[1];
                    $i++;
                }
                $out[] = '<blockquote>' . $this->renderInner(implode("\n", $quoted), true) . '</blockquote>';
                continue;
            }

            // 列表
            if (preg_match('/^(\s*)([-*+]|\d+[.)])\s+(.+)$/', $line)) {
                [$list, $i] = $this->parseList($lines, $i);
                $out[] = $list;
                continue;
            }

            // 段落（合并到空行或下一个块级元素）
            $para = [trim($line)];
            $i++;
            while ($i < $total && trim($lines[$i]) !== '') {
                $next = $lines[$i];
                if (preg_match('/^(#{1,6}\s|>\s?|\s*[-*+]\s|\s*\d+[.)]\s|```|\x00CODEBLOCK\d+END\x00)/', $next)) break;
                if (str_contains($next, '|') && $i + 1 < $total && preg_match('/^\s*\|?[\s:|-]*-[\s:|-]*\|?\s*$/', $lines[$i + 1])) break;
                $para[] = trim($next);
                $i++;
            }
            $out[] = '<p>' . $this->inline(implode('<br>', $para)) . '</p>';
        }

        return implode("\n", $out);
    }

    public function getToc(): array
    {
        return $this->toc;
    }

    private function parseTable(array $lines, int $i): array
    {
        $header = $this->splitRow($lines[$i]);
        $aligns = $this->splitRow($lines[$i + 1]);
        $i += 2;
        $html = '<div class="table-wrap"><table><thead><tr>';
        foreach ($header as $idx => $cell) {
            $align = isset($aligns[$idx]) ? trim($aligns[$idx]) : '';
            $style = '';
            if (str_starts_with($align, ':') && str_ends_with($align, ':')) $style = ' style="text-align:center"';
            elseif (str_ends_with($align, ':')) $style = ' style="text-align:right"';
            $html .= '<th' . $style . '>' . $this->inline($cell) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        while ($i < count($lines) && trim($lines[$i]) !== '' && str_contains($lines[$i], '|')) {
            $cells = $this->splitRow($lines[$i]);
            $html .= '<tr>';
            foreach ($header as $idx => $_) {
                $html .= '<td>' . $this->inline($cells[$idx] ?? '') . '</td>';
            }
            $html .= '</tr>';
            $i++;
        }
        return [$html . '</tbody></table></div>', $i];
    }

    private function splitRow(string $line): array
    {
        $line = trim($line);
        $line = preg_replace('/^\||\|$/', '', $line) ?? '';
        $line = str_replace('\\|', "\x01PIPE\x01", $line);
        return array_map(function ($c) { return trim(str_replace("\x01PIPE\x01", '|', $c)); }, explode('|', $line));
    }

    private function parseList(array $lines, int $i): array
    {
        $startI = $i;
        $ordered = (bool)preg_match('/^\s*\d+[.)]\s/', $lines[$i]);
        $items = [];
        while ($i < count($lines)) {
            $line = $lines[$i];
            if (!preg_match('/^(\s*)([-*+]|\d+[.)])\s+(.+)$/', $line, $m)) break;
            $isOrdered = (bool)preg_match('/^\d/', $m[2]);
            if ($isOrdered !== $ordered) break;
            $indent = strlen($m[1]);
            $content = $m[3];
            $i++;

            // 处理任务列表
            $task = null;
            if (preg_match('/^\[([ xX])\]\s+(.*)$/', $content, $tm)) {
                $task = strtolower($tm[1]) === 'x';
                $content = $tm[2];
            }

            $children = [];
            $childIndent = null;
            while ($i < count($lines) && preg_match('/^(\s+)([-*+]|\d+[.)])\s+(.+)$/', $lines[$i], $cm) && strlen($cm[1]) > $indent) {
                if ($childIndent === null) $childIndent = strlen($cm[1]);
                $children[] = substr($lines[$i], min($childIndent, strlen($cm[1])));
                $i++;
            }
            $html = '<li' . ($task !== null ? ' class="task-item"' : '') . '>';
            if ($task !== null) {
                $html .= '<span class="task-box' . ($task ? ' checked' : '') . '">' . ($task ? '✓' : '') . '</span>';
            }
            $html .= $this->inline($content);
            if ($children) {
                [$subHtml] = $this->parseList($children, 0);
                $html .= $subHtml;
            }
            $items[] = $html . '</li>';
        }
        $tag = $ordered ? 'ol' : 'ul';
        $startAttr = '';
        if ($ordered && preg_match('/^\s*(\d+)[.)]/', $lines[$startI ?? 0] ?? '', $sm) && (int)$sm[1] !== 1) {
            $startAttr = ' start="' . (int)$sm[1] . '"';
        }
        return ['<' . $tag . $startAttr . '>' . implode('', $items) . '</' . $tag . '>', $i];
    }

    /**
     * 行内解析
     * 安全策略：正文中的裸 HTML 一律按文本转义，仅放行白名单标签；
     * 链接与图片地址只允许安全协议，杜绝 javascript: / data: 注入。
     */
    private function inline(string $text): string
    {
        $placeholders = [];
        $keep = function (string $html) use (&$placeholders): string {
            $key = "\x00INLINE" . count($placeholders) . "\x00";
            $placeholders[$key] = $html;
            return $key;
        };

        // 保护占位符：先把正文里的裸 HTML 标签标记出来，避免后续转义破坏
        $text = $this->protectRawHtml($text, $keep);

        // 行内代码优先
        $text = preg_replace_callback('/`([^`]+)`/', function ($m) use ($keep) {
            return $keep('<code class="inline-code">' . e($m[1]) . '</code>');
        }, $text) ?? $text;

        // 图片
        $text = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)/', function ($m) use ($keep) {
            $alt = e($m[1]);
            $src = e($this->safeUrl($m[2]));
            $title = isset($m[3]) ? ' title="' . e($m[3]) . '"' : '';
            return $keep('<img src="' . $src . '" alt="' . $alt . '"' . $title . ' loading="lazy">');
        }, $text) ?? $text;

        // 链接
        $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)/', function ($m) use ($keep) {
            $href = $this->safeUrl($m[2]);
            $title = isset($m[3]) ? ' title="' . e($m[3]) . '"' : '';
            $external = preg_match('/^https?:\/\//i', $href);
            $label = e($m[1]);
            $label = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $label) ?? $label;
            $label = preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/s', '<em>$1</em>', $label) ?? $label;
            return $keep('<a href="' . e($href) . '"' . $title . ($external ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . $label . '</a>');
        }, $text) ?? $text;

        // 自动链接
        $text = preg_replace_callback('/<((?:https?:\/\/|mailto:)[^>\s]+)>/i', function ($m) use ($keep) {
            return $keep('<a href="' . e($this->safeUrl($m[1])) . '" target="_blank" rel="noopener noreferrer">' . e($m[1]) . '</a>');
        }, $text) ?? $text;

        // 强调：先转成占位符，避免随后的整体转义把生成的标签破坏
        $text = preg_replace_callback('/\*\*(.+?)\*\*/s', function ($m) use ($keep) {
            return $keep('<strong>' . e($m[1]) . '</strong>');
        }, $text) ?? $text;
        $text = preg_replace_callback('/__(.+?)__/s', function ($m) use ($keep) {
            return $keep('<strong>' . e($m[1]) . '</strong>');
        }, $text) ?? $text;
        $text = preg_replace_callback('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/s', function ($m) use ($keep) {
            return $keep('<em>' . e($m[1]) . '</em>');
        }, $text) ?? $text;
        $text = preg_replace_callback('/~~(.+?)~~/s', function ($m) use ($keep) {
            return $keep('<del>' . e($m[1]) . '</del>');
        }, $text) ?? $text;
        $text = preg_replace_callback('/==(.+?)==/s', function ($m) use ($keep) {
            return $keep('<mark>' . e($m[1]) . '</mark>');
        }, $text) ?? $text;

        // 剩余文本统一转义，裸 HTML 因此变成可见文本
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // 恢复占位符
        foreach ($placeholders as $key => $html) {
            $text = str_replace($key, $html, $text);
        }
        return $text;
    }

    /**
     * 提取正文中的裸 HTML 标签：
     * 白名单标签连同安全属性转为占位符原样输出，其余标签按纯文本转义。
     */
    private function protectRawHtml(string $text, callable $keep): string
    {
        return preg_replace_callback('/<\s*(\/?)\s*([a-zA-Z][a-zA-Z0-9]*)([^>]*?)(\/?)\s*>/', function ($m) use ($keep) {
            $tag = strtolower($m[2]);
            $closing = $m[1] === '/';
            $selfClose = $m[4] === '/';

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                // 不在白名单：整段标签按文本处理
                return $keep(e($m[0]));
            }
            if ($closing) {
                return $keep('</' . $tag . '>');
            }
            $attrs = $this->safeAttributes($tag, $m[3]);
            return $keep('<' . $tag . $attrs . ($selfClose ? ' /' : '') . '>');
        }, $text) ?? $text;
    }

    /** 过滤标签属性：丢弃 on* 事件与 style，仅保留安全属性 */
    private function safeAttributes(string $tag, string $raw): string
    {
        $allow = [
            'a'      => ['href', 'title', 'target', 'rel'],
            'img'    => ['src', 'alt', 'title', 'width', 'height', 'loading'],
            'td'     => ['colspan', 'rowspan', 'align'],
            'th'     => ['colspan', 'rowspan', 'align', 'scope'],
            'ol'     => ['start', 'type'],
            'time'   => ['datetime'],
            'q'      => ['cite'],
            'blockquote' => ['cite'],
        ];
        $allowed = $allow[$tag] ?? [];

        $out = '';
        if (preg_match_all('/([a-zA-Z_:][-a-zA-Z0-9_:.]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>`]+))/', $raw, $m, PREG_SET_ORDER)) {
            foreach ($m as $attr) {
                $name = strtolower($attr[1]);
                if (!in_array($name, $allowed, true)) {
                    continue;
                }
                $value = $attr[2] !== '' ? $attr[2] : ($attr[3] !== '' ? $attr[3] : ($attr[4] ?? ''));
                if ($name === 'href' || $name === 'src' || $name === 'cite') {
                    $value = $this->safeUrl($value);
                }
                if ($name === 'target') {
                    $value = ($value === '_blank') ? '_blank' : '_self';
                }
                if ($name === 'rel') {
                    $value = trim(str_ireplace('opener', '', $value));
                    if (strpos($value, 'noopener') === false) $value = trim($value . ' noopener noreferrer');
                }
                $out .= ' ' . $name . '="' . e($value) . '"';
            }
        }
        return $out;
    }

    /** 地址白名单：仅允许安全协议与站内相对路径 */
    private function safeUrl(string $url): string
    {
        $url = trim($url);
        // 去掉控制字符，防止 javascript&#9; 之类变形绕过
        $url = preg_replace('/[\x00-\x20]/', '', $url) ?? $url;
        if ($url === '') {
            return '#';
        }
        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $url, $m)) {
            $scheme = strtolower($m[1]);
            if (!in_array($scheme, ['http', 'https', 'mailto', 'tel', 'ftp'], true)) {
                return '#';
            }
            return $url;
        }
        if (str_starts_with($url, '//')) return 'https:' . $url;
        // 子目录部署：站内绝对路径补根前缀
        if (str_starts_with($url, '/') && function_exists('base_url')) {
            $base = base_url();
            if ($base !== '' && !str_starts_with($url, $base . '/')) return $base . $url;
        }
        return $url;
    }
}

function markdown_to_html(string $text): string
{
    return (new Markdown())->render($text);
}

/** 返回 [html, toc] */
function markdown_with_toc(string $text): array
{
    $parser = new Markdown();
    return [$parser->render($text), $parser->getToc()];
}
