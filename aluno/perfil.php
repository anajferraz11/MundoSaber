
<?php
session_start();

require_once "../config/conexao.php";

// Verifica se o aluno está conectado
if (!isset($_SESSION["usuario_id"]) || $_SESSION["tipo"] !== "aluno") {
    header("Location: ../login.php");
    exit;
}

// Guarda o ID do aluno conectado
$usuarioId = $_SESSION["usuario_id"];

// Busca os dados do aluno e seu progresso
$sql = "SELECT
            u.nome,
            u.email,
            u.data_cadastro,
            p.xp,
            p.nivel,
            p.moedas
        FROM usuarios u
        INNER JOIN progresso p ON p.usuario_id = u.id
        WHERE u.id = :usuario_id";

$consulta = $conexao->prepare($sql);
$consulta->execute([
    ":usuario_id" => $usuarioId
]);

$aluno = $consulta->fetch();

// Verifica se os dados foram encontrados
if (!$aluno) {
    die("Não foi possível encontrar os dados do aluno.");
}

// Conta as partidas realizadas
$sqlPartidas = "SELECT COUNT(*) AS total
                FROM partidas
                WHERE usuario_id = :usuario_id";

$consultaPartidas = $conexao->prepare($sqlPartidas);
$consultaPartidas->execute([
    ":usuario_id" => $usuarioId
]);

$totalPartidas = $consultaPartidas->fetch()["total"];

// Calcula o progresso dentro do nível
$xpAtual = (int) $aluno["xp"];
$xpNivel = $xpAtual % 100;
$porcentagem = $xpNivel;

$nome = htmlspecialchars($aluno["nome"]);
$email = htmlspecialchars($aluno["email"]);

$dataCadastro = date(
    "d/m/Y",
    strtotime($aluno["data_cadastro"])
);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Meu Perfil | Mundo do Saber</title>

    <link rel="stylesheet" href="../css/painel.css">

    <style>
        .perfil-conteudo {
            max-width: 950px;
            margin: 30px auto;
        }

        .perfil-card {
            background: white;
            padding: 35px;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.07);
            margin-bottom: 25px;
        }

        .perfil-topo {
            text-align: center;
            margin-bottom: 30px;
        }

        .perfil-avatar {
            width: 110px;
            height: 110px;
            margin: 0 auto 15px;
            border-radius: 50%;
            background: #fff0cf;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 55px;
        }

        .perfil-topo h2 {
            color: #243b64;
            margin-bottom: 8px;
        }

        .perfil-topo p {
            color: #777;
        }

        .perfil-informacoes {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .perfil-item {
            background: #f5f8ff;
            padding: 20px;
            border-radius: 14px;
        }

        .perfil-item span {
            display: block;
            color: #777;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .perfil-item strong {
            color: #243b64;
            font-size: 17px;
        }

        .perfil-estatisticas {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .perfil-estatistica {
            background: #f5f8ff;
            padding: 22px 12px;
            border-radius: 14px;
            text-align: center;
        }

        .perfil-estatistica .icone {
            font-size: 30px;
            display: block;
            margin-bottom: 10px;
        }

        .perfil-estatistica strong {
            display: block;
            color: #243b64;
            font-size: 23px;
        }

        .perfil-estatistica span {
            color: #777;
            font-size: 13px;
        }

        .perfil-progresso {
            margin-top: 25px;
        }

        .perfil-progresso p {
            color: #555;
            margin-bottom: 10px;
        }

        .barra-progresso {
            height: 13px;
            background: #e7eaf1;
            border-radius: 20px;
            overflow: hidden;
        }

        .barra-progresso div {
            height: 100%;
            background: #36bd83;
            border-radius: 20px;
        }

        .voltar-painel {
            display: inline-block;
            margin-top: 10px;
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

        @media (max-width: 650px) {
            .perfil-informacoes {
                grid-template-columns: 1fr;
            }

            .perfil-estatisticas {
                grid-template-columns: repeat(2, 1fr);
            }

            .perfil-card {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

    <main class="perfil-conteudo">

        <section class="perfil-card">

            <div class="perfil-topo">

                <div class="perfil-avatar">👩‍🎓</div>

                <h2><?php echo $nome; ?></h2>

                <p>Bem-vindo(a) ao seu perfil!</p>

            </div>

            <h3>📋 Informações pessoais</h3>

            <br>

            <div class="perfil-informacoes">

                <div class="perfil-item">
                    <span>Nome completo</span>
                    <strong><?php echo $nome; ?></strong>
                </div>

                <div class="perfil-item">
                    <span>E-mail</span>
                    <strong><?php echo $email; ?></strong>
                </div>

                <div class="perfil-item">
                    <span>Data de cadastro</span>
                    <strong><?php echo $dataCadastro; ?></strong>
                </div>

                <div class="perfil-item">
                    <span>Nível atual</span>
                    <strong>⭐ Nível <?php echo (int) $aluno["nivel"]; ?></strong>
                </div>

            </div>

        </section>

        <section class="perfil-card">

            <h3>🏆 Minhas estatísticas</h3>

            <br>

            <div class="perfil-estatisticas">

                <div class="perfil-estatistica">
                    <span class="icone">⭐</span>
                    <strong><?php echo $xpAtual; ?></strong>
                    <span>XP acumulado</span>
                </div>

                <div class="perfil-estatistica">
                    <span class="icone">🪙</span>
                    <strong><?php echo (int) $aluno["moedas"]; ?></strong>
                    <span>Moedas</span>
                </div>

                <div class="perfil-estatistica">
                    <span class="icone">🎮</span>
                    <strong><?php echo (int) $totalPartidas; ?></strong>
                    <span>Partidas</span>
                </div>

                <div class="perfil-estatistica">
                    <span class="icone">🏅</span>
                    <strong><?php echo (int) $aluno["nivel"]; ?></strong>
                    <span>Nível</span>
                </div>

            </div>

            <div class="perfil-progresso">

                <p>
                    Progresso para o próximo nível:
                    <strong><?php echo $xpNivel; ?>/100 XP</strong>
                </p>

                <div class="barra-progresso">
                    <div style="width: <?php echo $porcentagem; ?>%;"></div>
                </div>

            </div>

        </section>

        <a href="painel.php" class="voltar-painel">
            ← Voltar ao painel
        </a>

    </main>

</body>
</html>
