
<?php
session_start();

require_once "../config/conexao.php";

// Verifica se o aluno está conectado
if (!isset($_SESSION["usuario_id"]) || $_SESSION["tipo"] !== "aluno") {
    header("Location: ../login.php");
    exit;
}

$usuarioId = $_SESSION["usuario_id"];

// Busca os alunos e seus respectivos progressos
$sql = "SELECT
            u.id,
            u.nome,
            p.xp,
            p.nivel
        FROM usuarios u
        INNER JOIN progresso p ON p.usuario_id = u.id
        WHERE u.tipo = 'aluno'
        ORDER BY p.xp DESC, p.nivel DESC, u.nome ASC";

$consulta = $conexao->prepare($sql);
$consulta->execute();

$alunos = $consulta->fetchAll();

// Medalhas dos três primeiros colocados
function medalha($posicao) {
    if ($posicao == 1) {
        return "🥇";
    } elseif ($posicao == 2) {
        return "🥈";
    } elseif ($posicao == 3) {
        return "🥉";
    }

    return "🏅";
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ranking | Mundo do Saber</title>

    <link rel="stylesheet" href="../css/painel.css">

    <style>
        .ranking-conteudo {
            max-width: 950px;
            margin: 30px auto;
        }

        .ranking-cabecalho {
            background: linear-gradient(135deg, #3159a8, #6388d5);
            color: white;
            padding: 35px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 25px;
        }

        .ranking-cabecalho .icone {
            font-size: 55px;
        }

        .ranking-cabecalho h2 {
            margin: 10px 0;
        }

        .ranking-lista {
            background: white;
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.07);
        }

        .ranking-lista h3 {
            color: #243b64;
            margin-bottom: 20px;
        }

        .ranking-aluno {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 17px;
            border-radius: 14px;
            margin-bottom: 12px;
            background: #f5f8ff;
        }

        .ranking-aluno.destaque {
            background: #fff2d6;
            border: 2px solid #f2c45b;
        }

        .ranking-posicao {
            font-size: 25px;
            min-width: 40px;
            text-align: center;
        }

        .ranking-dados {
            flex: 1;
        }

        .ranking-dados strong {
            display: block;
            color: #243b64;
            font-size: 16px;
        }

        .ranking-dados span {
            color: #777;
            font-size: 13px;
        }

        .ranking-xp {
            color: #3159a8;
            font-weight: bold;
            white-space: nowrap;
        }

        .ranking-vazio {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        .voltar-painel {
            display: inline-block;
            margin-top: 20px;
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

        @media (max-width: 550px) {
            .ranking-aluno {
                gap: 8px;
                padding: 12px;
            }

            .ranking-posicao {
                min-width: 30px;
                font-size: 21px;
            }

            .ranking-dados strong {
                font-size: 14px;
            }

            .ranking-xp {
                font-size: 13px;
            }
        }
    </style>

</head>

<body>

    <main class="ranking-conteudo">

        <section class="ranking-cabecalho">

            <div class="icone">🏆</div>

            <h2>Ranking do Mundo do Saber</h2>

            <p>
                Continue aprendendo, jogando e conquistando XP
                para subir no ranking!
            </p>

        </section>

        <section class="ranking-lista">

            <h3>🌟 Classificação dos alunos</h3>

            <?php if (count($alunos) > 0): ?>

                <?php foreach ($alunos as $indice => $aluno): ?>

                    <?php
                    $posicao = $indice + 1;

                    $nomeAluno = htmlspecialchars(
                        $aluno["nome"],
                        ENT_QUOTES,
                        "UTF-8"
                    );

                    $classeDestaque = (
                        $aluno["id"] == $usuarioId
                    ) ? "destaque" : "";
                    ?>

                    <div class="ranking-aluno <?php echo $classeDestaque; ?>">

                        <div class="ranking-posicao">
                            <?php echo medalha($posicao); ?>
                        </div>

                        <div class="ranking-dados">

                            <strong>
                                <?php echo $posicao; ?>º lugar -
                                <?php echo $nomeAluno; ?>

                                <?php if ($aluno["id"] == $usuarioId): ?>
                                    (Você)
                                <?php endif; ?>

                            </strong>

                            <span>
                                ⭐ Nível <?php echo (int) $aluno["nivel"]; ?>
                            </span>

                        </div>

                        <div class="ranking-xp">
                            <?php echo (int) $aluno["xp"]; ?> XP
                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="ranking-vazio">
                    <p>🎮 Ainda não existem alunos no ranking.</p>
                </div>

            <?php endif; ?>

        </section>

        <a href="painel.php" class="voltar-painel">
            ← Voltar ao painel
        </a>

    </main>

</body>

</html>
