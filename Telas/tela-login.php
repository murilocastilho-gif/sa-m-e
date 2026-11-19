<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - M-E Ferrovias </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">

</head>
<body class="page-login">

<div class="login-container">
    <h2 class="login-title"> M-E Ferrovias </h2>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'cadastro_sucesso'): ?>
        <div class="alert alert-success py-2 text-center" role="alert">
            Cadastro realizado com sucesso! Faça login para acessar.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['erro'])): ?>
        <div class="alert alert-danger py-2 text-center" role="alert">
            <?php 
                if ($_GET['erro'] === 'credenciais_invalidas') echo "E-mail ou senha incorretos!";
                elseif ($_GET['erro'] === 'campos_vazios') echo "Preencha todos os campos.";
            ?>
        </div>
    <?php endif; ?>

    <form action="verifica-login.php" method="POST">
        <div class="mb-3">
            <label for="email" class="form-label">E-mail</label>
            <input type="email" id="email" name="email" class="form-control" required placeholder="Digite seu e-mail">
        </div>

        <div class="mb-3">
            <label for="senha" class="form-label">Senha</label>
            <input type="password" id="senha" name="senha" class="form-control" required placeholder="Digite sua senha">
        </div>

        <button type="submit" class="btn-login">Entrar</button>
    </form>
    
</div>

</body>
</html>