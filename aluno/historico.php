
<?php
session_start();

require_once "../config/conexao.php";

// Verifica se o aluno está conectado
if (!isset($_SESSION["usuario_id"]) || $_SESSION["tipo"] !== "aluno") {
    header("Location: ../login.php");
    exit;
}

$usuarioId = $_SESSION["usuario_id"];

// Busca o histórico de partidas do aluno
$sql = "SELECT
            p.id,
            p.pontuacao,
            p.acertos,
            p.erros,
            p.xp_ganho,
            p.moedas_ganhas,
            p.data_partida,
            j.titulo,
            j.materia
        FROM partidas p
        INNER JOIN jogos j ON j.id = p.jogo_id
        WHERE p.usuario_id = :usuario_id
        ORDER BY p.data_partida DESC";

$consulta = $conexao->prepare($sql);
$consulta->execute([
    ":usuario_id" => $usuarioId
]);

$partidas = $consulta->fetchAll();

// Calcula o total de partidas
$totalPartidas = count($partidas);

// Calcula o total de acertos
$totalAcertos = 0;
$totalErros = 0;
$totalXP = 0;
$totalMoedas = 0;

foreach ($partidas as $partida) {
    $totalAcertos += (int) $partida["acertos"];
    $totalErros += (int) $partida["erros"];
    $totalXP += (int) $partida["xp_ganho"];
    $totalMoedas += (int) $partida["moedas_ganhas"];
}

// Organiza os nomes das matérias
function nomeMateria($materia) {
    $materias = [
        "matematica" => "Matemática",
        "portugues" => "Português",
        "ingles" => "Inglês"
    ];

    return $materias[$materia] ?? ucfirst($materia);
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Histórico de Partidas | Mundo do Saber</title>

    <link rel="stylesheet" href="../css/painel.css">

    <style>
        .historico-conteudo {
            max-width: 1100px;
            margin: 30px auto;
        }

        .historico-cabecalho {
            background: linear-gradient(135deg, #3159a8, #6388d5);
            color: white;
            padding: 35px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 25px;
        }

        .historico-cabecalho .icone {
            font-size: 55px;
        }

        .historico-cabecalho h2 {
            margin: 10px 0;
        }

        .historico-resumo {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .historico-resumo-card {
            background: white;
            padding: 20px 12px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.06);
        }

        .historico-resumo-card strong {
            display: block;
            color: #3159a8;
            font-size: 25px;
            margin-bottom: 5px;
        }

        .historico-resumo-card span {
            color: #777;
            font-size: 13px;
        }

        .historico-lista {
            background: white;
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.06);
        }

        .historico-lista h3 {
            color: #243b64;
            margin-bottom: 20px;
        }

        .partida-card {
            border: 1px solid #e8edf5;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
        }

        .partida-topo {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }

        .partida-topo h4 {
            color: #243b64;
            font-size: 17px;
            margin-bottom: 5px;
        }

        .partida-topo span {
            color: #777;
            font-size: 13px;
        }

        .partida-pontuacao {
            color: #3159a8;
            font-size: 20px;
            font-weight: bold;
            white-space: nowrap;
        }

        .partida-detalhes {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            color: #555;
            font-size: 14px;
        }

        .historico-vazio {
            text-align: center;
            padding: 35px 15px;
            color: #777;
        }

        .historico-vazio .icone {
            font-size: 50px;
            margin-bottom: 12px;
        }

        .voltar-painel {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 22px;
            background: #3159a8;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: bold;
        }

        .voltar-painel:hover {
            background: #244783;
        }

        @media (max-width: 750px) {
            .historico-resumo {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 500px) {
            .partida-topo {
                align-items: flex-start;
                flex-direction: column;
            }

            .historico-lista {
                padding: 18px;
            }
        }
    </style>

</head>

<body>

    <main class="historico-conteudo">

        <section class="historico-cabecalho">

            <div class="icone">🎮</div>

            <h2>Meu Histórico</h2>

            <p>
                Acompanhe suas partidas e veja tudo o que
                você já conquistou!
            </p>

        </section>

        <section class="historico-resumo">

            <div class="historico-resumo-card">
                <strong><?php echo $totalPartidas; ?></strong>
                <span>Partidas</span>
            </div>

            <div class="historico-resumo-card">
                <strong><?php echo $totalAcertos; ?></strong>
                <span>Acertos</span>
            </div>

            <div class="historico-resumo-card">
                <strong><?php echo $totalXP; ?></strong>
                <span>XP conquistado</span>
            </div>

            <div class="historico-resumo-card">
                <strong><?php echo $totalMoedas; ?></strong>
                <span>Moedas ganhas</span>
            </div>

        </section>

        <section class="historico-lista">

            <h3>📚 Minhas partidas</h3>

            <?php if ($totalPartidas > 0): ?>

                <?php foreach ($partidas as $partida): ?>

                    <?php
                    $titulo = htmlspecialchars(
                        $partida["titulo"],
                        ENT_QUOTES,
                        "UTF-8"
                    );

                    $materia = nomeMateria($partida["materia"]);

                    $data = date(
                        "d/m/Y às H:i",
                        strtotime($partida["data_partida"])
                    );
                    ?>

                    <article class="partida-card">

                        <div class="partida-topo">

                            <div>
                                <h4>🎯 <?php echo $titulo; ?></h4>

                                <span>
                                    <?php echo $materia; ?> |
                                    <?php echo $data; ?>
                                </span>
                            </div>

                            <div class="partida-pontuacao">
                                <?php echo (int) $partida["pontuacao"]; ?> pontos
                            </div>

                        </div>

                        <div class="partida-detalhes">

                            <span>
                                ✅ <?php echo (int) $partida["acertos"]; ?> acertos
                            </span>

                            <span>
                                ❌ <?php echo (int) $partida["erros"]; ?> erros
                            </span>

                            <span>
                                ⭐ <?php echo (int) $partida["xp_ganho"]; ?> XP
                            </span>

                            <span>
                                🪙 <?php echo (int) $partida["moedas_ganhas"]; ?> moedas
                            </span>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="historico-vazio">

                    <div class="icone">🎮</div>

                    <h3>Nenhuma partida por enquanto!</h3>

                    <p>
                        Que tal começar sua primeira aventura
                        no Mundo do Saber?
                    </p>

                </div>

            <?php endif; ?>

        </section>

        <a href="painel.php" class="voltar-painel">
            ← Voltar ao painel
        </a>

    </main>

</body>

</html>
