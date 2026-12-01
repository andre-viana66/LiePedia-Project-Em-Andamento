const formulario = document.getElementById("FormularioArtigo");
const mensagemErro = document.getElementById("MensagemErro");
const campoImagem = document.getElementById("imagem");
const previa = document.getElementById("previaImagem");
const previaImg = document.getElementById("previaImagemImg");

// ?editar=ID abre a mesma tela preenchida, para editar um artigo existente
const idEdicao = new URLSearchParams(window.location.search).get("editar");
const editando = idEdicao !== null;

let imagemDataUrl = null;          // imagem nova escolhida (data URL)
let imagemAcao = "nenhuma";        // 'nenhuma' | 'manter' | 'trocar' | 'remover'

const TAMANHO_MAXIMO = 1024 * 1024; // 1 MB, igual ao limite do servidor

function mostrarPrevia(src) {
  previaImg.src = src;
  previa.hidden = false;
}

if (editando) {
  document.getElementById("tituloPagina").textContent = "Editar artigo";
  document.getElementById("botaoPublicar").textContent = "Salvar alterações";
  fetch("artigo.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ id: idEdicao }),
  })
    .then((r) => r.json())
    .then(function (data) {
      if (!data.sucesso) { mensagemErro.textContent = data.mensagem; formulario.hidden = true; return; }
      if (!data.artigo.podeGerenciar) {
        mensagemErro.textContent = "Você não pode editar este artigo.";
        formulario.hidden = true;
        return;
      }
      const a = data.artigo;
      document.getElementById("titulo").value = a.titulo;
      document.getElementById("resumo").value = a.resumo;
      document.getElementById("emoji").value = a.emoji;
      document.getElementById("conteudo").value = a.conteudo;
      imagemAcao = "manter";
      if (a.imagem) mostrarPrevia(a.imagem);
    })
    .catch(function (erro) {
      console.error("Erro na requisição:", erro);
      mensagemErro.textContent = "Não foi possível carregar o artigo.";
    });
}

campoImagem.addEventListener("change", function () {
  const arquivo = campoImagem.files[0];
  if (!arquivo) return;
  if (!["image/jpeg", "image/png", "image/webp"].includes(arquivo.type)) {
    mensagemErro.textContent = "Envie uma imagem JPG, PNG ou WEBP.";
    campoImagem.value = "";
    return;
  }
  if (arquivo.size > TAMANHO_MAXIMO) {
    mensagemErro.textContent = "A imagem deve ter no máximo 1 MB.";
    campoImagem.value = "";
    return;
  }
  mensagemErro.textContent = "";
  const leitor = new FileReader();
  leitor.onload = function () {
    imagemDataUrl = leitor.result;
    imagemAcao = "trocar";
    mostrarPrevia(imagemDataUrl);
  };
  leitor.readAsDataURL(arquivo);
});

document.getElementById("removerImagem").addEventListener("click", function () {
  campoImagem.value = "";
  imagemDataUrl = null;
  imagemAcao = editando ? "remover" : "nenhuma";
  previa.hidden = true;
});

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

  const corpo = { titulo, resumo, conteudo, emoji };
  if (imagemAcao === "trocar") { corpo.imagem = imagemDataUrl; corpo.imagem_acao = "trocar"; }
  else if (imagemAcao === "remover") { corpo.imagem_acao = "remover"; }
  else if (imagemAcao === "manter") { corpo.imagem_acao = "manter"; }

  let url = "criar_artigo.php";
  if (editando) { url = "editar_artigo.php"; corpo.id = Number(idEdicao); }

  fetch(url, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(corpo),
  })
    .then((resposta) => resposta.json())
    .then(function (data) {
      if (data.sucesso) {
        window.location.href = "artigo.html?id=" + encodeURIComponent(data.id); // abre o artigo salvo
      } else if (data.precisaLogin) {
        // innerHTML aqui é seguro: o texto é nosso, não do usuário
        mensagemErro.innerHTML = 'Você precisa <a href="../tela_login/login-index.html">entrar na sua conta</a> para continuar.';
      } else {
        mensagemErro.textContent = data.mensagem;
      }
    })
    .catch(function (erro) {
      console.error("Erro na requisição:", erro);
      mensagemErro.textContent = "Não foi possível salvar. Verifique sua conexão e tente novamente.";
    });
});
