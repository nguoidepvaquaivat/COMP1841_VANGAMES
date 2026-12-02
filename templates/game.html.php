<section class="detail">
  <img class="detail-cover" src="<?= h($game['image_path']) ?>" alt="<?= h($game['title']) ?> cover">
  <div>
    <p class="eyebrow"><?= h($game['genres'] ?? '') ?></p>
    <h1><?= h($game['title']) ?></h1>
    <p><?= h($game['description']) ?></p>
    <p><strong><?= h($game['developer']) ?></strong> · <?= (int) $game['release_year'] ?> · <span class="rating">★ <?= $game['average_rating'] ?: 'New' ?></span> (<?= (int) $game['review_count'] ?> reviews) · <span class="game-like-total">♥ <?= (int) $game['like_count'] ?> likes</span></p>
    <form action="library_toggle.php" method="post"><input type="hidden" name="game_id" value="<?= (int) $game['id'] ?>"><button class="button button--primary save-button"><span class="heart">♡</span> Save to My Library</button></form>
  </div>
</section>

<section class="review-section game-reviews">
  <div class="section-heading"><h2>Community reviews</h2><a class="button button--primary" href="addreview.php?game_id=<?= (int) $game['id'] ?>">Write Review</a></div>
  <div class="rating-summary" aria-label="Rating summary for <?= h($game['title']) ?>">
    <div class="rating-summary__score"><strong><?= $game['average_rating'] ?: '—' ?></strong><span>out of 5</span><small><?= (int) $game['review_count'] ?> review<?= (int) $game['review_count'] === 1 ? '' : 's' ?></small></div>
    <div class="rating-summary__bars">
      <?php for ($rating = 5; $rating >= 1; $rating--): $count = (int) $game['rating_' . $rating]; $width = (int) $game['review_count'] > 0 ? (int) round(($count / (int) $game['review_count']) * 100) : 0; ?>
      <div><span><?= $rating ?> ★</span><i><b style="width:<?= $width ?>%"></b></i><em><?= $count ?></em></div>
      <?php endfor; ?>
    </div>
  </div>
  <form class="review-sort" method="get"><input type="hidden" name="id" value="<?= (int) $game['id'] ?>"><label>Sort reviews<select name="sort" onchange="this.form.submit()"><option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Newest</option><option value="highest"<?= $sort === 'highest' ? ' selected' : '' ?>>Highest rating</option><option value="lowest"<?= $sort === 'lowest' ? ' selected' : '' ?>>Lowest rating</option></select></label><noscript><button class="button button--secondary" type="submit">Apply</button></noscript></form>
  <?php foreach ($reviews as $review): ?>
  <article class="review-card"><header><div class="avatar"><?= h(strtoupper(substr($review['display_name'], 0, 1))) ?></div><strong><?= h($review['display_name']) ?></strong><span class="stars" aria-label="<?= (int) $review['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $review['rating']) ?></span></header><p><?= h($review['review_text']) ?></p></article>
  <?php endforeach; ?>
</section>
