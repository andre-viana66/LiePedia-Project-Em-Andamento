# Liepedia 🌐

**A Wikipédia das mentiras**: projeto acadêmico desenvolvido para a disciplina de programação front-end, do curso de Ciência da Computação.

A Liepedia é uma enciclopédia colaborativa fictícia. Qualquer pessoa lê os artigos, e quem cria uma conta pode publicar, editar e excluir os próprios artigos. O projeto cobre cadastro e login, recuperação de senha por e-mail, criação de conteúdo, pesquisa e um painel de administração.

🔗 **Site no ar:** https://liepedia.vercel.app

## 📋 Status do projeto

🚧 Em desenvolvimento

- [x] Cadastro e login com sessão (cookie, 30 dias)
- [x] Recuperação de senha por e-mail, com token de 15 minutos e histórico de senhas
- [x] Página principal: artigos recentes, artigo do dia e pesquisa
- [x] Criação de artigos, com foto opcional (JPG, PNG ou WEBP até 1 MB)
- [x] Edição e exclusão pelo autor do artigo
- [x] Artigo aleatório
- [x] Painel do administrador (ver, editar e excluir qualquer artigo)
- [x] Página "Sobre a Liepedia"
- [x] Banco de dados (PostgreSQL no Supabase)
- [x] Deploy (Vercel)

### Pendências conhecidas
- Não há moderação nem denúncia de artigos.
- Não há histórico de versões: editar substitui o texto anterior.
- Não há lista "Meus artigos".
- O botão Sair aparece só na página principal.
- O administrador gerencia artigos, mas ainda não gerencia usuários.
- Não há limite de tentativas no login nem na recuperação de senha.

## 🎯 Objetivo

Projeto desenvolvido com fins educacionais, aplicando na prática:

- Desenvolvimento front-end (HTML, CSS e JavaScript)
- Desenvolvimento back-end (API e lógica de servidor em PHP)
- Modelagem e integração com banco de dados relacional
- Segurança básica: hash de senhas, tokens, permissões no servidor e variáveis de ambiente
- Versionamento de código com Git/GitHub
- Deploy de aplicação na nuvem

## 🛠️ Tecnologias utilizadas

| Camada | Tecnologia |
|---|---|
| Front-end | HTML5, CSS3, JavaScript (sem framework) |
| Back-end | PHP 8, com PDO e PHPMailer para o e-mail |
| Banco de dados | PostgreSQL, hospedado no [Supabase](https://supabase.com) |
| Hospedagem | [Vercel](https://vercel.com), com o runtime `vercel-php` |
| Versionamento | Git e GitHub |

## 🗺️ Navegação do site

| Tela | Endereço | Para que serve |
|---|---|---|
| Página principal | `tela_principal/liepedia.html` | Artigo do dia, artigos em destaque e pesquisa |
| Entrar | `tela_login/login-index.html` | Login (leva para a página principal) |
| Criar conta | `tela_cadastro/cadastro-index.html` | Cadastro (leva para o login) |
| Esqueceu a senha | `tela_esqueceu_senha/esqueceu_senha.html` | Envia o código por e-mail |
| Validação do token | `tela_esqueceu_senha/tela_validacao_token/validacao_token.html` | Abre pelo link do e-mail |
| Troca de senha | `tela_esqueceu_senha/tela_troca_de_senha/troca_de_senha.html` | Define a nova senha |
| Criar artigo | `tela_artigo/criar_artigo.html` | Publica um artigo (ou edita, com `?editar=ID`) |
| Artigo | `tela_artigo/artigo.html?id=ID` | Mostra o artigo; `?aleatorio=1` sorteia um |
| Painel do administrador | `tela_admin/admin.html` | Lista e gerencia todos os artigos (só administradores) |
| Sobre a Liepedia | `tela_sobre/sobre.html` | Explica o site |

## 📁 Estrutura do projeto

Cada tela tem sua pasta, com o HTML, o CSS, o JS e o PHP que ela usa.

```
LiePediaProject/
├── api/
│   └── index.php              # porta de entrada do PHP na Vercel (ver "Como funciona")
├── config/
│   ├── database.php           # conexão com o PostgreSQL
│   ├── sessao.php             # login por cookie: criar, consultar, encerrar, permissões
│   └── validar_artigo.php     # regras de título, resumo, texto e foto
├── database/
│   └── schema.sql             # tabelas, permissões e políticas de segurança
├── Imagens/                   # logos e ícones
├── tela_principal/            # página inicial (liepedia.html, script.js, artigos.php)
├── tela_login/                # login-index.html, login.php, logout.php
├── tela_cadastro/             # cadastro-index.html, cadastro.php
├── tela_esqueceu_senha/       # recuperação de senha (e-mail, validação e troca)
│   ├── src/                   # PHPMailer
│   ├── tela_validacao_token/
│   └── tela_troca_de_senha/
├── tela_artigo/               # criar, ler, editar, excluir, sortear e foto de artigos
├── tela_admin/                # painel do administrador
├── tela_sobre/                # página "Sobre a Liepedia"
├── vercel.json                # configuração do deploy
├── .vercelignore              # arquivos que não sobem para a Vercel
└── README.md
```

## 🗄️ Banco de dados

| Tabela | O que guarda |
|---|---|
| `usuarios` | Usuário, e-mail, senha (com hash) e a marcação `admin` |
| `token_redefinicao` | Códigos de recuperação de senha (guardados como SHA-256) |
| `senha_utilizada` | Histórico de senhas antigas, para impedir reutilização |
| `artigos` | Autor, título, resumo, texto, emoji, foto (base64) e data |
| `sessoes` | Logins ativos, guardando só o hash do código do cookie |

Todas as tabelas têm RLS (segurança em nível de linha) ligado.

### Criar um administrador

Crie uma conta normal pelo site e depois, no **SQL Editor** do Supabase, rode:
```sql
UPDATE usuarios SET admin = true WHERE email = 'seu@email.com';
```

## ⚙️ Como funciona

```
Navegador ──(HTML/CSS/JS)──> Vercel
    │
    └─ fetch("login.php") ──> Vercel ──> api/index.php ──> tela_login/login.php ──> Supabase (PostgreSQL)
```

1. A **Vercel** entrega as telas (HTML, CSS e JS) como arquivos comuns.
2. Quando o JavaScript faz `fetch("login.php")`, a Vercel precisa rodar PHP. Ela só executa PHP dentro da pasta `api/`, então o `vercel.json` manda **todo pedido `*.php`** para `api/index.php`.
3. O `api/index.php` confere a lista `$permitidos` e só executa os arquivos listados. Os demais respondem 404.
4. O PHP conecta no banco pelo `config/database.php` e responde em JSON (`sucesso` e `mensagem`).
5. O login cria uma sessão no banco e guarda um código aleatório no cookie `HttpOnly`. Quem publica, edita ou exclui é identificado pelo cookie, sempre conferido no servidor.
6. Senhas e endereços do banco **nunca ficam no código**: o PHP lê as variáveis de ambiente (`getenv`).

| Variável | Para que serve |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Conexão com o banco do Supabase |
| `EMAIL_PASSWORD` | Senha de app do Gmail usada para enviar o e-mail de recuperação |

Na Vercel elas ficam em **Settings → Environment Variables**. No PC, ficam no arquivo `.env` (que está no `.gitignore` e não vai para o GitHub). O `config/database.php` carrega esse arquivo automaticamente.

> ⚠️ Ao criar um **novo arquivo `.php`** que o front-end chama, adicione o caminho dele na lista `$permitidos` de `api/index.php`. Sem isso, o site responde 404.

## 🚀 Como executar no seu PC

### Pré-requisitos

- [PHP](https://www.php.net/downloads) 8 ou superior, com a extensão `pdo_pgsql` habilitada
- [Node.js](https://nodejs.org) (só para fazer o deploy)

### Passo a passo

1. Clone o repositório:
   ```bash
   git clone https://github.com/andre-viana66/LiePedia-Project-Em-Andamento.git
   cd LiePedia-Project-Em-Andamento
   ```

2. Escolha o banco:
   - **PostgreSQL local:** crie o banco `Liepedia-Database` e rode `database/schema.sql` nele. Sem o arquivo `.env`, o `config/database.php` usa `localhost`, usuário `postgres`.
   - **Banco do Supabase:** peça o arquivo `.env` para quem administra o projeto e coloque na raiz do projeto.

3. Inicie o servidor embutido do PHP na pasta do projeto:
   ```bash
   php -S localhost:8000
   ```

4. Acesse no navegador: http://localhost:8000/tela_principal/liepedia.html

> Não abra as telas direto pelo arquivo (`file://`): o PHP só funciona pelo servidor.

## ☁️ Deploy

- **Publicar uma nova versão** (na pasta do projeto):
  ```bash
  npx vercel deploy --prod
  ```
  Na primeira vez, rode `npx vercel login` e `npx vercel link` (projeto `liepedia`).
- **Mudou a estrutura do banco?** Atualize `database/schema.sql` e rode a mudança no **SQL Editor** do Supabase (projeto `liepedia`).
- **Ver os dados cadastrados:** Supabase → projeto `liepedia` → **Table Editor**.

## 👥 Integrantes do grupo

- André Viana
- Lucas
- Dg
- Thalirson
- Isack

## 📄 Licença

Projeto acadêmico, sem fins comerciais.
