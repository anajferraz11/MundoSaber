<?php
session_start();

require_once "../config/conexao.php";

// Verifica se o usuário está conectado como aluno
if (
    !isset($_SESSION["usuario_id"]) ||
    !isset($_SESSION["tipo"]) ||
    $_SESSION["tipo"] !== "aluno"
) {
    header("Location: ../login.php");
    exit;
}

// Busca os jogos de Inglês cadastrados no banco de dados
$sql = "SELECT id, titulo, descricao, dificuldade
        FROM jogos
        WHERE materia = 'ingles'
        AND ativo = 1
        ORDER BY id ASC";

$consulta = $conexao->prepare($sql);
$consulta->execute();

$jogos = $consulta->fetchAll(PDO::FETCH_ASSOC);

// Protege os textos exibidos na página
function escapar($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, "UTF-8");
}

// Define um emoji para cada jogo
function iconeJogo($titulo) {
    if (stripos($titulo, "mercado") !== false || stripos($titulo, "internacional") !== false) {
        return "🌍";
    }

    if (stripos($titulo, "cozinha") !== false) {
        return "🍽️";
    }

    return "💬";
}

// Traduz a dificuldade
function nomeDificuldade($dificuldade) {
    $dificuldades = [
        "facil" => "Fácil",
        "medio" => "Médio",
        "dificil" => "Difícil"
    ];

    return $dificuldades[$dificuldade] ?? ucfirst((string) $dificuldade);
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Jogos de Inglês | Mundo do Saber</title>

    <link rel="stylesheet" href="../css/painel.css">
    <link rel="stylesheet" href="../css/jogos.css">
</head>

<body>

    <main class="pagina-jogos tema-ingles">

        <header class="cabecalho-jogos ingles">

            <div class="jogos-emoji">🌍</div>

            <h1>Aventuras de Inglês</h1>

            <p>
                Explore novas palavras, expressões e descubra o mundo da língua inglesa!
            </p>

            <div class="jogos-enfeites">💬 📘 🗺️ ✈️</div>

        </header>

        <section class="secao-lista-jogos">

            <div class="titulo-secao-jogos">
                <div>
                    <h2>💬 Escolha sua aventura</h2>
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
                        $titulo = escapar($jogo["titulo"]);
                        $descricao = escapar($jogo["descricao"] ?? "");
                        $dificuldade = nomeDificuldade($jogo["dificuldade"]);
                        ?>

                        <article class="card-jogo">

                            <div class="imagem-jogo">
                                <?php echo iconeJogo($jogo["titulo"]); ?>
                            </div>

                            <div class="informacoes-jogo">

                                <span class="etiqueta-materia">
                                    Inglês
                                </span>

                                <h3><?php echo $titulo; ?></h3>

                                <p><?php echo $descricao; ?></p>

                                <span class="dificuldade-jogo">
                                    ⭐ Dificuldade: <?php echo escapar($dificuldade); ?>
                                </span>

                                <a
                                    href="jogar.php?id=<?php echo (int)$jogo["id"]; ?>"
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
                    <span>🌍</span>
                    <h3>Nenhum jogo disponível por enquanto!</h3>
                    <p>Em breve teremos novas aventuras de Inglês.</p>
                </div>

            <?php endif; ?>

        </section>

        <a href="../aluno/painel.php" class="botao-voltar">
            ← Voltar ao painel
        </a>

    </main>

</body>
</html>
