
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

// Busca os jogos de Português disponíveis
$sql = "SELECT id, titulo, descricao, dificuldade
        FROM jogos
        WHERE materia = 'portugues'
        AND ativo = 1
        ORDER BY id ASC";

$consulta = $conexao->prepare($sql);
$consulta->execute();

$jogos = $consulta->fetchAll(PDO::FETCH_ASSOC);

// Protege os textos exibidos na página
function escapar($texto) {
    return htmlspecialchars(
        (string) $texto,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Jogos de Português | Mundo do Saber</title>

    <link rel="stylesheet" href="../css/painel.css">
    <link rel="stylesheet" href="../css/jogos.css">
</head>

<body>

    <main class="pagina-jogos">

        <section class="pergunta-container">

            <div class="pergunta-topo">
                <div>
                    <h1>📚 Aventuras de Português</h1>

                    <p>
                        Explore palavras, descubra significados
                        e aprenda brincando!
                    </p>
                </div>
            </div>

            <div class="grade-jogos">

                <?php if (count($jogos) > 0): ?>

                    <?php foreach ($jogos as $jogo): ?>

                        <article class="card-jogo">

                            <h2>
                                <?php echo escapar($jogo["titulo"]); ?>
                            </h2>

                            <p>
                                <?php echo escapar($jogo["descricao"]); ?>
                            </p>

                            <p>
                                <strong>Dificuldade:</strong>
                                <?php echo ucfirst(escapar($jogo["dificuldade"])); ?>
                            </p>

                            <a
                                href="jogar.php?id=<?php echo (int) $jogo["id"]; ?>"
                                class="botao-jogar"
                            >
                                Jogar agora
                            </a>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>Nenhum jogo de Português está disponível no momento.</p>

                <?php endif; ?>

            </div>

            <div class="pergunta-voltar">
                <a href="../aluno/painel.php">
                    Voltar ao painel
                </a>
            </div>

        </section>

    </main>

</body>
</html>
