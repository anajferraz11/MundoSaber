/* =====================================
   MUNDO DO SABER - INTERATIVIDADE DO QUIZ
===================================== */

document.addEventListener("DOMContentLoaded", function () {
    const formulario = document.getElementById("form-quiz");
    if (!formulario) {
        return;
    }

    const gradeAlternativas = formulario.querySelector(".alternativas");
    const radios = Array.from(formulario.querySelectorAll('input[name="resposta"]'));
    const alertaResposta = document.getElementById("alerta-resposta");
    const botaoConfirmar = document.getElementById("btn-confirmar");

    /**
     * Atualiza o destaque visual da opção escolhida e libera o estilo pronto no botão.
     */
    function atualizarSelecao() {
        let algumaMarcada = false;

        radios.forEach(function (radio) {
            const cartao = radio.closest(".alternativa");
            if (!cartao) {
                return;
            }

            if (radio.checked) {
                cartao.classList.add("selecionada");
                algumaMarcada = true;
            } else {
                cartao.classList.remove("selecionada");
            }
        });

        if (gradeAlternativas) {
            gradeAlternativas.classList.toggle("tem-selecao", algumaMarcada);
        }

        if (botaoConfirmar) {
            botaoConfirmar.classList.toggle("pronto", algumaMarcada);
        }

        if (algumaMarcada && alertaResposta) {
            alertaResposta.hidden = true;
            alertaResposta.classList.remove("balancar");
        }
    }

    radios.forEach(function (radio) {
        radio.addEventListener("change", atualizarSelecao);
    });

    // Garante validação amigável caso a criança clique em confirmar sem escolher uma cor
    formulario.addEventListener("submit", function (evento) {
        const selecionada = radios.some(function (radio) {
            return radio.checked;
        });

        if (selecionada) {
            return;
        }

        evento.preventDefault();

        if (alertaResposta) {
            alertaResposta.hidden = false;
            alertaResposta.classList.remove("balancar");
            void alertaResposta.offsetWidth;
            alertaResposta.classList.add("balancar");
        }

        if (gradeAlternativas) {
            gradeAlternativas.scrollIntoView({
                behavior: "smooth",
                block: "center"
            });
        }
    });

    // Atalhos opcionais de teclado: 1-4 ou A-D para selecionar rapidamente
    document.addEventListener("keydown", function (evento) {
        if (evento.ctrlKey || evento.altKey || evento.metaKey) {
            return;
        }

        const tag = evento.target && evento.target.tagName ? evento.target.tagName.toLowerCase() : "";
        if (tag === "input" && evento.target.type !== "radio") {
            return;
        }
        if (tag === "textarea" || tag === "select") {
            return;
        }

        const mapaTeclas = {
            "1": "A",
            "a": "A",
            "2": "B",
            "b": "B",
            "3": "C",
            "c": "C",
            "4": "D",
            "d": "D"
        };

        const letra = mapaTeclas[evento.key.toLowerCase()];
        if (!letra) {
            return;
        }

        const radioAlvo = radios.find(function (radio) {
            return radio.value === letra;
        });

        if (radioAlvo) {
            radioAlvo.checked = true;
            atualizarSelecao();
        }
    });

    atualizarSelecao();
});
