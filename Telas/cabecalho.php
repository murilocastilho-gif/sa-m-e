<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$nomeUsuario   = $_SESSION['nome'] ?? 'Operador';
$perfilUsuario = $_SESSION['perfil'] ?? 'Usuario';
$ehAdmin       = (strcasecmp($perfilUsuario, 'Administrador') === 0);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-E Ferrovias - Painel de Controle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
   
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-ferrorama sticky-top py-2">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="tela-home.php">
            <i class="fa-solid fa-train-subway"></i> M-E Ferrovias
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link" href="tela-home.php"><i class="fa-solid fa-house me-1"></i> Início</a>
                </li>

                <?php if ($ehAdmin): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="tala-lista-de-trens.php"><i class="fa-solid fa-train me-1"></i> Trens</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tela-tela-lista-rotas.php"><i class="fa-solid fa-route me-1"></i> Rotas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tela-lista-sensores.php"><i class="fa-solid fa-tower-observation me-1"></i> Sensores</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tela-lista-usuarios.php"><i class="fa-solid fa-users me-1"></i> Usuários</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="tela-tela-lista-rotas.php"><i class="fa-solid fa-route me-1"></i> Consultar Rotas</a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-3">
                <div class="user-badge">
                    <i class="fa-solid fa-circle-user text-info me-1"></i> 
                    <?php echo htmlspecialchars($nomeUsuario); ?> 
                    <span class="badge <?php echo $ehAdmin ? 'bg-danger' : 'bg-primary'; ?> ms-1">
                        <?php echo htmlspecialchars($perfilUsuario); ?>
                    </span>
                </div>
                <a href="logout.php" class="btn btn-outline-danger btn-sm px-3 fw-semibold"><i class="fa-solid fa-right-from-bracket me-1"></i> Sair</a>
            </div>
        </div>
    </div>
</nav>

<div class="content-container">
    <div class="container">