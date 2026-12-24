<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use Symfony\Component\Yaml\Yaml;

class ContentRepository
{
    private GithubFlavoredMarkdownConverter $converter;

    public function __construct(private ?string $basePath = null)
    {
        $this->basePath = $basePath ?: (string) (config('pokeca.content_path') ?: base_path('content'));

        $this->converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * @param  array<string, string>  $glossaryMap
     * @return array<int, array<string, mixed>>
     */
    public function publishedArticles(?int $pillar = null, ?array $glossaryMap = null): array
    {
        $dir = $this->basePath.'/articles';
        if (! is_dir($dir)) {
            return [];
        }

        $today = Carbon::today(config('app.timezone', 'Asia/Tokyo'))->toDateString();
        $glossaryMap ??= $this->glossaryMap();
        $articles = [];

        foreach (glob($dir.'/*.md') ?: [] as $file) {
            $article = $this->parseArticle($file, $glossaryMap);
            if ($article === null) {
                continue;
            }
            if ($article['draft'] === true) {
                continue;
            }
            if ($article['published_on'] > $today) {
                continue;
            }
            if ($pillar !== null && $article['pillar'] !== $pillar) {
                continue;
            }
            $articles[] = $article;
        }

        usort($articles, static function (array $a, array $b): int {
            return strcmp((string) $b['published_on'], (string) $a['published_on']);
        });

        return $articles;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPublishedArticle(string $slug): ?array
    {
        $map = $this->glossaryMap();
        foreach ($this->publishedArticles(null, $map) as $article) {
            if ($article['slug'] === $slug) {
                return $article;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function glossaryTerms(): array
    {
        $dir = $this->basePath.'/glossary';
        if (! is_dir($dir)) {
            return [];
        }

        $publishedBySlug = [];
        foreach ($this->publishedArticles(null, []) as $article) {
            $publishedBySlug[(string) $article['slug']] = $article;
        }

        $terms = [];
        foreach (glob($dir.'/*.md') ?: [] as $file) {
            $raw = (string) file_get_contents($file);
            if (! preg_match('/\A---\R(.*?)\R---\R?(.*)\z/s', $raw, $m)) {
                continue;
            }
            $meta = Yaml::parse($m[1]);
            if (! is_array($meta)) {
                continue;
            }
            $title = trim((string) ($meta['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $reading = trim((string) ($meta['reading'] ?? ''));
            $related = [];
            if (is_array($meta['related'] ?? null)) {
                foreach ($meta['related'] as $slug) {
                    $s = trim((string) $slug);
                    if ($s !== '' && isset($publishedBySlug[$s])) {
                        $related[] = [
                            'slug' => $s,
                            'title' => (string) $publishedBySlug[$s]['title'],
                        ];
                    }
                }
            }

            $terms[] = [
                'title' => $title,
                'reading' => $reading,
                'related' => $related,
                'html' => $this->converter->convert((string) $m[2])->getContent(),
            ];
        }

        usort($terms, static function (array $a, array $b): int {
            $cmp = strcmp((string) $a['reading'], (string) $b['reading']);
            return $cmp !== 0 ? $cmp : strcmp((string) $a['title'], (string) $b['title']);
        });

        return $terms;
    }

    /**
     * @return array<string, string>
     */
    public function glossaryMap(): array
    {
        $dir = $this->basePath.'/glossary';
        if (! is_dir($dir)) {
            return [];
        }

        $map = [];
        foreach (glob($dir.'/*.md') ?: [] as $file) {
            $raw = (string) file_get_contents($file);
            if (! preg_match('/\A---\R(.*?)\R---\R?(.*)\z/s', $raw, $m)) {
                continue;
            }
            $meta = Yaml::parse($m[1]);
            if (! is_array($meta)) {
                continue;
            }
            $title = trim((string) ($meta['title'] ?? ''));
            if ($title !== '') {
                $map[$title] = '#'.rawurlencode($title);
            }
        }

        return $map;
    }

    /**
     * @return array{title: string, html: string}|null
     */
    public function page(string $name): ?array
    {
        $path = $this->basePath.'/pages/'.$name.'.md';
        if (! is_file($path)) {
            return null;
        }

        $raw = (string) file_get_contents($path);
        $title = ucfirst($name);
        if (preg_match('/^#\s+(.+)$/m', $raw, $m)) {
            $title = trim($m[1]);
        }

        return [
            'title' => $title,
            'html' => $this->converter->convert($raw)->getContent(),
        ];
    }

    /**
     * @param  array<string, string>  $glossaryMap
     * @return array{html: string, unregistered: array<int, string>}
     */
    public function renderArticleHtml(string $markdown, array $glossaryMap): array
    {
        $placeholders = [];
        $masked = preg_replace_callback(
            '/(```[\s\S]*?```|`[^`\r\n]+`)/u',
            static function (array $matches) use (&$placeholders): string {
                $key = 'POKCodePlaceHolderX'.count($placeholders).'X';
                $placeholders[$key] = $matches[0];
                return $key;
            },
            $markdown
        ) ?? $markdown;

        $unregistered = [];
        $replaced = preg_replace_callback(
            '/\[\[([^\[\]\r\n]+)\]\]/u',
            static function (array $matches) use ($glossaryMap, &$unregistered): string {
                $term = trim($matches[1]);
                if (isset($glossaryMap[$term])) {
                    return '['.$term.'](/glossary#'.rawurlencode($term).')';
                }
                $unregistered[] = $term;
                return $term;
            },
            $masked
        ) ?? $masked;

        $restored = strtr($replaced, $placeholders);
        $html = $this->converter->convert($restored)->getContent();

        return [
            'html' => $html,
            'unregistered' => array_values(array_unique($unregistered)),
        ];
    }

    /**
     * @param  array<string, string>  $glossaryMap
     * @return array<string, mixed>|null
     */
    private function parseArticle(string $path, array $glossaryMap = []): ?array
    {
        $raw = (string) file_get_contents($path);
        if (! preg_match('/\A---\R(.*?)\R---\R?(.*)\z/s', $raw, $m)) {
            return null;
        }

        $meta = Yaml::parse($m[1]);
        if (! is_array($meta)) {
            return null;
        }

        $slug = (string) ($meta['slug'] ?? pathinfo($path, PATHINFO_FILENAME));
        $publishedOn = $this->normalizeDate($meta['published_on'] ?? '');
        $checkedOn = $this->normalizeDate($meta['checked_on'] ?? '');
        $pillar = (int) ($meta['pillar'] ?? 0);
        $draft = (bool) ($meta['draft'] ?? false);

        $sources = [];
        if (is_array($meta['sources'] ?? null)) {
            foreach ($meta['sources'] as $source) {
                if (! is_array($source)) {
                    continue;
                }
                $name = trim((string) ($source['name'] ?? ''));
                $url = trim((string) ($source['url'] ?? ''));
                if ($name !== '' && $this->isSafeUrl($url)) {
                    $sources[] = ['name' => $name, 'url' => $url];
                }
            }
        }

        $rendered = $this->renderArticleHtml((string) $m[2], $glossaryMap);

        return [
            'title' => (string) ($meta['title'] ?? $slug),
            'slug' => $slug,
            'pillar' => $pillar,
            'published_on' => $publishedOn,
            'checked_on' => $checkedOn,
            'draft' => $draft,
            'sources' => $sources,
            'markdown' => (string) $m[2],
            'html' => $rendered['html'],
            'unregistered_terms' => $rendered['unregistered'],
        ];
    }

    private function normalizeDate(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->timezone(config('app.timezone', 'Asia/Tokyo'))->toDateString();
        }
        if (is_int($value) || is_float($value)) {
            return Carbon::createFromTimestamp((int) $value, config('app.timezone', 'Asia/Tokyo'))->toDateString();
        }

        return trim((string) $value);
    }

    private function isSafeUrl(string $url): bool
    {
        return (bool) preg_match('#\Ahttps?://#i', $url);
    }
}
