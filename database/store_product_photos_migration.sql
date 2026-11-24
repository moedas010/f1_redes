USE f1_hub;

-- Imagens de referência para a montra local; estes valores continuam a ser preços de demonstração.
UPDATE loja_produtos
SET nome='Miniatura McLaren MCL38 1:43',
    descricao='Miniatura de coleção McLaren MCL38 à escala 1:43. Preço demonstrativo.',
    categoria='Miniaturas', imagem='assets/images/products/mclaren-model.jpg'
WHERE nome='Miniatura McLaren 2026';

UPDATE loja_produtos
SET nome='Boné Scuderia Ferrari',
    descricao='Boné de equipa Ferrari com imagem oficial de referência. Preço demonstrativo.',
    categoria='Vestuário', imagem='assets/images/products/ferrari-cap.png'
WHERE nome='Pack Ferrari F1';

UPDATE loja_produtos
SET nome='Boné Oracle Red Bull Racing',
    descricao='Boné New Era da equipa Red Bull Racing com imagem oficial de referência. Preço demonstrativo.',
    categoria='Vestuário', imagem='assets/images/products/redbull-cap.jpg'
WHERE nome='Miniatura Red Bull Racing';

UPDATE loja_produtos
SET nome='Boné Mercedes-AMG George Russell',
    descricao='Boné Mercedes-AMG com imagem oficial de referência. Preço demonstrativo.',
    categoria='Vestuário', imagem='assets/images/products/mercedes-cap.png'
WHERE nome='Boné Mercedes-AMG';

UPDATE loja_produtos
SET nome='Miniatura Aston Martin AMR23 1:43',
    descricao='Miniatura de coleção Aston Martin AMR23 à escala 1:43. Preço demonstrativo.',
    categoria='Miniaturas', imagem='assets/images/products/aston-martin-model.jpg'
WHERE nome='Miniatura Aston Martin';

UPDATE loja_produtos
SET nome='Boné Williams Racing Carlos Sainz',
    descricao='Boné New Era da equipa Williams Racing com imagem oficial de referência. Preço demonstrativo.',
    categoria='Vestuário', imagem='assets/images/products/williams-cap.jpg'
WHERE nome='Pack Williams Racing';
