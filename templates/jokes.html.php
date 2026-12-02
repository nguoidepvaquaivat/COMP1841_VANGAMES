<p><?= $totalJokes ?> jokes have been submitted to the Internet Joke Database.</p>

<?php if ($jokes === []): ?>
    <p>No jokes have been added yet.</p>
<?php endif; ?>

<?php foreach ($jokes as $joke): ?>
    <blockquote>
        <p>
            <?= htmlspecialchars((string) $joke['joketext'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            <br><?= htmlspecialchars((string) $joke['categoryName'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            (by <a href="mailto:<?= htmlspecialchars((string) $joke['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars((string) $joke['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>)
            <a href="editjoke.php?id=<?= (int) $joke['id'] ?>">Edit</a>
        </p>
        <form action="deletejoke.php" method="post">
            <input type="hidden" name="id" value="<?= (int) $joke['id'] ?>">
            <input type="submit" value="Delete">
        </form>
    </blockquote>
<?php endforeach; ?>
