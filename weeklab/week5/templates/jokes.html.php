<?php foreach ($jokes as $joke): ?>
    <blockquote>
        <p><?= htmlspecialchars($joke['joketext'], ENT_QUOTES, 'UTF-8') ?></p>
        <form action="deletejoke.php" method="post">
            <input type="hidden" name="id" value="<?= (int) $joke['id'] ?>">
            <input type="submit" value="Delete">
        </form>
    </blockquote>
<?php endforeach; ?>
