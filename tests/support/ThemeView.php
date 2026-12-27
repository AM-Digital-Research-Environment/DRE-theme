<?php
/** Minimal renderer for executing the actual theme partials, without a database. */
class ThemeTestView
{
    public array $settings = [];
    public array $globalSettings = [];
    public array $themeSettings = [];
    public array $query = [];
    public array $callbacks = [];
    public array $helpers = [];
    public array $assets = [];
    public string $showTitleOption = 'file_name';
    public string $thumbnailType = 'square';
    public function render(string $template, array $vars = []): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        try { include dirname(__DIR__, 2) . '/view/' . $template . '.phtml'; return ob_get_clean(); }
        catch (Throwable $e) { ob_end_clean(); throw $e; }
    }
    // Core-only partials (not in the theme's view/) are stubbed as 'partial:<name>' callbacks.
    public function partial(string $template, array $vars = []): string
    {
        if (isset($this->callbacks['partial:' . $template])) return ($this->callbacks['partial:' . $template])($vars);
        return $this->render($template, $vars);
    }
    /** msgid → translation, for a test that needs a catalogue (a faulty one, say). */
    public array $translations = [];
    public function translate(string $text): string { return $this->translations[$text] ?? $text; }
    public function translatePlural(string $one, string $many, int $count): string { return $count === 1 ? $one : $many; }
    public function escapeHtml($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
    public function escapeHtmlAttr($text): string { return $this->escapeHtml($text); }
    public function themeSetting(string $key, $default = null) { return $this->themeSettings[$key] ?? $this->settings[$key] ?? $default; }
    public function siteSetting(string $key, $default = null) { return $this->settings[$key] ?? $default; }
    public function setting(string $key, $default = null) { return $this->globalSettings[$key] ?? $this->settings[$key] ?? $default; }
    public function fallbackSetting(string $key, array $sources = ['site', 'global'], $default = null)
    {
        foreach ($sources as $source) {
            $value = $source === 'site' ? ($this->settings[$key] ?? null) : ($this->globalSettings[$key] ?? null);
            if ($value !== null && $value !== '') return $value;
        }
        return $default;
    }
    public function lang(): string { return 'fr'; }
    // Like Omeka's renderer, plugin() hands back the theme helper instance itself,
    // so templates can call its other public methods.
    public function plugin(string $name): callable
    {
        if (!isset($this->callbacks[$name]) && is_file(dirname(__DIR__, 2) . '/helper/' . $name . '.php')) return $this->helper($name);
        return fn(...$args) => $this->$name(...$args);
    }
    public function getHelperPluginManager(): self { return $this; }
    public function has(string $name): bool { return isset($this->callbacks[$name]); }
    public function inlineScript(): object { return $this; }
    public function headScript(): object { return $this; }
    public function appendFile(string $file): self { $this->assets[] = $file; return $this; }
    public function assetUrl(string $file): string { return '/themes/dre/asset/' . $file; }
    public function params(): self { return $this; }
    public function fromQuery(?string $key = null, $default = null) { return $key === null ? $this->query : ($this->query[$key] ?? $default); }
    /** Every view event a template triggered, as [name, params]. */
    public array $triggered = [];
    public function trigger(...$args): void { $this->triggered[] = $args; }
    public function status(): self { return $this; }
    public function isSiteRequest(): bool { return true; }
    public function __call(string $name, array $args)
    {
        if (isset($this->callbacks[$name])) return ($this->callbacks[$name])(...$args);
        return ($this->helper($name))(...$args);
    }
    public function helper(string $name): object
    {
        $class = 'OmekaTheme\\Helper\\' . $name;
        $file = dirname(__DIR__, 2) . '/helper/' . $name . '.php';
        if (!is_file($file)) throw new LogicException('Unmocked view method: ' . $name);
        require_once $file;
        if (!isset($this->helpers[$name])) { $this->helpers[$name] = new $class(); $this->helpers[$name]->setView($this); }
        return $this->helpers[$name];
    }
}

class ThemeTestResource
{
    public static string $canonicalOrigin = 'https://example.test';
    public array $values = [];
    public array $options = [];
    public $media = null;
    public function __construct(public string $title = 'A record', public int $identifier = 1) {}
    public function id(): int { return $this->identifier; }
    public function resourceName(): string { return 'items'; }
    public function resourceClass() { return null; }
    public function displayTitle($default = null, $lang = null): string { return $this->title; }
    public function displayDescription($default = null, $lang = null): string { return 'Description'; }
    public function primaryMedia() { return $this->media; }
    public function url($site = null, bool $canonical = false): string { return ($canonical ? self::$canonicalOrigin : '') . '/s/a/item/' . $this->id(); }
    public function value(string $term, array $options = []) { $this->options[] = [$term, $options]; return $this->values[$term] ?? ($options['default'] ?? (($options['all'] ?? false) ? [] : null)); }
    public function link($title, $action = null, array $attributes = []): string
    {
        $attrs = '';
        foreach ($attributes as $name => $value) $attrs .= ' ' . $name . '="' . htmlspecialchars((string) $value, ENT_QUOTES) . '"';
        return '<a href="' . $this->url() . '"' . $attrs . '>' . htmlspecialchars((string) $title) . '</a>';
    }
    public function linkRaw($html, ...$args): string { return '<a href="' . $this->url() . '">' . $html . '</a>'; }
}

class ThemeTestValue
{
    public function __construct(public string $text, public string $kind = 'literal', public ?ThemeTestResource $linked = null) {}
    public function type(): string { return $this->kind; }
    public function valueResource() { return $this->linked; }
    public function uri(): string { return $this->text; }
    public function __toString(): string { return $this->text; }
}
