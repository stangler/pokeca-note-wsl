<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use Symfony\Component\Yaml\Yaml;

class ContentRepository
{
    private GithubFlavoredMarkdownConverter $converter;

    public function __construct(private readonly string $basePath)
    {
        $this->converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function publishedArticles(?int $pillar = null): array
    {
        $dir = $this->basePath.'/articles';
        if (! is_dir($dir)) {
            return [];
        }

        $today = Carbon::today(config('app.timezone', 'Asia/Tokyo'))->toDateString();
        $articles = [];

        foreach (glob($dir.'/*.md') ?: [] as $file) {
            $article = $this->parseArticle($file);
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
        foreach ($this->publishedArticles() as $article) {
            if ($article['slug'] === $slug) {
                return $article;
            }
        }

        return null;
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
     * @return array<string, mixed>|null
     */
    private function parseArticle(string $path): ?array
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

        return [
            'title' => (string) ($meta['title'] ?? $slug),
            'slug' => $slug,
            'pillar' => $pillar,
            'published_on' => $publishedOn,
            'checked_on' => $checkedOn,
            'draft' => $draft,
            'sources' => $sources,
            'html' => $this->converter->convert((string) $m[2])->getContent(),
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
