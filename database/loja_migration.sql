USE f1_hub;

CREATE TABLE IF NOT EXISTS loja_produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    descricao TEXT NOT NULL,
    categoria VARCHAR(60) NOT NULL,
    preco DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    imagem VARCHAR(255) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_loja_produtos_nome (nome)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loja_encomendas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilizador_id INT NOT NULL,
    produto_id INT NOT NULL,
    quantidade INT NOT NULL,
    preco_unitario DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    data_encomenda DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_loja_encomendas_utilizador (utilizador_id),
    INDEX idx_loja_encomendas_produto (produto_id),
    CONSTRAINT fk_loja_encomendas_utilizador FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
    CONSTRAINT fk_loja_encomendas_produto FOREIGN KEY (produto_id) REFERENCES loja_produtos(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO loja_produtos (nome, descricao, categoria, preco, stock, imagem) VALUES
('Miniatura McLaren MCL38 1:43', 'Miniatura de coleção McLaren MCL38 à escala 1:43. Preço demonstrativo.', 'Miniaturas', 79.90, 12, 'assets/images/products/mclaren-model.jpg'),
('Boné Scuderia Ferrari', 'Boné de equipa Ferrari com imagem oficial de referência. Preço demonstrativo.', 'Vestuário', 34.90, 20, 'assets/images/products/ferrari-cap.png'),
('Boné Oracle Red Bull Racing', 'Boné New Era da equipa Red Bull Racing com imagem oficial de referência. Preço demonstrativo.', 'Vestuário', 34.90, 10, 'assets/images/products/redbull-cap.jpg'),
('Boné Mercedes-AMG George Russell', 'Boné Mercedes-AMG com imagem oficial de referência. Preço demonstrativo.', 'Vestuário', 34.90, 25, 'assets/images/products/mercedes-cap.png'),
('Miniatura Aston Martin AMR23 1:43', 'Miniatura de coleção Aston Martin AMR23 à escala 1:43. Preço demonstrativo.', 'Miniaturas', 69.90, 8, 'assets/images/products/aston-martin-model.jpg'),
('Boné Williams Racing Carlos Sainz', 'Boné New Era da equipa Williams Racing com imagem oficial de referência. Preço demonstrativo.', 'Vestuário', 29.90, 16, 'assets/images/products/williams-cap.jpg')
ON DUPLICATE KEY UPDATE nome=VALUES(nome);
