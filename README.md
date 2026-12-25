# MotoService Hub

Aplikacja webowa warsztatu samochodowego: klient rezerwuje wizytę i śledzi naprawę, a warsztat prowadzi zlecenia, kosztorysy i przychody. Projekt na przedmiot „Projektowanie aplikacji internetowych”, napisany w czystym PHP 8.3 z własnym MVC, PostgreSQL 16 i Docker Compose.

Cennik, zlecenia, klienci i kosztorysy pobierają dane z PostgreSQL. Tablica mechanika, przychody, publiczna dostępność, rezerwacje i wizyty klienta nadal pokazują dane przykładowe.

**Uruchamiaj lokalnie z fikcyjnymi danymi.** Panel ma wyłącznie trasy odczytu. Do czasu wdrożenia sesji i ról dostęp do danych nie wymaga logowania. Tożsamość w nagłówku służy do demonstracji.

## Uruchomienie

Potrzebny jest Docker z Docker Compose. Polecenia działają w PowerShellu i w Bashu. Pomiń kopiowanie, jeśli masz już własny plik `.env`.

```bash
cp .env.example .env
docker compose run --rm --no-deps php composer install
docker compose up --build -d
```

Przy pierwszym starcie baza sama wczytuje pliki z katalogu `database/`: tabele, widoki z wyzwalaczem i dane demo.

| Co | Adres |
|---|---|
| Aplikacja | http://localhost:8080 |
| pgAdmin | http://localhost:5050 |
| Mailpit (testowa poczta) | http://localhost:8025 |
| PostgreSQL z komputera | `localhost:5433` |

W pgAdminie dodaj serwer z hostem `db`, portem `5432` oraz użytkownikiem i hasłem z `.env`.

### Zmienne środowiskowe

| Zmienna | Znaczenie |
|---|---|
| `APP_PORT` | port aplikacji na komputerze |
| `POSTGRES_PORT` | port bazy na komputerze (kontenery łączą się między sobą przez `db:5432`) |
| `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | nazwa bazy i dane logowania |
| `POSTGRES_HOST` | opcjonalna, host bazy dla PHP; domyślnie `db` |
| `MAILPIT_PORT`, `PGADMIN_PORT` | porty narzędzi |
| `PGADMIN_CONTAINER_NAME`, `PGADMIN_DEFAULT_EMAIL`, `PGADMIN_DEFAULT_PASSWORD` | kontener i logowanie do pgAdmina |

Plik `.env` nie trafia do repozytorium.

## Jak działa cennik

Po dopasowaniu `GET /` router tworzy `DefaultController` za pomocą funkcji zarejestrowanej w `public/index.php`. Funkcja otwiera połączenie PDO przez `Database` i przekazuje kontrolerowi gotowe `ServiceRepository`. Każda fabryka kontrolera panelu przekazuje jedno połączenie wszystkim potrzebnym repozytoriom. Błąd bazy daje odpowiedź 503, a szczegóły trafiają do logu PHP.

Repozytorium pobiera do pięciu wyróżnionych usług w kolejności rosnących identyfikatorów i osobno liczy wszystkie usługi. Mapuje wiersze na obiekty `Service`. Kontroler przygotowuje ceny w złotych, czas w minutach i nazwy stanowisk, a widok `home.html.php` wyświetla karty.

Po zmianie mapowań klas w istniejącej instalacji uruchom `docker compose exec php composer dump-autoload`. Aby sprawdzić wynik, porównaj [cennik](http://localhost:8080/#uslugi) z poniższym zapytaniem w pgAdminie. Ceny w bazie są w groszach.

```sql
SELECT name, base_price, duration_minutes, station_type
FROM services
WHERE is_featured
ORDER BY id
LIMIT 5;
```

## Jak sprawdzić panel warsztatu

1. Otwórz [zlecenia oczekujące na klienta](http://localhost:8080/orders?status=waiting). Na danych demo widać MS-2481, samochód KR 4X21B i kwotę 500 zł. Filtr zmienia wiersze, liczniki nadal opisują wszystkie 86 zleceń. [Gotowe do odbioru](http://localhost:8080/orders?status=ready) są cztery auta.
2. Na komputerze kliknij nazwisko, aby otworzyć [kartę klientki](http://localhost:8080/clients/1). Historia obejmuje kolejno MS-2481, MS-2257, MS-1862 i MS-1704. Ostatnie zlecenie nie ma kosztorysu. Na telefonie wiersz zlecenia otwiera kosztorys, z którego można przejść do klientki.
3. W [kosztorysie MS-2481](http://localhost:8080/estimates/2481) dwie uzgodnione pozycje dają 500 zł. Po akceptacji dodatkowych 410 zł suma wyniesie 910 zł. W [MS-2479](http://localhost:8080/estimates/2479) odrzucone 260 zł pozostaje poza sumą 180 zł. [MS-2472](http://localhost:8080/estimates/2472) jest szkicem. Adres `/estimates/1704` zwraca 404.

Numer MS odpowiada `orders.id`. Listy zleceń i kosztorysów oraz historia klienta korzystają ze wspólnego zapytania w `OrderRepository`. Połączenie `LEFT JOIN v_estimate_totals` zachowuje zlecenia bez kosztorysu i pozwala odróżnić je od kosztorysów o wartości zero. Pozycje pobierane są tylko dla wybranego kosztorysu.

## Baza danych

| Plik | Zawartość |
|---|---|
| [`database/01-schema.sql`](database/01-schema.sql) | tabele, ograniczenia, klucze obce, indeksy |
| [`database/02-logic.sql`](database/02-logic.sql) | wyzwalacz historii statusów i dwa widoki |
| [`database/03-seed.sql`](database/03-seed.sql) | dane demo |
| [`exports/database.sql`](exports/database.sql) | eksport całej bazy |

### Diagram ERD

```mermaid
erDiagram
    users ||--o{ cars : "ma"
    users |o--o{ orders : "naprawia"
    users |o--o{ order_photos : "dodaje"
    cars ||--o{ orders : "dotyczy"
    services ||--o{ orders : "obejmuje"
    stations ||--o{ orders : "odbywa się na"
    orders ||--o| estimates : "ma"
    estimates ||--o{ estimate_items : "składa się z"
    orders ||--o{ order_photos : "ma"
    orders ||--o{ order_status_history : "ma"

    users {
        bigint id PK
        varchar name
        varchar email UK "bez rozróżniania wielkości liter"
        varchar phone
        varchar password_hash "NULL: klient bez konta"
        varchar role "client, mechanic, admin"
        timestamptz created_at
    }
    cars {
        bigint id PK
        bigint owner_id FK
        varchar plate UK
        varchar make
        varchar model
        smallint production_year
        integer mileage
    }
    stations {
        bigint id PK
        smallint number UK
        varchar type "lift, alignment, tyres"
    }
    services {
        bigint id PK
        varchar name UK
        varchar short_name
        text description
        varchar station_type
        integer base_price "w groszach"
        smallint duration_minutes
        boolean is_featured
    }
    orders {
        bigint id PK "numer MS-…"
        bigint car_id FK
        bigint service_id FK
        bigint station_id FK
        bigint mechanic_id FK "NULL: nieprzydzielony"
        timestamptz starts_at
        timestamptz ends_at
        varchar status
        text issue
        timestamptz confirmed_at "NULL: niepotwierdzone"
        timestamptz created_at
    }
    estimates {
        bigint order_id PK, FK
        text note
        timestamptz sent_at "NULL: szkic"
        timestamptz updated_at
    }
    estimate_items {
        bigint id PK
        bigint order_id FK
        smallint position
        varchar label
        integer amount "w groszach"
        varchar decision "agreed, pending, declined"
    }
    order_photos {
        bigint id PK
        bigint order_id FK
        bigint uploaded_by FK "NULL: konto usunięte"
        varchar path UK
        varchar alt
        timestamptz created_at
    }
    order_status_history {
        bigint id PK
        bigint order_id FK
        varchar status
        timestamptz changed_at
    }
    opening_hours {
        smallint weekday PK "1 = poniedziałek"
        time opens_at
        time closes_at
    }
```

- **`orders`** to rezerwacja i zlecenie w jednym. Statusy: `planned`, `in_progress`, `waiting` (czeka na klienta), `ready`, `picked_up`, `cancelled`.
- **`opening_hours`** nie ma kluczy obcych. Dzień tygodnia bez wiersza (niedziela) jest zamknięty.
- **Sum nie ma w tabelach.** Wartość i stan kosztorysu wynikają z jego pozycji, więc liczą je widoki i nie mogą się rozjechać z danymi.

### Usuwanie powiązanych danych

| Klucz obcy | Wskazuje na | `ON DELETE` | Dlaczego |
|---|---|---|---|
| `cars.owner_id` | `users` | `RESTRICT` | klient z autem ma historię w warsztacie |
| `orders.car_id` | `cars` | `RESTRICT` | zlecenie bez auta nie ma sensu |
| `orders.service_id` | `services` | `RESTRICT` | wykonana usługa musi zostać w historii |
| `orders.station_id` | `stations` | `RESTRICT` | zlecenie zawsze zajmuje stanowisko |
| `orders.mechanic_id` | `users` | `SET NULL` | odejście mechanika nie usuwa jego zleceń |
| `order_photos.uploaded_by` | `users` | `SET NULL` | zdjęcie jest częścią zlecenia także po usunięciu konta |
| `estimates.order_id` | `orders` | `CASCADE` | kosztorys nie istnieje bez zlecenia |
| `estimate_items.order_id` | `estimates` | `CASCADE` | pozycja nie istnieje bez kosztorysu |
| `order_photos.order_id` | `orders` | `CASCADE` | zdjęcie nie istnieje bez zlecenia |
| `order_status_history.order_id` | `orders` | `CASCADE` | historia nie istnieje bez zlecenia |

`ON UPDATE` zostaje domyślne (`NO ACTION`), bo `id` nadaje baza i nigdy się nie zmienia.

### Logika w bazie

- **Blokada terminów** (`orders_station_overlap`): dwa nieanulowane zlecenia nie mogą zająć jednego stanowiska w tym samym czasie, nawet gdy dwie osoby rezerwują jednocześnie.
- **Wyzwalacz `orders_status_history`:** zapisuje w historii nowe zlecenie i każdą zmianę statusu.
- **Widok `v_estimate_totals`:** suma, kwota do decyzji, kwota odrzucona i stan każdego kosztorysu.
- **Widok `v_monthly_revenue`:** przychód, liczba odebranych i anulowanych zleceń oraz średnia wartość zlecenia w miesiącu.

Można to sprawdzić w pgAdminie na danych demo. Każdy blok uruchom osobno.

Wyzwalacz: po zmianie statusu w historii pojawia się nowy wiersz.

```sql
UPDATE orders SET status = 'in_progress' WHERE id = 2486;
SELECT status, changed_at FROM order_status_history WHERE order_id = 2486 ORDER BY id;
```

Blokada terminów: to polecenie ma zakończyć się błędem `orders_station_overlap`, bo termin jest zajęty.

```sql
INSERT INTO orders (car_id, service_id, station_id, starts_at, ends_at)
SELECT car_id, service_id, station_id, starts_at, ends_at FROM orders WHERE id = 2481;
```

Widoki: kosztorys jednego zlecenia i przychody według miesięcy.

```sql
SELECT * FROM v_estimate_totals WHERE order_id = 2481;
SELECT * FROM v_monthly_revenue ORDER BY month;
```

### Odtworzenie bazy

Dane są w wolumenie `pg-data`, więc przetrwają `docker compose down`. Daty demo liczą się od dnia utworzenia bazy. W bazie utworzonej w sobotę lub niedzielę pełny dzień pracy wypada dopiero w poniedziałek, dlatego przed prezentacją najlepiej odtworzyć ją w dzień roboczy. Żeby tablica znowu miała zlecenia na dziś albo żeby wczytać zmieniony schemat, trzeba utworzyć bazę od nowa. **Usuwa to wszystkie dane z bazy.**

```bash
docker compose rm -sf db
docker volume ls --filter name=pg-data
docker volume rm NAZWA_WOLUMENU
docker compose up -d
```

Nazwę wolumenu pokazuje drugie polecenie; zaczyna się od nazwy folderu z projektem, np. `my-app_pg-data`. Nie używaj do tego `docker compose down -v`, bo usuwa też pobrane modele Ollamy.

### Eksport i import

Eksport zapisuje bazę do `exports/database.sql`. Daty w tym pliku zostają z dnia eksportu, więc do pokazu lepiej użyć danych z `database/`.

```bash
docker compose exec db sh -c 'sh /scripts/export-database.sh'
```

Import do nowej, pustej bazy `motoservice_import`:

```bash
docker compose exec db sh -c 'createdb -U $POSTGRES_USER motoservice_import'
docker compose exec db sh -c 'psql -v ON_ERROR_STOP=1 -U $POSTGRES_USER -d motoservice_import -f /exports/database.sql'
```

## Testy integracyjne panelu

Po uruchomieniu kontenerów `db` i `php` utwórz **raz** osobną bazę `motoservice_test` z danymi demo. Jeśli już ją przygotowano, przejdź od razu do testu. Polecenie zatrzyma się, jeśli baza istnieje.

```bash
docker compose exec -T db sh -ec 'createdb -U "$POSTGRES_USER" motoservice_test; for script in /docker-entrypoint-initdb.d/*.sql; do psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d motoservice_test -f "$script"; done'
```

Uruchom test z katalogu projektu. Wymaga niezmienionych danych demo. Zmiana zmiennej `POSTGRES_DB` dotyczy tylko tego procesu.

```bash
docker compose exec -T -e POSTGRES_DB=motoservice_test php php tests/integration/PanelTest.php
```

Oczekiwany wynik każdego uruchomienia

```text
OK: zlecenia, klienci, kosztorysy i puste widoki.
```

Test weryfikuje nazwę bazy przed zapisem i wycofuje transakcje. Kolejne uruchomienia mogą przydzielać inne ID. `PanelTest` sprawdza spójność danych demo, kodowanie danych w HTML, puste listy i kosztorysy z różnymi decyzjami klienta.
