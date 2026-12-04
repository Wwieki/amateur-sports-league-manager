# Aplikacja do organizacji amatorskich lig sportowych (Wersja finalna)

Webowy system do organizacji i zarządzania amatorskimi rozgrywkami sportowymi, realizowany w ramach przedmiotu Inżynieria Oprogramowania.

## Zrealizowane wymagania funkcjonalne (WF1 - WF7) oraz role

- **WF1 (Rejestracja, logowanie i profil):** rejestracja nowych kont, logowanie z szyfrowaniem `bcrypt` (WPF2), blokowanie kont, edycja danych profilu i zmiana hasła (`views/login.php`, `views/profile.php`).
- **WF2 (Tworzenie i konfiguracja lig):** tworzenie, edycja i usuwanie lig, konfiguracja punktacji (wygrana/remis/porażka), regulaminu oraz zatwierdzanie zgłoszonych drużyn (`views/organizer.php`).
- **WF3 (Automatyczny generator terminarza):** generowanie terminarza systemem "każdy z każdym" (1 lub 2 rundy), konfiguracja odstępu między kolejkami, obiektu oraz przydział sędziów (`ScheduleService.php`).
- **WF4 (Drużyny i kadry):** zgłaszanie zespołów, edycja/usuwanie drużyn i pełny CRUD zawodników w kadrze (`views/teams.php`).
- **WF5 (Protokół meczowy i spory):** wprowadzanie wyników, dodawanie i usuwanie zdarzeń (bramki, asysty, żółte i czerwone kartki), weryfikacja protokołu przez trenerów oraz rozstrzyganie sporów przez organizatora (`views/match_protocol.php`).
- **WF6 (Automatyczna tabela i statystyki):** przeliczanie tabeli ligowej z uwzględnieniem meczów bezpośrednich i formy ostatnich 5 spotkań oraz rankingi strzelców, asystentów i kartek (`StandingsService.php`).
- **WF7 (Publiczny widok rozgrywek):** podgląd tabeli, regulaminu, statystyk indywidualnych, filtrowanego terminarza oraz szczegółowej historii każdego meczu (`views/home.php`, `views/match_detail.php`).
- **Administrator Systemu:** zarządzanie kontami użytkowników, rolami i monitoring stanu bazy danych (`views/admin.php`).

## Wykorzystane technologie

- **Backend:** PHP 8.x (podejście obiektowe, architektura warstwowa MVC / Repository-Service, PDO, ochrona CSRF i XSS)
- **Baza danych:** MySQL / MariaDB (XAMPP)
- **Frontend:** HTML5, CSS3, JavaScript

## Uruchomienie lokalne (XAMPP)

1. Uruchom **Apache** oraz **MySQL** w panelu **XAMPP**.
2. Umieść folder projektu w `C:\xampp\htdocs\amateur-sports-league-manager`.
3. Otwórz `http://localhost/phpmyadmin` i zaimportuj kolejno:
   - `database/schema.sql`
   - `database/seed.sql`
4. Otwórz w przeglądarce: `http://localhost/amateur-sports-league-manager/index.php`

### Konta testowe (hasło: `password`)

- **Administrator:** `admin@liga.local`
- **Organizator Ligi:** `organizator@liga.local`
- **Trener Drużyny:** `trener@liga.local` oraz `trener2@liga.local`
- **Sędzia:** `sedzia@liga.local` oraz `sedzia2@liga.local`

## Uruchomienie testów automatycznych

Testy jednostkowe i integracyjne (z użyciem bazy SQLite in-memory) można uruchomić z wiersza poleceń:

```bash
C:\xampp\php\php.exe tests/run_tests.php
```
