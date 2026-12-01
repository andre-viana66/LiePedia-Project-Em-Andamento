const area = document.getElementById("artigo");
const parametros = new URLSearchParams(window.location.search);
const aleatorio = parametros.has("aleatorio"); // artigo.html?aleatorio=1 sorteia um artigo
const idUrl = parametros.get("id");            // artigo.html?id=5

function mostrarAviso(texto) {
  area.innerHTML = "";
  const p = document.createElement("p");
  p.className = "subtitulo";
  p.textContent = texto;
  area.appendChild(p);
}

function botaoGerenciar(texto, classe) {
  const b = document.createElement("button");
  b.type = "button";
  b.className = "botao botao--contorno " + classe;
  b.textContent = texto;
  return b;
}

function montarArtigo(a) {
  // Tudo com textContent: o que o usuário escreveu nunca vira HTML
  const data = new Date(a.criado_em).toLocaleDateString("pt-BR");
  area.innerHTML = `
    <div class="artigo__emoji" aria-hidden="true"></div>
    <h1></h1>
    <p class="artigo__info"></p>
    <p class="artigo__resumo"></p>
    ${a.imagem ? '<img class="artigo__imagem" alt="">' : ""}
    <div class="artigo__conteudo"></div>
    <div class="artigo__gerenciar"></div>
    ${aleatorio ? '<p class="artigo__acao"><a href="artigo.html?aleatorio=1">Outro artigo aleatório →</a></p>' : ""}`;
  area.querySelector(".artigo__emoji").textContent = a.emoji;
  area.querySelector("h1").textContent = a.titulo;
  area.querySelector(".artigo__info").textContent = "por " + a.autor + " · " + data;
  area.querySelector(".artigo__resumo").textContent = a.resumo;
  area.querySelector(".artigo__conteudo").textContent = a.conteudo;
  if (a.imagem) {
    const img = area.querySelector(".artigo__imagem");
    img.alt = a.titulo;
    img.src = a.imagem; // data URL validada pelo servidor (só JPG, PNG ou WEBP)
  }

  if (a.podeGerenciar) {
    const barra = area.querySelector(".artigo__gerenciar");
    const editar = document.createElement("a");
    editar.className = "botao botao--contorno";
    editar.href = "criar_artigo.html?editar=" + encodeURIComponent(a.id);
    editar.textContent = "Editar";
    const excluir = botaoGerenciar("Excluir", "artigo__excluir");
    excluir.addEventListener("click", function () { excluirArtigo(a.id); });
    barra.append(editar, excluir);
  }
}

function excluirArtigo(id) {
  if (!confirm("Excluir este artigo? Essa ação não pode ser desfeita.")) return;
  fetch("../tela_artigo/excluir_artigo.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ id }),
  })
    .then((r) => r.json())
    .then(function (data) {
      if (data.sucesso) window.location.href = "../tela_principal/liepedia.html";
      else alert(data.mensagem);
    })
    .catch(function (erro) {
      console.error("Erro na requisição:", erro);
      alert("Não foi possível excluir. Tente novamente.");
    });
}

fetch("artigo.php", {
  method: "POST",
  headers: { "Content-Type": "application/json" },
  body: JSON.stringify(aleatorio ? { aleatorio: true } : { id: idUrl }),
})
  .then((resposta) => resposta.json())
  .then(function (data) {
    if (!data.sucesso) { mostrarAviso(data.mensagem); return; }
    document.title = "Liepedia — " + data.artigo.titulo;
    montarArtigo(data.artigo);
  })
  .catch(function (erro) {
    console.error("Erro na requisição:", erro);
    mostrarAviso("Não foi possível carregar o artigo. Atualize a página.");
  });
