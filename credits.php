<?php
declare(strict_types=1);
require __DIR__ . '/includes/AppFunctions.php';

$title = 'Credits and Sources | VANGAMES';
ob_start(); ?>
<section class="credits-page">
  <header class="page-heading page-heading--minimal"><h1>Credits and sources</h1><p>Game information and cover artwork are used for coursework demonstration only.</p></header>
  <section class="credits-list">
    <article><h2>Game cover artwork</h2><p>Most PC game cover images are served from the official Steam CDN. Nintendo-era Cooking Mama cover art is credited to Nintendo World Report or the relevant game-art catalogue.</p></article>
    <article><h2>Game information</h2><p>Titles, developers, release years and genre descriptions were compiled from official publisher/store listings and are used as sample catalogue data.</p></article>
    <article><h2>Third-party services</h2><p>PHPMailer is used for the Contact email workflow. Sources and external artwork links are retained in the database seed data for traceability.</p></article>
  </section>
</section>
<?php $output = ob_get_clean(); require __DIR__ . '/templates/layout.html.php';
