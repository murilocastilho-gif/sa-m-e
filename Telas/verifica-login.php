<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


require_once __DIR__ . '/conexao.php';


if (!isset($conexao) || !($conexao instanceof mysqli)) {
    if (isset($conn) && $conn instanceof mysqli) {
        $conexao = $conn;
    } elseif (isset($mysqli) && $mysqli instanceof mysqli) {
        $conexao = $mysqli;
    } else {
        $conexao = @new mysqli('localhost', 'root', '', 'ferrorama');
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');


    if (empty($email) || empty($senha)) {
        $_SESSION['erro_login'] = 'Preencha o e-mail e a senha.';
        header('Location: tela-login.php');
        exit();
    }


    $stmt = $conexao->prepare("SELECT id_usuario, nome, email, senha, perfil FROM usuarios WHERE email = ? LIMIT 1");


    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $resultado = $stmt->get_result();


        if ($resultado && $resultado->num_rows === 1) {
            $usuario = $resultado->fetch_assoc();


            // Padronizado exclusivamente com hash seguro (password_verify)
            if (password_verify($senha, $usuario['senha'])) {
                session_regenerate_id(true);
                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nome']       = $usuario['nome'];
                $_SESSION['email']      = $usuario['email'];
                $_SESSION['perfil']     = $usuario['perfil'];


                $stmt->close();
                header('Location: tela-home.php');
                exit();
            } else {
                $_SESSION['erro_login'] = 'Senha incorreta.';
                $stmt->close();
                header('Location: tela-login.php');
                exit();
            }
        } else {
            $_SESSION['erro_login'] = 'E-mail não encontrado.';
            $stmt->close();
            header('Location: tela-login.php');
            exit();
        }
    } else {
        $_SESSION['erro_login'] = 'Erro interno ao consultar o banco de dados.';
        header('Location: tela-login.php');
        exit();
    }
} else {
    header('Location: tela-login.php');
    exit();
}