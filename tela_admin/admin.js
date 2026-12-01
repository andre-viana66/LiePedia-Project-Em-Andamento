const mensagem = document.getElementById("mensagemAdmin");
const tabela = document.getElementById("tabelaArtigos");
const corpo = document.getElementById("corpoTabela");

function celula(texto) {
  const td = document.createElement("td");
  td.textContent = texto; // textContent: título e autor nunca viram HTML
  return td;
}

function linkBotao(texto, href, classe) {
  const a = document.createElement("a");
  a.className = "botao botao--contorno " + (classe || "");
  a.href = href;
  a.textContent = texto;
  return a;
}

function desenhar(artigos) {
  corpo.innerHTML = "";
  if (artigos.length === 0) {
    mensagem.textContent = "Ainda não há artigos publicados.";
    mensagem.classList.remove("mensagem--erro");
    tabela.hidden = true;
    return;
  }
  artigos.forEach(function (a) {
    const tr = document.createElement("tr");
    const data = new Date(a.criado_em).toLocaleDateString("pt-BR");
    tr.append(celula(a.emoji + " " + a.titulo), celula(a.autor), celula(data));

    const tdAcoes = document.createElement("td");
    const acoes = document.createElement("div");
    acoes.className = "acoes";
    const excluir = document.createElement("button");
    excluir.type = "button";
    excluir.className = "botao botao--contorno excluir";
    excluir.textContent = "Excluir";
    excluir.addEventListener("click", function () { excluirArtigo(a.id); });
    acoes.append(
      linkBotao("Ver", "../tela_artigo/artigo.html?id=" + a.id),
      linkBotao("Editar", "../tela_artigo/criar_artigo.html?editar=" + a.id),
      excluir
    );
    tdAcoes.appendChild(acoes);
    tr.appendChild(tdAcoes);
    corpo.appendChild(tr);
  });
  tabela.hidden = false;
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
      if (!data.sucesso) { alert(data.mensagem); return; }
      carregar(); // atualiza a lista
    })
    .catch(function (erro) {
      console.error("Erro na requisição:", erro);
      alert("Não foi possível excluir. Tente novamente.");
    });
}

function carregar() {
  fetch("admin_artigos.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: "{}" })
    .then((r) => r.json())
    .then(function (data) {
      if (!data.sucesso) { mensagem.textContent = data.mensagem; tabela.hidden = true; return; }
      mensagem.textContent = "";
      desenhar(data.artigos);
    })
    .catch(function (erro) {
      console.error("Erro na requisição:", erro);
      mensagem.textContent = "Não foi possível carregar os artigos.";
    });
}

carregar();
