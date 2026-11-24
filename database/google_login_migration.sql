USE f1_hub;

ALTER TABLE utilizadores
    ADD COLUMN google_sub VARCHAR(255) NULL,
    ADD UNIQUE KEY uq_utilizadores_google_sub (google_sub);
