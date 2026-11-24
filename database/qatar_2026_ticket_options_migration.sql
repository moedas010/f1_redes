USE f1_hub;

-- Valores e categorias publicados pela bilheteira oficial para o Qatar GP 2026.
SET @qatar_race_id := (SELECT id FROM corridas WHERE nome_gp LIKE '%Qatar%' AND YEAR(data_corrida)=2026 ORDER BY id DESC LIMIT 1);

UPDATE bilhetes SET nome_bancada='Admissão geral', preco=184.19
WHERE corrida_id=@qatar_race_id AND nome_bancada IN ('Entrada Geral','Admissão geral');

UPDATE bilhetes SET nome_bancada='Bancada Principal', preco=592.98
WHERE corrida_id=@qatar_race_id AND nome_bancada='Bancada Principal';

UPDATE bilhetes SET nome_bancada='Champions Club', preco=6378.93
WHERE corrida_id=@qatar_race_id AND nome_bancada='Paddock VIP';

INSERT INTO bilhetes (corrida_id,nome_bancada,preco,stock)
SELECT @qatar_race_id,'Bancada T16',296.49,80 WHERE @qatar_race_id IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM bilhetes WHERE corrida_id=@qatar_race_id AND nome_bancada='Bancada T16');

INSERT INTO bilhetes (corrida_id,nome_bancada,preco,stock)
SELECT @qatar_race_id,'Bancada Norte',444.73,60 WHERE @qatar_race_id IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM bilhetes WHERE corrida_id=@qatar_race_id AND nome_bancada='Bancada Norte');

INSERT INTO bilhetes (corrida_id,nome_bancada,preco,stock)
SELECT @qatar_race_id,'Lusail Hill',3503.92,12 WHERE @qatar_race_id IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM bilhetes WHERE corrida_id=@qatar_race_id AND nome_bancada='Lusail Hill');
