<?php
use App\Catalog;
use App\Fmt;
$covers = [];
foreach (Catalog::themes() as $t) $covers[$t['slug']] = $t['media']['poster_small'] ?? $t['media']['poster'] ?? null;
?>
<section class="section blog-head">
  <div class="wrap narrow center">
    <p class="eyebrow"><?= e(t('blog.eyebrow')) ?></p>
    <h1 class="h1"><?= e(t('blog.title')) ?></h1>
    <p class="lead muted"><?= e(t('blog.description')) ?></p>
    <?php if ($postLang !== $lang): ?><p class="muted small"><?= e(t('blog.tr_only')) ?></p><?php endif; ?>
  </div>
</section>
<section class="section blog-list-sec">
  <div class="wrap">
    <?php if (!$posts): ?>
      <p class="muted center"><?= e(t('blog.empty')) ?></p>
    <?php else: ?>
      <div class="blog-grid">
        <?php foreach ($posts as $i => $p): $img = $covers[$p['cover_theme'] ?? ''] ?? null; ?>
          <article class="blog-card<?= $i === 0 && $page === 1 ? ' is-lead' : '' ?>">
            <a class="blog-card-link" href="<?= e(url('/blog/' . $p['slug'], $p['lang'])) ?>">
              <?php if ($img): ?><span class="blog-card-img"><img src="<?= e($img) ?>" alt="" loading="lazy" width="360" height="640"></span><?php endif; ?>
              <span class="blog-card-body">
                <time class="blog-date" datetime="<?= e(substr((string)$p['published_at'], 0, 10)) ?>"><?= e(Fmt::date((string)$p['published_at'])) ?></time>
                <h2 class="blog-card-t"><?= e($p['title']) ?></h2>
                <span class="blog-card-x"><?= e($p['excerpt']) ?></span>
                <span class="blog-more"><?= e(t('blog.read')) ?> →</span>
              </span>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if ($pages > 1): ?>
        <nav class="pager" aria-label="<?= e(t('blog.pages')) ?>">
          <?php if ($page > 1): ?><a class="btn btn-sm btn-ghost" href="<?= e(url('/blog', null, $page - 1 > 1 ? ['s' => $page - 1] : [])) ?>">← <?= e(t('blog.newer')) ?></a><?php endif; ?>
          <span class="muted small"><?= $page ?> / <?= $pages ?></span>
          <?php if ($page < $pages): ?><a class="btn btn-sm btn-ghost" href="<?= e(url('/blog', null, ['s' => $page + 1])) ?>"><?= e(t('blog.older')) ?> →</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
