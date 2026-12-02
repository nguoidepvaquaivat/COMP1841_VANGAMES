<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="jokes.css">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body>
    <header><h1>Internet Joke Database</h1></header>
    <nav><ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="jokes.php">Jokes List</a></li>
        <li><a href="addjoke.php">Add a new joke</a></li>
    </ul></nav>
    <main><?= $output ?></main>
    <footer>&copy; IJDB 2023</footer>
</body>
</html>
