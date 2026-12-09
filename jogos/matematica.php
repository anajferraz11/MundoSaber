<?php
session_start();

require_once "../config/conexao.php";

// Verifica se o aluno está conectado
if (!isset($_SESSION["usuario_id"]) || $_SESSION["tipo"] !== "aluno") {
    header("Location: ../login.php");
    exit;
}

// Busca os jogos ativos de Matemática
$sql = "SELECT id, titulo, descricao, dificuldade
        FROM jogos
        WHERE materia = :materia
        AND ativo = 1
        ORDER BY id ASC";

$consulta = $conexao->prepare($sql);
$consulta->execute([
    ":materia" => "matematica"
]);

$jogos = $consulta->fetchAll();

// Define um emoji para cada jogo
function iconeJogo($titulo) {
    if (stripos($titulo, "pizzaria") !== false) {
        return "🍕";
    }

    if (stripos($titulo, "mercado") !== false) {
        return "🛒";
    }

    return "🧮";
}

// Traduz a dificuldade
function nomeDificuldade($dificuldade) {
    $dificuldades = [
        "facil" => "Fácil",
        "medio" => "Médio",
        "dificil" => "Difícil"
    ];

    return $dificuldades[$dificuldade] ?? ucfirst($dificuldade);
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Jogos de Matemática | Mundo do Saber</title>

    <link rel="stylesheet" href="../css/painel.css">
    <link rel="stylesheet" href="../css/jogos.css">
</head>

<body>

    <main class="pagina-jogos tema-matematica">

        <header class="cabecalho-jogos matematica">

            <div class="jogos-emoji">🔢</div>

            <h1>Desafios de Matemática</h1>

            <p>
                Prepare-se para aprender, resolver desafios
                e se divertir com os números!
            </p>

            <div class="jogos-enfeites">🍕 🔢 🧮 🛒</div>

        </header>

        <section class="secao-lista-jogos">

            <div class="titulo-secao-jogos">
                <div>
                    <h2>🧠 Escolha sua aventura</h2>
                    <p>Selecione um jogo para começar a aprender.</p>
                </div>

                <span class="contador-jogos">
                    <?php echo count($jogos); ?>
                    <?php echo count($jogos) == 1 ? "jogo disponível" : "jogos disponíveis"; ?>
                </span>
            </div>

            <?php if (count($jogos) > 0): ?>

                <div class="grade-jogos">

                    <?php foreach ($jogos as $jogo): ?>

                        <?php
                        $titulo = htmlspecialchars(
                            $jogo["titulo"],
                            ENT_QUOTES,
                            "UTF-8"
                        );

                        $descricao = htmlspecialchars(
                            $jogo["descricao"] ?? "",
                            ENT_QUOTES,
                            "UTF-8"
                        );

                        $dificuldade = nomeDificuldade(
                            $jogo["dificuldade"]
                        );
                        ?>

                        <article class="card-jogo">

                            <div class="imagem-jogo">
                                <?php echo iconeJogo($jogo["titulo"]); ?>
                            </div>

                            <div class="informacoes-jogo">

                                <span class="etiqueta-materia">
                                    Matemática
                                </span>

                                <h3><?php echo $titulo; ?></h3>

                                <p><?php echo $descricao; ?></p>

                                <span class="dificuldade-jogo">
                                    ⭐ Dificuldade: <?php echo $dificuldade; ?>
                                </span>

                                <a
                                    href="jogar.php?id=<?php echo (int) $jogo["id"]; ?>"
                                    class="botao-jogar"
                                >
                                    Jogar agora 🎮
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="nenhum-jogo">
                    <span>📚</span>
                    <h3>Nenhum jogo disponível por enquanto!</h3>
                    <p>Em breve teremos novas aventuras de Matemática.</p>
                </div>

            <?php endif; ?>

        </section>

        <a href="../aluno/painel.php" class="botao-voltar">
            ← Voltar ao painel
        </a>

    </main>

</body>

</html>