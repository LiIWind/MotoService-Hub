ALTER TABLE users
    ADD COLUMN is_blocked boolean NOT NULL DEFAULT false,
    ADD COLUMN auth_version integer NOT NULL DEFAULT 0,
    ADD CONSTRAINT users_auth_version_check CHECK (auth_version >= 0);
