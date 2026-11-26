<?php

// Verifica se a sessão já foi iniciada se não inicia para ler os dados do usuário logado
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1ª Barreira: Se o usuário NÃO estiver logado (sem id_usuario na sessão) manda para o login
if (!isset($_SESSION['id_usuario']) || empty($_SESSION['id_usuario'])) {
    header('Location: tela-login.php');
    exit(); // O exit garante que o PHP pare de executar o restante do código
}

// 2ª Barreira: Verifica se o usuário tem perfil 'Administrador' (ignorando maiúsculas/minúsculas)
// Se for usuário comum, bloqueia o acesso e manda de volta para a tela-home.php
if (!isset($_SESSION['perfil']) || strcasecmp($_SESSION['perfil'], 'Administrador') !== 0) {
    header('Location: tela-home.php');
    exit();
}

// Importa o arquivo de conexão com o banco de dados
require_once __DIR__ . '/conexao.php';

// Garante que a variável $conexao seja uma instância válida do MySQLi (padrão único do sistema)
if (!isset($conexao) || !($conexao instanceof mysqli)) {
    if (isset($conn) && $conn instanceof mysqli) {
        $conexao = $conn;
    } elseif (isset($mysqli) && $mysqli instanceof mysqli) {
        $conexao = $mysqli;
    } else {
        $conexao = @new mysqli('localhost', 'root', '', 'ferrorama');
    }
}

// Verifica na estrutura da tabela 'trens' qual é o nome exato da coluna de velocidade
// Isso evita o erro "Unknown column" caso o banco tenha 'velocidade_maxima' ou 'velocidade'
$colVelocidade = null;
$resCols = $conexao->query("SHOW COLUMNS FROM trens");
if ($resCols) {
    while ($col = $resCols->fetch_assoc()) {
        if ($col['Field'] === 'velocidade_maxima') {
            $colVelocidade = 'velocidade_maxima';
            break;
        } elseif ($col['Field'] === 'velocidade') {
            $colVelocidade = 'velocidade';
        }
    }
}

// Inicializa as variáveis vazias/padrão (usadas quando for um cadastro novo)
$id_trem = null;
$nome_trem = '';
$modelo = '';
$velocidade_maxima = 80;
$status = 'Em Operação';
$modoEdicao = false; // Flag que controla se a tela está em modo Cadastro (false) ou Edição (true)
$erro = '';

// Se veio um ?id= numérico na URL (ex: tela-cadastro-trens.php?id=5), busca o trem no banco
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_trem = (int)$_GET['id']; // Converte para inteiro por segurança
    
    // Usa Prepared Statement (?) para evitar SQL Injection
    $stmt = $conexao->prepare("SELECT * FROM trens WHERE id_trem = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $id_trem); // "i" = integer (inteiro)
        $stmt->execute();
        $res = $stmt->get_result();
        
        // Se encontrou o trem, preenche as variáveis com os dados do banco e ativa o $modoEdicao
        if ($res && $res->num_rows === 1) {
            $dados = $res->fetch_assoc();
            $nome_trem = $dados['nome_trem'] ?? '';
            $modelo = $dados['modelo'] ?? '';
            
            if ($colVelocidade) {
                $velocidade_maxima = $dados[$colVelocidade] ?? 80;
            } else {
                $velocidade_maxima = 80;
            }
            $status = $dados['status'] ?? 'Em Operação';
            $modoEdicao = true;
        }
        $stmt->close();
    }
}



// Executa apenas quando o usuário clica no botão "Salvar" / "Cadastrar" do formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Captura os dados enviados pelo formulário e limpa espaços extras com trim()
    $id_trem = !empty($_POST['id_trem']) ? (int)$_POST['id_trem'] : null;
    $nome_trem = trim($_POST['nome_trem'] ?? '');
    $modelo = trim($_POST['modelo'] ?? '');
    $velocidade_maxima = (int)($_POST['velocidade_maxima'] ?? 80);
    $status = trim($_POST['status'] ?? 'Em Operação');

    // Se veio um id_trem oculto no POST, mantém o modo de edição ativo (caso dê algum erro de validação)
    if ($id_trem) {
        $modoEdicao = true;
    }

    // Validação básica: impede salvar sem nome
    if (empty($nome_trem)) {
        $erro = "Preencha o nome da locomotiva.";
    } else {
        // DECISÃO: Se existe $id_trem, faz UPDATE (atualiza). Se não existe, faz INSERT (cria novo).
        if ($id_trem) {
            // --- MODO EDIÇÃO (UPDATE) ---
            if ($colVelocidade) {
                $sql = "UPDATE trens SET nome_trem = ?, modelo = ?, {$colVelocidade} = ?, status = ? WHERE id_trem = ?";
                $stmt = $conexao->prepare($sql);
                if ($stmt) {
                    // "ssisi" = string, string, integer, string, integer
                    $stmt->bind_param("ssisi", $nome_trem, $modelo, $velocidade_maxima, $status, $id_trem);
                }
            } else {
                $sql = "UPDATE trens SET nome_trem = ?, modelo = ?, status = ? WHERE id_trem = ?";
                $stmt = $conexao->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("sssi", $nome_trem, $modelo, $status, $id_trem);
                }
            }

            // Executa o UPDATE; se der certo, redireciona para a lista antes de carregar qualquer HTML
            if ($stmt && $stmt->execute()) {
                header('Location: tela-lista-de-trens.php');
                exit();
            } else {
                $erro = "Erro ao atualizar locomotiva: " . ($stmt ? $stmt->error : $conexao->error);
            }
            if ($stmt) $stmt->close();

        } else {
            // --- MODO CADASTRO (INSERT) ---
            if ($colVelocidade) {
                $sql = "INSERT INTO trens (nome_trem, modelo, {$colVelocidade}, status) VALUES (?, ?, ?, ?)";
                $stmt = $conexao->prepare($sql);
                if ($stmt) {
                    // "ssis" = string, string, integer, string
                    $stmt->bind_param("ssis", $nome_trem, $modelo, $velocidade_maxima, $status);
                }
            } else {
                $sql = "INSERT INTO trens (nome_trem, modelo, status) VALUES (?, ?, ?)";
                $stmt = $conexao->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("sss", $nome_trem, $modelo, $status);
                }
            }

            // Executa o INSERT; se der certo, redireciona para a lista
            if ($stmt && $stmt->execute()) {
                header('Location: tela-lista-de-trens.php');
                exit();
            } else {
                $erro = "Erro ao cadastrar locomotiva: " . ($stmt ? $stmt->error : $conexao->error);
            }
            if ($stmt) $stmt->close();
        }
    }
}

// O cabeçalho é incluído SÓ AQUI para não gerar HTML antes dos comandos header('Location:...') acima
require_once __DIR__ . '/cabecalho.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-primary text-white p-4 rounded-top-4">
                <h4 class="fw-bold mb-0">
                    <i class="fa-solid fa-train me-2"></i>
                    <!-- Operador ternário: muda o título conforme a flag $modoEdicao -->
                    <?php echo $modoEdicao ? 'Editar Locomotiva' : 'Cadastrar Nova Locomotiva'; ?>
                </h4>
            </div>
            <div class="card-body p-4">
                <!-- Se houver mensagem de erro de validação ou banco, exibe o alerta -->
                <?php if (!empty($erro)): ?>
                    <div class="alert alert-danger py-2 mb-3"><?php echo htmlspecialchars($erro); ?></div>
                <?php endif; ?>

                <form action="tela-cadastro-trens.php" method="POST">
                    <!-- Campo oculto (hidden): envia o ID do trem no POST quando estiver editando -->
                    <?php if ($modoEdicao): ?>
                        <input type="hidden" name="id_trem" value="<?php echo $id_trem; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="nome_trem" class="form-label fw-semibold">Nome / Identificação da Locomotiva</label>
                        <!-- htmlspecialchars() protege contra XSS e mantém o valor digitado no campo -->
                        <input type="text" id="nome_trem" name="nome_trem" class="form-control form-control-lg" required placeholder="Ex: Locomotiva T-100" value="<?php echo htmlspecialchars($nome_trem); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="modelo" class="form-label fw-semibold">Modelo</label>
                        <input type="text" id="modelo" name="modelo" class="form-control" placeholder="Ex: GE U20C / EMD SD70" value="<?php echo htmlspecialchars($modelo); ?>">
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="velocidade_maxima" class="form-label fw-semibold">Velocidade Máxima (km/h)</label>
                            <input type="number" id="velocidade_maxima" name="velocidade_maxima" class="form-control" min="10" max="300" value="<?php echo htmlspecialchars($velocidade_maxima); ?>">
                        </div>

                        <div class="col-md-6">
                            <label for="status" class="form-label fw-semibold">Status</label>
                            <!-- Envia os valores exatos do ENUM do banco ('Em Operação', 'Em Manutenção', 'Inativo') -->
                            <select id="status" name="status" class="form-select">
                                <option value="Em Operação" <?php echo ($status === 'Em Operação' || $status === 'Operacional') ? 'selected' : ''; ?>>Operacional</option>
                                <option value="Em Manutenção" <?php echo ($status === 'Em Manutenção' || $status === 'Manutenção') ? 'selected' : ''; ?>>Manutenção</option>
                                <option value="Inativo" <?php echo ($status === 'Inativo') ? 'selected' : ''; ?>>Inativo</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <a href="tela-lista-de-trens.php" class="btn btn-outline-secondary px-4 fw-semibold">Cancelar</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i>
                            <!-- Muda o texto do botão conforme a flag $modoEdicao -->
                            <?php echo $modoEdicao ? 'Salvar Alterações' : 'Cadastrar Trem'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Inclui o rodapé padrão com os scripts JS do Bootstrap -->
<?php require_once __DIR__ . '/rodape.php'; ?>