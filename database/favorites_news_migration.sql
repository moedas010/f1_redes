USE f1_hub;

ALTER TABLE utilizadores
    ADD COLUMN IF NOT EXISTS piloto_favorito_id INT NULL AFTER pontos_fantasy,
    ADD COLUMN IF NOT EXISTS equipa_favorita_id INT NULL AFTER piloto_favorito_id,
    ADD INDEX IF NOT EXISTS idx_utilizador_piloto_favorito (piloto_favorito_id),
    ADD INDEX IF NOT EXISTS idx_utilizador_equipa_favorita (equipa_favorita_id);

SET @has_driver_fk = (SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_NAME='fk_utilizador_piloto_favorito');
SET @sql_driver_fk = IF(@has_driver_fk=0, 'ALTER TABLE utilizadores ADD CONSTRAINT fk_utilizador_piloto_favorito FOREIGN KEY (piloto_favorito_id) REFERENCES pilotos(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt_driver_fk FROM @sql_driver_fk; EXECUTE stmt_driver_fk; DEALLOCATE PREPARE stmt_driver_fk;
SET @has_team_fk = (SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_NAME='fk_utilizador_equipa_favorita');
SET @sql_team_fk = IF(@has_team_fk=0, 'ALTER TABLE utilizadores ADD CONSTRAINT fk_utilizador_equipa_favorita FOREIGN KEY (equipa_favorita_id) REFERENCES equipas(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt_team_fk FROM @sql_team_fk; EXECUTE stmt_team_fk; DEALLOCATE PREPARE stmt_team_fk;

INSERT INTO categorias (nome)
SELECT wanted.nome FROM (SELECT 'Rumores' AS nome UNION ALL SELECT 'Contratações' UNION ALL SELECT 'Recordes e Curiosidades' UNION ALL SELECT 'Análises') wanted
WHERE NOT EXISTS (SELECT 1 FROM categorias c WHERE c.nome=wanted.nome);

-- Recent editorial links checked on 16 November 2026. Summaries are original and link to the source.
INSERT INTO noticias (titulo,conteudo,data_publicacao,estado,categoria_id,utilizador_id,fonte_url)
SELECT 'Racing Bulls mantém Lawson e Lindblad para 2027',
       'A Racing Bulls confirmou a continuidade de Liam Lawson e Arvid Lindblad para 2027, mantendo a dupla anunciada pela equipa. A confirmação reduz uma das incógnitas do mercado de pilotos. Lê a notícia original na fonte oficial.',
       '2026-11-12 12:00:00','publicado',c.id,u.id,
       'https://www.formula1.com/en/latest/article/lawson-and-lindblad-to-remain-at-racing-bulls-for-2027-as-team-confirm-unchanged-line-up.1vwKafZKAx8zw2Tb4B8fPx'
FROM categorias c JOIN utilizadores u ON u.perfil='admin' WHERE c.nome='Contratações' AND u.id=(SELECT MIN(id) FROM utilizadores WHERE perfil='admin')
AND NOT EXISTS (SELECT 1 FROM noticias n WHERE n.fonte_url='https://www.formula1.com/en/latest/article/lawson-and-lindblad-to-remain-at-racing-bulls-for-2027-as-team-confirm-unchanged-line-up.1vwKafZKAx8zw2Tb4B8fPx');

INSERT INTO noticias (titulo,conteudo,data_publicacao,estado,categoria_id,utilizador_id,fonte_url)
SELECT 'Mercado de 2027 ainda pode reservar uma surpresa',
       'A análise oficial da Fórmula 1 aponta que ainda existe uma vaga por esclarecer no mercado de 2027. Os nomes associados a essa possibilidade continuam a ser especulação; não são uma contratação confirmada. Acompanha as atualizações na fonte.',
       '2026-11-12 10:00:00','publicado',c.id,u.id,
       'https://www.formula1.com/en/latest/article/analysis-why-the-f1-driver-market-might-produce-one-last-twist-for-2027.6t7AwtqfHWkDqSgQZ3ElQ3'
FROM categorias c JOIN utilizadores u ON u.perfil='admin' WHERE c.nome='Rumores' AND u.id=(SELECT MIN(id) FROM utilizadores WHERE perfil='admin')
AND NOT EXISTS (SELECT 1 FROM noticias n WHERE n.fonte_url='https://www.formula1.com/en/latest/article/analysis-why-the-f1-driver-market-might-produce-one-last-twist-for-2027.6t7AwtqfHWkDqSgQZ3ElQ3');

INSERT INTO noticias (titulo,conteudo,data_publicacao,estado,categoria_id,utilizador_id,fonte_url)
SELECT 'Norris vence em São Paulo e Mercedes conquista o título de construtores',
       'Lando Norris venceu o Grande Prémio de São Paulo de 2026, à frente de Max Verstappen e Isack Hadjar. O resultado também confirmou a Mercedes como campeã de construtores. Consulta a classificação e o relato oficial na fonte.',
       '2026-11-08 20:00:00','publicado',c.id,u.id,
       'https://www.formula1.com/en/latest/article/norris-beats-verstappen-in-wet-sao-paulo-gp-thriller-as-mercedes-win-constructors-championship.7JN7MXLZf5lk5l0C3gfKGI'
FROM categorias c JOIN utilizadores u ON u.perfil='admin' WHERE c.nome='Resumos de GP' AND u.id=(SELECT MIN(id) FROM utilizadores WHERE perfil='admin')
AND NOT EXISTS (SELECT 1 FROM noticias n WHERE n.fonte_url='https://www.formula1.com/en/latest/article/norris-beats-verstappen-in-wet-sao-paulo-gp-thriller-as-mercedes-win-constructors-championship.7JN7MXLZf5lk5l0C3gfKGI');
