<?php
namespace PKP\plugins {
    class GenericPlugin {
        public bool $enabled = true;
        private string $path;
        public function register($category, $path, $context = null) { $this->path = $path; return true; }
        public function getEnabled($context = null) { return $this->enabled; }
        public function getPluginPath() { return $this->path; }
    }
    class Hook {
        const CONTINUE = false;
        public static array $hooks = [];
        public static function add($name, $callback) { self::$hooks[$name] = $callback; }
    }
}
namespace PKP\core {
    class PKPApplication { const ROUTE_PAGE = 'page'; }
    class DataObject {
        public array $data;
        public function __construct(array $data = []) { $this->data = $data; }
        public function getData($key, $locale = null) {
            $v = $this->data[$key] ?? null;
            return $locale && is_array($v) ? ($v[$locale] ?? null) : $v;
        }
        public function getId() { return $this->getData('id'); }
        public function getLocalizedData($key) {
            $v = $this->getData($key);
            return is_array($v) ? ($v[\PKP\facades\Locale::$locale] ?? reset($v)) : $v;
        }
    }
}
namespace PKP\facades { class Locale { public static string $locale = 'bg'; public static function getLocale() { return self::$locale; } } }
namespace APP\core { class Application {
    public static $request;
    public static function get() { return new self(); }
    public function getRequest() { return self::$request; }
} }
namespace APP\facades { class Repo { public static $issues; public static function issue() { return self::$issues; } } }
namespace APP\template { class TemplateManager {
    const STYLE_SEQUENCE_LAST = 999;
    public array $css = [];
    public array $js = [];
    public function addStyleSheet($name, $url, $args) { $this->css[$name] = [$url, $args]; }
    public function addJavaScript($name, $url, $args) { $this->js[$name] = [$url, $args]; }
} }
namespace {
    define('PKP_STRICT_MODE', true);
    $issueVersion = $argv[1] ?? '3.4';
    if (!in_array($issueVersion, ['3.4', '3.5'], true)) {
        throw new \RuntimeException('Expected issue class version 3.4 or 3.5');
    }
    require __DIR__ . '/fixtures/' . ($issueVersion === '3.5' ? 'Issue35.php' : 'Issue.php');
    require __DIR__ . '/../categoryIssue/CategoryIssuePlugin.php';

    function __($key, $params = [], $locale = null) {
        $locale = $locale ?? \PKP\facades\Locale::$locale;
        $core = ['bg' => ['issue.no' => 'Бр.', 'issue.vol' => 'Том'], 'en' => ['issue.no' => 'No.', 'issue.vol' => 'Vol.']];
        if (isset($core[$locale][$key])) return $core[$locale][$key];
        $po = file_get_contents(__DIR__ . '/../categoryIssue/locale/' . $locale . '/locale.po');
        preg_match_all('/msgid "([^"\n]+)"\s+msgstr "([^"\n]*)"/', $po, $matches, PREG_SET_ORDER);
        foreach ($matches as $m) if ($m[1] === $key) return $m[2];
        throw new \RuntimeException('Missing translation: ' . $key);
    }
    function check($condition, $message) {
        if (!$condition) throw new \RuntimeException($message);
        $GLOBALS['checks']++;
    }
    class Context {
        public function getId() { return 1; }
        public function getPath() { return 'e'; }
    }
    class Request {
        public $context;
        public function __construct() { $this->context = new Context(); }
        public function getContext() { return $this->context; }
        public function getBaseUrl() { return 'https://journal.test'; }
        public function getDispatcher() { return $this; }
        public function url($request, $route, $context, $page, $op, $path) {
            check($route === 'page' && $page === 'issue' && $op === 'view', 'Correct route');
            return 'https://journal.test/' . $context . '/issue/view/' . rawurlencode((string) $path[0]);
        }
    }
    class Issues {
        public array $items = [];
        public array $calls = [];
        public function get($id, $context) { $this->calls[] = [$id, $context]; return $this->items[$id] ?? null; }
    }
    class Submission extends \PKP\core\DataObject {
        public function getCurrentPublication() { return $this->data['publication'] ?? null; }
    }
    class Smarty {
        private $article;
        public function __construct($article) { $this->article = $article; }
        public function getTemplateVars($key) { return $key === 'article' ? $this->article : null; }
    }
    function submission($id, $issue = 7, $context = 1) {
        return new Submission(['id' => $id, 'contextId' => $context, 'publication' => new \PKP\core\DataObject(['issueId' => $issue])]);
    }
    function issue(array $overrides = []) {
        return new \APP\issue\Issue(array_merge(['id' => 7, 'journalId' => 1, 'published' => 1, 'number' => '2', 'year' => 2026, 'volume' => 123, 'title' => ['bg' => 'Заглавие', 'en' => 'Title'], 'showVolume' => 1, 'showTitle' => 1], $overrides));
    }
    function plugin($template = 'frontend/pages/catalogCategory.tpl', $enabled = true) {
        \PKP\plugins\Hook::$hooks = [];
        \APP\core\Application::$request = new Request();
        \APP\facades\Repo::$issues = new Issues();
        \APP\facades\Repo::$issues->items[7] = issue();
        $p = new \APP\plugins\generic\categoryIssue\CategoryIssuePlugin();
        $p->enabled = $enabled;
        $p->register('generic', 'plugins/generic/categoryIssue', 1);
        $tm = new \APP\template\TemplateManager();
        if ($enabled) $p->prepareCategory('', [$tm, $template]);
        return [$p, $tm];
    }
    function render($p, $article, $existing = '') {
        $output = $existing;
        $args = [[], new Smarty($article), &$output];
        check($p->displayIssue('', $args) === false, 'Other plugins can still run');
        return $output;
    }

    $checks = 0;
    [$p, $tm] = plugin();
    $html = render($p, submission(49), '<span class="viewcounter-stats">10</span>');
    check(str_contains($html, 'Публикувано в:'), 'Bulgarian label');
    check(str_contains($html, 'Бр. 2 (2026)'), 'Bulgarian issue identification from OJS Issue class');
    check(str_contains($html, 'href="https://journal.test/e/issue/view/7"'), 'Numeric issue link');
    check(str_starts_with($html, '<span class="viewcounter-stats">10</span>'), 'Preserves other hook output');
    check(!str_contains($html, '123') && !str_contains($html, 'Заглавие'), 'Only number and year');
    check(isset($tm->css['categoryIssue'], $tm->js['categoryIssue']), 'Assets registered for categories');
    check(render($p, submission(49)) === '', 'No duplicate metadata');
    render($p, submission(52));
    check(count(\APP\facades\Repo::$issues->calls) === 1, 'One lookup per shared issue');
    check(\APP\facades\Repo::$issues->calls[0] === [7, 1], 'Lookup scoped to the current journal');

    \PKP\facades\Locale::$locale = 'en';
    [$p, $tm] = plugin();
    \APP\facades\Repo::$issues->items[7] = issue(['urlPath' => 'special-2026']);
    $html = render($p, submission(49));
    check(str_contains($html, 'Published in:') && str_contains($html, 'No. 2 (2026)'), 'English text');
    check(str_contains($html, '/issue/view/special-2026'), 'Uses configured public issue URL');
    check($p->getDisplayName() === 'Issue in Categories', 'English management label');

    foreach (['frontend/pages/issue.tpl', 'frontend/pages/article.tpl', 'frontend/pages/search.tpl'] as $template) {
        [$p, $tm] = plugin($template);
        check(render($p, submission(49)) === '', 'No output outside categories: ' . $template);
        check(!$tm->css && !$tm->js, 'No assets outside categories');
    }
    [$p, $tm] = plugin('frontend/pages/catalogCategory.tpl', false);
    check(!\PKP\plugins\Hook::$hooks, 'Disabled plugin registers no hooks');

    foreach ([['published' => 0], ['journalId' => 2], ['number' => '', 'year' => null]] as $data) {
        [$p, $tm] = plugin();
        \APP\facades\Repo::$issues->items[7] = issue($data);
        check(render($p, submission(49)) === '', 'Hide unavailable or unidentifiable issues');
    }
    [$p, $tm] = plugin();
    check(render($p, submission(49, 7, 2)) === '', 'Other-journal article is not exposed');
    check(render($p, submission(49, 0)) === '', 'Unassigned article is skipped');
    check(render($p, new Submission(['id' => 50, 'contextId' => 1])) === '', 'Missing publication is skipped');
    check(render($p, null) === '', 'Missing article is skipped');
    check(render($p, submission(60, 999)) === '' && render($p, submission(61, 999)) === '', 'Missing issue is skipped');
    check(count(\APP\facades\Repo::$issues->calls) === 1, 'Missing issue lookup is also cached');

    [$p, $tm] = plugin();
    \APP\facades\Repo::$issues->items[7] = issue(['number' => '<img src=x onerror=alert(1)>']);
    $html = render($p, submission(49));
    check(!str_contains($html, '<img') && str_contains($html, '&lt;img'), 'Issue number HTML is escaped');
    [$p, $tm] = plugin();
    \APP\facades\Repo::$issues->items[7] = issue(['number' => '', 'year' => 2026]);
    check(str_contains(render($p, submission(49)), '>2026</a>'), 'Year-only issue without a blank number');
    echo "PASS: $checks PHP behavior checks for OJS $issueVersion\n";
}
