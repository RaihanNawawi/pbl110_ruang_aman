<?php
require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/request.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

$rawSlug = get_input('slug');
$slug = is_string($rawSlug) ? trim($rawSlug) : '';
$article = null;
$loadFailed = false;

if ($slug === '') {
    http_response_code(404);
} else {
    try {
        $stmt = getDBConnection()->prepare(
            "SELECT e.title, e.content, e.thumbnail, e.published_at, e.created_at, ec.category_name
             FROM education_contents e
             INNER JOIN education_categories ec ON ec.id_edu_category = e.id_edu_category
             WHERE e.slug = :slug
               AND e.status = 'published'
               AND (e.published_at IS NULL OR e.published_at <= CURRENT_TIMESTAMP)
             LIMIT 1"
        );
        $stmt->execute(['slug' => $slug]);
        $article = $stmt->fetch() ?: null;
        if ($article === null) {
            http_response_code(404);
        }
    } catch (Throwable $exception) {
        error_log('Load public education article failed: ' . $exception->getMessage());
        $loadFailed = true;
        http_response_code(500);
    }
}

$articleDate = '';
if (is_array($article)) {
    $rawDate = $article['published_at'] ?? $article['created_at'] ?? null;
    $timestamp = is_string($rawDate) ? strtotime($rawDate) : false;
    if ($timestamp !== false) {
        $articleDate = tracking_format_indonesian_date($rawDate);
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script type="module" src="frontend/js/layout.js"></script>
</head>
<body>
  <div id="app-navbar"></div>

  <main class="container py-4">
    <?php if ($loadFailed): ?>
      <div class="alert alert-warning" role="alert">Artikel edukasi tidak dapat dimuat saat ini.</div>
    <?php elseif ($article === null): ?>
      <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <h1 class="h4 fw-bold">Artikel tidak ditemukan</h1>
          <p class="text-body-secondary">Artikel mungkin sudah diarsipkan atau alamatnya tidak valid.</p>
          <a href="?page=edukasi" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Kembali ke Blog
          </a>
        </div>
      </section>
    <?php else: ?>
      <article class="card border-0 shadow-sm">
        <div class="card-body p-3 p-md-5">
          <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis">
            <?= escape_html((string) $article['category_name']) ?>
          </span>
          <h1 class="h3 fw-bold mt-3"><?= escape_html((string) $article['title']) ?></h1>
          <?php if ($articleDate !== ''): ?>
            <div class="small text-body-secondary mb-4">
              <i class="fa-regular fa-calendar me-1" aria-hidden="true"></i><?= escape_html($articleDate) ?>
            </div>
          <?php endif; ?>

          <?php if (!empty($article['thumbnail'])): ?>
            <img
              src="<?= escape_html((string) $article['thumbnail']) ?>"
              alt=""
              class="img-fluid rounded-3 mb-4"
            >
          <?php endif; ?>

          <div class="article-content">
            <?= nl2br(escape_html((string) $article['content']), false) ?>
          </div>

          <hr class="my-4">
          <div class="d-flex flex-column flex-sm-row justify-content-between gap-3">
            <a href="?page=edukasi" class="btn btn-outline-secondary">
              <i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Kembali ke Blog
            </a>
            <a href="?page=kontak-darurat" class="btn btn-primary">Kontak Darurat</a>
          </div>
        </div>
      </article>
    <?php endif; ?>
  </main>

  <div id="app-footer"></div>
</body>
</html>
