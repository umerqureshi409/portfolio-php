<?php
/**
 * Page not found. Apache sends unknown addresses here (see .htaccess); PHP's built-in server does not.
 */
declare(strict_types=1);
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/layout.php';

http_response_code(404);
page_start([
    'title'       => 'Page not found',
    'page'        => '404',
    'description' => 'That page does not exist.',
]);
?>
<section class="lost tone-nil" aria-labelledby="lost-title">
  <div class="container-xxl">
    <p class="lost__code" aria-hidden="true">404</p>
    <h1 id="lost-title" class="lost__title">This page is not here.</h1>
    <p class="lost__text">The address may have changed or been mistyped. These are the places that do exist.</p>
    <div class="hero__actions">
      <a class="btn btn-signal btn-lg" data-magnetic href="<?= e(url('')) ?>">Go to the home page <?= icon('arrow', 20) ?></a>
      <a class="btn btn-line btn-lg" href="<?= e(url('projects.php')) ?>">See the projects</a>
    </div>
  </div>
</section>
<?php
page_end(false, false);
