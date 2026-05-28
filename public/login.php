<?php
require_once __DIR__ . '/../config/config.php';

use App\Auth;
use App\Csrf;

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = Auth::login(trim($_POST['email'] ?? ''), $_POST['senha'] ?? '');
    if ($r === 'ok') {
        header('Location: index.php');
        exit;
    } elseif ($r === 'bloqueado') $erro = 'Muitas tentativas. Aguarde 5 minutos.';
    else                        $erro = 'E-mail ou senha inválidos.';
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="shortcut icon" href="../favicon.ico" type="image/x-icon">
    <title>| Login - Controle de Acesso Bahiafarma</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #0056b3 0%, #003d80 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }

        .card {
            width: 100%;
            max-width: 400px;
            border-radius: 18px;
            border: none;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .3);
        }

        .btn-primary {
            background: #0056b3;
            border: none;
            border-radius: 10px;
            padding: .8rem;
        }

        .form-control {
            border-radius: 10px;
            padding: .75rem 1rem;
        }

        .input-group-text {
            border-radius: 0 10px 10px 0;
            background: #fff;
            cursor: pointer;
            border-left: none;
        }
    </style>
</head>

<body>
    <div class="card p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="fw-bold fs-3" style="color:#0056b3;">BAHIAFARMA</div>
            <div class="text-muted small">Sistema de Controle de Acesso</div>
        </div>
        <?php if ($erro): ?>
            <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
                <i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($erro) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold text-muted small">E-MAIL</label>
                <input type="email" name="email" class="form-control" placeholder="seu@email.com" required autofocus
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold text-muted small">SENHA</label>
                <div class="input-group">
                    <input type="password" name="senha" id="senha" class="form-control" placeholder="••••••••" required style="border-radius:10px 0 0 10px;">
                    <span class="input-group-text" onclick="toggleSenha()"><i class="bi bi-eye" id="eyeIcon"></i></span>
                </div>
            </div>
            <button class="btn btn-primary w-100 fw-bold">Entrar</button>
        </form>
        <div class="mt-4 text-center text-muted" style="font-size: 0.85rem;">
            <strong>© COTIC 2026</strong>. Todos os direitos reservados.
            <br><i class="bi bi-shield-lock me-1"></i>Versão 1.0
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSenha() {
            const s = document.getElementById('senha'),
                i = document.getElementById('eyeIcon');
            s.type = s.type === 'password' ? 'text' : 'password';
            i.className = s.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
        }
    </script>
</body>

</html>