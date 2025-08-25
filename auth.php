<?php
session_start();
$pdo = new PDO("mysql:host=localhost;dbname=u68548;charset=utf8", 'u68548', '2617912');

$secret_key = "super_secret_key_change_this";

function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function generate_jwt($payload, $secret) {
    $header = base64url_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
    $payload = base64url_encode(json_encode($payload));
    $signature = base64url_encode(hash_hmac('sha256', "$header.$payload", $secret, true));
    return "$header.$payload.$signature";
}

function validate_jwt($jwt, $secret) {
    if (count(explode('.', $jwt)) !== 3) return false;
    [$header, $payload, $signature] = explode('.', $jwt);
    $valid_signature = base64url_encode(hash_hmac('sha256', "$header.$payload", $secret, true));
    if (!hash_equals($valid_signature, $signature)) return false;
    return json_decode(base64_decode(strtr($payload, '-_', '+/')), true);
}

// =========== Авторизация ===========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'], $_POST['password'])) {
    $login = trim($_POST['login']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT id, password_hash FROM users WHERE login = ?");
    $stmt->execute([$login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password_hash'])) {
        $payload = [
            'user_id' => $user['id'],
            'exp' => time() + 3600
        ];
        echo json_encode([
            'token' => generate_jwt($payload, $secret_key)
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Неверный логин или пароль']);
    }
    exit;
}

// =========== Обновление анкеты ===========

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['updateApplication'])) {
    $token = $_POST['updateApplication'];
    $decoded = validate_jwt($token, $secret_key);

    if (!$decoded || $decoded['exp'] < time()) {
        echo json_encode(['success' => false, 'error' => 'Invalid token']);
        exit;
    }

    $user_id = $decoded['user_id'];

    $stmt = $pdo->prepare("UPDATE applications SET full_name = ?, email = ?, phone = ?, gender = ?, biography = ? WHERE user_id = ?");
    $result = $stmt->execute([
        $_POST['full_name'] ?? '',
        $_POST['email'] ?? '',
        $_POST['phone'] ?? '',
        $_POST['gender'] ?? '',
        $_POST['biography'] ?? '',
        $user_id
    ]);

    echo json_encode(['success' => $result]);
    exit;
}


// =========== Получение анкеты ===========
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['getApplication'])) {
    $token = $_GET['getApplication'];
    $decoded = validate_jwt($token, $secret_key);

    if (!$decoded || $decoded['exp'] < time()) {
        echo json_encode(['success' => false, 'error' => 'Invalid token']);
        exit;
    }

    $user_id = $decoded['user_id'];

    $stmt = $pdo->prepare("SELECT * FROM applications WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($application) {
        echo json_encode(['success' => true, 'application' => $application]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Заявка не найдена']);
    }

    exit;
}

// =========== Проверка токена ===========
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['checkToken'])) {
    $token = $_GET['checkToken'];
    $decoded = validate_jwt($token, $secret_key);
    if ($decoded && $decoded['exp'] > time()) {
        echo json_encode(['success' => true, 'user_id' => $decoded['user_id']]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>JWT Авторизация</title>
    <style>
        body {
            font-family: sans-serif;
            background: #f6f8fa;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .box {
            background: white;
            padding: 2em;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            width: 350px;
        }
        .box h2 {
            margin-bottom: 1em;
        }
        .box input {
            width: 100%;
            padding: 0.6em;
            margin-bottom: 1em;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .box button {
            width: 100%;
            padding: 0.6em;
            background: #28a745;
            color: white;
            border: none;
            font-weight: bold;
            cursor: pointer;
            border-radius: 5px;
        }
        .logout {
            background: #dc3545;
        }
        .error { color: red; }
        .hidden { display: none; }
        .data-label {
            font-weight: bold;
        }
        .admin-button {
            display: inline-block;
            text-align: center;
            background: #007bff;
            color: white;
            padding: 0.6em;
            margin-top: 1em;
            border-radius: 5px;
            text-decoration: none;
        }
        .admin-button:hover {
            background: #0056b3;
        }
        .order-button {
            display: inline-block;
            text-align: center;
            background:rgb(32, 216, 130);
            color: white;
            padding: 0.6em;
            margin-top: 1em;
            border-radius: 5px;
            text-decoration: none;
        }
        .order-button:hover {
            background: #0056b3;
        }
        .row {
        margin-top: 1em;
        display: flex;
        gap: 1em;
        justify-content: center;
        }

    </style>
</head>
<body>
<div class="box" id="login-box">
    <h2>Вход</h2>
    <input type="text" id="login" placeholder="Логин">
    <input type="password" id="password" placeholder="Пароль">
    <button onclick="login()">Войти</button>
    <div id="login-error" class="error"></div>
    <div class="row">
    <a href="http://u68548.kubsu-dev.ru/task6/index.php" class="order-button">Заявка</a>
    <a href="http://u68548.kubsu-dev.ru/task6/admin.php" class="admin-button">Перейти в админку</a>   
    </div>
</div>

<div class="box hidden" id="protected-box">
    <h2>Добро пожаловать, <span id="user-id"></span></h2>
    <div id="application-data">
        <p><span class="data-label">ФИО:</span> <span id="app-fullname">-</span></p>
        <p><span class="data-label">Email:</span> <span id="app-email">-</span></p>
        <p><span class="data-label">Телефон:</span> <span id="app-phone">-</span></p>
        <p><span class="data-label">Пол:</span> <span id="app-gender">-</span></p>
        <p><span class="data-label">Биография:</span> <span id="app-bio">-</span></p>
    </div>
    <button onclick="enableEdit()">Редактировать</button>

    <form id="edit-form" class="hidden" onsubmit="saveChanges(event)">
        <input type="text" id="edit-fullname" placeholder="ФИО">
        <input type="email" id="edit-email" placeholder="Email">
        <input type="text" id="edit-phone" placeholder="Телефон">
        <input type="text" id="edit-gender" placeholder="Пол">
        <textarea id="edit-bio" placeholder="Биография"></textarea>
        <button type="submit">Сохранить</button>
    </form>

    <button class="logout" onclick="logout()">Выйти</button>

   
</div>

<script>
async function login() {
    const login = document.getElementById("login").value;
    const password = document.getElementById("password").value;
    const errorDiv = document.getElementById("login-error");

    const formData = new FormData();
    formData.append("login", login);
    formData.append("password", password);

    const res = await fetch("", {
        method: "POST",
        body: formData
    });

    const data = await res.json();

    if (res.ok && data.token) {
        localStorage.setItem("jwt_token", data.token);
        showProtected();
    } else {
        errorDiv.textContent = data.error || "Ошибка авторизации";
    }
}

async function showProtected() {
    const token = localStorage.getItem("jwt_token");
    if (!token) return;

    const res = await fetch("?checkToken=" + token);
    const data = await res.json();

    if (data.success) {
        document.getElementById("login-box").classList.add("hidden");
        document.getElementById("protected-box").classList.remove("hidden");
        document.getElementById("user-id").textContent = data.user_id;
        loadApplication();
    } else {
        logout();
    }
}

async function loadApplication() {
    const token = localStorage.getItem("jwt_token");
    const res = await fetch("?getApplication=" + token);
    const data = await res.json();

    if (data.success) {
        const app = data.application;
        document.getElementById("app-fullname").textContent = app.full_name || '-';
        document.getElementById("app-email").textContent = app.email || '-';
        document.getElementById("app-phone").textContent = app.phone || '-';
        document.getElementById("app-gender").textContent = app.gender || '-';
        document.getElementById("app-bio").textContent = app.biography || '-';
    } else {
        alert("Ошибка загрузки данных: " + (data.error || ""));
    }
}

function enableEdit() {
    document.getElementById("edit-form").classList.remove("hidden");

    // Заполняем форму текущими значениями
    document.getElementById("edit-fullname").value = document.getElementById("app-fullname").textContent;
    document.getElementById("edit-email").value = document.getElementById("app-email").textContent;
    document.getElementById("edit-phone").value = document.getElementById("app-phone").textContent;
    document.getElementById("edit-gender").value = document.getElementById("app-gender").textContent;
    document.getElementById("edit-bio").value = document.getElementById("app-bio").textContent;
}

async function saveChanges(event) {
    event.preventDefault();

    const token = localStorage.getItem("jwt_token");

    const formData = new FormData();
    formData.append("updateApplication", token);
    formData.append("full_name", document.getElementById("edit-fullname").value);
    formData.append("email", document.getElementById("edit-email").value);
    formData.append("phone", document.getElementById("edit-phone").value);
    formData.append("gender", document.getElementById("edit-gender").value);
    formData.append("biography", document.getElementById("edit-bio").value);

    const res = await fetch("", {
        method: "POST",
        body: formData
    });

    const data = await res.json();
    if (data.success) {
        alert("Данные обновлены");
        loadApplication();
        document.getElementById("edit-form").classList.add("hidden");
    } else {
        alert("Ошибка обновления: " + (data.error || ""));
    }
}


function logout() {
    localStorage.removeItem("jwt_token");
    location.reload();
}

window.onload = showProtected;
</script>
</body>
</html>
