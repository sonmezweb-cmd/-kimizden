<?php
use App\Fmt;
$tName = $theme ? loc($theme['name']) : null;
?>
<article class="section blog-post" lang="<?= e($post['lang']) ?>">
  <div class="wrap blog-wrap">
    <nav class="crumbs small" aria-label="<?= e(t('blog.crumbs')) ?>">
      <a href="<?= e(url('/')) ?>"><?= e(t('brand.home')) ?></a> <span aria-hidden="true">/</span>
      <a href="<?= e(url('/blog')) ?>"><?= e(t('blog.title')) ?></a>
    </nav>
    <header class="blog-post-head">
      <time class="blog-date" datetime="<?= e(substr((string)$post['published_at'], 0, 10)) ?>"><?= e(Fmt::date((string)$post['published_at'], $post['lang'])) ?></time>
      <h1 class="blog-h1"><?= e($post['title']) ?></h1>
      <?php if ($post['excerpt'] !== ''): ?><p class="blog-lead"><?= e($post['excerpt']) ?></p><?php endif; ?>
    </header>
    <div class="blog-layout">
      <div class="blog-body prose"><?= $post['body_html'] /* kayıtta Blog::sanitize ile temizlendi */ ?>
        <?php if ($faq): ?>
          <section class="blog-faq">
            <h2><?= e(t('blog.faq')) ?></h2>
            <?php foreach ($faq as $f): ?>
              <details class="faq-item"><summary><?= e($f['q']) ?></summary><p><?= e($f['a']) ?></p></details>
            <?php endforeach; ?>
          </section>
        <?php endif; ?>
      </div>
      <aside class="blog-aside">
        <div class="blog-cta">
          <?php if ($cover): ?><img src="<?= e($cover) ?>" alt="<?= e($tName ? t('blog.cover_alt', ['theme' => $tName]) : '') ?>" loading="lazy" width="360" height="640"><?php endif; ?>
          <p class="blog-cta-t"><?= e(t('blog.cta_title')) ?></p>
          <p class="small muted"><?= e(t('blog.cta_text')) ?></p>
          <a class="btn btn-primary btn-block" href="<?= e(url('/koleksiyon')) ?>"><?= e(t('blog.cta_btn')) ?></a>
          <?php if ($theme): ?><a class="btn btn-ghost btn-block" href="<?= e(url('/preview/' . $theme['slug'])) ?>"><?= e(t('theme.live_preview')) ?></a><?php endif; ?>
        </div>
      </aside>
    </div>
    <?php if ($related): ?>
      <section class="blog-related">
        <h2 class="h3"><?= e(t('blog.related')) ?></h2>
        <ul>
          <?php foreach ($related as $r): ?><li><a href="<?= e(url('/blog/' . $r['slug'], $post['lang'])) ?>"><?= e($r['title']) ?></a></li><?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>
  </div>
</article>
