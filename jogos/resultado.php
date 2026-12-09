
<?php
session_start();

require_once "../config/conexao.php";

// ==========================================
// 1. VERIFICA O ACESSO DO ALUNO
// ==========================================

if (
    !isset($_SESSION["usuario_id"]) ||
    ($_SESSION["tipo"] ?? "") !== "aluno"
) {
    header("Location: ../login.php");
    exit;
}

$usuarioId = (int) $_SESSION["usuario_id"];

// ==========================================
// 2. VERIFICA O ID DO JOGO
// ==========================================

if (
    !isset($_GET["id"]) ||
    !filter_var($_GET["id"], FILTER_VALIDATE_INT)
) {
    header("Location: matematica.php");
    exit;
}

$jogoId = (int) $_GET["id"];

$chavePartida = "partida_" . $jogoId;
$chaveResultado = "resultado_salvo_" . $jogoId;
$chaveConquistas = "conquistas_novas_" . $jogoId;

// ==========================================
// 3. BUSCA O JOGO
// ==========================================

$sqlJogo = "SELECT id, titulo, materia
            FROM jogos
            WHERE id = :id";

$consultaJogo = $conexao->prepare($sqlJogo);
$consultaJogo->execute([
    ":id" => $jogoId
]);

$jogo = $consultaJogo->fetch(PDO::FETCH_ASSOC);

if (!$jogo) {
    die("Jogo não encontrado.");
}

// ==========================================
// 4. BUSCA AS PERGUNTAS
// ==========================================

$sqlPerguntas = "SELECT id, resposta_correta
                 FROM perguntas
                 WHERE jogo_id = :jogo_id
                 ORDER BY id ASC";

$consultaPerguntas = $conexao->prepare($sqlPerguntas);
$consultaPerguntas->execute([
    ":jogo_id" => $jogoId
]);

$perguntas = $consultaPerguntas->fetchAll(PDO::FETCH_ASSOC);

if (count($perguntas) === 0) {
    die("Este jogo ainda não possui perguntas.");
}

// ==========================================
// 5. VERIFICA SE O RESULTADO JÁ FOI SALVO
// ==========================================

$resultado = false;

if (isset($_SESSION[$chaveResultado])) {

    $partidaId = (int) $_SESSION[$chaveResultado];

    $sqlResultado = "SELECT *
                     FROM partidas
                     WHERE id = :id
                     AND usuario_id = :usuario_id
                     AND jogo_id = :jogo_id";

    $consultaResultado = $conexao->prepare($sqlResultado);

    $consultaResultado->execute([
        ":id" => $partidaId,
        ":usuario_id" => $usuarioId,
        ":jogo_id" => $jogoId
    ]);

    $resultado = $consultaResultado->fetch(PDO::FETCH_ASSOC);

    if (!$resultado) {
        unset($_SESSION[$chaveResultado]);
    }
}

// Recupera as conquistas liberadas nesta partida
$conquistasDesbloqueadas = $_SESSION[$chaveConquistas] ?? [];

// ==========================================
// 6. CORRIGE E SALVA A PARTIDA
// ==========================================

if (!$resultado) {

    if (!isset($_SESSION[$chavePartida])) {
        die("Nenhuma partida foi iniciada. Volte à página de jogos.");
    }

    $respostasAluno = $_SESSION[$chavePartida]["respostas"] ?? [];

    // Confere se todas as perguntas foram respondidas
    if (count($respostasAluno) !== count($perguntas)) {
        header("Location: jogar.php?id=" . $jogoId);
        exit;
    }

    $acertos = 0;
    $erros = 0;
    $respostasCorrigidas = [];

    // Corrige cada resposta
    foreach ($perguntas as $pergunta) {

        $perguntaId = (int) $pergunta["id"];

        if (!isset($respostasAluno[$perguntaId])) {
            header("Location: jogar.php?id=" . $jogoId);
            exit;
        }

        $respostaAluno = strtoupper(
            trim($respostasAluno[$perguntaId])
        );

        $respostaCorreta = strtoupper(
            trim($pergunta["resposta_correta"])
        );

        if (!in_array($respostaAluno, ["A", "B", "C", "D"], true)) {
            die("Foi encontrada uma resposta inválida.");
        }

        $correta = ($respostaAluno === $respostaCorreta);

        if ($correta) {
            $acertos++;
        } else {
            $erros++;
        }

        $respostasCorrigidas[] = [
            "pergunta_id" => $perguntaId,
            "resposta_aluno" => $respostaAluno,
            "correta" => $correta ? 1 : 0
        ];
    }

    // Calcula as recompensas da partida
    $pontuacao = $acertos * 100;
    $xpGanho = $acertos * 10;
    $moedasGanhas = $acertos * 5;

    try {

        // ==========================================
        // 7. INICIA A TRANSAÇÃO
        // ==========================================

        $conexao->beginTransaction();

        // Bloqueia o progresso durante a atualização
        $sqlProgresso = "SELECT xp, moedas
                         FROM progresso
                         WHERE usuario_id = :usuario_id
                         FOR UPDATE";

        $consultaProgresso = $conexao->prepare($sqlProgresso);

        $consultaProgresso->execute([
            ":usuario_id" => $usuarioId
        ]);

        $progresso = $consultaProgresso->fetch(PDO::FETCH_ASSOC);

        if (!$progresso) {
            throw new Exception("Progresso do aluno não encontrado.");
        }

        // ==========================================
        // 8. REGISTRA A PARTIDA
        // ==========================================

        $sqlPartida = "INSERT INTO partidas
                       (
                           usuario_id,
                           jogo_id,
                           pontuacao,
                           acertos,
                           erros,
                           xp_ganho,
                           moedas_ganhas
                       )
                       VALUES
                       (
                           :usuario_id,
                           :jogo_id,
                           :pontuacao,
                           :acertos,
                           :erros,
                           :xp_ganho,
                           :moedas_ganhas
                       )";

        $consultaPartida = $conexao->prepare($sqlPartida);

        $consultaPartida->execute([
            ":usuario_id" => $usuarioId,
            ":jogo_id" => $jogoId,
            ":pontuacao" => $pontuacao,
            ":acertos" => $acertos,
            ":erros" => $erros,
            ":xp_ganho" => $xpGanho,
            ":moedas_ganhas" => $moedasGanhas
        ]);

        $partidaId = (int) $conexao->lastInsertId();

        // ==========================================
        // 9. REGISTRA AS RESPOSTAS
        // ==========================================

        $sqlResposta = "INSERT INTO respostas
                        (
                            partida_id,
                            pergunta_id,
                            resposta_aluno,
                            correta
                        )
                        VALUES
                        (
                            :partida_id,
                            :pergunta_id,
                            :resposta_aluno,
                            :correta
                        )";

        $consultaResposta = $conexao->prepare($sqlResposta);

        foreach ($respostasCorrigidas as $resposta) {

            $consultaResposta->execute([
                ":partida_id" => $partidaId,
                ":pergunta_id" => $resposta["pergunta_id"],
                ":resposta_aluno" => $resposta["resposta_aluno"],
                ":correta" => $resposta["correta"]
            ]);
        }

        // ==========================================
        // 10. CALCULA O PROGRESSO DO ALUNO
        // ==========================================

        $novoXP = (int) $progresso["xp"] + $xpGanho;

        $novasMoedas = (int) $progresso["moedas"] + $moedasGanhas;

        // ==========================================
        // 11. VERIFICA AS CONQUISTAS
        // ==========================================

        // Conta todas as partidas do aluno
        $sqlTotalPartidas = "SELECT COUNT(*)
                             FROM partidas
                             WHERE usuario_id = :usuario_id";

        $consultaTotalPartidas = $conexao->prepare($sqlTotalPartidas);

        $consultaTotalPartidas->execute([
            ":usuario_id" => $usuarioId
        ]);

        $totalPartidas = (int) $consultaTotalPartidas->fetchColumn();

        // Verifica as partidas e os acertos de Matemática
        $sqlMatematica = "SELECT
                              COUNT(*) AS partidas,
                              COALESCE(SUM(p.acertos), 0) AS acertos
                          FROM partidas p
                          INNER JOIN jogos j ON j.id = p.jogo_id
                          WHERE p.usuario_id = :usuario_id
                          AND j.materia = 'matematica'";

        $consultaMatematica = $conexao->prepare($sqlMatematica);

        $consultaMatematica->execute([
            ":usuario_id" => $usuarioId
        ]);

        $dadosMatematica = $consultaMatematica->fetch(PDO::FETCH_ASSOC);

        // Verifica os acertos de Português
        $sqlPortugues = "SELECT COALESCE(SUM(p.acertos), 0)
                         FROM partidas p
                         INNER JOIN jogos j ON j.id = p.jogo_id
                         WHERE p.usuario_id = :usuario_id
                         AND j.materia = 'portugues'";

        $consultaPortugues = $conexao->prepare($sqlPortugues);

        $consultaPortugues->execute([
            ":usuario_id" => $usuarioId
        ]);

        $acertosPortugues = (int) $consultaPortugues->fetchColumn();

        // Verifica os acertos de Inglês
        $sqlIngles = "SELECT COALESCE(SUM(p.acertos), 0)
                      FROM partidas p
                      INNER JOIN jogos j ON j.id = p.jogo_id
                      WHERE p.usuario_id = :usuario_id
                      AND j.materia = 'ingles'";

        $consultaIngles = $conexao->prepare($sqlIngles);

        $consultaIngles->execute([
            ":usuario_id" => $usuarioId
        ]);

        $acertosIngles = (int) $consultaIngles->fetchColumn();

        // Lista das conquistas e suas condições
        $conquistasParaVerificar = [

            [
                "nome" => "Primeira Aventura",
                "desbloqueada" => $totalPartidas >= 1
            ],

            [
                "nome" => "Mestre das Frutas",
                "desbloqueada" => (int) $dadosMatematica["partidas"] >= 5
            ],

            [
                "nome" => "Gênio da Matemática",
                "desbloqueada" => (int) $dadosMatematica["acertos"] >= 10
            ],

            [
                "nome" => "Mestre das Palavras",
                "desbloqueada" => $acertosPortugues >= 10
            ],

            [
                "nome" => "English Expert",
                "desbloqueada" => $acertosIngles >= 10
            ]

        ];

        // ==========================================
        // 12. DESBLOQUEIA AS CONQUISTAS
        // ==========================================

        $xpConquistas = 0;
        $moedasConquistas = 0;

        $sqlConquista = "SELECT id, nome, xp_recompensa, moedas_recompensa
                         FROM conquistas
                         WHERE nome = :nome
                         LIMIT 1";

        $consultaConquista = $conexao->prepare($sqlConquista);

        $sqlJaDesbloqueada = "SELECT id
                              FROM usuario_conquistas
                              WHERE usuario_id = :usuario_id
                              AND conquista_id = :conquista_id
                              LIMIT 1";

        $consultaJaDesbloqueada = $conexao->prepare($sqlJaDesbloqueada);

        $sqlDesbloquear = "INSERT INTO usuario_conquistas
                           (usuario_id, conquista_id)
                           VALUES
                           (:usuario_id, :conquista_id)";

        $consultaDesbloquear = $conexao->prepare($sqlDesbloquear);

        foreach ($conquistasParaVerificar as $item) {

            if (!$item["desbloqueada"]) {
                continue;
            }

            // Busca a conquista cadastrada
            $consultaConquista->execute([
                ":nome" => $item["nome"]
            ]);

            $conquista = $consultaConquista->fetch(PDO::FETCH_ASSOC);

            if (!$conquista) {
                continue;
            }

            // Confere se já foi desbloqueada pelo aluno
            $consultaJaDesbloqueada->execute([
                ":usuario_id" => $usuarioId,
                ":conquista_id" => $conquista["id"]
            ]);

            if ($consultaJaDesbloqueada->fetch()) {
                continue;
            }

            // Registra a nova conquista
            $consultaDesbloquear->execute([
                ":usuario_id" => $usuarioId,
                ":conquista_id" => $conquista["id"]
            ]);

            // Soma as recompensas
            $xpConquistas += (int) $conquista["xp_recompensa"];

            $moedasConquistas += (int) $conquista["moedas_recompensa"];

            // Guarda o nome para mostrar na tela
            $conquistasDesbloqueadas[] = [
                "nome" => $conquista["nome"],
                "xp" => (int) $conquista["xp_recompensa"],
                "moedas" => (int) $conquista["moedas_recompensa"]
            ];
        }

        // ==========================================
        // 13. ATUALIZA O XP, NÍVEL E MOEDAS
        // ==========================================

        $novoXP += $xpConquistas;
        $novasMoedas += $moedasConquistas;

        $novoNivel = (int) floor($novoXP / 100) + 1;

        $sqlAtualizar = "UPDATE progresso
                         SET xp = :xp,
                             nivel = :nivel,
                             moedas = :moedas
                         WHERE usuario_id = :usuario_id";

        $consultaAtualizar = $conexao->prepare($sqlAtualizar);

        $consultaAtualizar->execute([
            ":xp" => $novoXP,
            ":nivel" => $novoNivel,
            ":moedas" => $novasMoedas,
            ":usuario_id" => $usuarioId
        ]);

        // ==========================================
        // 14. FINALIZA A TRANSAÇÃO
        // ==========================================

        $conexao->commit();

        // Guarda o resultado para evitar duplicação
        $_SESSION[$chaveResultado] = $partidaId;

        // Guarda as conquistas liberadas nesta partida
        $_SESSION[$chaveConquistas] = $conquistasDesbloqueadas;

        // Remove as respostas da partida finalizada
        unset($_SESSION[$chavePartida]);

        // Prepara os dados para exibição
        $resultado = [
            "id" => $partidaId,
            "pontuacao" => $pontuacao,
            "acertos" => $acertos,
            "erros" => $erros,
            "xp_ganho" => $xpGanho,
            "moedas_ganhas" => $moedasGanhas
        ];

    } catch (Throwable $erro) {

        if ($conexao->inTransaction()) {
            $conexao->rollBack();
        }

        die(
            "Não foi possível salvar o resultado. "
            . "Detalhe: "
            . htmlspecialchars(
                $erro->getMessage(),
                ENT_QUOTES,
                "UTF-8"
            )
        );
    }
}

// ==========================================
// 15. PREPARA AS INFORMAÇÕES DA TELA
// ==========================================

$titulo = htmlspecialchars(
    $jogo["titulo"],
    ENT_QUOTES,
    "UTF-8"
);

// Mensagem conforme o desempenho
if ((int) $resultado["acertos"] === count($perguntas)) {

    $mensagem = "Incrível! Você acertou todas as perguntas! 🌟";

} elseif ((int) $resultado["acertos"] > (int) $resultado["erros"]) {

    $mensagem = "Muito bem! Você está aprendendo cada vez mais! 🎉";

} elseif ((int) $resultado["acertos"] > 0) {

    $mensagem = "Bom esforço! Continue praticando! 💪";

} else {

    $mensagem = "Não desanime! Tente novamente e aprenda com os desafios! ❤️";
}

// Define o endereço para jogar novamente
$paginaMateria = [
    "matematica" => "matematica.php",
    "portugues" => "portugues.php",
    "ingles" => "ingles.php"
];

$linkMateria = $paginaMateria[$jogo["materia"]] ?? "matematica.php";

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Resultado | Mundo do Saber</title>

    <link rel="stylesheet" href="../css/painel.css">

    <link rel="stylesheet" href="../css/jogos.css">

</head>

<body>

    <main class="pagina-jogos">

        <section class="resultado-container">

            <div class="resultado-emoji">🏆</div>

            <h1>Fim de jogo!</h1>

            <h2><?php echo $titulo; ?></h2>

            <p class="resultado-mensagem">
                <?php echo $mensagem; ?>
            </p>

            <div class="resultado-pontuacao">

                <span>Pontuação final</span>

                <strong>
                    <?php echo (int) $resultado["pontuacao"]; ?>
                    pontos
                </strong>

            </div>

            <div class="resultado-estatisticas">

                <div class="resultado-item">
                    <span>✅</span>

                    <strong>
                        <?php echo (int) $resultado["acertos"]; ?>
                    </strong>

                    <p>Acertos</p>
                </div>

                <div class="resultado-item">
                    <span>❌</span>

                    <strong>
                        <?php echo (int) $resultado["erros"]; ?>
                    </strong>

                    <p>Erros</p>
                </div>

                <div class="resultado-item">
                    <span>⭐</span>

                    <strong>
                        <?php echo (int) $resultado["xp_ganho"]; ?>
                    </strong>

                    <p>XP da partida</p>
                </div>

                <div class="resultado-item">
                    <span>🪙</span>

                    <strong>
                        <?php echo (int) $resultado["moedas_ganhas"]; ?>
                    </strong>

                    <p>Moedas da partida</p>
                </div>

            </div>

            <div class="resultado-aviso">
                🎉 Suas recompensas da partida foram adicionadas à sua conta!
            </div>

            <?php if (!empty($conquistasDesbloqueadas)): ?>

                <div class="resultado-conquistas">

                    <h2>🏆 Novas conquistas desbloqueadas!</h2>

                    <?php foreach ($conquistasDesbloqueadas as $conquista): ?>

                        <div class="conquista-desbloqueada">

                            <strong>
                                🎖️
                                <?php
                                echo htmlspecialchars(
                                    $conquista["nome"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );
                                ?>
                            </strong>

                            <p>
                                Você ganhou
                                <?php echo (int) $conquista["xp"]; ?>
                                XP e
                                <?php echo (int) $conquista["moedas"]; ?>
                                moedas extras!
                            </p>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <div class="resultado-botoes">

                <a
                    href="<?php echo htmlspecialchars($linkMateria, ENT_QUOTES, "UTF-8"); ?>"
                    class="botao-jogar"
                >
                    Jogar novamente 🎮
                </a>

                <a
                    href="../aluno/painel.php"
                    class="botao-voltar"
                >
                    Voltar ao painel
                </a>

            </div>

        </section>

    </main>

</body>

</html>
