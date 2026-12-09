
<?php
session_start();

require_once "../config/conexao.php";

// Verifica se o aluno está conectado
if (!isset($_SESSION["usuario_id"]) || $_SESSION["tipo"] !== "aluno") {
    header("Location: ../login.php");
    exit;
}

$usuarioId = $_SESSION["usuario_id"];

// Busca todas as conquistas e verifica quais o aluno já desbloqueou
$sql = "SELECT
            c.id,
            c.nome,
            c.descricao,
            c.icone,
            c.xp_recompensa,
            c.moedas_recompensa,
            uc.data_conquista
        FROM conquistas c
        LEFT JOIN usuario_conquistas uc
            ON uc.conquista_id = c.id
            AND uc.usuario_id = :usuario_id
        ORDER BY c.id ASC";

$consulta = $conexao->prepare($sql);
$consulta->execute([
    ":usuario_id" => $usuarioId
]);

$conquistas = $consulta->fetchAll();

// Conta as conquistas desbloqueadas
$sqlTotal = "SELECT COUNT(*) AS total
             FROM usuario_conquistas
             WHERE usuario_id = :usuario_id";

$consultaTotal = $conexao->prepare($sqlTotal);
$consultaTotal->execute([
    ":usuario_id" => $usuarioId
]);

$totalDesbloqueadas = $consultaTotal->fetch()["total"];
$totalConquistas = count($conquistas);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Minhas Conquistas | Mundo do Saber</title>

    <link rel="stylesheet" href="../css/painel.css">

    <style>
        .conquistas-conteudo {
            max-width: 1100px;
            margin: 30px auto;
        }

        .conquistas-cabecalho {
            background: linear-gradient(135deg, #3159a8, #6388d5);
            color: white;
            padding: 35px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 25px;
        }

        .conquistas-cabecalho .icone {
            font-size: 55px;
        }

        .conquistas-cabecalho h2 {
            margin: 10px 0;
        }

        .conquistas-resumo {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .conquistas-resumo-card {
            background: white;
            padding: 22px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.06);
        }

        .conquistas-resumo-card strong {
            display: block;
            color: #3159a8;
            font-size: 28px;
            margin-bottom: 5px;
        }

        .conquistas-resumo-card span {
            color: #777;
        }

        .conquistas-lista {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .conquista-card {
            background: white;
            padding: 25px 20px;
            border-radius: 18px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.06);
            border: 2px solid transparent;
        }

        .conquista-card.desbloqueada {
            border-color: #f2c45b;
            background: #fffaf0;
        }

        .conquista-icone {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .conquista-card h3 {
            color: #243b64;
            margin-bottom: 10px;
        }

        .conquista-card p {
            color: #777;
            font-size: 14px;
            line-height: 1.5;
            min-height: 42px;
        }

        .conquista-recompensa {
            margin-top: 15px;
            color: #3159a8;
            font-weight: bold;
            font-size: 14px;
        }

        .conquista-status {
            display: inline-block;
            margin-top: 15px;
            padding: 8px 13px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            background: #eeeeee;
            color: #666;
        }

        .desbloqueada .conquista-status {
            background: #e2f8e9;
            color: #237b43;
        }

        .conquista-data {
            margin-top: 10px;
            font-size: 12px;
            color: #777;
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

        @media (max-width: 800px) {
            .conquistas-lista {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 520px) {
            .conquistas-lista {
                grid-template-columns: 1fr;
            }
        }
    </style>

</head>

<body>

    <main class="conquistas-conteudo">

        <section class="conquistas-cabecalho">

            <div class="icone">🏆</div>

            <h2>Minhas Conquistas</h2>

            <p>
                Cada desafio é uma oportunidade de conquistar
                algo novo. Continue aprendendo!
            </p>

        </section>

        <section class="conquistas-resumo">

            <div class="conquistas-resumo-card">
                <strong>
                    <?php echo (int) $totalDesbloqueadas; ?>
                </strong>
                <span>Conquistas desbloqueadas</span>
            </div>

            <div class="conquistas-resumo-card">
                <strong>
                    <?php echo (int) $totalConquistas; ?>
                </strong>
                <span>Total de conquistas</span>
            </div>

        </section>

        <section class="conquistas-lista">

            <?php if ($totalConquistas > 0): ?>

                <?php foreach ($conquistas as $conquista): ?>

                    <?php
                    $desbloqueada = !empty($conquista["data_conquista"]);

                    $nome = htmlspecialchars(
                        $conquista["nome"],
                        ENT_QUOTES,
                        "UTF-8"
                    );

                    $descricao = htmlspecialchars(
                        $conquista["descricao"],
                        ENT_QUOTES,
                        "UTF-8"
                    );

                    $icone = htmlspecialchars(
                        $conquista["icone"],
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>

                    <article class="conquista-card <?php echo $desbloqueada ? 'desbloqueada' : ''; ?>">

                        <div class="conquista-icone">
                            <?php echo $icone; ?>
                        </div>

                        <h3><?php echo $nome; ?></h3>

                        <p><?php echo $descricao; ?></p>

                        <div class="conquista-recompensa">
                            ⭐ <?php echo (int) $conquista["xp_recompensa"]; ?> XP
                            <br>
                            🪙 <?php echo (int) $conquista["moedas_recompensa"]; ?> moedas
                        </div>

                        <?php if ($desbloqueada): ?>

                            <span class="conquista-status">
                                ✓ Desbloqueada
                            </span>

                            <div class="conquista-data">
                                Conquistada em
                                <?php
                                echo date(
                                    "d/m/Y",
                                    strtotime($conquista["data_conquista"])
                                );
                                ?>
                            </div>

                        <?php else: ?>

                            <span class="conquista-status">
                                🔒 Ainda não desbloqueada
                            </span>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <p>Nenhuma conquista cadastrada ainda.</p>

            <?php endif; ?>

        </section>

        <a href="painel.php" class="voltar-painel">
            ← Voltar ao painel
        </a>

    </main>

</body>

</html>
