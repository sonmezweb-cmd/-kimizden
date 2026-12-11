<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Blog;
use App\I18n;
use App\Settings;
use App\View;

final class BlogController
{
    private const PER_PAGE = 12;

    public function index(): void
    {
        $page = max(1, (int)($_GET['s'] ?? 1));
        $lang = I18n::$lang;
        // Yazılar Türkçe üretilir; diğer dillerde henüz yazı yoksa Türkçe yazılar gösterilir.
        $postLang = Blog::countPublished($lang) > 0 ? $lang : 'tr';
        $total = Blog::countPublished($postLang);
        $posts = Blog::published($postLang, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        if ($page > 1 && !$posts) abort(404);
        View::show('site/blog_index', [
            'title' => t('blog.title'), 'description' => t('blog.description'), 'hreflang' => true,
            'posts' => $posts, 'page' => $page, 'pages' => (int)ceil($total / self::PER_PAGE), 'postLang' => $postLang,
            'robots' => $page > 1 ? 'noindex, follow' : null,
        ]);
    }

    public function show(string $slug): void
    {
        $post = Blog::find($slug) ?? abort(404);
        $theme = $post['cover_theme'] ? \App\Catalog::themeBySlug($post['cover_theme']) : null;
        $cover = $theme['media']['poster'] ?? null;
        $faq = $post['faq_json'] ? (jdec($post['faq_json']) ?: []) : [];
        $canonical = url('/blog/' . $post['slug'], $post['lang']);
        $site = (string)Settings::get('site.name', 'İkimizden');
        $ld = [[
            '@context' => 'https://schema.org', '@type' => 'BlogPosting',
            'headline' => $post['title'], 'description' => $post['meta_description'],
            'inLanguage' => $post['lang'], 'mainEntityOfPage' => $canonical,
            'datePublished' => gmdate('c', strtotime($post['published_at'] . ' UTC')),
            'dateModified' => gmdate('c', strtotime($post['updated_at'] . ' UTC')),
            'author' => ['@type' => 'Organization', 'name' => $site],
            'publisher' => ['@type' => 'Organization', 'name' => $site, 'logo' => ['@type' => 'ImageObject', 'url' => \App\App::baseUrl() . '/assets/img/logo-720.png']],
        ]];
        if ($cover) $ld[0]['image'] = $cover;
        if ($faq) {
            $ld[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => [
                '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
            ], $faq)];
        }
        View::show('site/blog_show', [
            'title' => $post['title'], 'description' => $post['meta_description'], 'hreflang' => true,
            'altLangs' => [$post['lang']], 'canonical' => $canonical, 'ogType' => 'article', 'ogImage' => $cover,
            'jsonLd' => $ld, 'post' => $post, 'faq' => $faq, 'cover' => $cover, 'theme' => $theme,
            'related' => Blog::related($post),
        ]);
    }

    /** Dış cron hizmetleri için: /cron/blog?key=GİZLİ_ANAHTAR */
    public function cron(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Robots-Tag: noindex');
        $key = (string)($_GET['key'] ?? '');
        $token = (string)Settings::get('blog.cron_token');
        if ($token === '' || !hash_equals($token, $key)) { http_response_code(403); echo "forbidden\n"; return; }
        @set_time_limit(300);
        @ignore_user_abort(true);
        $r = Blog::runDue('cron-url');
        echo ($r['ran'] ? (($r['ok'] ?? false) ? 'OK: ' : 'HATA: ') : 'BEKLE: ') . $r['message'] . "\n";
    }
}
