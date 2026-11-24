-- Executa depois de importar f1_hub_localhost.sql. Repetível e aditivo.
USE f1_hub;

INSERT INTO bilhetes (corrida_id,nome_bancada,preco,stock)
SELECT c.id,opcao.nome_bancada,opcao.preco,opcao.stock
FROM corridas c
CROSS JOIN (
    SELECT 'Bancada Principal' AS nome_bancada,240.00 AS preco,80 AS stock
    UNION ALL SELECT 'Entrada Geral',110.00,180
    UNION ALL SELECT 'Paddock VIP',890.00,12
) AS opcao
WHERE c.estado='pendente' AND c.data_corrida>=NOW()
  AND NOT EXISTS (
      SELECT 1 FROM bilhetes b
      WHERE b.corrida_id=c.id AND b.nome_bancada=opcao.nome_bancada
  );
