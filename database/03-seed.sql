-- Dane demo. Osoby są fikcyjne, a daty liczone względem dnia utworzenia bazy, żeby tablica miała zlecenia na dziś.

BEGIN;

-- Daty i godziny poniżej są czasem warszawskim
SET LOCAL TIME ZONE 'Europe/Warsaw';
SET LOCAL client_min_messages = warning;

-- Funkcje i tabela pomocnicza. Na końcu pliku cały schemat demo jest usuwany.

CREATE SCHEMA demo;

CREATE FUNCTION demo.now() RETURNS TIMESTAMPTZ LANGUAGE sql STABLE AS $$ SELECT CURRENT_TIMESTAMP $$;

CREATE FUNCTION demo.today() RETURNS DATE LANGUAGE sql STABLE AS $$
    SELECT (demo.now() AT TIME ZONE 'Europe/Warsaw')::DATE
$$;

-- Ten sam dzień, a w weekend najbliższy poniedziałek
CREATE FUNCTION demo.weekday_from(day DATE) RETURNS DATE LANGUAGE sql IMMUTABLE AS $$
    SELECT day + CASE EXTRACT(ISODOW FROM day) WHEN 6 THEN 2 WHEN 7 THEN 1 ELSE 0 END
$$;

-- Dzień 0, czyli odpowiednik wtorku 3.11.2026 z prototypu
CREATE FUNCTION demo.base_day() RETURNS DATE LANGUAGE sql STABLE AS $$
    SELECT demo.weekday_from(demo.today())
$$;

-- Numer kolejnego dnia pn-pt, licząc od poniedziałku 1.01.2001
CREATE FUNCTION demo.workday_index(day DATE) RETURNS INTEGER LANGUAGE sql IMMUTABLE AS $$
    SELECT (day - DATE '2001-01-01') / 7 * 5 + EXTRACT(ISODOW FROM day)::INTEGER - 1
$$;

-- Data z prototypu przeliczona na czas względem dnia 0.
-- Soboty przechodzą na soboty, bo mają inne godziny otwarcia. Pozostałe dni liczą się w dniach pn-pt.
CREATE FUNCTION demo.demo_date(sample DATE) RETURNS DATE LANGUAGE sql STABLE AS $$
    SELECT CASE
        WHEN EXTRACT(ISODOW FROM sample) = 6 THEN
            demo.base_day() - EXTRACT(ISODOW FROM demo.base_day())::INTEGER - 1 + (sample - DATE '2026-10-31')
        ELSE DATE '2001-01-01' + shifted.index / 5 * 7 + shifted.index % 5
    END
    FROM (
        SELECT demo.workday_index(demo.base_day()) + demo.workday_index(sample)
            - demo.workday_index(DATE '2026-11-03') AS index
    ) AS shifted
$$;

-- Ludzie, auta, stanowiska, usługi i godziny otwarcia

INSERT INTO users (id, name, email, phone, role, created_at) OVERRIDING SYSTEM VALUE
SELECT id, name, email, phone, role, demo.today() - 500
FROM (VALUES
    (1, 'Anna Kowalska', 'anna.kowalska@example.com', '600 112 934', 'client'),
    (2, 'Piotr Zieliński', 'piotr.zielinski@example.com', '600 114 209', 'client'),
    (3, 'Katarzyna Wójcik', 'katarzyna.wojcik@example.com', '600 116 478', 'client'),
    (4, 'Tomasz Lewandowski', 'tomasz.lewandowski@example.com', '600 120 547', 'client'),
    (5, 'Magdalena Kamińska', 'magdalena.kaminska@example.com', '600 127 655', 'client'),
    (6, 'Jakub Szymański', 'jakub.szymanski@example.com', '600 131 872', 'client'),
    (7, 'Ewa Dąbrowska', 'ewa.dabrowska@example.com', '600 118 402', 'client'),
    (8, 'Michał Kozłowski', 'michal.kozlowski@example.com', '600 139 218', 'client'),
    (9, 'Joanna Jankowska', 'joanna.jankowska@example.com', '600 145 730', 'client'),
    (10, 'Krzysztof Mazur', 'krzysztof.mazur@example.com', '600 148 361', 'client'),
    (11, 'Piekarnia Rogalik', 'flota@piekarnia-rogalik.example.com', '600 150 904', 'client'),
    (12, 'Barbara Krawczyk', 'barbara.krawczyk@example.com', '600 151 086', 'client'),
    (13, 'Natalia Wrona', 'natalia.wrona@example.com', '600 156 293', 'client'),
    (14, 'Marek Nowak', 'marek.nowak@example.com', '600 160 118', 'mechanic'),
    (15, 'Piotr Wiśniewski', 'piotr.wisniewski@example.com', '600 160 225', 'mechanic'),
    (16, 'Eva Adamczyk', 'eva.adamczyk@example.com', '600 160 300', 'admin')
) AS sample (id, name, email, phone, role);

INSERT INTO cars (owner_id, plate, make, model, production_year, mileage) VALUES
    (1, 'KR 4X21B', 'Toyota', 'Corolla', 2019, 84200),
    (2, 'KR 7T331', 'Toyota', 'Yaris', 2017, 96400),
    (2, 'KR 2RE45', 'Renault', 'Megane', 2014, 171300),
    (3, 'KWI 5520', 'Škoda', 'Octavia', 2016, 178900),
    (4, 'KR 8HH20', 'VW', 'Golf', 2018, 103700),
    (5, 'KR 9LM02', 'Škoda', 'Fabia', 2015, 122500),
    (6, 'KWI 1203', 'Kia', 'Ceed', 2020, 61800),
    (7, 'KRA 22041', 'Ford', 'Focus', 2013, 189600),
    (8, 'KMY 0591', 'Opel', 'Astra', 2012, 204100),
    (9, 'KR 1PL86', 'VW', 'Passat', 2014, 216800),
    (10, 'KR 3MN10', 'Audi', 'A4', 2016, 154300),
    (11, 'KR 5PK10', 'Renault', 'Kangoo', 2019, 142600),
    (11, 'KR 5PK11', 'Citroën', 'Berlingo', 2021, 88900),
    (12, 'KR 6JZ18', 'Honda', 'Jazz', 2011, 133200),
    (13, 'KWI 7704', 'Mazda', '3', 2018, 79500);

INSERT INTO stations (id, number, type) OVERRIDING SYSTEM VALUE VALUES
    (1, 1, 'lift'),
    (2, 2, 'lift'),
    (3, 3, 'alignment'),
    (4, 4, 'tyres');

INSERT INTO services (name, short_name, description, station_type, base_price, duration_minutes, is_featured) VALUES
    ('Wymiana oleju i filtrów', 'Olej', 'Olej silnikowy z filtrem oleju, powietrza i kabinowym. Stary olej oddajemy do utylizacji.', 'lift', 28900, 60, TRUE),
    ('Diagnostyka komputerowa', 'Diagnostyka', 'Odczyt błędów sterowników i sprawdzenie kontrolek. Wynik dostajesz e-mailem.', 'tyres', 14900, 60, TRUE),
    ('Serwis klimatyzacji', 'Klimatyzacja', 'Odgrzybianie, kontrola szczelności i uzupełnienie czynnika.', 'lift', 21900, 120, TRUE),
    ('Hamulce: klocki przód', 'Hamulce', 'Wymiana klocków z kontrolą tarcz i płynu. Jeśli tarcze są poniżej minimum, zapytamy o zgodę przed wymianą.', 'lift', 32000, 90, TRUE),
    ('Geometria kół', 'Geometria', 'Pomiar i ustawienie zbieżności na stanowisku 3.', 'alignment', 18000, 60, TRUE),
    ('Wymiana opon', 'Opony', 'Wymiana i wyważenie czterech kół razem z kontrolą ciśnienia.', 'tyres', 16000, 120, FALSE),
    ('Hamulce: klocki i tarcze', 'Hamulce', 'Wymiana klocków i tarcz na jednej osi z odpowietrzeniem układu.', 'lift', 67000, 120, FALSE),
    ('Rozrząd', 'Rozrząd', 'Wymiana paska lub łańcucha rozrządu razem z pompą wody.', 'lift', 145000, 300, FALSE),
    ('Sprzęgło', 'Sprzęgło', 'Wymiana tarczy, docisku i łożyska sprzęgła.', 'lift', 134000, 180, FALSE),
    ('Amortyzatory', 'Amortyzatory', 'Wymiana pary amortyzatorów na jednej osi z kontrolą zawieszenia.', 'lift', 100000, 180, FALSE),
    ('Czujnik ABS', 'ABS', 'Wymiana czujnika prędkości koła i skasowanie błędu w sterowniku.', 'lift', 34000, 60, FALSE),
    ('Wymiana płynu hamulcowego', 'Płyn hamulcowy', 'Wymiana płynu i odpowietrzenie całego układu hamulcowego.', 'lift', 15000, 60, FALSE),
    ('Wymiana akumulatora', 'Akumulator', 'Pomiar ładowania, wymiana akumulatora i utylizacja starego.', 'tyres', 12000, 60, FALSE),
    ('Naprawa układu wydechowego', 'Wydech', 'Wymiana uszkodzonego odcinka wydechu i sprawdzenie szczelności.', 'lift', 45000, 120, FALSE);

-- Niedzieli nie ma, więc warsztat jest wtedy zamknięty
INSERT INTO opening_hours (weekday, opens_at, closes_at) VALUES
    (1, '07:00', '18:00'),
    (2, '07:00', '18:00'),
    (3, '07:00', '18:00'),
    (4, '07:00', '18:00'),
    (5, '07:00', '18:00'),
    (6, '08:00', '14:00');

-- Wszystkie wizyty zbieramy najpierw w jednej tabeli, a niżej powstają z niej zlecenia, kosztorysy i historia.
-- estimate_at to ostatnia zmiana kosztorysu; NULL oznacza wizytę bez kosztorysu.

CREATE TABLE demo.visits (
    id BIGINT PRIMARY KEY,
    plate TEXT NOT NULL,
    service TEXT NOT NULL,
    station INTEGER NOT NULL,
    day DATE NOT NULL,
    start_hour INTEGER NOT NULL,
    status TEXT NOT NULL,
    estimate_at TIMESTAMP
);

-- 1. Wizyty z prototypu, z datami takimi jak w prototypie
INSERT INTO demo.visits
SELECT
    id, plate, service, station, demo.demo_date(day), start_hour, status,
    -- Przy wizycie w sobotę liczymy dni kalendarzowe, bo przeliczenie samej daty mogłoby dać dzień po wizycie
    CASE
        WHEN EXTRACT(ISODOW FROM day) = 6 THEN demo.demo_date(day) - (day - estimate_at::DATE)
        ELSE demo.demo_date(estimate_at::DATE)
    END + estimate_at::TIME
FROM (VALUES
    (1577, 'KWI 5520', 'Wymiana oleju i filtrów', 2, DATE '2026-03-14', 9, 'picked_up', TIMESTAMP '2026-03-13 16:10'),
    (1690, 'KR 8HH20', 'Wymiana opon', 4, '2026-04-11', 10, 'picked_up', '2026-04-09 12:35'),
    (1704, 'KR 4X21B', 'Diagnostyka komputerowa', 4, '2026-04-18', 8, 'cancelled', NULL),
    (1811, 'KR 5PK10', 'Wymiana opon', 4, '2026-05-20', 7, 'picked_up', '2026-05-19 15:02'),
    (1862, 'KR 4X21B', 'Serwis klimatyzacji', 2, '2026-06-03', 11, 'picked_up', '2026-06-01 18:20'),
    (2257, 'KR 4X21B', 'Wymiana oleju i filtrów', 2, '2026-09-12', 9, 'picked_up', '2026-09-10 20:41'),
    (2459, 'KR 5PK11', 'Wymiana oleju i filtrów', 2, '2026-10-30', 7, 'picked_up', '2026-10-29 13:15'),
    (2460, 'KRA 22041', 'Diagnostyka komputerowa', 4, '2026-10-30', 13, 'picked_up', '2026-10-29 17:48'),
    (2463, 'KR 2RE45', 'Diagnostyka komputerowa', 4, '2026-11-02', 10, 'picked_up', '2026-10-30 09:05'),
    (2465, 'KR 5PK10', 'Wymiana opon', 4, '2026-11-02', 8, 'picked_up', '2026-10-30 11:30'),
    (2467, 'KR 6JZ18', 'Hamulce: klocki i tarcze', 1, '2026-11-02', 9, 'picked_up', '2026-11-02 10:12'),
    (2468, 'KWI 5520', 'Rozrząd', 1, '2026-11-03', 7, 'in_progress', '2026-10-30 12:40'),
    (2472, 'KR 1PL86', 'Sprzęgło', 1, '2026-11-03', 14, 'planned', '2026-11-03 08:50'),
    (2474, 'KR 7T331', 'Wymiana oleju i filtrów', 2, '2026-11-03', 7, 'ready', '2026-10-30 18:22'),
    (2476, 'KR 8HH20', 'Wymiana opon', 4, '2026-11-03', 7, 'ready', '2026-10-30 19:37'),
    (2477, 'KR 3MN10', 'Amortyzatory', 2, '2026-11-03', 15, 'planned', '2026-10-31 08:14'),
    (2479, 'KR 9LM02', 'Geometria kół', 3, '2026-11-03', 8, 'ready', '2026-11-03 08:35'),
    (2481, 'KR 4X21B', 'Hamulce: klocki przód', 2, '2026-11-03', 9, 'waiting', '2026-11-03 10:26'),
    (2483, 'KRA 22041', 'Serwis klimatyzacji', 2, '2026-11-03', 11, 'planned', '2026-10-31 16:09'),
    (2485, 'KWI 1203', 'Diagnostyka komputerowa', 4, '2026-11-03', 10, 'in_progress', '2026-11-03 10:05'),
    (2486, 'KMY 0591', 'Geometria kół', 3, '2026-11-03', 12, 'planned', '2026-11-02 09:27'),
    (2488, 'KR 2RE45', 'Czujnik ABS', 1, '2026-11-04', 8, 'planned', '2026-11-02 12:51'),
    (2490, 'KR 5PK10', 'Wymiana oleju i filtrów', 2, '2026-11-04', 9, 'planned', '2026-11-02 14:33'),
    (2493, 'KWI 7704', 'Geometria kół', 3, '2026-11-05', 10, 'planned', '2026-11-03 07:58')
) AS sample (id, plate, service, station, day, start_hour, status, estimate_at);

-- 2. Sobota przed dniem 0 i sobota po nim. Pierwsza wypada dziś, gdy baza powstaje w sobotę; wtedy ma różne statusy.
INSERT INTO demo.visits
SELECT id, plate, service, station, day, start_hour,
    CASE WHEN day < demo.today() THEN 'picked_up' ELSE status END,
    LEAST(day, demo.today()) - 1 + TIME '15:00'
FROM (
    SELECT *, demo.demo_date(sample_day) AS day
    FROM (VALUES
        (2461, 'KR 6JZ18', 'Wymiana oleju i filtrów', 2, DATE '2026-10-31', 8, 'ready'),
        (2462, 'KWI 7704', 'Wymiana opon', 4, '2026-10-31', 8, 'in_progress'),
        (2464, 'KR 3MN10', 'Geometria kół', 3, '2026-10-31', 9, 'planned'),
        (2466, 'KWI 1203', 'Diagnostyka komputerowa', 4, '2026-10-31', 11, 'planned'),
        (2494, 'KR 5PK11', 'Wymiana opon', 4, '2026-11-07', 8, 'planned'),
        (2495, 'KR 2RE45', 'Serwis klimatyzacji', 2, '2026-11-07', 9, 'planned'),
        (2496, 'KR 8HH20', 'Geometria kół', 3, '2026-11-07', 10, 'planned'),
        (2497, 'KR 1PL86', 'Hamulce: klocki przód', 1, '2026-11-07', 11, 'planned')
    ) AS sample (id, plate, service, station, sample_day, start_hour, status)
) AS saturdays;

-- 3. Cztery odebrane wizyty w każdym z 12 poprzednich miesięcy, żeby Przychody miały co pokazać.
-- Zaczynają się o 14:00, kiedy wcześniejsze wizyty z prototypu nie zajmują stanowisk, więc terminy się nie nałożą.
INSERT INTO demo.visits
SELECT
    2400 - 100 * month_ago + 20 * nr,
    other_cars.plate,
    services.name,
    CASE WHEN services.station_type = 'alignment' THEN 3 WHEN nr % 2 = 1 THEN 1 ELSE 2 END,
    visit.day,
    14,
    'picked_up',
    visit.day - 1 + TIME '15:00'
FROM GENERATE_SERIES(1, 12) AS month_ago
CROSS JOIN GENERATE_SERIES(1, 4) AS nr
CROSS JOIN LATERAL (
    SELECT demo.weekday_from(
        (DATE_TRUNC('month', demo.base_day()::TIMESTAMP) - MAKE_INTERVAL(months => month_ago))::DATE + 1 + 6 * nr
    ) AS day
) AS visit
JOIN services ON services.name = (ARRAY[
    'Wymiana oleju i filtrów', 'Serwis klimatyzacji', 'Hamulce: klocki przód', 'Sprzęgło',
    'Amortyzatory', 'Czujnik ABS', 'Naprawa układu wydechowego', 'Geometria kół'
])[(3 * month_ago + nr) % 8 + 1]
-- Bez auta Anny Kowalskiej, żeby jej wizyty zostały takie jak w prototypie
JOIN (
    SELECT plate, ROW_NUMBER() OVER (ORDER BY id) - 1 AS index FROM cars WHERE owner_id <> 1
) AS other_cars ON other_cars.index = (4 * month_ago + nr) % 14;

-- 4. Jedna anulowana wizyta co drugi miesiąc
INSERT INTO demo.visits
SELECT
    2410 - 100 * month_ago,
    'KMY 0591',
    'Wymiana płynu hamulcowego',
    1,
    demo.weekday_from(
        (DATE_TRUNC('month', demo.base_day()::TIMESTAMP) - MAKE_INTERVAL(months => month_ago))::DATE + 10
    ),
    10,
    'cancelled',
    NULL
FROM GENERATE_SERIES(2, 12, 2) AS month_ago;

-- Zlecenia. Historia statusów ma mieć dawne daty, więc na czas wczytywania wyzwalacz jest wyłączony.

ALTER TABLE orders DISABLE TRIGGER orders_status_history;

INSERT INTO orders (
    id, car_id, service_id, station_id, mechanic_id, starts_at, ends_at, status, issue, created_at, confirmed_at
) OVERRIDING SYSTEM VALUE
SELECT
    visits.id,
    cars.id,
    services.id,
    stations.id,
    CASE
        WHEN visits.status = 'cancelled' THEN NULL
        WHEN visits.id IN (1862, 2468, 2472, 2481, 2485) THEN 14
        ELSE 15
    END,
    term.starts_at,
    -- Usługa na 90 minut zajmuje stanowisko na 2 pełne godziny
    term.starts_at + CEIL(services.duration_minutes / 60.0) * INTERVAL '1 hour',
    visits.status,
    CASE visits.id
        WHEN 2481 THEN 'Piszczenie przy hamowaniu, szczególnie na mokrej nawierzchni. Od wczoraj świeci się kontrolka ABS.'
        ELSE ''
    END,
    booking.created_at,
    booking.created_at + CASE visits.id WHEN 2481 THEN INTERVAL '15 minutes' ELSE INTERVAL '20 minutes' END
FROM demo.visits
JOIN cars ON cars.plate = visits.plate
JOIN services ON services.name = visits.service
JOIN stations ON stations.number = visits.station
CROSS JOIN LATERAL (
    SELECT visits.day + MAKE_TIME(visits.start_hour, 0, 0) AS starts_at
) AS term
CROSS JOIN LATERAL (
    -- Rezerwacja powstaje przed wizytą, przed kosztorysem i przed dniem utworzenia bazy. LEAST pomija NULL.
    SELECT CASE visits.id
        WHEN 2481 THEN demo.demo_date('2026-10-31') + TIME '14:05'
        ELSE LEAST(
            term.starts_at - INTERVAL '3 days',
            visits.estimate_at - INTERVAL '1 hour',
            demo.today() - 1 + TIME '12:00'
        )
    END AS created_at
) AS booking;

INSERT INTO order_status_history (order_id, status, changed_at)
SELECT orders.id, step.status, step.changed_at
FROM orders
CROSS JOIN LATERAL (VALUES
    ('planned', orders.created_at, TRUE),
    ('in_progress', orders.starts_at + CASE orders.id WHEN 2481 THEN INTERVAL '4 minutes' ELSE INTERVAL '0' END,
        orders.status IN ('in_progress', 'waiting', 'ready', 'picked_up')),
    ('waiting', orders.starts_at + INTERVAL '1 hour 25 minutes', orders.status = 'waiting'),
    ('ready', orders.ends_at, orders.status IN ('ready', 'picked_up')),
    ('picked_up', orders.ends_at + INTERVAL '1 hour', orders.status = 'picked_up'),
    ('cancelled', orders.starts_at - INTERVAL '1 day', orders.status = 'cancelled')
) AS step (status, changed_at, has_happened)
WHERE step.has_happened
ORDER BY step.changed_at, orders.id;

ALTER TABLE orders ENABLE TRIGGER orders_status_history;

-- Kosztorysy. Szkice (2472 i 2485) nie zostały jeszcze wysłane.

INSERT INTO estimates (order_id, note, sent_at, updated_at)
SELECT
    id,
    CASE id
        WHEN 2479 THEN 'Końcówki drążków mają luz. Warto je wymienić przy najbliższej wizycie i ustawić geometrię ponownie.'
        WHEN 2481 THEN 'Tarcze przednie mają 20,4 mm przy minimum 21 mm. Zalecam wymianę razem z klockami, inaczej nowe klocki szybko się zużyją.'
        WHEN 2485 THEN 'Po odczycie błędów dopiszę części i robociznę.'
        ELSE ''
    END,
    CASE WHEN id IN (2472, 2485) THEN NULL ELSE estimate_at END,
    estimate_at
FROM demo.visits
WHERE estimate_at IS NOT NULL;

INSERT INTO estimate_items (order_id, position, label, amount, decision) VALUES
    (1690, 1, 'Wymiana i wyważenie 4 kół', 16000, 'agreed'),
    (1811, 1, 'Wymiana i wyważenie 4 kół', 16000, 'agreed'),
    (2465, 1, 'Wymiana i wyważenie 4 kół', 16000, 'agreed'),
    (2467, 1, 'Klocki hamulcowe przód', 32000, 'agreed'),
    (2467, 2, 'Robocizna 1,5 h', 18000, 'agreed'),
    (2467, 3, 'Tarcze przód i 0,5 h', 41000, 'agreed'),
    (2468, 1, 'Zestaw rozrządu z pompą wody', 85000, 'agreed'),
    (2468, 2, 'Robocizna 5 h', 60000, 'agreed'),
    (2472, 1, 'Zestaw sprzęgła', 98000, 'agreed'),
    (2472, 2, 'Robocizna 3 h', 36000, 'agreed'),
    (2476, 1, 'Wymiana i wyważenie 4 kół', 16000, 'agreed'),
    (2477, 1, 'Amortyzatory przód, 2 szt.', 64000, 'agreed'),
    (2477, 2, 'Robocizna 3 h', 36000, 'agreed'),
    (2479, 1, 'Geometria kół', 18000, 'agreed'),
    (2479, 2, 'Końcówki drążków, 2 szt.', 26000, 'declined'),
    (2481, 1, 'Klocki hamulcowe przód', 32000, 'agreed'),
    (2481, 2, 'Robocizna 1,5 h', 18000, 'agreed'),
    (2481, 3, 'Tarcze przód i 0,5 h', 41000, 'pending'),
    (2488, 1, 'Czujnik ABS, lewy przód', 22000, 'agreed'),
    (2488, 2, 'Robocizna 1 h', 12000, 'agreed');

-- Pozostałe kosztorysy mają jedną pozycję: usługę w cenie z cennika
INSERT INTO estimate_items (order_id, position, label, amount, decision)
SELECT estimates.order_id, 1, services.name, services.base_price, 'agreed'
FROM estimates
JOIN orders ON orders.id = estimates.order_id
JOIN services ON services.id = orders.service_id
WHERE NOT EXISTS (SELECT FROM estimate_items WHERE estimate_items.order_id = estimates.order_id);

INSERT INTO order_photos (order_id, uploaded_by, path, alt, created_at)
SELECT 2481, photo.uploaded_by, photo.path, photo.alt, photo.created_at
FROM orders
CROSS JOIN LATERAL (VALUES
    (1, '/images/issue-mechanic.jpg', 'Mechanik przy aucie na hali', orders.created_at),
    (14, '/images/issue-lift.jpg', 'Zawieszenie auta na podnośniku', orders.starts_at + INTERVAL '1 hour 24 minutes')
) AS photo (uploaded_by, path, alt, created_at)
WHERE orders.id = 2481;

-- Id wpisane ręcznie nie przesuwają licznika, więc ustawiamy go za danymi demo
ALTER TABLE users ALTER COLUMN id RESTART WITH 17;
ALTER TABLE stations ALTER COLUMN id RESTART WITH 5;
ALTER TABLE orders ALTER COLUMN id RESTART WITH 2500;

DROP SCHEMA demo CASCADE;

COMMIT;
