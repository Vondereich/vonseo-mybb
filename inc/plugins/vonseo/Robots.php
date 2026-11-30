<?php
if(!defined('IN_MYBB'))
{
    die('Direct initialization of this file is not allowed.');
}

class VonSEO_Robots
{
    /**
     * @var VonSEO_Url
     */
    protected $url;

    public function __construct(?VonSEO_Url $url = null)
    {
        $this->url = $url ?: new VonSEO_Url();
    }

    public function directive(VonSEO_Context $context)
    {
        if(!$context->indexable)
        {
            return 'noindex,follow';
        }

        return 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1';
    }

    public function outputTxt()
    {
        global $mybb;

        $rules = trim((string)VonSEO_Utils::setting('vonseo_robots_txt'));

        $lines = preg_split('/\r\n|\r|\n/', $rules);
        $clean = array();

        foreach($lines as $line)
        {
            $clean[] = rtrim($line);
        }

        if(VonSEO_Utils::setting('vonseo_block_ai_crawlers', 0))
        {
            $aiBots = array('GPTBot', 'ClaudeBot', 'Google-Extended', 'Bytespider', 'CCBot', 'cohere-ai');
            $clean[] = '';
            $clean[] = '# AI training and scraper crawlers';
            foreach($aiBots as $bot)
            {
                $clean[] = "User-agent: {$bot}";
                $clean[] = 'Disallow: /';
            }
        }

        if(VonSEO_Utils::setting('vonseo_block_ai_search_crawlers', 0))
        {
            $clean[] = '';
            $clean[] = '# AI search crawlers';
            foreach(array('OAI-SearchBot', 'PerplexityBot') as $bot)
            {
                $clean[] = "User-agent: {$bot}";
                $clean[] = 'Disallow: /';
            }
        }

        $body = trim(implode("\n", $clean));
        if($body !== '')
        {
            $body .= "\n\n";
        }

        if(VonSEO_Utils::setting('vonseo_sitemap_enabled', 1))
        {
            $body .= 'Sitemap: '.$this->url->misc('vonseo_sitemap')."\n";
        }

        if(!headers_sent())
        {
            header('Content-Type: text/plain; charset=UTF-8');
            header('X-Robots-Tag: noindex, nofollow', true);
        }

        echo $body;
    }

    /** Bytes read from an existing robots.txt (Google reads up to 500 KiB). */
    const LINT_MAX_BYTES = 512000;

    /**
     * Find real files that a web server may serve instead of VonSEO's output
     * (when no rule rewrites the URL to VonSEO first):
     * - sitemap.xml in the MyBB folder shadows VonSEO's sitemap alias
     *   (/sitemap.xml, or /forum/sitemap.xml for a subfolder board). A
     *   host-root sitemap.xml of a subfolder board belongs to the parent site.
     * - robots.txt is read by crawlers at the host root only: in the MyBB folder
     *   when the board is the host root, or in the document root for a
     *   subfolder board (then it belongs to the parent site: merge, not replace).
     * Filesystem checks only: no HTTP request, no file is changed.
     *
     * @param string $mybbRoot Absolute MyBB directory.
     * @param string $documentRoot Web document root ($_SERVER['DOCUMENT_ROOT']), may be ''.
     * @param string $boardPath Board path below the host, '' or '/forum'.
     * @return array List of array('file' => 'sitemap.xml'|'robots.txt', 'path' => string,
     *               'location' => 'board'|'host', 'crawled' => bool (robots.txt read by
     *               crawlers), 'issues' => string[] (robots lint codes))
     */
    public static function crawlerFiles($mybbRoot, $documentRoot, $boardPath)
    {
        $subfolder = trim((string)$boardPath, '/') !== '';
        $board = self::realDirectory($mybbRoot);
        $host = self::realDirectory($documentRoot);
        $found = array();

        if($board !== '')
        {
            $path = $board.DIRECTORY_SEPARATOR.'sitemap.xml';
            if(@is_file($path))
            {
                $found[] = array('file' => 'sitemap.xml', 'path' => $path, 'location' => 'board', 'crawled' => false, 'issues' => array());
            }
            $path = $board.DIRECTORY_SEPARATOR.'robots.txt';
            if(@is_file($path))
            {
                // In a subfolder board this copy is never read by crawlers.
                $found[] = array('file' => 'robots.txt', 'path' => $path, 'location' => 'board', 'crawled' => !$subfolder,
                    'issues' => $subfolder ? array() : self::lintRobotsFile($path, $boardPath));
            }
        }
        // The document root only matters for a subfolder board; for a host-root
        // board a different DOCUMENT_ROOT is unreliable (add-on domains, FPM).
        if($subfolder && $host !== '' && $host !== $board)
        {
            $path = $host.DIRECTORY_SEPARATOR.'robots.txt';
            if(@is_file($path))
            {
                $found[] = array('file' => 'robots.txt', 'path' => $path, 'location' => 'host', 'crawled' => true,
                    'issues' => self::lintRobotsFile($path, $boardPath));
            }
        }
        return $found;
    }

    /**
     * @param string $path
     * @param string $boardPath
     * @return array
     */
    protected static function lintRobotsFile($path, $boardPath)
    {
        $text = @is_readable($path) ? @file_get_contents($path, false, null, 0, self::LINT_MAX_BYTES) : false;
        if(!is_string($text))
        {
            return array('unreadable');
        }
        if(strlen($text) >= self::LINT_MAX_BYTES)
        {
            // Drop a line cut off by the read limit: "Disallow: /m" would
            // otherwise match far more than the real rule.
            $lastBreak = max((int)strrpos($text, "\n"), (int)strrpos($text, "\r"));
            $text = substr($text, 0, $lastBreak);
        }
        return self::lintRobotsText($text, $boardPath);
    }

    /**
     * Check an existing robots.txt for the two problems that hide VonSEO from
     * crawlers: a rule that blocks its misc.php endpoints for every crawler,
     * and no Sitemap line. Matching follows RFC 9309 / Google: rules from the
     * "*" group(s), "*" wildcards and "$" anchors, the longest match wins and
     * Allow wins a tie.
     *
     * @param string $text
     * @param string $boardPath '' or '/forum'
     * @return array Issue codes: 'blocks_sitemap', 'blocks_indexnow_key', 'no_sitemap_line'.
     */
    public static function lintRobotsText($text, $boardPath)
    {
        $rules = array();
        $hasSitemap = false;
        $groupAgents = array();
        $inRules = false;
        $text = (string)$text;
        if(strncmp($text, "\xEF\xBB\xBF", 3) === 0)
        {
            // A UTF-8 byte order mark would hide the first field.
            $text = substr($text, 3);
        }
        foreach(preg_split('/\r\n|\r|\n/', $text) as $line)
        {
            $line = trim(preg_replace('/#.*$/', '', $line));
            if($line === '' || strpos($line, ':') === false)
            {
                continue;
            }
            list($field, $value) = array_map('trim', explode(':', $line, 2));
            $field = strtolower($field);
            if($field === 'sitemap')
            {
                $hasSitemap = $hasSitemap || $value !== '';
                continue;
            }
            if($field === 'user-agent')
            {
                if($inRules)
                {
                    $groupAgents = array();
                    $inRules = false;
                }
                $groupAgents[] = strtolower($value);
                continue;
            }
            if($field === 'allow' || $field === 'disallow')
            {
                $inRules = true;
                if(in_array('*', $groupAgents, true) && $value !== '')
                {
                    $rules[] = array('allow' => $field === 'allow', 'pattern' => $value);
                }
            }
        }

        $issues = array();
        $base = rtrim((string)$boardPath, '/');
        if(!self::robotsAllows($rules, $base.'/misc.php?action=vonseo_sitemap'))
        {
            $issues[] = 'blocks_sitemap';
        }
        if(!self::robotsAllows($rules, $base.'/misc.php?action=vonseo_indexnow_key'))
        {
            $issues[] = 'blocks_indexnow_key';
        }
        if(!$hasSitemap)
        {
            $issues[] = 'no_sitemap_line';
        }
        return $issues;
    }

    /**
     * @param array $rules
     * @param string $path Path and query, beginning with "/".
     * @return bool
     */
    protected static function robotsAllows(array $rules, $path)
    {
        $best = -1;
        $allowed = true;
        foreach($rules as $rule)
        {
            $pattern = $rule['pattern'];
            $anchored = substr($pattern, -1) === '$';
            $body = $anchored ? substr($pattern, 0, -1) : $pattern;
            $regex = '#^'.str_replace('\*', '.*', preg_quote($body, '#')).($anchored ? '$' : '').'#';
            if(!preg_match($regex, $path))
            {
                continue;
            }
            $length = strlen($pattern);
            if($length > $best || ($length === $best && $rule['allow']))
            {
                $best = $length;
                $allowed = $rule['allow'];
            }
        }
        return $allowed;
    }

    /**
     * @param string $directory
     * @return string Real path without a trailing separator, or '' when unusable.
     */
    protected static function realDirectory($directory)
    {
        $directory = trim((string)$directory);
        if($directory === '')
        {
            return '';
        }
        $real = @realpath($directory);
        return is_string($real) && @is_dir($real) ? rtrim($real, '\\/') : '';
    }
}
