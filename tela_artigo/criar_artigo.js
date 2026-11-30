const formulario = document.getElementById("FormularioArtigo");
const mensagemErro = document.getElementById("MensagemErro");

formulario.addEventListener("submit", function (event) {
  event.preventDefault();
  const titulo = document.getElementById("titulo").value.trim();
  const resumo = document.getElementById("resumo").value.trim();
  const conteudo = document.getElementById("conteudo").value.trim();
  const emoji = document.getElementById("emoji").value.trim();

  if (!titulo || !resumo || !conteudo) {
    mensagemErro.textContent = "Preencha título, resumo e conteúdo.";
    return;
  }
  mensagemErro.textContent = "";

  fetch("criar_artigo.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ titulo, resumo, conteudo, emoji }),
  })
    .then((resposta) => resposta.json())
    .then(function (data) {
      if (data.sucesso) {
        window.location.href = "artigo.html?id=" + encodeURIComponent(data.id); // abre o artigo recém-publicado
      } else if (data.precisaLogin) {
        // innerHTML aqui é seguro: o texto é nosso, não do usuário
        mensagemErro.innerHTML = 'Você precisa <a href="../tela_login/login-index.html">entrar na sua conta</a> para publicar.';
      } else {
        mensagemErro.textContent = data.mensagem;
      }
    })
    .catch(function (erro) {
      console.error("Erro na requisição:", erro);
      mensagemErro.textContent = "Não foi possível publicar. Verifique sua conexão e tente novamente.";
    });
});
