
<?php

session_start();

require_once "../config/conexao.php";

// Verifica se o usuário está conectado.
if (!isset($_SESSION["usuario_id"]) || $_SESSION["tipo"] !== "aluno") {
    header("Location: ../login.php");
    exit;
}

$usuarioId = $_SESSION["usuario_id"];

// Busca os dados do aluno e seu progresso.
$sql = $conexao->prepare(
    "SELECT
        u.nome,
        u.email,
        p.xp,
        p.nivel,
        p.moedas
     FROM usuarios u
     INNER JOIN progresso p ON p.usuario_id = u.id
     WHERE u.id = :id
     LIMIT 1"
);

$sql->execute([
    ":id" => $usuarioId
]);

$aluno = $sql->fetch();

if (!$aluno) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// Busca a quantidade de partidas realizadas.
$sqlPartidas = $conexao->prepare(
    "SELECT COUNT(*) AS total
     FROM partidas
     WHERE usuario_id = :id"
);

$sqlPartidas->execute([
    ":id" => $usuarioId
]);

$totalPartidas = $sqlPartidas->fetch()["total"];

// Calcula o progresso até o próximo nível.
$xpAtual = (int) $aluno["xp"];
$nivel = (int) $aluno["nivel"];

$xpNivelAtual = $xpAtual % 100;
$porcentagem = $xpNivelAtual;

$nome = htmlspecialchars($aluno["nome"], ENT_QUOTES, 'UTF-8');

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Painel do aluno | Mundo do Saber</title>

    <link rel="stylesheet" href="../css/painel.css">

</head>

<body>

    <div class="painel-container">

        <!-- MENU LATERAL -->

        <aside class="menu-lateral">

            <div class="logo-painel">
                🌎 Mundo do Saber
            </div>

            <nav>

                <a href="painel.php" class="ativo">
                    🏠 Início
                </a>

                <a href="perfil.php">
                    👤 Meu perfil
                </a>

                <a href="ranking.php">
                    🏆 Ranking
                </a>

                <a href="conquistas.php">
                    🎖️ Conquistas
                </a>

                <a href="historico.php">
                    📚 Meu histórico
                </a>

            </nav>

            <a href="../logout.php" class="sair">
                🚪 Sair da conta
            </a>

        </aside>


        <!-- CONTEÚDO PRINCIPAL -->

        <main class="conteudo-painel">

            <header class="topo-painel">

                <div>
                    <span class="saudacao">ÁREA DO ALUNO</span>
                    <h1>Olá, <?= $nome ?>! 👋</h1>
                    <p>Preparado para mais uma aventura?</p>
                </div>

                <div class="avatar-aluno">
                    🎮
                </div>

            </header>


            <!-- ESTATÍSTICAS -->

            <section class="estatisticas">

                <div class="estatistica xp">
                    <span>⭐</span>
                    <div>
                        <p>Experiência</p>
                        <h2><?= $xpAtual ?> XP</h2>
                    </div>
                </div>

                <div class="estatistica nivel">
                    <span>🚀</span>
                    <div>
                        <p>Seu nível</p>
                        <h2><?= $nivel ?></h2>
                    </div>
                </div>

                <div class="estatistica moedas">
                    <span>🪙</span>
                    <div>
                        <p>Suas moedas</p>
                        <h2><?= $aluno["moedas"] ?></h2>
                    </div>
                </div>

                <div class="estatistica partidas">
                    <span>🎮</span>
                    <div>
                        <p>Partidas</p>
                        <h2><?= $totalPartidas ?></h2>
                    </div>
                </div>

            </section>


            <!-- PROGRESSO -->

            <section class="progresso-card">

                <div class="progresso-titulo">

                    <div>
                        <span>⭐ SUA EVOLUÇÃO</span>
                        <h2>Nível <?= $nivel ?></h2>
                    </div>

                    <span class="progresso-emoji">🏆</span>

                </div>

                <p>
                    Você tem <?= $xpNivelAtual ?> de 100 XP
                    para alcançar o próximo nível!
                </p>

                <div class="barra-fundo">

                    <div
                        class="barra-preenchida"
                        style="width: <?= $porcentagem ?>%;"
                    ></div>

                </div>

                <small>
                    Faltam <?= 100 - $xpNivelAtual ?> XP para subir de nível.
                </small>

            </section>


            <!-- JOGOS -->

            <section class="jogos-aluno">

                <div class="titulo-jogos">

                    <div>
                        <span>🎯 ESCOLHA SUA AVENTURA</span>
                        <h2>Vamos jogar?</h2>
                    </div>

                </div>


                <div class="jogos-container">

                    <a href="../jogos/matematica.php" class="jogo-card jogo-matematica">

                        <div class="jogo-topo">
                            <span class="jogo-emoji">🍕</span>
                            <span class="jogo-elementos">🔢 🧮 🛒</span>
                        </div>

                        <div class="jogo-corpo">
                            <h3>Matemática</h3>

                            <p>
                                Resolva desafios, descubra frações
                                e divirta-se com os números!
                            </p>

                            <span class="jogar-texto">Jogar agora →</span>
                        </div>

                    </a>


                    <a href="../jogos/portugues.php" class="jogo-card jogo-portugues">

                        <div class="jogo-topo">
                            <span class="jogo-emoji">📚</span>
                            <span class="jogo-elementos">✏️ 📖 🔤</span>
                        </div>

                        <div class="jogo-corpo">
                            <h3>Português</h3>

                            <p>
                                Explore palavras, frases,
                                gramática e ortografia!
                            </p>

                            <span class="jogar-texto">Jogar agora →</span>
                        </div>

                    </a>


                    <a href="../jogos/ingles.php" class="jogo-card jogo-ingles">

                        <div class="jogo-topo">
                            <span class="jogo-emoji">🌍</span>
                            <span class="jogo-elementos">💬 📘 🗺️</span>
                        </div>

                        <div class="jogo-corpo">
                            <h3>Inglês</h3>

                            <p>
                                Aprenda novas palavras
                                e descubra o mundo do inglês!
                            </p>

                            <span class="jogar-texto">Jogar agora →</span>
                        </div>

                    </a>

                </div>

            </section>

            <footer class="rodape-painel">
                🌎 Mundo do Saber — Aprender nunca foi tão divertido!
            </footer>

        </main>

    </div>

</body>
</html>
