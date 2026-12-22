
<?php
session_start();
require_once 'conexao.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';
$mode = $_POST['mode'] ?? 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Preencha usuário e senha.';
    } elseif ($mode === 'register') {
        $check = $pdo->prepare("SELECT id FROM users WHERE username = :username");
        $check->execute(['username' => $username]);

        if ($check->fetch()) {
            $error = 'Esse nome de usuário já está em uso.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare("INSERT INTO users (username, password) VALUES (:username, :password)");
            $insert->execute([
                'username' => $username,
                'password' => $hash,
            ]);
            $success = 'Conta criada! Agora é só fazer login.';
            $mode = 'login';
        }
    } else {
        $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            header("Location: index.php");
            exit;
        } else {
            $error = 'Usuário ou senha inválidos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiblioHome - Entrar</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .auth-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
        }
        .auth-card {
            width: 100%;
            max-width: 400px;
            background: #ffffff;
            border-radius: 16px;
            padding: 1.75rem;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
        }
        .auth-header {
            background: var(--bg-header);
            color: #ffffff;
            padding: 1.1rem;
            border-radius: 12px;
            margin-bottom: 1.25rem;
            text-align: center;
        }
        .auth-header p {
            font-size: 0.85rem;
            opacity: 0.85;
            margin-top: 0.25rem;
        }
        .auth-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
        }
        .auth-tab {
            flex: 1;
            padding: 0.6rem;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background: #f8fafc;
            font-weight: 600;
            cursor: pointer;
        }
        .auth-tab.active {
            background: var(--bg-header);
            color: #ffffff;
            border-color: var(--bg-header);
        }
        .auth-submit {
            width: 100%;
            margin-top: 0.25rem;
        }
        .alert {
            padding: 0.7rem 0.85rem;
            border-radius: 10px;
            font-size: 0.88rem;
            margin-bottom: 1rem;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }
        .alert-success {
            background: #dcfce7;
            color: #166534;
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <h1>📚 BiblioHome</h1>
                <p>Seu acervo pessoal</p>
            </div>

            <div class="auth-tabs">
                <button type="button" class="auth-tab <?php echo $mode === 'login' ? 'active' : ''; ?>" data-mode="login">Entrar</button>
                <button type="button" class="auth-tab <?php echo $mode === 'register' ? 'active' : ''; ?>" data-mode="register">Criar conta</button>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <input type="hidden" name="mode" id="auth-mode" value="<?php echo htmlspecialchars($mode); ?>">

                <div class="input-group">
                    <label for="username">Usuário</label>
                    <input type="text" id="username" name="username" required autocomplete="username">
                </div>

                <div class="input-group">
                    <label for="password">Senha</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn-primary auth-submit" id="auth-submit">
                    <?php echo $mode === 'register' ? 'Cadastrar' : 'Entrar'; ?>
                </button>
            </form>
        </div>
    </div>

    <script>
        const tabs = document.querySelectorAll('.auth-tab');
        const modeInput = document.getElementById('auth-mode');
        const submitBtn = document.getElementById('auth-submit');
        const passwordInput = document.getElementById('password');

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const mode = tab.getAttribute('data-mode');
                modeInput.value = mode;
                tabs.forEach(t => t.classList.toggle('active', t === tab));
                submitBtn.textContent = mode === 'register' ? 'Cadastrar' : 'Entrar';
                passwordInput.setAttribute('autocomplete', mode === 'register' ? 'new-password' : 'current-password');
            });
        });
    </script>
</body>
</html>