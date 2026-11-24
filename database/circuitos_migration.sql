USE f1_hub;

CREATE TABLE IF NOT EXISTS circuitos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL UNIQUE,
    circuito VARCHAR(150) NOT NULL UNIQUE,
    cidade VARCHAR(100) NOT NULL,
    pais VARCHAR(100) NOT NULL,
    imagem_url VARCHAR(500) NOT NULL,
    comprimento_km DECIMAL(6,3) NOT NULL,
    primeiro_gp SMALLINT NOT NULL,
    numero_voltas SMALLINT NOT NULL,
    distancia_corrida_km DECIMAL(7,3) NOT NULL,
    volta_recorde VARCHAR(20) NOT NULL,
    recordista VARCHAR(100) NOT NULL,
    ano_recorde SMALLINT NOT NULL,
    ultimo_vencedor VARCHAR(100) NOT NULL,
    ano_ultima_vitoria SMALLINT NOT NULL,
    mais_vitorias_piloto VARCHAR(100) NOT NULL,
    mais_vitorias SMALLINT NOT NULL,
    mais_podios_pilotos VARCHAR(200) NOT NULL,
    mais_podios SMALLINT NOT NULL,
    fonte_url VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

INSERT INTO circuitos (slug,circuito,cidade,pais,imagem_url,comprimento_km,primeiro_gp,numero_voltas,distancia_corrida_km,volta_recorde,recordista,ano_recorde,ultimo_vencedor,ano_ultima_vitoria,mais_vitorias_piloto,mais_vitorias,mais_podios_pilotos,mais_podios,fonte_url)
VALUES ('mexico','Autodromo Hermanos Rodriguez','Mexico City','Mexico','https://media.formula1.com/image/upload/c_fit%2Ch_704/q_auto/v1740000001/common/f1/2026/track/2026trackmexicocitydetailed.webp',4.304,1963,71,305.354,'1:17.774','Valtteri Bottas',2021,'Lando Norris',2025,'Max Verstappen',5,'Lewis Hamilton e Max Verstappen',6,'https://www.formula1.com/en/racing/2026/mexico')
ON DUPLICATE KEY UPDATE slug=VALUES(slug);

INSERT INTO corridas (nome_gp,circuito,data_corrida,estado)
SELECT 'Mexico City Grand Prix 2026','Autodromo Hermanos Rodriguez','2026-11-01 20:00:00','pendente'
WHERE NOT EXISTS (SELECT 1 FROM corridas WHERE circuito='Autodromo Hermanos Rodriguez' AND data_corrida='2026-11-01 20:00:00');
