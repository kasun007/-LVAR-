-- Runs once, when the data volume is first created.
-- The main database is created by POSTGRES_DB. Feature tests use their own.
CREATE DATABASE testing;

CREATE EXTENSION IF NOT EXISTS pg_trgm;

\connect testing
CREATE EXTENSION IF NOT EXISTS pg_trgm;
