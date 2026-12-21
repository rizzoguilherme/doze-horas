CREATE TABLE IF NOT EXISTS instituicoes (
    id INTEGER PRIMARY KEY,
    nome TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS unidades (
    id INTEGER PRIMARY KEY,
    nome TEXT NOT NULL,
    uf CHAR(2) NOT NULL,
    cidade TEXT NOT NULL,
    contato TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS empresas (
    id INTEGER PRIMARY KEY,
    nome TEXT NOT NULL,
    setor TEXT NOT NULL,
    -- Decreto 9.450/2018: contrato de serviços com a União acima de R$ 330 mil/ano exige cota de presos e egressos.
    contrato_federal INTEGER NOT NULL DEFAULT 0,
    postos_contrato INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS escritorios_sociais (
    uf CHAR(2) PRIMARY KEY,
    nome TEXT NOT NULL,
    contato TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS usuarios (
    id INTEGER PRIMARY KEY,
    papel TEXT NOT NULL CHECK (papel IN ('unidade', 'empresa', 'escritorio', 'gestor', 'dev')),
    nome TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    senha_hash TEXT NOT NULL,
    unidade_id INTEGER NULL REFERENCES unidades(id) ON DELETE CASCADE,
    empresa_id INTEGER NULL REFERENCES empresas(id) ON DELETE CASCADE,
    escritorio_uf CHAR(2) NULL REFERENCES escritorios_sociais(uf) ON DELETE CASCADE,
    -- Gestor estadual (secretaria de administração penitenciária): catálogo de cursos e ofertas nas unidades da UF.
    gestor_uf CHAR(2) NULL
);

CREATE TABLE IF NOT EXISTS trilhas (
    id INTEGER PRIMARY KEY,
    nome TEXT NOT NULL,
    habilidade TEXT NOT NULL,
    carga_horaria INTEGER NOT NULL,
    -- 'leitura' remite por obra validada (Res. CNJ 391/2021, art. 5º), não por horas.
    tipo TEXT NOT NULL DEFAULT 'curso' CHECK (tipo IN ('curso', 'leitura')),
    -- Curso desativado sai do catálogo e não recebe lançamento, mas o histórico e os certificados continuam valendo.
    ativa INTEGER NOT NULL DEFAULT 1,
    responsavel TEXT NOT NULL,
    conteudo TEXT NOT NULL,
    instituicao_id INTEGER NOT NULL REFERENCES instituicoes(id)
);

CREATE TABLE IF NOT EXISTS presos (
    id INTEGER PRIMARY KEY,
    unidade_id INTEGER NOT NULL REFERENCES unidades(id) ON DELETE CASCADE,
    nome_ficticio TEXT NOT NULL,
    codigo_perfil TEXT NOT NULL UNIQUE,
    opt_in_vitrine INTEGER NOT NULL DEFAULT 0,
    saida TEXT NULL
);

CREATE TABLE IF NOT EXISTS leituras (
    id INTEGER PRIMARY KEY,
    preso_id INTEGER NOT NULL REFERENCES presos(id) ON DELETE CASCADE,
    obra TEXT NOT NULL,
    data TEXT NOT NULL,
    criado_em TEXT NOT NULL,
    estornado_em TEXT NULL,
    estorno_motivo TEXT NULL
);

CREATE TABLE IF NOT EXISTS lancamentos (
    id INTEGER PRIMARY KEY,
    preso_id INTEGER NOT NULL REFERENCES presos(id) ON DELETE CASCADE,
    trilha_id INTEGER NOT NULL REFERENCES trilhas(id),
    data TEXT NOT NULL,
    horas REAL NOT NULL,
    criado_em TEXT NOT NULL,
    -- Correção sem apagar: o registro estornado sai do cálculo, mas continua no histórico e na auditoria.
    estornado_em TEXT NULL,
    estorno_motivo TEXT NULL
);

CREATE TABLE IF NOT EXISTS certificados (
    id INTEGER PRIMARY KEY,
    preso_id INTEGER NOT NULL REFERENCES presos(id) ON DELETE CASCADE,
    trilha_id INTEGER NOT NULL REFERENCES trilhas(id),
    codigo TEXT NOT NULL UNIQUE,
    emitido_em TEXT NOT NULL,
    horas INTEGER NOT NULL,
    UNIQUE (preso_id, trilha_id)
);

CREATE TABLE IF NOT EXISTS revogacoes (
    id INTEGER PRIMARY KEY,
    preso_id INTEGER NOT NULL REFERENCES presos(id) ON DELETE CASCADE,
    processo TEXT NOT NULL,
    data TEXT NOT NULL,
    dias INTEGER NOT NULL,
    criado_em TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS interesses (
    id INTEGER PRIMARY KEY,
    empresa_id INTEGER NOT NULL REFERENCES empresas(id) ON DELETE CASCADE,
    preso_id INTEGER NOT NULL REFERENCES presos(id) ON DELETE CASCADE,
    status TEXT NOT NULL DEFAULT 'pendente' CHECK (status IN ('pendente', 'aceito', 'recusado', 'contratado')),
    criado_em TEXT NOT NULL,
    respondido_em TEXT NULL,
    contratado_em TEXT NULL,
    UNIQUE (empresa_id, preso_id)
);

CREATE TABLE IF NOT EXISTS auditoria (
    id INTEGER PRIMARY KEY,
    criado_em TEXT NOT NULL,
    usuario_email TEXT NOT NULL,
    papel TEXT NOT NULL,
    acao TEXT NOT NULL,
    entidade TEXT NOT NULL,
    detalhes TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS ofertas (
    id INTEGER PRIMARY KEY,
    unidade_id INTEGER NOT NULL REFERENCES unidades(id) ON DELETE CASCADE,
    trilha_id INTEGER NOT NULL REFERENCES trilhas(id),
    modalidade TEXT NOT NULL CHECK (modalidade IN ('presencial', 'ead', 'leitura', 'hibrido')),
    dias TEXT NOT NULL,
    horario TEXT NOT NULL,
    local TEXT NOT NULL,
    vagas INTEGER NOT NULL,
    como_funciona TEXT NOT NULL,
    UNIQUE (unidade_id, trilha_id)
);

CREATE TABLE IF NOT EXISTS especializacoes (
    id INTEGER PRIMARY KEY,
    nome TEXT NOT NULL,
    area TEXT NOT NULL,
    descricao TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS especializacao_trilhas (
    especializacao_id INTEGER NOT NULL REFERENCES especializacoes(id) ON DELETE CASCADE,
    trilha_id INTEGER NOT NULL REFERENCES trilhas(id),
    ordem INTEGER NOT NULL,
    PRIMARY KEY (especializacao_id, trilha_id)
);
