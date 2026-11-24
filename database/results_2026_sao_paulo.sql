-- Atualiza a classificação oficial do GP de São Paulo de 2026.
-- Pode ser executado novamente sem duplicar as linhas desta corrida.
ALTER TABLE resultados
    ADD COLUMN IF NOT EXISTS volta_rapida_tempo VARCHAR(20) NULL,
    ADD COLUMN IF NOT EXISTS volta_rapida_numero SMALLINT UNSIGNED NULL;

START TRANSACTION;

UPDATE corridas
SET nome_gp='São Paulo Grand Prix',
    circuito='Autódromo José Carlos Pace',
    estado='concluido',
    source_url='https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'
WHERE id=20;

DELETE FROM resultados WHERE corrida_id=20;

INSERT INTO resultados
    (corrida_id,piloto_id,equipa_id,posicao,pontos,volta_rapida,volta_rapida_tempo,volta_rapida_numero,estado_resultado,voltas_completadas,tempo_final,posicao_grelha,source_url)
VALUES
(20,1,3,1,25,0,NULL,NULL,'Finished',71,'1:35:23.504',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,2,2,2,18,0,NULL,NULL,'Finished',71,'+14.602',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,4,2,3,15,0,NULL,NULL,'Finished',71,'+24.485',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,21,4,4,12,0,NULL,NULL,'Finished',71,'+33.991',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,7,4,5,10,1,'1:12.689',55,'Finished',71,'+41.017',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,23,3,6,8,0,NULL,NULL,'Finished',71,'+56.475',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,14,9,7,6,0,NULL,NULL,'Finished',71,'+75.402',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,9,1,8,4,0,NULL,NULL,'Finished',71,'+78.586',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,18,1,9,2,0,NULL,NULL,'Lapped',70,'1 LAP',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,13,6,10,1,0,NULL,NULL,'Lapped',70,'1 LAP',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,16,9,11,0,0,NULL,NULL,'Lapped',70,'1 LAP',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,8,5,12,0,0,NULL,NULL,'Lapped',70,'1 LAP',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,17,7,13,0,0,NULL,NULL,'Lapped',70,'1 LAP',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,5,7,14,0,0,NULL,NULL,'Lapped',70,'1 LAP',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,12,8,15,0,0,NULL,NULL,'Lapped',70,'1 LAP',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,3,6,16,0,0,NULL,NULL,'Lapped',70,'1 LAP',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,24,10,17,0,0,NULL,NULL,'Lapped',70,'1 LAP',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,6,11,18,0,0,NULL,NULL,'Lapped',69,'2 LAPS',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,20,8,19,0,0,NULL,NULL,'Lapped',69,'2 LAPS',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,19,10,20,0,0,NULL,NULL,'Lapped',69,'2 LAPS',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,10,5,NULL,0,0,NULL,NULL,'Retired',30,'4:23:24.700',NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result'),
(20,22,11,NULL,0,0,NULL,NULL,'Did not start',0,NULL,NULL,'https://www.formula1.com/en/results/2026/races/1299/brazil/race-result');

COMMIT;
