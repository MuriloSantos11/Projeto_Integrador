-- Migração para bancos criados com a versão antiga do schema.
-- A coluna era chamada "local"; o código atual usa "local_torneio".

DO $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'torneios'
          AND column_name = 'local'
    ) AND NOT EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'torneios'
          AND column_name = 'local_torneio'
    ) THEN
        ALTER TABLE torneios RENAME COLUMN local TO local_torneio;
    END IF;
END
$$;
