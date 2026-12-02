<?php if ($errorMessage !== ''): ?>
    <p class="errors"><?= htmlspecialchars($errorMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>

<form action="" method="post">
    <input type="hidden" name="jokeid" value="<?= (int) $joke['id'] ?>">
    <label for="joketext">Edit your joke here:</label>
    <textarea id="joketext" name="joketext" rows="3" cols="40" required><?= htmlspecialchars((string) $joke['joketext'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
    <input type="submit" name="submit" value="Save">
</form>
