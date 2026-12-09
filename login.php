
<?php

session_start();

require_once "config/conexao.php";

$erro = "";

if (!isset($_SESSION["token_login"])) {
    $_SESSION["token_login"] = bin2hex(random_bytes(32));
}

// Verifica se o aluno acabou de se cadastrar.
$cadastroSucesso = isset($_GET["cadastro"]) &&
                   $_GET["cadastro"] === "sucesso";

// Processa o formulário.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $senha = $_POST["senha"] ?? "";
    $token = $_POST["token"] ?? "";

    if (!hash_equals($_SESSION["token_login"], $token)) {

        $erro = "Solicitação inválida. Atualize a página.";

    } elseif ($email === "" || $senha === "") {

        $erro = "Preencha todos os campos.";

    } else {

        try {

            // Procura o usuário pelo e-mail.
            $sql = $conexao->prepare(
                "SELECT id, nome, email, senha, tipo
                 FROM usuarios
                 WHERE email = :email
                 LIMIT 1"
            );

            $sql->execute([
                ":email" => $email
            ]);

            $usuario = $sql->fetch();

            // Confere a senha protegida.
            if ($usuario && password_verify($senha, $usuario["senha"])) {

                // Evita reutilização do identificador da sessão.
                session_regenerate_id(true);

                // Guarda os dados do usuário na sessão.
                $_SESSION["usuario_id"] = $usuario["id"];
                $_SESSION["usuario_nome"] = $usuario["nome"];
                $_SESSION["usuario_email"] = $usuario["email"];
                $_SESSION["tipo"] = $usuario["tipo"];

                unset($_SESSION["token_login"]);

                // Direciona conforme o tipo de usuário.
                if ($usuario["tipo"] === "admin") {

                    header("Location: administrador/dashboard.php");
                    exit;

                } else {

                    header("Location: aluno/painel.php");
                    exit;

                }

            } else {

                $erro = "E-mail ou senha incorretos.";

            }

        } catch (PDOException $e) {

            $erro = "Não foi possível realizar o login. Tente novamente.";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Entrar | Mundo do Saber</title>

    <link rel="stylesheet" href="css/login.css">

</head>

<body>

    <div class="pagina-acesso">

        <!-- LADO DECORATIVO -->

        <div class="acesso-decoracao">

            <a href="index.php" class="voltar">← Voltar ao início</a>

            <div class="decoracao-conteudo">

                <span class="decoracao-emoji">🍕</span>

                <h1>Que bom ter você de volta!</h1>

                <p>
                    Sua próxima aventura está esperando.
                    Entre e continue acumulando pontos,
                    moedas e conquistas!
                </p>

                <div class="decoracao-frutas">
                    🍎 🍉 🍓 🍊
                </div>

            </div>

        </div>


        <!-- FORMULÁRIO DE LOGIN -->

        <div class="acesso-formulario">

            <div class="formulario-conteudo">

                <div class="formulario-logo">
                    🌎 Mundo do Saber
                </div>

                <span class="subtitulo">CONTINUE SUA AVENTURA!</span>

                <h2>Bem-vindo de volta!</h2>

                <p class="descricao">
                    Entre com seus dados para acessar sua conta.
                </p>


                <?php if ($cadastroSucesso): ?>

                    <div class="mensagem-sucesso">
                        🎉 Cadastro realizado com sucesso!
                        Agora você já pode entrar.
                    </div>

                <?php endif; ?>


                <?php if ($erro !== ""): ?>

                    <div class="mensagem-erro">
                        <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                <?php endif; ?>


                <form method="POST" action="login.php">

                    <input
                        type="hidden"
                        name="token"
                        value="<?= htmlspecialchars($_SESSION["token_login"], ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <div class="campo">

                        <label for="email">E-mail</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Digite seu e-mail"
                            maxlength="150"
                            autocomplete="email"
                            required
                        >

                    </div>


                    <div class="campo">

                        <label for="senha">Senha</label>

                        <input
                            type="password"
                            id="senha"
                            name="senha"
                            placeholder="Digite sua senha"
                            autocomplete="current-password"
                            required
                        >

                    </div>


                    <button type="submit" class="btn-acesso">
                        Entrar na minha conta 🚀
                    </button>

                </form>


                <p class="texto-conta">
                    Ainda não possui uma conta?
                    <a href="cadastro.php">Cadastre-se</a>
                </p>

            </div>

        </div>

    </div>

</body>
</html>
