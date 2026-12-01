-- Tabelas do LiePedia (PostgreSQL / Supabase)

CREATE TABLE IF NOT EXISTS usuarios (
    id        SERIAL PRIMARY KEY,
    usuario   VARCHAR(20)  NOT NULL UNIQUE,
    email     VARCHAR(255) NOT NULL UNIQUE,
    senha     VARCHAR(255) NOT NULL, -- hash gerado por password_hash() no PHP
    criado_em TIMESTAMPTZ  NOT NULL DEFAULT now(),
    admin     BOOLEAN      NOT NULL DEFAULT false -- administradores gerenciam os artigos de todos
);

CREATE TABLE IF NOT EXISTS token_redefinicao (
    id         SERIAL PRIMARY KEY,
    usuario_id INTEGER      NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    token_hash VARCHAR(255) NOT NULL,
    criado_em  TIMESTAMPTZ  NOT NULL DEFAULT now()
);

-- RLS ligado: a API pública do Supabase (chave anon) não enxerga nada.
-- Só o usuário do PHP (liepedia_app) tem acesso, pelas policies abaixo.
ALTER TABLE usuarios          ENABLE ROW LEVEL SECURITY;
ALTER TABLE token_redefinicao ENABLE ROW LEVEL SECURITY;

-- ---------------------------------------------------------------
-- Usuário que o PHP usa para conectar (DB_USER na Vercel).
-- Rode só ao criar um banco NOVO. Troque a senha antes de rodar.
-- No Supabase o login fica: liepedia_app.<id-do-projeto>
-- ---------------------------------------------------------------
-- CREATE ROLE liepedia_app LOGIN PASSWORD 'troque-esta-senha';
-- GRANT USAGE ON SCHEMA public TO liepedia_app;
-- GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO liepedia_app;

-- Permissões das tabelas (repita este bloco para CADA tabela nova)
GRANT SELECT, INSERT, UPDATE, DELETE ON usuarios TO liepedia_app;
CREATE POLICY app_acesso_total ON usuarios FOR ALL TO liepedia_app USING (true) WITH CHECK (true);

GRANT SELECT, INSERT, UPDATE, DELETE ON token_redefinicao TO liepedia_app;
CREATE POLICY app_acesso_total ON token_redefinicao FOR ALL TO liepedia_app USING (true) WITH CHECK (true);


CREATE TABLE IF NOT EXISTS senha_utilizada (
    id                SERIAL PRIMARY KEY,
    usuario_id        INTEGER      NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    senha_hash        VARCHAR(255) NOT NULL, -- hash do password_hash(), nunca a senha pura
    senha_alterada_em TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS senha_utilizada_usuario_id_idx ON senha_utilizada(usuario_id);

ALTER TABLE senha_utilizada ENABLE ROW LEVEL SECURITY;

GRANT SELECT, INSERT, UPDATE, DELETE ON senha_utilizada TO liepedia_app;
GRANT USAGE, SELECT ON SEQUENCE senha_utilizada_id_seq TO liepedia_app; 
CREATE POLICY app_acesso_total ON senha_utilizada FOR ALL TO liepedia_app USING (true) WITH CHECK (true);


-- Artigos publicados pelos usuários
CREATE TABLE IF NOT EXISTS artigos (
    id         SERIAL PRIMARY KEY,
    usuario_id INTEGER      NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    titulo     VARCHAR(120) NOT NULL,
    resumo     VARCHAR(300) NOT NULL,
    conteudo   TEXT         NOT NULL,
    emoji      VARCHAR(16)  NOT NULL DEFAULT '📄',
    imagem     TEXT,        -- data URL (base64) da imagem opcional; a Vercel não guarda arquivos no disco
    criado_em  TIMESTAMPTZ  NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS artigos_criado_em_idx ON artigos(criado_em DESC);
ALTER TABLE artigos ENABLE ROW LEVEL SECURITY;
GRANT SELECT, INSERT, UPDATE, DELETE ON artigos TO liepedia_app;
GRANT USAGE, SELECT ON SEQUENCE artigos_id_seq TO liepedia_app;
CREATE POLICY app_acesso_total ON artigos FOR ALL TO liepedia_app USING (true) WITH CHECK (true);

-- Logins ativos (cookie liepedia_sessao). Guarda só o hash do token.
CREATE TABLE IF NOT EXISTS sessoes (
    token_hash VARCHAR(64) PRIMARY KEY,
    usuario_id INTEGER     NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    criado_em  TIMESTAMPTZ NOT NULL DEFAULT now()
);
ALTER TABLE sessoes ENABLE ROW LEVEL SECURITY;
GRANT SELECT, INSERT, UPDATE, DELETE ON sessoes TO liepedia_app;
CREATE POLICY app_acesso_total ON sessoes FOR ALL TO liepedia_app USING (true) WITH CHECK (true);

-- Para tornar alguém administrador (rode no SQL Editor do Supabase, trocando o e-mail):
-- UPDATE usuarios SET admin = true WHERE email = 'seu@email.com';
