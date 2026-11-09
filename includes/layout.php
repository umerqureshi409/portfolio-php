<?php
/**
 * Shared page chrome for the public site: <head>, header/navigation, footer, scripts,
 * plus a few presentation helpers (icons, skill meter).
 */
declare(strict_types=1);

require_once __DIR__ . '/signature.php';

/** Inline SVG icons. Decorative: always aria-hidden. */
function icon(string $name, int $size = 18): string
{
    $paths = [
        'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon'     => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
        'download' => '<path d="M12 3v12m0 0 4-4m-4 4-4-4M4 20h16"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="m3 7 9 6 9-6"/>',
        'github'   => '<path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 0 0-1.3-3.2 4.2 4.2 0 0 0-.1-3.2s-1.1-.3-3.5 1.3a12 12 0 0 0-6.2 0C6.5 2.8 5.4 3.1 5.4 3.1a4.2 4.2 0 0 0-.1 3.2A4.6 4.6 0 0 0 4 9.5c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V21"/>',
        'linkedin' => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2zM4 2a2 2 0 1 1 0 4 2 2 0 0 1 0-4z"/>',
        'copy'     => '<rect x="9" y="9" width="11" height="11" rx="1"/><path d="M5 15V5a1 1 0 0 1 1-1h10"/>',
        'check'    => '<path d="m4 12 5 5L20 6"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
        'up'       => '<path d="M12 19V5m0 0-6 6m6-6 6 6"/>',
        'pin'      => '<path d="M12 21s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
        'arrow'    => '<path d="M7 17 17 7M8 7h9v9"/>',
        'down'     => '<path d="M12 5v14m0 0 6-6m-6 6-6-6"/>',
    ];
    $inner = $paths[$name] ?? '';
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
}

/** Splits a sentence into <span class="w"> words so CSS can colour them one by one as the page scrolls. */
function words_wrap(string $text): string
{
    $out = '';
    $i = 0;
    foreach (preg_split('/\s+/', trim($text)) ?: [] as $word) {
        if ($word !== '') {
            $out .= '<span class="w" style="--wi:' . $i++ . '">' . e($word) . '</span> ';
        }
    }
    return rtrim($out);
}

function nav_items(): array
{
    return [
        'home'     => ['label' => 'Home',                 'href' => url('')],
        'skills'   => ['label' => 'Skills and education', 'href' => url('skills.php')],
        'projects' => ['label' => 'Projects',             'href' => url('projects.php')],
        'contact'  => ['label' => 'Contact',              'href' => url('contact.php')],
    ];
}

/**
 * @param array{title?:string,description?:string,page?:string,hero?:bool} $o
 */
function page_start(array $o): void
{
    $brand = setting('brand_name', 'Umer Qureshi');
    $title = ($o['title'] ?? '') !== '' ? $o['title'] . ' | ' . $brand : $brand . ' | ' . setting('role_title');
    $desc  = $o['description'] ?? setting('hero_intro');
    $page  = $o['page'] ?? '';
    $site  = rtrim((string) cfg('app.site_url'), '/');
    ?>
<!doctype html>
<html lang="en" data-theme="dark" data-bs-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e(truncate($desc, 160)) ?>">
<meta name="theme-color" content="#091046">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e(truncate($desc, 200)) ?>">
<?php if ($site !== ''): ?><meta property="og:image" content="<?= e($site . asset('img/og.png')) ?>"><?php endif; ?>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preload" href="<?= e(url('assets/fonts/bricolage-grotesque-latin-wdth.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
<script nonce="<?= e(nonce()) ?>">
(function(){try{var t=localStorage.getItem('theme');if(t!=='light'&&t!=='dark'){t=matchMedia('(prefers-color-scheme: light)').matches?'light':'dark';}
var d=document.documentElement;d.dataset.theme=t;d.dataset.bsTheme=t;}catch(e){}document.documentElement.classList.add('js');})();
</script>
</head>
<body class="page-<?= e($page) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<div class="ruler" aria-hidden="true"><i class="ruler__mark"></i></div>

<header class="site-header">
  <div class="container-xxl">
    <nav class="header-pill navbar navbar-expand-lg" aria-label="Primary">
      <a class="brand" href="<?= e(url('')) ?>" aria-label="<?= e($brand) ?>, home">
        <img src="<?= e(asset('img/mark.svg')) ?>" width="36" height="36" alt="">
        <span class="brand__name"><?= e($brand) ?></span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav-collapse"
              aria-controls="nav-collapse" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler__bars" aria-hidden="true"><i></i><i></i></span>
      </button>
      <div class="collapse navbar-collapse" id="nav-collapse">
        <ul class="navbar-nav">
          <?php foreach (nav_items() as $key => $item): ?>
            <li class="nav-item">
              <a class="nav-link<?= $key === $page ? ' active' : '' ?>" href="<?= e($item['href']) ?>"<?= $key === $page ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="nav-tools">
          <button type="button" class="tool-btn tool-btn--wide" data-palette-open aria-haspopup="dialog">
            <?= icon('search', 18) ?><span>Jump to</span><kbd>Ctrl K</kbd>
          </button>
          <button type="button" class="tool-btn" data-theme-toggle aria-label="Switch colour theme">
            <span class="theme-icon theme-icon--moon"><?= icon('moon') ?></span>
            <span class="theme-icon theme-icon--sun"><?= icon('sun') ?></span>
          </button>
        </div>
      </div>
    </nav>
  </div>
</header>

<main id="main" tabindex="-1">
<?php
}

/**
 * @param bool $withHero load the hero module (home page only)
 */
function page_end(bool $withHero = false, bool $showCta = true): void
{
    $brand  = setting('brand_name', 'Umer Qureshi');
    $email  = setting('email');
    $github = safe_href(setting('github_url'));
    $linked = safe_href(setting('linkedin_url'));
    $resume = setting('resume_path');
    $palette = [
        'pages' => array_map(static fn($i) => ['label' => $i['label'], 'href' => $i['href']], array_values(nav_items())),
        'projects' => array_map(static fn($p) => [
            'label' => $p['title'], 'href' => url('projects.php') . '#' . $p['slug'], 'hint' => $p['category_name'], 'find' => implode(' ', $p['tech']),
        ], get_projects()),
        'actions' => array_values(array_filter([
            $resume !== '' ? ['label' => 'Download résumé (PDF)', 'href' => url($resume), 'download' => true] : null,
            $email !== '' ? ['label' => 'Email ' . $email, 'href' => 'mailto:' . $email] : null,
            $github !== '' ? ['label' => 'Open GitHub profile', 'href' => $github, 'external' => true] : null,
            ['label' => 'Switch colour theme', 'action' => 'theme'],
        ])),
    ];
    ?>
</main>

<?php if ($showCta): ?>
<section class="cta tone-crimson" aria-labelledby="cta-title">
  <div class="container-xxl">
    <h2 id="cta-title" class="cta__title">Have a system that needs to stay up?</h2>
    <div class="cta__row">
      <p class="cta__text">Tell me what you are building. I reply to every message myself.</p>
      <a class="btn btn-signal btn-lg" data-magnetic href="<?= e(url('contact.php')) ?>">Write to me <?= icon('arrow', 20) ?></a>
    </div>
  </div>
</section>
<?php endif; ?>

<footer class="site-footer">
  <div class="container-xxl footer-grid">
    <div>
      <p class="footer-brand"><?= e(setting('owner_name', $brand)) ?></p>
      <p class="footer-muted"><?= e(setting('footer_note')) ?></p>
    </div>
    <nav aria-label="Footer">
      <ul class="footer-links">
        <?php foreach (nav_items() as $item): ?>
          <li><a href="<?= e($item['href']) ?>"><?= e($item['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <ul class="footer-links">
      <?php if ($email !== ''): ?><li><a href="mailto:<?= e($email) ?>"><?= icon('mail', 18) ?> <?= e($email) ?></a></li><?php endif; ?>
      <?php if ($github !== ''): ?><li><a href="<?= e($github) ?>" rel="noopener"><?= icon('github', 18) ?> GitHub</a></li><?php endif; ?>
      <?php if ($linked !== ''): ?><li><a href="<?= e($linked) ?>" rel="noopener"><?= icon('linkedin', 18) ?> LinkedIn</a></li><?php endif; ?>
      <?php if ($resume !== ''): ?><li><a href="<?= e(url($resume)) ?>" download><?= icon('download', 18) ?> Résumé (PDF)</a></li><?php endif; ?>
    </ul>
    <div class="footer-time">
      <p class="footer-muted">Local time in <?= e(setting('location')) ?></p>
      <p class="readout" aria-live="off"><time data-clock datetime="">--:--:--</time> <span class="readout__unit">PKT</span></p>
    </div>
  </div>
  <div class="container-xxl footer-base">
    <p>&copy; <?= date('Y') ?> <?= e(setting('owner_name', $brand)) ?></p>
    <a class="to-top" href="#main"><?= icon('up', 16) ?> Back to top</a>
  </div>
  <p class="footer-mark" aria-hidden="true"><?= e($brand) ?></p>
</footer>

<dialog class="palette" id="palette" aria-label="Jump to a page or project">
  <div class="palette__box">
    <div class="palette__field">
      <?= icon('search', 20) ?>
      <input type="text" id="palette-input" placeholder="Type a page, project or action" autocomplete="off" spellcheck="false"
             role="combobox" aria-expanded="true" aria-controls="palette-list" aria-autocomplete="list" aria-label="Search pages, projects and actions">
      <button type="button" class="tool-btn" data-palette-close aria-label="Close"><?= icon('close', 18) ?></button>
    </div>
    <ul class="palette__list" id="palette-list" role="listbox" aria-label="Results"></ul>
  </div>
</dialog>
<script type="application/json" id="palette-data"><?= json_encode($palette, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<?php if ($withHero): ?><script src="<?= e(asset('js/hero.js')) ?>" defer></script><?php endif; ?>
</body>
</html>
<?php
}
