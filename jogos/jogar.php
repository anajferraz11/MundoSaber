
<?php
session_start();

require_once "../config/conexao.php";

// Verifica se o aluno está conectado
if (
    !isset($_SESSION["usuario_id"]) ||
    !isset($_SESSION["tipo"]) ||
    $_SESSION["tipo"] !== "aluno"
) {
    header("Location: ../login.php");
    exit;
}

$usuarioId = (int) $_SESSION["usuario_id"];

// Verifica se o ID do jogo foi informado corretamente
if (
    !isset($_GET["id"]) ||
    !filter_var($_GET["id"], FILTER_VALIDATE_INT)
) {
    header("Location: matematica.php");
    exit;
}

$jogoId = (int) $_GET["id"];

// Busca os dados do jogo
$sqlJogo = "SELECT id, titulo, materia, descricao
            FROM jogos
            WHERE id = :id
            AND ativo = 1";

$consultaJogo = $conexao->prepare($sqlJogo);
$consultaJogo->execute([
    ":id" => $jogoId
]);

$jogo = $consultaJogo->fetch(PDO::FETCH_ASSOC);

// Verifica se o jogo existe
if (!$jogo) {
    die("Jogo não encontrado ou indisponível.");
}

// Busca as perguntas do jogo
$sqlPerguntas = "SELECT
                    id,
                    pergunta,
                    alternativa_a,
                    alternativa_b,
                    alternativa_c,
                    alternativa_d
                 FROM perguntas
                 WHERE jogo_id = :jogo_id
                 ORDER BY id ASC";

$consultaPerguntas = $conexao->prepare($sqlPerguntas);
$consultaPerguntas->execute([
    ":jogo_id" => $jogoId
]);

$perguntas = $consultaPerguntas->fetchAll(PDO::FETCH_ASSOC);

// Verifica se existem perguntas cadastradas
if (count($perguntas) === 0) {
    die("Este jogo ainda não possui perguntas cadastradas.");
}

// Identificadores das sessões
$chavePartida = "partida_" . $jogoId;
$chaveResultado = "resultado_salvo_" . $jogoId;
$chaveConquistas = "conquistas_novas_" . $jogoId;

// Inicia uma nova partida se não existir uma em andamento
if (!isset($_SESSION[$chavePartida])) {

    // Limpa o resultado e as conquistas da partida anterior
    unset($_SESSION[$chaveResultado]);
    unset($_SESSION[$chaveConquistas]);

    // Cria uma nova partida
    $_SESSION[$chavePartida] = [
        "respostas" => [],
        "inicio" => time()
    ];
}

// Garante que o campo de respostas exista
if (!isset($_SESSION[$chavePartida]["respostas"])) {
    $_SESSION[$chavePartida]["respostas"] = [];
}

// Mensagem de erro
$erro = "";

// Recebe e registra a resposta do aluno
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $perguntaId = filter_input(
        INPUT_POST,
        "pergunta_id",
        FILTER_VALIDATE_INT
    );

    $respostaAluno = strtoupper(
        trim($_POST["resposta"] ?? "")
    );

    // Verifica se os dados foram enviados corretamente
    if (
        !$perguntaId ||
        !in_array($respostaAluno, ["A", "B", "C", "D"], true)
    ) {

        $erro = "Selecione uma alternativa válida.";

    } else {

        // Verifica se a pergunta pertence ao jogo atual
        $perguntaEncontrada = false;

        foreach ($perguntas as $pergunta) {

            if ((int) $pergunta["id"] === (int) $perguntaId) {
                $perguntaEncontrada = true;
                break;
            }
        }

        if (!$perguntaEncontrada) {

            $erro = "Pergunta inválida.";

        } elseif (
            isset($_SESSION[$chavePartida]["respostas"][$perguntaId])
        ) {

            $erro = "Essa pergunta já foi respondida.";

        } else {

            // Guarda a resposta na sessão
            $_SESSION[$chavePartida]["respostas"][$perguntaId] =
                $respostaAluno;

            // Atualiza a página para evitar envio duplicado
            header("Location: jogar.php?id=" . $jogoId);
            exit;
        }
    }
}

// Recupera as respostas já registradas
$respostasRegistradas = $_SESSION[$chavePartida]["respostas"];

// Verifica quantas perguntas já foram respondidas
$totalPerguntas = count($perguntas);
$totalRespondidas = count($respostasRegistradas);

// Se todas as perguntas foram respondidas, vai para o resultado
if ($totalRespondidas >= $totalPerguntas) {

    header("Location: resultado.php?id=" . $jogoId);
    exit;
}

// Localiza a próxima pergunta sem resposta
$perguntaAtual = null;

foreach ($perguntas as $pergunta) {

    $idPergunta = (int) $pergunta["id"];

    if (!isset($respostasRegistradas[$idPergunta])) {
        $perguntaAtual = $pergunta;
        break;
    }
}

// Verifica se encontrou uma pergunta
if (!$perguntaAtual) {

    header("Location: resultado.php?id=" . $jogoId);
    exit;
}

// Calcula o progresso
$numeroPergunta = $totalRespondidas + 1;

$porcentagem = ($totalRespondidas / $totalPerguntas) * 100;

// Função para proteger textos exibidos na página
function escapar($texto) {
    return htmlspecialchars(
        (string) $texto,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Título e descrição do jogo
$tituloJogo = escapar($jogo["titulo"]);
$descricaoJogo = escapar($jogo["descricao"] ?? "");

// Alternativas da pergunta atual
$alternativas = [
    "A" => $perguntaAtual["alternativa_a"],
    "B" => $perguntaAtual["alternativa_b"],
    "C" => $perguntaAtual["alternativa_c"],
    "D" => $perguntaAtual["alternativa_d"]
];

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo $tituloJogo; ?> | Mundo do Saber</title>

    <link rel="stylesheet" href="../css/painel.css">

    <link rel="stylesheet" href="../css/jogos.css">

</head>

<body>

    <main class="pagina-jogos">

        <section class="pergunta-container">

            <div class="pergunta-topo">

                <div>
                    <h1><?php echo $tituloJogo; ?></h1>

                    <?php if (!empty($descricaoJogo)): ?>
                        <p><?php echo $descricaoJogo; ?></p>
                    <?php endif; ?>
                </div>

                <span>
                    Pergunta <?php echo $numeroPergunta; ?>
                    de <?php echo $totalPerguntas; ?>
                </span>

            </div>

            <div class="pergunta-barra">

                <div
                    class="pergunta-barra-progresso"
                    style="width: <?php echo $porcentagem; ?>%;"
                ></div>

            </div>

            <p class="pergunta-contador">
                Você já respondeu
                <?php echo $totalRespondidas; ?>
                de
                <?php echo $totalPerguntas; ?>
                perguntas.
            </p>

            <h2 class="pergunta-texto">
                <?php echo escapar($perguntaAtual["pergunta"]); ?>
            </h2>

            <?php if (!empty($erro)): ?>

                <div class="mensagem-erro">
                    <?php echo escapar($erro); ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="jogar.php?id=<?php echo $jogoId; ?>">

                <input
                    type="hidden"
                    name="pergunta_id"
                    value="<?php echo (int) $perguntaAtual["id"]; ?>"
                >

                <div class="alternativas">

                    <?php foreach ($alternativas as $letra => $texto): ?>

                        <label class="alternativa">

                            <input
                                type="radio"
                                name="resposta"
                                value="<?php echo $letra; ?>"
                                required
                            >

                            <span class="letra-alternativa">
                                <?php echo $letra; ?>
                            </span>

                            <span class="texto-alternativa">
                                <?php echo escapar($texto); ?>
                            </span>

                        </label>

                    <?php endforeach; ?>

                </div>

                <button type="submit" class="botao-jogar">
                    Confirmar resposta
                </button>

            </form>

            <div class="pergunta-voltar">

                <a href="../aluno/painel.php">
                    Voltar ao painel
                </a>

            </div>

        </section>

    </main>

</body>

</html>
