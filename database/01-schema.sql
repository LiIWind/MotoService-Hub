-- Tabele, ograniczenia, klucze obce i indeksy.
-- Kwoty są zapisane w groszach, a daty ze strefą czasową.

-- Pozwala połączyć w jednym EXCLUDE zwykłe porównanie (stanowisko) z nakładaniem się zakresów (czas)
CREATE EXTENSION IF NOT EXISTS btree_gist;

CREATE TABLE users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    -- NULL oznacza klienta wpisanego przez warsztat, który nie ma jeszcze konta
    password_hash VARCHAR(255),
    role VARCHAR(20) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT users_role_check CHECK (role IN ('client', 'mechanic', 'admin'))
);

-- Anna@example.com i anna@example.com to to samo konto
CREATE UNIQUE INDEX users_email_unique ON users (LOWER(email));

CREATE TABLE cars (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    owner_id BIGINT NOT NULL,
    plate VARCHAR(12) NOT NULL,
    make VARCHAR(60) NOT NULL,
    model VARCHAR(60) NOT NULL,
    production_year SMALLINT NOT NULL,
    mileage INTEGER NOT NULL,
    CONSTRAINT cars_plate_unique UNIQUE (plate),
    CONSTRAINT cars_plate_uppercase_check CHECK (plate = UPPER(plate)),
    CONSTRAINT cars_production_year_check CHECK (production_year BETWEEN 1900 AND 2100),
    CONSTRAINT cars_mileage_check CHECK (mileage >= 0),
    -- Klient z autem ma historię w warsztacie, więc nie da się go usunąć
    CONSTRAINT cars_owner_fk FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE RESTRICT
);

CREATE TABLE stations (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    number SMALLINT NOT NULL,
    type VARCHAR(20) NOT NULL,
    CONSTRAINT stations_number_unique UNIQUE (number),
    CONSTRAINT stations_number_check CHECK (number > 0),
    CONSTRAINT stations_type_check CHECK (type IN ('lift', 'alignment', 'tyres'))
);

CREATE TABLE services (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    -- Na tablicy jednogodzinne zlecenie ma wąskie pole, w którym pełna nazwa się nie mieści
    short_name VARCHAR(30) NOT NULL,
    description TEXT NOT NULL,
    station_type VARCHAR(20) NOT NULL,
    base_price INTEGER NOT NULL,
    duration_minutes SMALLINT NOT NULL,
    is_featured BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT services_name_unique UNIQUE (name),
    CONSTRAINT services_station_type_check CHECK (station_type IN ('lift', 'alignment', 'tyres')),
    CONSTRAINT services_base_price_check CHECK (base_price >= 0),
    CONSTRAINT services_duration_check CHECK (duration_minutes > 0)
);

-- Dzień tygodnia bez wiersza jest zamknięty (1 = poniedziałek, 7 = niedziela)
CREATE TABLE opening_hours (
    weekday SMALLINT PRIMARY KEY,
    opens_at TIME NOT NULL,
    closes_at TIME NOT NULL,
    CONSTRAINT opening_hours_weekday_check CHECK (weekday BETWEEN 1 AND 7),
    CONSTRAINT opening_hours_order_check CHECK (closes_at > opens_at),
    CONSTRAINT opening_hours_full_hours_check CHECK (
        EXTRACT(EPOCH FROM opens_at) % 3600 = 0 AND EXTRACT(EPOCH FROM closes_at) % 3600 = 0
    )
);

-- Rezerwacja i zlecenie to ten sam rekord; numer MS-2481 to orders.id
CREATE TABLE orders (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    car_id BIGINT NOT NULL,
    service_id BIGINT NOT NULL,
    station_id BIGINT NOT NULL,
    mechanic_id BIGINT,
    starts_at TIMESTAMPTZ NOT NULL,
    ends_at TIMESTAMPTZ NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'planned',
    issue TEXT NOT NULL DEFAULT '',
    confirmed_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT orders_status_check CHECK (
        status IN ('planned', 'in_progress', 'waiting', 'ready', 'picked_up', 'cancelled')
    ),
    CONSTRAINT orders_time_order_check CHECK (ends_at > starts_at),
    -- Stanowisko rezerwuje się na pełne godziny, czyli wielokrotność 3600 sekund
    CONSTRAINT orders_full_hours_check CHECK (
        EXTRACT(EPOCH FROM starts_at) % 3600 = 0 AND EXTRACT(EPOCH FROM ends_at) % 3600 = 0
    ),
    -- Dwa zlecenia nie zajmą jednego stanowiska w tym samym czasie, nawet gdy przyjdą jednocześnie.
    -- Zakres nie obejmuje godziny końca, więc zlecenie od 11:00 może iść zaraz po zleceniu do 11:00.
    CONSTRAINT orders_station_overlap EXCLUDE USING gist (
        station_id WITH =,
        tstzrange(starts_at, ends_at) WITH &&
    ) WHERE (status <> 'cancelled'),
    -- Zlecenie bez auta, usługi lub stanowiska nie ma sensu, dlatego RESTRICT
    CONSTRAINT orders_car_fk FOREIGN KEY (car_id) REFERENCES cars (id) ON DELETE RESTRICT,
    CONSTRAINT orders_service_fk FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE RESTRICT,
    CONSTRAINT orders_station_fk FOREIGN KEY (station_id) REFERENCES stations (id) ON DELETE RESTRICT,
    -- Odejście mechanika nie może skasować jego zleceń
    CONSTRAINT orders_mechanic_fk FOREIGN KEY (mechanic_id) REFERENCES users (id) ON DELETE SET NULL
);

-- Klucz główny jest też kluczem obcym, więc zlecenie ma najwyżej jeden kosztorys.
-- Kosztorys, pozycje, zdjęcia i historia nie istnieją bez zlecenia, dlatego CASCADE.
CREATE TABLE estimates (
    order_id BIGINT PRIMARY KEY,
    note TEXT NOT NULL DEFAULT '',
    -- NULL oznacza szkic, którego klient jeszcze nie dostał
    sent_at TIMESTAMPTZ,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT estimates_order_fk FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
);

CREATE TABLE estimate_items (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    order_id BIGINT NOT NULL,
    position SMALLINT NOT NULL,
    label VARCHAR(160) NOT NULL,
    amount INTEGER NOT NULL,
    decision VARCHAR(20) NOT NULL,
    CONSTRAINT estimate_items_position_unique UNIQUE (order_id, position),
    CONSTRAINT estimate_items_amount_check CHECK (amount >= 0),
    CONSTRAINT estimate_items_decision_check CHECK (decision IN ('agreed', 'pending', 'declined')),
    CONSTRAINT estimate_items_estimate_fk FOREIGN KEY (order_id) REFERENCES estimates (order_id) ON DELETE CASCADE
);

CREATE TABLE order_photos (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    order_id BIGINT NOT NULL,
    uploaded_by BIGINT,
    path VARCHAR(255) NOT NULL,
    alt VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT order_photos_path_unique UNIQUE (path),
    CONSTRAINT order_photos_order_fk FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT order_photos_uploaded_by_fk FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
);

CREATE TABLE order_status_history (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    order_id BIGINT NOT NULL,
    status VARCHAR(20) NOT NULL,
    changed_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT order_status_history_status_check CHECK (
        status IN ('planned', 'in_progress', 'waiting', 'ready', 'picked_up', 'cancelled')
    ),
    CONSTRAINT order_status_history_order_fk FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
);

-- Tylko kolumny, po których strony filtrują, sortują i łączą tabele
CREATE INDEX cars_owner_idx ON cars (owner_id);
CREATE INDEX orders_starts_at_idx ON orders (starts_at);
CREATE INDEX orders_car_idx ON orders (car_id);
CREATE INDEX order_status_history_order_idx ON order_status_history (order_id);
