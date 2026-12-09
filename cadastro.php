
<?php

session_start();

require_once "config/conexao.php";

$erro = "";

if (!isset($_SESSION["token_cadastro"])) {
    $_SESSION["token_cadastro"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nome = trim($_POST["nome"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $senha = $_POST["senha"] ?? "";
    $confirmarSenha = $_POST["confirmar_senha"] ?? "";
    $token = $_POST["token"] ?? "";

    if (!hash_equals($_SESSION["token_cadastro"], $token)) {

        $erro = "Solicitação inválida. Atualize a página e tente novamente.";

    } elseif ($nome === "" || $email === "" || $senha === "" || $confirmarSenha === "") {

        $erro = "Preencha todos os campos.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $erro = "Digite um e-mail válido.";

    } elseif (strlen($senha) < 8) {

        $erro = "A senha precisa ter pelo menos 8 caracteres.";

    } elseif ($senha !== $confirmarSenha) {

        $erro = "As senhas não são iguais.";

    } else {

        try {

            $conexao->beginTransaction();

            // Verifica se o e-mail já está cadastrado.
            $consulta = $conexao->prepare(
                "SELECT id FROM usuarios WHERE email = :email"
            );

            $consulta->execute([
                ":email" => $email
            ]);

            if ($consulta->fetch()) {

                $conexao->rollBack();
                $erro = "Este e-mail já está cadastrado.";

            } else {

                // Protege a senha antes de salvar.
                $senhaProtegida = password_hash(
                    $senha,
                    PASSWORD_DEFAULT
                );

                // Cadastra o aluno.
                $sql = $conexao->prepare(
                    "INSERT INTO usuarios (nome, email, senha, tipo)
                     VALUES (:nome, :email, :senha, 'aluno')"
                );

                $sql->execute([
                    ":nome" => $nome,
                    ":email" => $email,
                    ":senha" => $senhaProtegida
                ]);

                // Recupera o ID do aluno criado.
                $usuarioId = $conexao->lastInsertId();

                // Cria o progresso inicial.
                $progresso = $conexao->prepare(
                    "INSERT INTO progresso
                     (usuario_id, xp, nivel, moedas)
                     VALUES (:usuario_id, 0, 1, 0)"
                );

                $progresso->execute([
                    ":usuario_id" => $usuarioId
                ]);

                // Confirma as duas operações.
                $conexao->commit();

                unset($_SESSION["token_cadastro"]);

                header("Location: login.php?cadastro=sucesso");
                exit;

            }

        } catch (PDOException $e) {

            if ($conexao->inTransaction()) {
                $conexao->rollBack();
            }

            if ($e->getCode() === "23000") {
                $erro = "Este e-mail já está cadastrado.";
            } else {
                $erro = "Não foi possível realizar o cadastro. Tente novamente.";
            }

        }

    }

}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Criar conta | Mundo do Saber</title>

    <link rel="stylesheet" href="css/login.css">

</head>

<body>

    <div class="pagina-acesso">

        <div class="acesso-decoracao">

            <a href="index.php" class="voltar">← Voltar ao início</a>

            <div class="decoracao-conteudo">

                <span class="decoracao-emoji">🍓</span>

                <h1>Um mundo de descobertas espera por você!</h1>

                <p>
                    Crie sua conta, participe de aventuras,
                    acumule moedas e conquiste novos níveis.
                </p>

                <div class="decoracao-frutas">
                    🍎 🍕 🍉 🍊 🍓
                </div>

            </div>

        </div>


        <div class="acesso-formulario">

            <div class="formulario-conteudo">

                <div class="formulario-logo">
                    🌎 Mundo do Saber
                </div>

                <span class="subtitulo">SUA AVENTURA COMEÇA AQUI!</span>

                <h2>Crie sua conta</h2>

                <p class="descricao">
                    Preencha seus dados para começar a jogar.
                </p>

                <?php if ($erro !== ""): ?>

                    <div class="mensagem-erro">
                        <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                <?php endif; ?>


                <form method="POST" action="cadastro.php">

                    <input
                        type="hidden"
                        name="token"
                        value="<?= htmlspecialchars($_SESSION["token_cadastro"], ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <div class="campo">

                        <label for="nome">Nome completo</label>

                        <input
                            type="text"
                            id="nome"
                            name="nome"
                            placeholder="Digite seu nome"
                            value="<?= htmlspecialchars($nome ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="100"
                            autocomplete="name"
                            required
                        >

                    </div>


                    <div class="campo">

                        <label for="email">E-mail</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="exemplo@email.com"
                            value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                            placeholder="Crie uma senha"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <small>Mínimo de 8 caracteres.</small>

                    </div>


                    <div class="campo">

                        <label for="confirmar_senha">Confirmar senha</label>

                        <input
                            type="password"
                            id="confirmar_senha"
                            name="confirmar_senha"
                            placeholder="Digite a senha novamente"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                    </div>


                    <button type="submit" class="btn-acesso">
                        Criar minha conta 🚀
                    </button>

                </form>


                <p class="texto-conta">
                    Já possui uma conta?
                    <a href="login.php">Faça login</a>
                </p>

            </div>

        </div>

    </div>

</body>
</html>
