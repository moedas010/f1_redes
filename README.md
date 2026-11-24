# F1 Hub

Portal académico de Fórmula 1 em PHP e MySQL. Inclui calendário, notícias, pilotos, equipas, circuitos, classificações, Fantasy F1, ligas, loja, bilheteira e ferramentas editoriais.

## Iniciar no XAMPP

1. Inicia **Apache** e **MySQL** no XAMPP Control Panel.
2. Abre `http://localhost/phpmyadmin/` e importa `database/f1_hub_localhost.sql`.
3. Sem um ficheiro local de configuração, `config/database.php` usa a base `f1_hub`, utilizador `root` e palavra-passe vazia. Para definir outros dados, copia `config/database.local.php.example` para `config/database.local.php` e edita os valores.
4. Coloca a pasta `f1_redes` em `C:\xampp\htdocs\f1_redes` e abre `http://localhost/f1_redes/`.

O ficheiro SQL enviado e `database/f1_hub_localhost.sql` têm o mesmo conteúdo. **O script elimina e recria tabelas**; importa-o apenas numa base de dados de desenvolvimento sem dados que precises de manter.

Para verificar a ligação à base de dados a partir do PowerShell:

```powershell
& 'C:\xampp\php\php.exe' database/check_connection.php
```

## Contas e funcionalidades

O SQL de desenvolvimento cria contas de demonstração com a palavra-passe `1234`; usa-as apenas localmente. Para uma instalação nova, importa `database/f1_hub_infinityfree.sql`, regista a tua conta e promove-a a administrador no phpMyAdmin:

```sql
UPDATE utilizadores SET perfil = 'admin' WHERE email = 'o-teu-email@example.com';
```

O painel editorial está em **Mais → Painel** e é acessível a perfis `admin` e `editor`.

Loja, bilheteira, comentários e reações a notícias, votação do Piloto do Dia, ligas Fantasy, auditoria e recuperação de palavra-passe têm suporte no projeto. As compras são simulações académicas; não processam pagamentos.

O Fantasy atribui 5 pontos por posição exata e 2 pontos por piloto no pódio em posição diferente. Os comentários ficam pendentes até um editor ou administrador os moderar.

### Migrações

O SQL completo `database/f1_hub_localhost.sql` já inclui as tabelas das funcionalidades adicionais e bilhetes de demonstração. Para atualizar uma base de dados já existente, importa apenas a migração adequada no phpMyAdmin:

- `database/feature_migration.sql` cria tabelas de comentários, ligas, auditoria, recuperação de palavra-passe, cupões e extras VIP.
- `database/loja_migration.sql` cria a estrutura e os produtos da loja, se ainda não existirem.
- `database/bilhetes_demo_migration.sql` acrescenta bancadas de demonstração às corridas pendentes. É repetível e não duplica tipos de bilhete existentes.
- `database/store_product_photos_migration.sql` atualiza os artigos da loja e aponta para as imagens de produto locais.
- `database/qatar_2026_ticket_options_migration.sql` atualiza as categorias e os preços oficiais publicados para o Qatar GP 2026.
- `database/circuitos_migration.sql` acrescenta a ficha de circuito e o evento associado.
- `database/google_login_migration.sql` acrescenta suporte para associar contas Google.
- `database/fantasy_budget_migration.sql` cria pre?os iniciais com base nos resultados e equipas Fantasy individuais; importa-a depois do SQL base.

## Serviços opcionais

O Fantasy F1 com orçamento usa `database/fantasy_budget_migration.sql`. Importa esta migração depois de `database/f1_hub_localhost.sql` para criar os preços virtuais e as equipas dos utilizadores. O orçamento inicial é 60 M; os preços de arranque são calculados a partir dos pontos registados e ficam guardados para não variarem automaticamente.

O login Google requer credenciais OAuth próprias. Copia `config/google_oauth.local.php.example` para `config/google_oauth.local.php`, configura o ID e segredo no Google Cloud e adiciona `http://localhost/f1_redes/google-callback.php` aos URLs de redirecionamento autorizados. O ficheiro local de credenciais está excluído do Git.

A recuperação de palavra-passe usa `mail()` do PHP. Para enviar mensagens, configura o Sendmail/SMTP no XAMPP ou um serviço SMTP no alojamento.

O comparador tenta obter dados da API pública Jolpica F1 e conserva resultados locais como alternativa. A API pode estar temporariamente indisponível.

## Referência visual

A interface usa um tema editorial de automobilismo, com calendário, notícias, classificação, grelha de equipas e atalhos para as funcionalidades do portal. O conteúdo e as imagens são os do F1 Hub e da base de dados do projeto.
