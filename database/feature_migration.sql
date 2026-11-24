-- Run once after importing database/f1_hub.sql. Safe to run again.
USE f1_hub;

CREATE TABLE IF NOT EXISTS penalizacoes_corrida (
    id INT AUTO_INCREMENT PRIMARY KEY,
    corrida_id INT NOT NULL,
    piloto_id INT NOT NULL,
    tipo ENUM('grelha','tempo','drive_through','stop_go','pontos_licenca','abandono','outro') NOT NULL DEFAULT 'outro',
    segundos DECIMAL(7,3) NULL,
    posicoes_grelha SMALLINT NULL,
    motivo VARCHAR(500) NOT NULL,
    fonte_url VARCHAR(500) NULL,
    registado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_penalizacoes_corrida_piloto (corrida_id,piloto_id),
    CONSTRAINT fk_penalizacoes_corrida FOREIGN KEY (corrida_id) REFERENCES corridas(id) ON DELETE CASCADE,
    CONSTRAINT fk_penalizacoes_piloto FOREIGN KEY (piloto_id) REFERENCES pilotos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS piloto_estatisticas_temporada (
    id INT AUTO_INCREMENT PRIMARY KEY,
    piloto_id INT NOT NULL,
    temporada SMALLINT NOT NULL,
    vitorias SMALLINT NOT NULL DEFAULT 0,
    podios SMALLINT NOT NULL DEFAULT 0,
    poles SMALLINT NOT NULL DEFAULT 0,
    pontos DECIMAL(8,2) NOT NULL DEFAULT 0,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_piloto_temporada (piloto_id,temporada),
    CONSTRAINT fk_estatisticas_piloto FOREIGN KEY (piloto_id) REFERENCES pilotos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS noticias_comentarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    noticia_id INT NOT NULL,
    utilizador_id INT NOT NULL,
    comentario TEXT NOT NULL,
    estado ENUM('pendente','aprovado','rejeitado') NOT NULL DEFAULT 'pendente',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    moderado_por INT NULL,
    moderado_em DATETIME NULL,
    INDEX idx_comentarios_noticia_estado (noticia_id,estado),
    CONSTRAINT fk_comentarios_noticia FOREIGN KEY (noticia_id) REFERENCES noticias(id) ON DELETE CASCADE,
    CONSTRAINT fk_comentarios_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
    CONSTRAINT fk_comentarios_moderador FOREIGN KEY (moderado_por) REFERENCES utilizadores(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS noticias_reacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    noticia_id INT NOT NULL,
    utilizador_id INT NOT NULL,
    reacao ENUM('gosto','fogo','surpresa') NOT NULL DEFAULT 'gosto',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reacao_utilizador_noticia (noticia_id,utilizador_id,reacao),
    CONSTRAINT fk_reacoes_noticia FOREIGN KEY (noticia_id) REFERENCES noticias(id) ON DELETE CASCADE,
    CONSTRAINT fk_reacoes_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS piloto_do_dia_votos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    corrida_id INT NOT NULL,
    piloto_id INT NOT NULL,
    utilizador_id INT NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_voto_utilizador_corrida (corrida_id,utilizador_id),
    INDEX idx_votos_corrida_piloto (corrida_id,piloto_id),
    CONSTRAINT fk_votos_corrida FOREIGN KEY (corrida_id) REFERENCES corridas(id) ON DELETE CASCADE,
    CONSTRAINT fk_votos_piloto FOREIGN KEY (piloto_id) REFERENCES pilotos(id) ON DELETE CASCADE,
    CONSTRAINT fk_votos_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS palpites_ligas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    codigo_acesso CHAR(12) NOT NULL UNIQUE,
    criador_id INT NOT NULL,
    privada TINYINT(1) NOT NULL DEFAULT 1,
    criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_liga_criador FOREIGN KEY (criador_id) REFERENCES utilizadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS palpites_ligas_membros (
    liga_id INT NOT NULL,
    utilizador_id INT NOT NULL,
    entrou_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (liga_id,utilizador_id),
    CONSTRAINT fk_membro_liga FOREIGN KEY (liga_id) REFERENCES palpites_ligas(id) ON DELETE CASCADE,
    CONSTRAINT fk_membro_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS palpites_ligas_resultados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    liga_id INT NOT NULL,
    utilizador_id INT NOT NULL,
    corrida_id INT NOT NULL,
    p1_piloto_id INT NOT NULL,
    p2_piloto_id INT NOT NULL,
    p3_piloto_id INT NOT NULL,
    pontos INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_palpite_liga_utilizador_corrida (liga_id,utilizador_id,corrida_id),
    CONSTRAINT fk_palpite_liga FOREIGN KEY (liga_id) REFERENCES palpites_ligas(id) ON DELETE CASCADE,
    CONSTRAINT fk_palpite_liga_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
    CONSTRAINT fk_palpite_liga_corrida FOREIGN KEY (corrida_id) REFERENCES corridas(id) ON DELETE CASCADE,
    CONSTRAINT fk_palpite_liga_p1 FOREIGN KEY (p1_piloto_id) REFERENCES pilotos(id) ON DELETE CASCADE,
    CONSTRAINT fk_palpite_liga_p2 FOREIGN KEY (p2_piloto_id) REFERENCES pilotos(id) ON DELETE CASCADE,
    CONSTRAINT fk_palpite_liga_p3 FOREIGN KEY (p3_piloto_id) REFERENCES pilotos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS auditoria_eventos (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    utilizador_id INT NULL,
    acao VARCHAR(100) NOT NULL,
    entidade VARCHAR(100) NOT NULL,
    entidade_id BIGINT NULL,
    detalhes JSON NULL,
    ip_hash CHAR(64) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_auditoria_entidade (entidade,entidade_id),
    INDEX idx_auditoria_utilizador_data (utilizador_id,criado_em),
    CONSTRAINT fk_auditoria_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recuperacao_password_tokens (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    utilizador_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expira_em DATETIME NOT NULL,
    utilizado_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reset_utilizador_expira (utilizador_id,expira_em),
    CONSTRAINT fk_reset_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS codigos_promocionais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(40) NOT NULL UNIQUE,
    tipo ENUM('percentagem','valor') NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    valido_de DATETIME NULL,
    valido_ate DATETIME NULL,
    limite_utilizacoes INT NULL,
    utilizacoes INT NOT NULL DEFAULT 0,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO codigos_promocionais (codigo,tipo,valor,ativo) VALUES ('F1WELCOME','percentagem',10,1);

CREATE TABLE IF NOT EXISTS bilhetes_extras_vip (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao VARCHAR(500) NOT NULL,
    preco DECIMAL(10,2) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

INSERT IGNORE INTO bilhetes_extras_vip (id,nome,descricao,preco,ativo) VALUES
(1,'Hospitality VIP','Acesso à zona de hospitalidade e catering durante um dia.',180,1),
(2,'Pit Lane Walk','Visita guiada ao pit lane num horário definido pelo evento.',95,1),
(3,'Passe Paddock','Experiência premium de acesso ao paddock.',420,1);

CREATE TABLE IF NOT EXISTS encomendas_extras_vip (
    id INT AUTO_INCREMENT PRIMARY KEY,
    encomenda_id INT NOT NULL,
    extra_id INT NOT NULL,
    quantidade INT NOT NULL,
    preco_unitario DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_encomenda_extra_encomenda FOREIGN KEY (encomenda_id) REFERENCES encomendas(id) ON DELETE CASCADE,
    CONSTRAINT fk_encomenda_extra_item FOREIGN KEY (extra_id) REFERENCES bilhetes_extras_vip(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS encomendas_promocoes (
    encomenda_id INT PRIMARY KEY,
    codigo_promocional_id INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    desconto DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_encomenda_promocao_encomenda FOREIGN KEY (encomenda_id) REFERENCES encomendas(id) ON DELETE CASCADE,
    CONSTRAINT fk_encomenda_promocao_codigo FOREIGN KEY (codigo_promocional_id) REFERENCES codigos_promocionais(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS carrinhos_encomendas (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    utilizador_id INT NOT NULL,
    estado ENUM('carrinho','pendente','concluida','cancelada') NOT NULL DEFAULT 'carrinho',
    codigo_promocional_id INT NULL,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
    desconto DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_carrinho_utilizador_estado (utilizador_id,estado),
    CONSTRAINT fk_carrinho_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
    CONSTRAINT fk_carrinho_cupao FOREIGN KEY (codigo_promocional_id) REFERENCES codigos_promocionais(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS carrinhos_encomendas_itens (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    encomenda_id BIGINT NOT NULL,
    tipo_item ENUM('bilhete','produto','extra_vip') NOT NULL,
    referencia_id INT NOT NULL,
    nome_snapshot VARCHAR(150) NOT NULL,
    preco_unitario DECIMAL(10,2) NOT NULL,
    quantidade INT NOT NULL DEFAULT 1,
    total DECIMAL(10,2) NOT NULL,
    INDEX idx_carrinho_item_encomenda (encomenda_id),
    CONSTRAINT fk_carrinho_item_encomenda FOREIGN KEY (encomenda_id) REFERENCES carrinhos_encomendas(id) ON DELETE CASCADE
) ENGINE=InnoDB;
