/* ===========================================================
   Liepedia — script.js (página principal)
   Os artigos vêm do banco (Supabase) através do artigos.php:
   - sem busca: artigos recentes + artigo do dia + quem está logado
   - com busca: só os resultados da pesquisa
   =========================================================== */

function buscarDados(corpo) {
  return fetch("artigos.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(corpo),
  }).then((resposta) => resposta.json());
}

/* ---------- Renderização ---------- */

function carregarPagina() {
  buscarDados({})
    .then((data) => {
      if (!data.sucesso) throw new Error(data.mensagem);
      document.getElementById("tituloGrade").textContent = "Artigos em destaque";
      document.getElementById("limparBusca").hidden = true;
      renderizarCartoes(data.recentes, "vazio");
      renderizarArtigoDoDia(data.artigoDoDia);
      renderizarUsuario(data.usuario);
    })
    .catch(mostrarErroCarregamento);
}

function linkDoArtigo(id) {
  return "../tela_artigo/artigo.html?id=" + encodeURIComponent(id);
}

function renderizarCartoes(artigos, tipoVazio) {
  const grade = document.getElementById("grade-destaque");

  if (artigos.length === 0) {
    grade.innerHTML = tipoVazio === "busca"
      ? `<div class="estado-vazio"><p>Nenhum artigo encontrado. Que tal inventar um?</p>
           <a href="../tela_artigo/criar_artigo.html" class="botao botao--solido">Criar artigo</a></div>`
      : `<div class="estado-vazio"><p>Nenhum artigo foi publicado ainda.<br>
           Seja o primeiro a espalhar uma mentira por aqui!</p>
           <a href="../tela_artigo/criar_artigo.html" class="botao botao--solido">Criar artigo</a></div>`;
    return;
  }

  grade.innerHTML = artigos
    .map(
      (a) => `
      <article class="cartao-artigo">
        <div class="cartao-artigo__imagem" aria-hidden="true">${escaparHtml(a.emoji || "📄")}</div>
        <div class="cartao-artigo__corpo">
          <h4><a href="${linkDoArtigo(a.id)}">${escaparHtml(a.titulo)}</a></h4>
          <p>${escaparHtml(a.resumo)}</p>
        </div>
      </article>`
    )
    .join("");
}

function renderizarArtigoDoDia(artigo) {
  const secao = document.getElementById("artigoDoDia");
  if (!artigo) { secao.hidden = true; return; }
  // textContent em vez de innerHTML: o texto do usuário nunca vira HTML
  document.getElementById("artigoDoDiaLink").href = linkDoArtigo(artigo.id);
  document.getElementById("artigoDoDiaEmoji").textContent = artigo.emoji || "📄";
  document.getElementById("artigoDoDiaTitulo").textContent = artigo.titulo;
  document.getElementById("artigoDoDiaResumo").textContent = artigo.resumo;
  document.getElementById("artigoDoDiaAutor").textContent = "por " + artigo.autor;
  secao.hidden = false;
}

function renderizarUsuario(nome) {
  if (!nome) return;
  document.getElementById("linkEntrar").hidden = true;
  document.getElementById("linkCriarConta").hidden = true;
  const saudacao = document.getElementById("saudacao");
  saudacao.textContent = "Olá, " + nome;
  saudacao.hidden = false;
}

function mostrarErroCarregamento(erro) {
  console.error("Erro ao carregar artigos:", erro);
  document.getElementById("grade-destaque").innerHTML =
    `<div class="estado-vazio"><p>Não foi possível carregar os artigos. Atualize a página.</p></div>`;
}

/* ---------- Busca ---------- */

function configurarBusca() {
  const campo = document.getElementById("campoBusca");
  const botao = document.getElementById("botaoBusca");
  const limpar = document.getElementById("limparBusca");

  function pesquisar() {
    const termo = campo.value.trim();
    if (!termo) { carregarPagina(); return; }

    buscarDados({ busca: termo })
      .then((data) => {
        if (!data.sucesso) throw new Error(data.mensagem);
        document.getElementById("tituloGrade").textContent = `Resultados para "${termo}"`;
        limpar.hidden = false;
        renderizarCartoes(data.resultados, "busca");
        document.getElementById("artigosDestaque").scrollIntoView({ behavior: "smooth" });
      })
      .catch(mostrarErroCarregamento);
  }

  botao.addEventListener("click", pesquisar);
  campo.addEventListener("keydown", (e) => {
    if (e.key === "Enter") pesquisar();
  });
  limpar.addEventListener("click", () => {
    campo.value = "";
    carregarPagina();
    campo.focus();
  });
}

/* ---------- Utilitário: evitar HTML injection ---------- */

function escaparHtml(texto) {
  const div = document.createElement("div");
  div.textContent = texto;
  return div.innerHTML;
}

/* ---------- Menu mobile (abrir/fechar a barra lateral) ---------- */

function configurarMenuMobile() {
  const botaoMenu = document.getElementById("botaoMenu");
  const barraLateral = document.getElementById("barraLateral");
  const fundoMenu = document.getElementById("fundoMenu");
  const telaPequena = window.matchMedia("(max-width: 900px)");

  // No mobile, a barra fechada fica fora da tela: "inert" tira os links dela do Tab
  function atualizarInert() {
    barraLateral.inert = telaPequena.matches && !barraLateral.classList.contains("aberta");
  }

  function abrirMenu() {
    barraLateral.classList.add("aberta");
    fundoMenu.classList.add("visivel");
    botaoMenu.setAttribute("aria-expanded", "true");
    botaoMenu.setAttribute("aria-label", "Fechar menu");
    atualizarInert();
    barraLateral.querySelector("a").focus();
  }

  function fecharMenu(devolverFoco = true) {
    const estavaAberta = barraLateral.classList.contains("aberta");
    barraLateral.classList.remove("aberta");
    fundoMenu.classList.remove("visivel");
    botaoMenu.setAttribute("aria-expanded", "false");
    botaoMenu.setAttribute("aria-label", "Abrir menu");
    atualizarInert();
    if (devolverFoco && estavaAberta && telaPequena.matches) botaoMenu.focus();
  }

  atualizarInert();
  telaPequena.addEventListener("change", atualizarInert);

  // Esc fecha o menu
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && barraLateral.classList.contains("aberta")) fecharMenu();
  });

  botaoMenu.addEventListener("click", () => {
    const estaAberta = barraLateral.classList.contains("aberta");
    estaAberta ? fecharMenu() : abrirMenu();
  });

  // fecha ao clicar no fundo escurecido
  fundoMenu.addEventListener("click", () => fecharMenu());

  // fecha ao clicar em qualquer link do menu (comum no mobile)
  barraLateral.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => fecharMenu(false));
  });
}

/* ---------- Inicialização ---------- */

document.addEventListener("DOMContentLoaded", () => {
  carregarPagina();
  configurarBusca();
  configurarMenuMobile();
});
