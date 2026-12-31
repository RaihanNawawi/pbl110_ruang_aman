<?php
require_once __DIR__ . '/../../backend/includes/database.php';
require_once __DIR__ . '/../../backend/includes/helpers.php';
require_once __DIR__ . '/../../backend/includes/request.php';
require_once __DIR__ . '/../../backend/includes/report_tracking.php';

$query = get_input('q', '');
$query = is_string($query) ? trim($query) : '';
$rawCategoryId = get_input('kategori', '');
$categoryId = is_valid_int($rawCategoryId, 1) ? (int) $rawCategoryId : null;

$educationCategories = [];
$articles = [];
$loadFailed = false;

try {
    $pdo = getDBConnection();
    $educationCategories = $pdo->query(
        'SELECT id_edu_category, category_name
         FROM education_categories
         ORDER BY category_name ASC'
    )->fetchAll();

    $conditions = [
        "e.status = 'published'",
        '(e.published_at IS NULL OR e.published_at <= CURRENT_TIMESTAMP)',
    ];
    $params = [];
    if ($categoryId !== null) {
        $conditions[] = 'e.id_edu_category = :id_edu_category';
        $params['id_edu_category'] = $categoryId;
    }
    if ($query !== '') {
        $conditions[] = '(e.title LIKE :title_query OR e.content LIKE :content_query)';
        $params['title_query'] = '%' . $query . '%';
        $params['content_query'] = '%' . $query . '%';
    }

    $stmt = $pdo->prepare(
        'SELECT e.id_content, e.title, e.slug, e.content, e.thumbnail, e.published_at,
                e.created_at, ec.category_name
         FROM education_contents e
         INNER JOIN education_categories ec ON ec.id_edu_category = e.id_edu_category
         WHERE ' . implode(' AND ', $conditions) . '
         ORDER BY COALESCE(e.published_at, e.created_at) DESC, e.id_content DESC'
    );
    $stmt->execute($params);
    $articles = $stmt->fetchAll();
} catch (Throwable $exception) {
    error_log('Load public education articles failed: ' . $exception->getMessage());
    $loadFailed = true;
}

$displayDate = static function (array $article): string {
    $date = $article['published_at'] ?? $article['created_at'] ?? null;
    $timestamp = is_string($date) ? strtotime($date) : false;
    return $timestamp === false ? '' : tracking_format_indonesian_date($date);
};

$featuredArticle = $articles[0] ?? null;
$otherArticles = array_slice($articles, 1);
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
    <section class="mb-4">
      <h1 class="h3 fw-bold">Blog Edukasi RuangAman</h1>
      <p class="text-body-secondary mb-0">
        Temukan informasi mengenai bentuk kekerasan, pencegahan, hak pelapor,
        serta langkah untuk mendapatkan bantuan.
      </p>
    </section>

    <section class="card border-0 shadow-sm mb-4">
      <div class="card-body">
        <form method="get">
          <input type="hidden" name="page" value="edukasi">
          <div class="row g-3">
            <div class="col-12 col-lg-7">
              <label for="cari-artikel" class="form-label small fw-semibold">Cari Artikel</label>
              <div class="input-group">
                <span class="input-group-text" aria-hidden="true"><i class="fa-solid fa-magnifying-glass text-secondary"></i></span>
                <input
                  type="search"
                  class="form-control"
                  id="cari-artikel"
                  name="q"
                  placeholder="Cari topik edukasi..."
                  value="<?= escape_html($query) ?>"
                >
              </div>
            </div>
            <div class="col-12 col-md-7 col-lg-3">
              <label for="kategori-artikel" class="form-label small fw-semibold">Kategori</label>
              <select class="form-select" id="kategori-artikel" name="kategori">
                <option value="">Semua Kategori</option>
                <?php foreach ($educationCategories as $category): ?>
                  <option
                    value="<?= (int) $category['id_edu_category'] ?>"
                    <?= $categoryId === (int) $category['id_edu_category'] ? 'selected' : '' ?>
                  ><?= escape_html((string) $category['category_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-md-5 col-lg-2 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100">
                <i class="fa-solid fa-filter me-2" aria-hidden="true"></i>Cari
              </button>
            </div>
          </div>
        </form>
      </div>
    </section>

    <?php if ($loadFailed): ?>
      <div class="alert alert-warning" role="alert">Artikel edukasi tidak dapat dimuat saat ini.</div>
    <?php elseif ($featuredArticle === null): ?>
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 text-center text-body-secondary">
          Belum ada artikel edukasi yang diterbitkan.
        </div>
      </div>
    <?php else: ?>
      <section class="card border-0 shadow-sm overflow-hidden mb-4">
        <div class="row g-0 align-items-center">
          <div class="col-12 col-md-5 align-self-stretch">
            <?php if (!empty($featuredArticle['thumbnail'])): ?>
              <img
                src="<?= escape_html((string) $featuredArticle['thumbnail']) ?>"
                alt=""
                class="w-100 h-100 object-fit-cover"
                loading="lazy"
              >
            <?php else: ?>
              <div class="d-flex align-items-center justify-content-center h-100 py-5 bg-primary-subtle text-primary">
                <i class="fa-solid fa-book-open-reader display-3" aria-hidden="true"></i>
              </div>
            <?php endif; ?>
          </div>
          <div class="col-12 col-md-7">
            <div class="card-body p-4">
              <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis">Artikel Terbaru</span>
              <div class="small text-body-secondary mt-3"><?= escape_html((string) $featuredArticle['category_name']) ?></div>
              <h2 class="h4 fw-bold mt-2"><?= escape_html((string) $featuredArticle['title']) ?></h2>
              <div class="small text-body-secondary mb-3"><?= escape_html($displayDate($featuredArticle)) ?></div>
              <a
                href="?page=detail-edukasi&amp;slug=<?= rawurlencode((string) $featuredArticle['slug']) ?>"
                class="btn btn-primary"
              >Baca Artikel <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i></a>
            </div>
          </div>
        </div>
      </section>

      <section>
        <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
          <div>
            <h2 class="h5 fw-bold mb-1">Artikel Edukasi</h2>
            <p class="small text-body-secondary mb-0">Informasi untuk membangun lingkungan kampus yang aman.</p>
          </div>
        </div>

        <?php if (count($otherArticles) === 0): ?>
          <p class="small text-body-secondary">Tidak ada artikel lain yang cocok dengan pencarian.</p>
        <?php else: ?>
          <div class="row g-3">
            <?php foreach ($otherArticles as $article): ?>
              <div class="col-12 col-md-6 col-xl-4">
                <article class="card h-100 border-0 shadow-sm overflow-hidden">
                  <?php if (!empty($article['thumbnail'])): ?>
                    <img src="<?= escape_html((string) $article['thumbnail']) ?>" alt="" class="card-img-top object-fit-cover" loading="lazy">
                  <?php else: ?>
                    <div class="d-flex align-items-center justify-content-center py-5 bg-primary-subtle text-primary">
                      <i class="fa-solid fa-book-open fs-1" aria-hidden="true"></i>
                    </div>
                  <?php endif; ?>
                  <div class="card-body d-flex flex-column">
                    <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis align-self-start">
                      <?= escape_html((string) $article['category_name']) ?>
                    </span>
                    <h3 class="h6 fw-bold mt-3"><?= escape_html((string) $article['title']) ?></h3>
                    <div class="small text-body-secondary mb-3"><?= escape_html($displayDate($article)) ?></div>
                    <a
                      href="?page=detail-edukasi&amp;slug=<?= rawurlencode((string) $article['slug']) ?>"
                      class="link-primary fw-semibold small text-decoration-none mt-auto"
                    >Baca Selengkapnya <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i></a>
                  </div>
                </article>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <section class="alert alert-info d-flex gap-3 mt-4 mb-0">
      <i class="fa-solid fa-circle-info fs-4" aria-hidden="true"></i>
      <div>
        <strong>Butuh bantuan lebih lanjut?</strong>
        <p class="mb-2">Jika membutuhkan bantuan atau ingin berkonsultasi, kunjungi halaman Kontak Darurat.</p>
        <a href="?page=kontak-darurat" class="alert-link">
          Lihat Kontak Darurat <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
        </a>
      </div>
    </section>
  </main>

  <div id="app-footer"></div>
</body>
</html>
