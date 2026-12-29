# MotoService Hub

MotoService Hub udostępnia klientom cennik i konto, a pracownikom warsztatu zlecenia, kosztorysy i przychody. Projekt na przedmiot „Projektowanie aplikacji internetowych”, napisany w czystym PHP 8.3 z własnym MVC, PostgreSQL 16 i Docker Compose.

Klient dodaje auto, sprawdza dostępność, rezerwuje termin i odpowiada na propozycje dopłat. Terminy i potwierdzenie rezerwacji pojawiają się bez przeładowania strony. Bez JavaScriptu rezerwacja działa przez formularze HTML. Administrator zarządza kontami w widoku **Użytkownicy**, który wymaga JavaScriptu. Wysyłka e-maili i dodawanie zdjęć przez klienta pozostają do wdrożenia.

**Uruchamiaj lokalnie z fikcyjnymi danymi.** Rejestracja tworzy konto klienta. Panel warsztatu wymaga konta mechanika lub administratora.

## Uruchomienie

Potrzebny jest Docker z Docker Compose. Polecenia działają w PowerShellu i w Bashu. Pomiń kopiowanie, jeśli masz już własny plik `.env`.

```bash
cp .env.example .env
docker compose run --rm --no-deps php composer install
docker compose up --build -d
```

Na pustym wolumenie PostgreSQL wczytuje skrypty 01–04 z katalogu [database](database/). Polecenia tworzące bazy demo i testową również uwzględniają wszystkie pliki SQL.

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

### Aktualizacja istniejącej bazy

Po zmianie kodu sam restart kontenera nie aktualizuje schematu. Zachowaj wolumen. Przed użyciem starszej bazy sprawdź jej nazwę i tabelę `users`. Poniższy przykład dotyczy `motoservice_test`. Dla innej bazy zastąp nazwę po `-d` w obu poleceniach, np. przez `motoservice_demo` przed pokazem.

```bash
docker compose exec -T db sh -ec 'psql -X -U "$POSTGRES_USER" -d motoservice_test -c "SELECT current_database()" -c "\d public.users"'
```

Jeśli nazwa się zgadza, a w tabeli brakuje obu kolumn `is_blocked` i `auth_version`, wykonaj [migrację 04](database/04-account-access.sql) **raz**. Powtórz kontrolę tabeli. Istniejące konta zaczynają z blokadą wyłączoną i wersją 0.

```bash
docker compose exec -T db sh -ec 'psql -X -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d motoservice_test -f /docker-entrypoint-initdb.d/04-account-access.sql'
```

## Konta demonstracyjne

Wymagane są uruchomione usługi `db`, `php` i `server` oraz domyślny host `db`. Po aktualizacji istniejącej instalacji wykonaj `docker compose exec php composer dump-autoload` i `docker compose up -d --build --no-deps server`, aby wczytać mapowanie serwisów i konfigurację Nginx.

### Przygotowanie bazy

Przygotuj **raz** oddzielną bazę `motoservice_demo` wyłącznie do pokazu. Jeśli baza demo już zawiera dane, pomiń jej tworzenie i sprawdź [aktualizację schematu](#aktualizacja-istniejącej-bazy). Polecenie zatrzymuje się, gdy baza istnieje.

```bash
docker compose exec -T db sh -ec 'createdb -U "$POSTGRES_USER" motoservice_demo; for script in /docker-entrypoint-initdb.d/*.sql; do psql -Xq -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d motoservice_demo -f "$script"; done'
```

### Aktywacja i uruchomienie

W terminalu uruchom [konfigurator kont](scripts/setup-demo-accounts.php). Wpisz osobne, fikcyjne hasło dla każdego wskazanego adresu. Wpisywane znaki są ukryte. Hasło musi mieć co najmniej 8 znaków i maksymalnie 72 bajty. Nie podawaj haseł w argumentach polecenia.

```bash
docker compose exec -e POSTGRES_DB=motoservice_demo php php scripts/setup-demo-accounts.php
```

Skrypt działa wyłącznie w CLI. [Repozytorium kont demo](src/repositories/DemoAccountRepository.php) sprawdza nazwę połączonej bazy, ID, e-mail i rolę każdej osoby. Zapisuje w jednej transakcji tylko brakujące hashe. Błąd przerywa operację. Kolejne uruchomienie pomija aktywne konta. Pozostałe karty nie mają hasła. Rejestracja na istniejący adres nie przejmuje karty ani jej aut.

| ID | E-mail | Rola | Po zalogowaniu |
|---|---|---|---|
| 1 | anna.kowalska@example.com | Klient | `/visits` |
| 14 | marek.nowak@example.com | Mechanik | `/board` |
| 15 | piotr.wisniewski@example.com | Mechanik | `/board` |
| 16 | eva.adamczyk@example.com | Administrator | `/revenue` |

`exec -e` zmienia środowisko jednego procesu. Aby [aplikacja](http://localhost:8080/login) używała bazy demo, po wylogowaniu odtwórz PHP-FPM i Nginx z [konfiguracją demo](compose.demo.yaml). Przełączenie przerywa bieżące sesje.

```bash
docker compose -f docker-compose.yaml -f compose.demo.yaml up -d --no-deps --force-recreate php server
```

Po prezentacji wróć do konfiguracji z `.env`. Obie bazy pozostaną na wolumenie.

```bash
docker compose up -d --no-deps --force-recreate php server
```

## Dostęp i przebieg prezentacji

| Widok | Gość | Klient | Mechanik | Administrator |
|---|---|---|---|---|
| Strona główna i publiczna tablica | 200 | 200 | 200 | 200 |
| Wizyty i rezerwacje | 401 | 200 | 403 | 403 |
| Tablica warsztatu, klienci, zlecenia i kosztorysy | 401 | 403 | 200 | 200 |
| Przychody i zarządzanie kontami | 401 | 403 | 403 | 200 |

**Przed pokazem** wybierz bazę przeznaczoną do demonstracji. Dodanie auta, rezerwacja i odpowiedź na dopłatę trwale zmieniają jej dane. Jeśli chcesz pokazać początkowy stan MS-2481 wielokrotnie, użyj świeżej kopii danych w osobnym projekcie Compose z własnym wolumenem i wolnymi portami.

1. Otwórz [panel](http://localhost:8080/board) jako gość (401). [Załóż konto](http://localhost:8080/register) na nowy fikcyjny adres i zaloguj się. Lista wizyt jest pusta, a `/board` zwraca 403. Wybierz **Zarezerwuj wizytę**, rozwiń **Dodaj auto** i zapisz pojazd z unikalną rejestracją.
2. Wróć do [cennika](http://localhost:8080/#uslugi) i wybierz **Hamulce: klocki przód**. Wskaż auto i dzień. Godziny odświeżą się automatycznie. Bez JavaScriptu kliknij **Pokaż terminy**. Wybierz godzinę, wpisz opis, zaakceptuj regulamin i kliknij **Potwierdzam rezerwację**. Zanotuj numer MS, datę i godzinę. Otwórz **Szczegóły wizyty**, aby sprawdzić stanowisko. Na [liście wizyt](http://localhost:8080/visits) znajdź ten sam numer MS.
3. Zaloguj się jako Marek Nowak. W [zleceniach](http://localhost:8080/orders) znajdź numer MS i kliknij godzinę. Porównaj termin i stanowisko. Nowe zlecenie bez przypisanego mechanika widać na osi warsztatu, a filtr **Moje** pomija je na liście.
4. Na świeżych danych zaloguj się jako Anna Kowalska. Otwórz [MS-2481](http://localhost:8080/visits/2481) w dwóch kartach. Zaakceptuj 410 zł w pierwszej i spróbuj odrzucić dopłatę w drugiej. Druga odpowiedź ma kod 409. W [kosztorysie mechanika](http://localhost:8080/estimates/2481) suma wynosi 910 zł, a zlecenie wróciło do pracy. Odmowa jako pierwsza decyzja pozostawiłaby 500 zł.
5. Otwórz `/revenue` jako mechanik (403), potem jako administrator (200). Przełączając konta, używaj przycisku **Wyloguj się**. Na telefonie znajdziesz go w menu panelu.
6. Wyloguj się z przychodów, użyj Wstecz i odśwież stronę. Ponowne żądanie chronionych danych zwraca 401.

### Pokaz w zakładce Network

W narzędziach deweloperskich otwórz **Network**. Użyj fikcyjnych danych w osobnej kopii bazy. Pokazuj metodę, ścieżkę, status i odpowiedź. Nie udostępniaj danych logowania, ciasteczek ani tokenów.

1. **Kryterium 14 · walidacja i DOM.** Wypełnij [formularz rejestracji](http://localhost:8080/register), celowo pomyl powtórzenie hasła i spróbuj wysłać formularz. Sprawdź komunikat przy polu, fokus i brak POST. Popraw powtórzenie hasła. [Reguły](public/js/validation-rules.js) i [obsługa zdarzeń](public/js/form-validation.js) obejmują też logowanie, dodawanie auta i rezerwację. PHP ponownie sprawdza dane.
2. **Kryterium 15 · Fetch GET i POST.** Wybierz filtr **Fetch/XHR**. Jako klient z autem zmień dzień rezerwacji. Porównaj godziny w odpowiedzi GET (200) z formularzem. Zwolnij sieć, aby zobaczyć ładowanie. Przełącz na **Offline**, odśwież terminy, przywróć połączenie i kliknij **Spróbuj ponownie**. Potwierdź wolny termin. [Skrypt rezerwacji](public/js/reservation.js) po POST (201) wyświetli numer MS bez przeładowania strony.
3. **[Zadanie 11](https://ii.pk.edu.pl/~awidlak/content/46) · konta.** Zarejestruj oddzielnego klienta na nowy adres i pozostaw konto bez auta. Jako administrator otwórz [Użytkowników](http://localhost:8080/admin/users). [Skrypt panelu](public/js/users.js) pobierze listę przez GET. Kliknij **Zablokuj**, potem **Odblokuj**. Po każdym PATCH (200) sprawdź stan wiersza. Kliknij **Usuń** przy tym samym koncie i anuluj. Żądanie nie powinno się pojawić. Ponów i potwierdź. Po DELETE (204) wiersz znika i licznik maleje. Przy kliencie z autem oczekuj 409 i zachowania wiersza.

**Unieważnienie sesji.** Zaloguj klienta z autem w dwóch niezależnych profilach przeglądarki. W trzecim jako administrator zablokuj klienta. W pierwszym profilu otwórz `/visits` (401). Odblokuj konto i dopiero wtedy odśwież wizyty w drugim profilu (również 401). Dostęp wraca po nowym logowaniu. Każda faktyczna zmiana blokady zwiększa `auth_version`. [AuthService](src/services/AuthService.php) przy kolejnym żądaniu odrzuca zablokowane lub usunięte konto oraz sesję ze starszą wersją.

### Trasy aplikacji

[Rejestr tras](public/index.php) zawiera 17 tras GET, 7 POST, 1 PATCH i 1 DELETE. Formularze HTML wysyłają przy POST pole `csrfToken`. Po udanym zapisie formularza serwer przekierowuje kodem 303.

| Dostęp | GET | POST |
|---|---|---|
| Publiczny | `/` i filtr `/?date=RRRR-MM-DD#tablica` | — |
| Gość | `/register`, `/login` | `/register`, `/login` |
| Bieżąca sesja | — | `/logout` |
| Klient | `/reservation`, `/reservation/{id}`, `/visits`, `/visits/{id}` | `/reservation/car` dodaje auto, `/reservation` zapisuje wizytę, `/visits` zapisuje decyzję |
| Mechanik i administrator | `/board`, `/orders`, `/clients`, `/clients/{id}`, `/estimates`, `/estimates/{id}` | — |
| Administrator | `/revenue`, `/admin/users` | — |

### API JSON

| Metoda i ścieżka | Dostęp i dane | Sukces |
|---|---|---|
| `GET /api/reservation/availability` | Klient, wymagane `serviceId` i `carId` własnego auta, opcjonalny `day` | 200, dni i godziny, także pusta lista |
| `POST /api/reservation` | Klient, pola tekstowe `serviceId`, `carId`, `day`, `time`, `termsAccepted` o wartości `"1"` i opcjonalny `description` | 201, `orderId`, numer MS w `number` i nagłówek `Location: /reservation/{id}` |
| `GET /api/users` | Administrator | 200, lista kont aktywnych i zablokowanych, bez kartotek |
| `PATCH /api/users/{id}/block` | Administrator, wyłącznie `{"isBlocked":true}` lub `{"isBlocked":false}` | 200, aktualny stan konta |
| `DELETE /api/users/{id}` | Administrator, bez ciała żądania | 204, pusta odpowiedź |

[Klient Fetch](public/js/api.js) wysyła przy POST, PATCH i DELETE nagłówek `X-CSRF-Token` z bieżącej sesji. POST i PATCH wymagają obiektu JSON i typu treści `application/json`. Identyfikatory są tekstem, aby zachować dokładność `BIGINT`. [Odpowiedzi JSON](src/JsonResponse.php) zawierają `data` przy sukcesie albo `message` i obiekt `errors` przy błędzie.

| Kod | Znaczenie |
|---|---|
| 400 / 415 | [Parser](src/JsonRequest.php) odrzucił błędny JSON lub wartość inną niż obiekt (400) albo niewłaściwy typ treści (415). |
| 401 / 403 | Brak ważnej sesji (401), niewłaściwa rola lub niepoprawny CSRF (403). |
| 404 | Nieznana trasa lub metoda, błędne ID w ścieżce, obce auto albo brak zasobu, także po ponownym DELETE. |
| 409 | Zajęty termin lub próba usunięcia konta powiązanego z warsztatem. |
| 422 | Błąd pól, dodatkowy klucz w POST lub PATCH albo próba zmiany własnego konta administratora. |
| 500 / 503 | Błąd aplikacji (500) lub niedostępna baza (503). |

### Jak powstaje wolny termin

[Tablica publiczna](http://localhost:8080/#tablica) pokazuje pierwsze cztery dni pracy z harmonogramu. Błędna data prowadzi do pierwszego z nich. Licznik sumuje przyszłe wolne godziny wszystkich stanowisk. Zajęte pola podają rodzaj pracy bez rejestracji, numeru MS i danych klienta.

[Formularz](http://localhost:8080/reservation) przyjmuje opcjonalne parametry `serviceId`, `carId`, `day` i `time`. Godzina z tablicy jest sugestią. [AvailabilityService](src/services/AvailabilityService.php) sprawdza do sześciu dni otwarcia w strefie `Europe/Warsaw`. Start musi przypadać na przyszłą pełną godzinę. Czas usługi zaokrąglamy w górę do pełnych godzin. Wymiana klocków trwa 90 minut, więc zajmuje dwa kolejne pola na tym samym podnośniku. Wizyta może skończyć się dokładnie o zamknięciu lub w chwili rozpoczęcia następnej.

[ReservationService](src/services/ReservationService.php) w jednej transakcji blokuje auto właściciela, pobiera usługę i ponownie sprawdza termin. Blokada auta chroni też przed równoległym zapisem na innym stanowisku. Serwer wybiera pasujące stanowisko. Przy kolizji w PostgreSQL próbuje kolejnego. Gdy nie ma miejsca, [kontroler](src/controllers/ReservationController.php) odpowiada 409. HTML zawiera aktualne godziny. Po odpowiedzi JSON z `errors.time` skrypt ponownie pobiera godziny jednym GET. Po utracie odpowiedzi na POST sprawdź **Moje wizyty**. Formularz nie ponawia zapisu automatycznie.

[EstimateDecisionService](src/services/EstimateDecisionService.php) sprawdza pod blokadą właściciela, stan wizyty, wysłanie kosztorysu oraz wersję i kwotę oczekującej pozycji. Kwota z formularza służy wyłącznie do porównania. Dopiero ostatnia decyzja zmienia status z `waiting` na `in_progress`. Wyzwalacz zapisuje zmianę w historii, a widok SQL przelicza sumy.

## Architektura i bezpieczeństwo

Numery odnoszą się do [kryteriów projektu](https://ii.pk.edu.pl/~awidlak/content/39).

| Kryterium | Gdzie sprawdzić |
|---|---|
| 3 i 5 · MVC i obiekty | Nginx kieruje żądanie do [punktu wejścia](public/index.php). [Router](src/Routing.php) dobiera akcję po metodzie i ścieżce. Fabryki przekazują kontrolerom obiekty przez konstruktory. Serwisy stosują reguły, repozytoria mapują wiersze z PDO na modele, a kontroler przekazuje dane do widoku. |
| 20 · Logowanie | [SecurityController](src/controllers/SecurityController.php) odbiera formularz. [AuthService](src/services/AuthService.php) weryfikuje hasło. Błędne dane logowania dają wspólny komunikat i 401. Po sukcesie odpowiedź 303 prowadzi do widoku roli. |
| 21 i 24 · Sesja i wylogowanie | [SessionService](src/services/SessionService.php) zmienia ID sesji i token przy logowaniu. Cookie ma HttpOnly, SameSite=Lax oraz Secure przy HTTPS. Wylogowanie usuwa sesję i wygasza cookie. Odpowiedzi mają `Cache-Control: no-store`. |
| 22 i 23 · Uprawnienia i role | [AuthorizationService](src/services/AuthorizationService.php) sprawdza dostęp w fabryce przed pobraniem danych ekranu. Rola pochodzi z bazy przy kolejnym żądaniu. [Nginx](docker/nginx/nginx.conf) blokuje bezpośredni dostęp do szablonów. |
| 28 · Wspólny kod | [AppController](src/controllers/AppController.php) renderuje widoki, [PanelController](src/controllers/PanelController.php) przygotowuje dane użytkownika i zleceń. Formularze współdzielą [pola i błędy](public/views/partials/auth-fields.html.php) oraz [wylogowanie](public/views/partials/logout-form.html.php). |

### Security Bingo · kryterium 27

| Mechanizm | Wynik i dowód |
|---|---|
| Hasła | Sprawdzone. [AuthTest](tests/integration/AuthTest.php) sprawdza hash przez `password_verify()`, odrzucenie złego hasła i kartę bez hasła. |
| Parametry SQL | Sprawdzone w [UserRepository](src/repositories/UserRepository.php). Odczyt i zapis używają parametrów. Konflikt e-maila nie nadpisuje konta. |
| Walidacja | Sprawdzone. Tablica zamiast e-maila daje 422, nieprawidłowy identyfikator trasy daje 404. |
| Kodowanie HTML | Sprawdzone. AuthTest i [PanelTest](tests/integration/PanelTest.php) sprawdzają zamianę znaków specjalnych w formularzu i panelu. |
| Autoryzacja | [OrderRepository](src/repositories/OrderRepository.php), [CarRepository](src/repositories/CarRepository.php) i [EstimateRepository](src/repositories/EstimateRepository.php) sprawdzają właściciela w SQL. Drugi klient dostał 404 dla szczegółów i podsumowania MS-2481, próby rezerwacji cudzego auta i decyzji o cudzej dopłacie. Testy ról obejmują również bezpośrednie POST. |
| CSRF | [SessionService](src/services/SessionService.php) sprawdza pole sześciu formularzy HTML i nagłówek trzech operacji zapisu API. Dla każdej operacji jako uprawniony użytkownik sprawdź brak tokenu, błędny token i token innej sesji. Oczekuj 403 i braku zmian. |
| Upload | Do wdrożenia. Formularz rezerwacji nie zapisuje plików. |

## Jak działa cennik

Po dopasowaniu `GET /` router tworzy `DefaultController` za pomocą funkcji zarejestrowanej w `public/index.php`. Funkcja otwiera połączenie PDO przez `Database` i przekazuje kontrolerowi gotowe `ServiceRepository`. Każda fabryka kontrolera panelu przekazuje jedno połączenie wszystkim potrzebnym repozytoriom. Błąd bazy daje odpowiedź 503, a do logu PHP trafia komunikat bez treści błędu PDO.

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

Poniższe liczby dotyczą stanu sprzed nowych rezerwacji i decyzji klienta.

1. Zaloguj się jako mechanik i otwórz [zlecenia oczekujące na klienta](http://localhost:8080/orders?status=waiting). Na danych demo widać MS-2481, samochód KR 4X21B i kwotę 500 zł. Filtr zmienia wiersze, liczniki nadal opisują wszystkie 86 zleceń. [Gotowe do odbioru](http://localhost:8080/orders?status=ready) są cztery auta.
2. Na komputerze kliknij nazwisko, aby otworzyć [kartę klientki](http://localhost:8080/clients/1). Historia obejmuje kolejno MS-2481, MS-2257, MS-1862 i MS-1704. Ostatnie zlecenie nie ma kosztorysu. Na telefonie wiersz zlecenia otwiera kosztorys, z którego można przejść do klientki.
3. W [kosztorysie MS-2481](http://localhost:8080/estimates/2481) dwie uzgodnione pozycje dają 500 zł. Po akceptacji dodatkowych 410 zł suma wyniesie 910 zł. W [MS-2479](http://localhost:8080/estimates/2479) odrzucone 260 zł pozostaje poza sumą 180 zł. [MS-2472](http://localhost:8080/estimates/2472) jest szkicem. Adres `/estimates/1704` zwraca 404.
4. Kliknij datę w kosztorysie albo godzinę w tabeli zleceń. Na [tablicy mechanika](http://localhost:8080/board) w dniu MS-2481 jest 10 zleceń. Auto zajmuje stanowisko 2 od 9 do 11. Na telefonie dotknij wiersza, żeby otworzyć kartę statusu. Zapis jest wyłączony.
5. Zaloguj się jako administrator. [Przychody](http://localhost:8080/revenue) obejmują 12 miesięcy do bieżącego włącznie. Miesiąc zależy od daty rozpoczęcia wizyty w Warszawie. Liczą się uzgodnione kwoty odebranych zleceń. Miesiące bez danych mają wartości zerowe. Historia CRON jest niedostępna.

Numer MS odpowiada `orders.id`. Listy, historia klienta i tablica korzystają ze wspólnego zapytania w `OrderRepository`. Połączenie `LEFT JOIN v_estimate_totals` zachowuje zlecenia bez kosztorysu i pozwala odróżnić je od kosztorysów o wartości zero. Pozycje pobierane są tylko dla wybranego kosztorysu.

Tablica przyjmuje parametr `/board?date=RRRR-MM-DD`. Domyślnie pokazuje dzisiejszy dzień według czasu warszawskiego. Dla dnia zamkniętego wybiera najbliższy kolejny dzień pracy według `opening_hours`. Na osi widać część wizyty przypadającą na godziny pracy. Anulowane zlecenia pozostają w historii i nie zajmują stanowiska.

## Baza danych

| Plik | Zawartość |
|---|---|
| [`database/01-schema.sql`](database/01-schema.sql) | tabele, ograniczenia, klucze obce, indeksy |
| [`database/02-logic.sql`](database/02-logic.sql) | wyzwalacz historii statusów i dwa widoki |
| [`database/03-seed.sql`](database/03-seed.sql) | dane demo |
| [`database/04-account-access.sql`](database/04-account-access.sql) | blokada konta i wersja sesji |
| [`exports/database.sql`](exports/database.sql) | schemat i czyste dane demonstracyjne |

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
        boolean is_blocked "domyślnie false"
        integer auth_version "od 0"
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

[API kont](src/controllers/UserApiController.php) pomija kartoteki bez hasła. Przy zapisie [AccountService](src/services/AccountService.php) blokuje wiersze administratora i drugiego konta w kolejności ID, po czym ponownie sprawdza uprawnienia. [UserRepository](src/repositories/UserRepository.php) usuwa konto tylko wtedy, gdy nie jest właścicielem auta, mechanikiem przypisanym do zlecenia ani autorem zdjęcia. Dzięki temu także przy kluczach z `SET NULL` pozostają przypisania. Konto z historią można zablokować.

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

Testy zapisu, historii i kolizji wykonuj w osobnej bazie zgodnie z instrukcją na końcu README. W pgAdminie możesz sprawdzić datę wizyty, kosztorys i przychody.

```sql
SELECT (starts_at AT TIME ZONE 'Europe/Warsaw')::date AS visit_date FROM orders WHERE id = 2481;
SELECT * FROM v_estimate_totals WHERE order_id = 2481;
SELECT * FROM v_monthly_revenue ORDER BY month;
```

### Dane demo i wolumen

Świeży zestaw zawiera 14 usług, 15 aut, 86 zleceń i 289 wpisów historii statusów. Nowe konto nie ma przypisanych aut ani wizyt. Zdjęcia mechanika pochodzą z danych demonstracyjnych.

Dane w wolumenie `pg-data` przetrwają `docker compose down`. Baza wczytuje skrypty tylko przy inicjalizacji pustego wolumenu. Daty demo zależą od dnia utworzenia bazy. W weekend pełny dzień pracy przypada na poniedziałek. Do prezentacji starszego zestawu wystarczy wybrać datę wizyty w kosztorysie.

### Eksport i import

Skrypt tworzy tymczasową bazę z plików `database/*.sql`, sprawdza 16 kart bez haseł i zapisuje zrzut do `exports/database.sql`. Po zakończeniu usuwa własną bazę tymczasową. Konta dodane lokalnie pozostają poza eksportem. Daty w tym pliku zostają z dnia eksportu, więc do pokazu lepiej użyć danych z `database/`.

```bash
docker compose exec db sh -c 'sh /scripts/export-database.sh'
```

Import do nowej, pustej bazy `motoservice_import`:

```bash
docker compose exec db sh -c 'createdb -U $POSTGRES_USER motoservice_import'
docker compose exec db sh -c 'psql -v ON_ERROR_STOP=1 -U $POSTGRES_USER -d motoservice_import -f /exports/database.sql'
```

## Testy integracyjne

Po uruchomieniu kontenerów `db` i `php` utwórz **raz** osobną bazę `motoservice_test` z danymi demo. Jeśli już ją przygotowano, pomiń tworzenie i sprawdź [aktualizację schematu](#aktualizacja-istniejącej-bazy). Polecenie zatrzyma się, jeśli baza istnieje.

```bash
docker compose exec -T db sh -ec 'createdb -U "$POSTGRES_USER" motoservice_test; for script in /docker-entrypoint-initdb.d/*.sql; do psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d motoservice_test -f "$script"; done'
```

Uruchom osiem testów PHP z katalogu projektu. Wymagają niezmienionych danych demo. Zmiana zmiennej `POSTGRES_DB` dotyczy tylko tego procesu.

```bash
docker compose exec -T -e POSTGRES_DB=motoservice_test php php tests/integration/PanelTest.php
docker compose exec -T -e POSTGRES_DB=motoservice_test php php tests/integration/ServiceRepositoryTest.php
docker compose exec -T -e POSTGRES_DB=motoservice_test php php tests/integration/AuthTest.php
docker compose exec -T -e POSTGRES_DB=motoservice_test php php tests/integration/ClientVisitsTest.php
docker compose exec -T -e POSTGRES_DB=motoservice_test php php tests/integration/AvailabilityTest.php
docker compose exec -T -e POSTGRES_DB=motoservice_test php php tests/integration/ReservationTest.php
docker compose exec -T -e POSTGRES_DB=motoservice_test php php tests/integration/JsonRequestTest.php
docker compose exec -T -e POSTGRES_DB=motoservice_test php php tests/integration/AccountTest.php
```

Oczekiwany wynik każdego uruchomienia

```text
OK: zlecenia, klienci, kosztorysy, kalendarz, przychody, konta i puste widoki.
OK: CRUD usług, ograniczenia, historia statusów i kolizje terminów.
OK: konta, rejestracja, logowanie, sesja, CSRF i uprawnienia.
OK: strony klienta, własne wizyty, historia, zdjęcia i decyzje o dopłatach.
OK: tablica publiczna, dni otwarcia, zmiana czasu, ciągłość stanowiska i kolizje auta.
OK: zapis rezerwacji, kolizje, wycofanie transakcji, własne auta, unikalność rejestracji, walidacja i wybór terminu.
OK: typ treści, obiekt JSON, zachowanie typów i odrzucanie błędnych żądań.
OK: dostęp administratora, blokady, wersje sesji i usuwanie kont.
```

`ClientVisitsTest` sprawdza własność wizyty, ukrycie szkicu i decyzje o dopłatach. `AvailabilityTest` sprawdza harmonogram, prywatność tablicy i kolizje. `ReservationTest` obejmuje dodanie auta, walidację, ponowienie zapisu oraz wycofanie transakcji.

Próbę równoległą wykonaj na oddzielnej kopii danych, poza bazą testów integracyjnych. Użyj dwóch niezależnych sesji z osobnymi tokenami CSRF. Wyślij jednocześnie dwa POST na `/reservation` bez śledzenia przekierowań. Najpierw wybierz dwa auta i tę samą godzinę geometrii. Następnie dla innej wolnej godziny wybierz jedno auto w dwóch sesjach tego samego klienta oraz geometrię i wymianę oleju. Oczekuj odpowiedzi 303 i 409. Powtórz przez `/api/reservation` na wolnym terminie (201 i 409). W każdej próbie powinno powstać jedno zlecenie i jeden wpis historii.

`AuthTest` sprawdza role, unieważnienie sesji i odmowę konfiguracji demo w bazie testowej. [JsonRequestTest](tests/integration/JsonRequestTest.php) obejmuje format i typy danych. [AccountTest](tests/integration/AccountTest.php) sprawdza też utratę uprawnień, powtórzenie blokady, ochronę wszystkich trzech powiązań i wycofanie zmian.

Wszystkie testy weryfikują nazwę bazy przed zapisem i wycofują transakcje. Kolejne uruchomienia mogą przydzielać inne ID. `PanelTest` sprawdza spójność danych demo, kalendarz, przełom roku, kodowanie danych w HTML, puste listy i kosztorysy z różnymi decyzjami klienta.

Pierwsza próba w `ServiceRepositoryTest` obejmuje dodanie, odczyt, zmianę ceny i wyróżnienia oraz usunięcie usługi. Sprawdza też odrzucenie ujemnej ceny, zerowego czasu, powtórzonej nazwy i usuwania usługi powiązanej ze zleceniem. Druga próba potwierdza blokadę zajętego stanowiska, zwolnienie terminu po anulowaniu zlecenia i zachowanie historii statusów.

Operacje zapisu dostępne są w `ServiceRepository` bez publicznych tras HTTP. Metoda `create()` zwraca nadane ID. Dla nieistniejącego ID `findById()` zwraca `null`, a `update()` i `delete()` zwracają `false`. Próba usunięcia używanej usługi powoduje `DatabaseException` z pierwotnym błędem PostgreSQL o kodzie `23503`.

## Testy JavaScript i kontrola składni

Na komputerze z Node.js uruchom [testy walidacji](tests/js/validation-rules.test.mjs) i [klienta Fetch](tests/js/api.test.mjs). Korzystają z wbudowanego `node:test` i działają bez instalacji pakietów.

```bash
node --test tests/js/validation-rules.test.mjs tests/js/api.test.mjs
```

W PowerShellu sprawdź składnię skryptów JavaScript oraz plików PHP w kontenerze.

```powershell
Get-ChildItem public/js -Filter *.js | ForEach-Object {
    node --check $_.FullName
    if ($LASTEXITCODE -ne 0) { throw $_.Name }
}
docker compose exec -T php sh -ec 'find src public tests scripts -type f -name "*.php" -print | while read -r file; do php -l "$file" || exit 1; done'
```
