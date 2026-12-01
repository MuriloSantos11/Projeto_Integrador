
-- ArenaSports - Banco de dados

CREATE TABLE IF NOT EXISTS torneios (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    esporte VARCHAR(50) NOT NULL,
    data_inicio DATE NOT NULL,
    data_fim DATE NOT NULL,
    local_torneio VARCHAR(150) NOT NULL,
    descricao TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'aberto'
        CHECK (status IN ('aberto', 'em_andamento', 'finalizado', 'cancelado')),
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (data_fim >= data_inicio)
);

CREATE TABLE IF NOT EXISTS equipes (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    torneio_id INTEGER NOT NULL REFERENCES torneios(id) ON DELETE CASCADE,
    responsavel VARCHAR(100) NOT NULL,
    telefone VARCHAR(20),
    email VARCHAR(120),
    UNIQUE (id, torneio_id),
    UNIQUE (nome, torneio_id)
);

CREATE TABLE IF NOT EXISTS partidas (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    torneio_id INTEGER NOT NULL REFERENCES torneios(id) ON DELETE CASCADE,
    equipe_casa_id INTEGER NOT NULL,
    equipe_visitante_id INTEGER NOT NULL,
    data_partida TIMESTAMP NOT NULL,
    placar_casa INTEGER NOT NULL DEFAULT 0 CHECK (placar_casa >= 0),
    placar_visitante INTEGER NOT NULL DEFAULT 0 CHECK (placar_visitante >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'agendada'
        CHECK (status IN ('agendada', 'em_andamento', 'finalizada', 'cancelada')),
    CHECK (equipe_casa_id <> equipe_visitante_id),
    FOREIGN KEY (equipe_casa_id, torneio_id)
        REFERENCES equipes(id, torneio_id) ON DELETE CASCADE,
    FOREIGN KEY (equipe_visitante_id, torneio_id)
        REFERENCES equipes(id, torneio_id) ON DELETE CASCADE
);
