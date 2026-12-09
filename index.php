
<?php
require_once "config/conexao.php";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mundo do Saber | Aprender brincando</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <!-- CABEÇALHO -->
    <header class="cabecalho">

        <div class="logo">
            <span>🌎</span>
            <h1>Mundo do Saber</h1>
        </div>

        <nav>
            <a href="#inicio">Início</a>
            <a href="#materias">Matérias</a>
            <a href="#sobre">Sobre</a>
        </nav>

        <div class="botoes">
            <a href="login.php" class="btn-entrar">Entrar</a>
            <a href="cadastro.php" class="btn-cadastro">Criar conta</a>
        </div>

    </header>


    <!-- APRESENTAÇÃO -->
    <section class="inicio" id="inicio">

        <div class="inicio-texto">

            <span class="etiqueta">🎮 Aprender pode ser divertido!</span>

            <h2>
                Descubra um mundo de
                <span>conhecimento!</span>
            </h2>

            <p>
                Aprenda Português, Inglês e Matemática
                através de jogos, desafios e aventuras.
                Divirta-se enquanto desenvolve suas habilidades!
            </p>

            <div class="inicio-botoes">
                <a href="cadastro.php" class="btn-principal">
                    Começar a jogar 🚀
                </a>

                <a href="#materias" class="btn-secundario">
                    Conhecer os jogos
                </a>
            </div>

        </div>

        <div class="inicio-desenho">
            <div class="desenho-card">
                <span class="emoji-grande">🍕</span>
                <h3>Aprenda brincando!</h3>
                <p>Desafios que transformam conhecimento em diversão.</p>
                <div class="emojis">
                    🍎 🍉 🍓 🍔
                </div>
            </div>
        </div>

    </section>


    <!-- MATÉRIAS -->
    <section class="materias" id="materias">

        <div class="titulo-secao">
            <span>📚 Nossas aventuras</span>
            <h2>Escolha sua matéria favorita!</h2>
            <p>Prepare-se para desafios cheios de diversão.</p>
        </div>

        <div class="materias-container">

            <div class="materia matematica">

                <div class="materia-emoji">🍕</div>

                <h3>Matemática</h3>

                <p>
                    Resolva contas, descubra frações
                    e enfrente desafios numéricos.
                </p>

                <span class="materia-tag">Desafios numéricos</span>

            </div>


            <div class="materia portugues">

                <div class="materia-emoji">🍎</div>

                <h3>Português</h3>

                <p>
                    Descubra palavras, complete frases
                    e explore o mundo da gramática.
                </p>

                <span class="materia-tag">Desafios de palavras</span>

            </div>


            <div class="materia ingles">

                <div class="materia-emoji">🍉</div>

                <h3>Inglês</h3>

                <p>
                    Aprenda novas palavras, traduções
                    e expressões de maneira divertida.
                </p>

                <span class="materia-tag">Desafios de inglês</span>

            </div>

        </div>

    </section>


    <!-- COMO FUNCIONA -->
    <section class="sobre" id="sobre">

        <div class="titulo-secao">
            <span>🏆 Sua jornada começa aqui</span>
            <h2>Aprenda, jogue e conquiste!</h2>
            <p>
                Cada desafio é uma oportunidade para
                aprender e conquistar novas recompensas.
            </p>
        </div>

        <div class="beneficios">

            <div class="beneficio">
                <span>⭐</span>
                <h3>Ganhe XP</h3>
                <p>Acumule experiência resolvendo desafios.</p>
            </div>

            <div class="beneficio">
                <span>🪙</span>
                <h3>Conquiste moedas</h3>
                <p>Receba recompensas durante suas aventuras.</p>
            </div>

            <div class="beneficio">
                <span>🏆</span>
                <h3>Suba de nível</h3>
                <p>Evolua e conquiste seu lugar no ranking.</p>
            </div>

        </div>

    </section>


    <!-- RODAPÉ -->
    <footer>

        <h2>🌎 Mundo do Saber</h2>

        <p>Aprender nunca foi tão divertido!</p>

        <span>© 2026 Mundo do Saber - Todos os direitos reservados.</span>

    </footer>

</body>
</html>
