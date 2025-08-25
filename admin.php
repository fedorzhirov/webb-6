<?php
session_start();

// Простая HTTP-авторизация
if (!isset($_SERVER['PHP_AUTH_USER']) || !isset($_SERVER['PHP_AUTH_PW']) ||
    $_SERVER['PHP_AUTH_USER'] !== 'admin' || $_SERVER['PHP_AUTH_PW'] !== '12345') {
    header('WWW-Authenticate: Basic realm="Admin Area"');
    header('HTTP/1.0 401 Unauthorized');
    echo 'Authentication required.';
    exit;
}

// Подключение к БД
$pdo = new PDO('mysql:host=localhost;dbname=u68548', 'u68548', '2617912');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Удаление заявки
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM applications_languages WHERE application_id = ?");
    $stmt->execute([$id]);

    $stmt = $pdo->prepare("DELETE FROM applications WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: admin.php");
    exit;
}

// Получение всех заявок
$applications = $pdo->query("
    SELECT a.*, GROUP_CONCAT(pl.name SEPARATOR ', ') as languages
    FROM applications a
    LEFT JOIN applications_languages al ON a.id = al.application_id
    LEFT JOIN programming_languages pl ON al.language_id = pl.id
    GROUP BY a.id
")->fetchAll(PDO::FETCH_ASSOC);

// Получение статистики по языкам
$languageStats = $pdo->query("
    SELECT pl.name, COUNT(al.language_id) as count
    FROM programming_languages pl
    LEFT JOIN applications_languages al ON pl.id = al.language_id
    GROUP BY pl.id
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель</title>
</head>
<body>
    <h1>Заявки пользователей</h1>
    <table border="1" cellpadding="5">
        <tr>
            <th>ID</th><th>Имя</th><th>Телефон</th><th>Email</th><th>Дата рождения</th>
            <th>Пол</th><th>Биография</th><th>Согласие</th><th>Языки</th><th>Действия</th>
        </tr>
        <?php foreach ($applications as $app): ?>
            <tr>
                <td><?= $app['id'] ?></td>
                <td><?= htmlspecialchars($app['full_name']) ?></td>
                <td><?= htmlspecialchars($app['phone']) ?></td>
                <td><?= htmlspecialchars($app['email']) ?></td>
                <td><?= $app['birth_date'] ?></td>
                <td><?= $app['gender'] ?></td>
                <td><?= nl2br(htmlspecialchars($app['biography'])) ?></td>
                <td><?= $app['contract_agreed'] ? 'Да' : 'Нет' ?></td>
                <td><?= htmlspecialchars($app['languages']) ?></td>
                <td>
                    <a href="edit.php?id=<?= $app['id'] ?>">Редактировать</a> |
                    <a href="?delete=<?= $app['id'] ?>" onclick="return confirm('Удалить заявку?');">Удалить</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Статистика по языкам программирования</h2>
    <ul>
        <?php foreach ($languageStats as $lang): ?>
            <li><?= htmlspecialchars($lang['name']) ?> — <?= $lang['count'] ?> чел.</li>
        <?php endforeach; ?>
    </ul>
</body>
</html>
