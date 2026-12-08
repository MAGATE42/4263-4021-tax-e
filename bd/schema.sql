PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS reservation;
DROP TABLE IF EXISTS ligne;
DROP TABLE IF EXISTS client;
DROP TABLE IF EXISTS user;

CREATE TABLE user (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'utilisateur'
                  CHECK (role IN ('utilisateur','gestionnaire','administrateur')),
    deleted_at    TEXT,
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE client (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    nom        TEXT NOT NULL,
    telephone  TEXT NOT NULL,
    email      TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE ligne (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    depart      TEXT NOT NULL,
    arrivee     TEXT NOT NULL,
    prix        REAL NOT NULL CHECK (prix > 0),
    duree_min   INTEGER,
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE reservation (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id  INTEGER NOT NULL REFERENCES client(id),
    ligne_id   INTEGER NOT NULL REFERENCES ligne(id),
    created_by INTEGER REFERENCES user(id) ON DELETE SET NULL,
    places     INTEGER NOT NULL DEFAULT 1 CHECK (places >= 1),
    statut     TEXT NOT NULL DEFAULT 'en_attente'
               CHECK (statut IN ('en_attente','confirmee','annulee')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
