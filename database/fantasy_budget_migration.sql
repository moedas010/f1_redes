-- Additive migration: replace podium picks with a budget-based fantasy roster.
USE f1_hub;

CREATE TABLE IF NOT EXISTS fantasy_market_prices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asset_type ENUM('piloto','carro') NOT NULL,
    piloto_id INT NULL UNIQUE,
    equipa_id INT NULL UNIQUE,
    price_m DECIMAL(5,1) NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_fantasy_price_driver FOREIGN KEY (piloto_id) REFERENCES pilotos(id) ON DELETE CASCADE,
    CONSTRAINT fk_fantasy_price_team FOREIGN KEY (equipa_id) REFERENCES equipas(id) ON DELETE CASCADE,
    CONSTRAINT chk_fantasy_price_asset CHECK ((asset_type='piloto' AND piloto_id IS NOT NULL AND equipa_id IS NULL) OR (asset_type='carro' AND equipa_id IS NOT NULL AND piloto_id IS NULL)),
    CONSTRAINT chk_fantasy_price_positive CHECK (price_m > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fantasy_rosters (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    utilizador_id INT NOT NULL,
    season SMALLINT NOT NULL,
    driver_1_id INT NOT NULL,
    driver_2_id INT NOT NULL,
    car_team_id INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fantasy_user_season (utilizador_id,season),
    INDEX idx_fantasy_season (season),
    CONSTRAINT fk_fantasy_roster_user FOREIGN KEY (utilizador_id) REFERENCES utilizadores(id) ON DELETE CASCADE,
    CONSTRAINT fk_fantasy_roster_driver1 FOREIGN KEY (driver_1_id) REFERENCES pilotos(id) ON DELETE CASCADE,
    CONSTRAINT fk_fantasy_roster_driver2 FOREIGN KEY (driver_2_id) REFERENCES pilotos(id) ON DELETE CASCADE,
    CONSTRAINT fk_fantasy_roster_team FOREIGN KEY (car_team_id) REFERENCES equipas(id) ON DELETE CASCADE,
    CONSTRAINT chk_fantasy_distinct_drivers CHECK (driver_1_id <> driver_2_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Starting prices are in virtual millions and use the real points already recorded.
-- INSERT IGNORE keeps any prices manually adjusted by the project owner.
INSERT IGNORE INTO fantasy_market_prices (asset_type,piloto_id,price_m)
SELECT 'piloto',p.id,LEAST(26.0,GREATEST(8.0,ROUND(8.0+COALESCE(SUM(r.pontos),0)*0.045,1)))
FROM pilotos p LEFT JOIN resultados r ON r.piloto_id=p.id GROUP BY p.id;

INSERT IGNORE INTO fantasy_market_prices (asset_type,equipa_id,price_m)
SELECT 'carro',e.id,LEAST(30.0,GREATEST(14.0,ROUND(14.0+COALESCE(SUM(r.pontos),0)*0.025,1)))
FROM equipas e LEFT JOIN resultados r ON r.equipa_id=e.id GROUP BY e.id;
