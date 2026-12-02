<?php if ($errorMessage !== ''): ?>
    <p class="errors"><?= htmlspecialchars($errorMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>

<form action="" method="post">
    <label for="joketext">Type your joke here:</label>
    <textarea id="joketext" name="joketext" rows="3" cols="40" required><?= htmlspecialchars($joketext, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>

    <label for="authorid">Author:</label>
    <select id="authorid" name="authorid" required>
        <option value="">Choose an author</option>
        <?php foreach ($authors as $author): ?>
            <option value="<?= (int) $author['id'] ?>"<?= (string) (int) $author['id'] === $selectedAuthorId ? ' selected' : '' ?>><?= htmlspecialchars((string) $author['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>

    <label for="categoryid">Category:</label>
    <select id="categoryid" name="categoryid" required>
        <option value="">Choose a category</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?= (int) $category['id'] ?>"<?= (string) (int) $category['id'] === $selectedCategoryId ? ' selected' : '' ?>><?= htmlspecialchars((string) $category['categoryName'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>

    <input type="submit" name="submit" value="Add"<?= $authors === [] || $categories === [] ? ' disabled' : '' ?>>
</form>
