<?php
$pdo = new PDO('mysql:host=localhost;dbname=u68548', 'u68548', '2617912');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die('Неверный ID заявки.');
}

// Обработка сохранения
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("UPDATE applications SET 
        full_name = ?, phone = ?, email = ?, birth_date = ?, gender = ?, biography = ?, contract_agreed = ?
        WHERE id = ?");
    $stmt->execute([
        $_POST['full_name'],
        $_POST['phone'],
        $_POST['email'],
        $_POST['birth_date'],
        $_POST['gender'],
        $_POST['biography'],
        isset($_POST['contract_agreed']) ? 1 : 0,
        $id
    ]);

    // Обновляем любимые языки
    $pdo->prepare("DELETE FROM applications_languages WHERE application_id = ?")->execute([$id]);
    if (!empty($_POST['languages'])) {
        $stmt = $pdo->prepare("INSERT INTO applications_languages (application_id, language_id) VALUES (?, ?)");
        foreach ($_POST['languages'] as $lang_id) {
            $stmt->execute([$id, (int)$lang_id]);
        }
    }

    header("Location: admin.php");
    exit;
}

// Получение данных заявки
$stmt = $pdo->prepare("SELECT * FROM applications WHERE id = ?");
$stmt->execute([$id]);
$app = $stmt->fetch();
if (!$app) {
    die('Заявка не найдена.');
}

// Языки программирования
$languages = $pdo->query("SELECT * FROM programming_languages")->fetchAll(PDO::FETCH_ASSOC);

// Языки, выбранные в заявке
$stmt = $pdo->prepare("SELECT language_id FROM applications_languages WHERE application_id = ?");
$stmt->execute([$id]);
$selectedLangs = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
<head>
    <meta charset="UTF-8">
    <title>Редактирование заявки</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f6f8fa;
            padding: 20px;
            color: #333;
        }

        h1 {
            text-align: center;
            color: #2c3e50;
        }

        form {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }

        label {
            display: block;
            margin-bottom: 15px;
            font-weight: bold;
        }

        input[type="text"],
        input[type="email"],
        input[type="date"],
        select,
        textarea {
            width: 100%;
            padding: 8px 10px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 14px;
        }

        textarea {
            resize: vertical;
        }

        input[type="checkbox"] {
            margin-right: 8px;
        }

        button {
            background-color: #2ecc71;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 16px;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 10px;
        }

        button:hover {
            background-color: #27ae60;
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: #3498db;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        .checkbox-group label {
            font-weight: normal;
        }
    </style>
</head>
<body>
    <h1>Редактирование заявки #<?= $id ?></h1>
    <form method="post">
        <label>ФИО: <input name="full_name" value="<?= htmlspecialchars($app['full_name']) ?>" required></label><br>
        <label>Телефон: <input name="phone" value="<?= htmlspecialchars($app['phone']) ?>" required></label><br>
        <label>Email: <input name="email" type="email" value="<?= htmlspecialchars($app['email']) ?>" required></label><br>
        <label>Дата рождения: <input name="birth_date" type="date" value="<?= $app['birth_date'] ?>" required></label><br>
        <label>Пол:
            <select name="gender">
                <option value="male" <?= $app['gender'] === 'male' ? 'selected' : '' ?>>Мужской</option>
                <option value="female" <?= $app['gender'] === 'female' ? 'selected' : '' ?>>Женский</option>
            </select>
        </label><br>
        <label>Биография:<br>
            <textarea name="biography" rows="4" cols="40"><?= htmlspecialchars($app['biography']) ?></textarea>
        </label><br>
        <label>
            <input type="checkbox" name="contract_agreed" value="1" <?= $app['contract_agreed'] ? 'checked' : '' ?>>
            Согласие с контрактом
        </label><br><br>

        <label>Любимые языки программирования:<br>
            <?php foreach ($languages as $lang): ?>
                <label>
                    <input type="checkbox" name="languages[]" value="<?= $lang['id'] ?>"
                        <?= in_array($lang['id'], $selectedLangs) ? 'checked' : '' ?>>
                    <?= htmlspecialchars($lang['name']) ?>
                </label><br>
            <?php endforeach; ?>
        </label><br>

        <button type="submit">Сохранить изменения</button>
    </form>

    <p><a href="admin.php">← Вернуться к списку заявок</a></p>
</body>
</html>
