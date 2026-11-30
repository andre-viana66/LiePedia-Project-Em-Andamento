const area = document.getElementById("artigo");
const id = new URLSearchParams(window.location.search).get("id"); // artigo.html?id=5

function mostrarAviso(texto) {
  area.innerHTML = "";
  const p = document.createElement("p");
  p.className = "subtitulo";
  p.textContent = texto;
  area.appendChild(p);
}

fetch("artigo.php", {
  method: "POST",
  headers: { "Content-Type": "application/json" },
  body: JSON.stringify({ id }),
})
  .then((resposta) => resposta.json())
  .then(function (data) {
    if (!data.sucesso) { mostrarAviso(data.mensagem); return; }
    const a = data.artigo;
    document.title = "Liepedia — " + a.titulo;
    const data_ = new Date(a.criado_em).toLocaleDateString("pt-BR");
    // Tudo com textContent: o que o usuário escreveu nunca vira HTML
    area.innerHTML = `
      <div class="artigo__emoji" aria-hidden="true"></div>
      <h1></h1>
      <p class="artigo__info"></p>
      <p class="artigo__resumo"></p>
      <div class="artigo__conteudo"></div>`;
    area.querySelector(".artigo__emoji").textContent = a.emoji;
    area.querySelector("h1").textContent = a.titulo;
    area.querySelector(".artigo__info").textContent = "por " + a.autor + " · " + data_;
    area.querySelector(".artigo__resumo").textContent = a.resumo;
    area.querySelector(".artigo__conteudo").textContent = a.conteudo;
  })
  .catch(function (erro) {
    console.error("Erro na requisição:", erro);
    mostrarAviso("Não foi possível carregar o artigo. Atualize a página.");
  });
