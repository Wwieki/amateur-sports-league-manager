# LigaSportowa

Aplikacja webowa w PHP i MySQL do prowadzenia amatorskich rozgrywek sportowych, przygotowana na zajęcia z Inżynierii Oprogramowania.

## Co jest w aplikacji

- **Widok publiczny:** wyszukiwarka lig, tabela ligowa (punkty, mecze bezpośrednie, bilans bramek i forma z ostatnich 5 spotkań), terminarz z filtrowaniem po kolejce, tygodniu oraz drużynie, podgląd szczegółów meczu, regulamin i statystyki zawodników (bramki, asysty, kartki).
- **Drużyny i kadry:** zgłaszanie zespołów do ligi (wymagające akceptacji organizatora), edycja i usuwanie drużyny oraz zarządzanie kadrą zawodników (imię, nazwisko, numer na koszulce, pozycja).
- **Organizacja lig i cennik:** zamiast sztywnych ról globalnych każdy zalogowany użytkownik może założyć drużynę, zostać przypisany jako sędzia do wybranej ligi albo wykupić pakiet (*Pakiet Start*, *Organizator Pro*, *Klub / Związek* z limitami lig, drużyn i sędziów; symulacja płatności BLIK, kartą lub przelewem) i prowadzić własne rozgrywki. Organizator tworzy i edytuje ligi (dyscyplina, sezon, punktacja, regulamin, ikona PNG), zatwierdza zgłoszone zespoły, przypisuje sędziów oraz generuje terminarz "każdy z każdym" na jedną lub dwie rundy.
- **Protokół meczowy i spory:** sędzia lub organizator wprowadza wynik oraz zdarzenia meczowe (bramki, asysty, żółte i czerwone kartki). Trenerzy obu drużyn potwierdzają protokół albo zgłaszają uwagi, a ewentualne spory rozstrzyga organizator.
- **Konta i panel admina:** rejestracja, edycja profilu i zmiana hasła (haszowanie `Argon2id` z fallbackiem do `bcrypt` i automatycznym rehashem przy logowaniu; ochrona przed CSRF i XSS). Administrator może zakładać, edytować, blokować i usuwać konta, ręcznie przyznawać pakiety abonamentowe oraz sprawdzać statystyki bazy danych.

## Technologie i struktura

Projekt napisany w czystym PHP 8 (bez zewnętrznych frameworków), z bazą MySQL/MariaDB obsługiwaną przez PDO oraz warstwą prezentacji w HTML, CSS i JavaScript.

```text
├── config/       # Konfiguracja połączenia PDO (Database.php)
├── database/     # Schemat bazy (schema.sql) oraz dane startowe (seed.sql)
├── public/       # Style CSS, skrypty JS i wgrane ikony lig
├── src/
│   ├── Controllers/
│   ├── Models/
│   ├── Repositories/
│   └── Services/
├── tests/        # Testy jednostkowe i integracyjne (run_tests.php)
├── views/        # Szablony widoków PHP i układ strony
└── index.php     # Główny punkt wejścia i routing
```

## Uruchomienie lokalne (XAMPP)

1. Uruchom **Apache** i **MySQL** w panelu XAMPP.
2. Sklonuj lub skopiuj repozytorium do `C:\xampp\htdocs\amateur-sports-league-manager`.
3. W phpMyAdmin (`http://localhost/phpmyadmin`) zaimportuj kolejno `database/schema.sql` oraz `database/seed.sql` (utworzy to bazę `amateur_league_db`). Domyślne dane połączenia w `config/Database.php` to `127.0.0.1:3306`, użytkownik `root`, puste hasło. Przy pierwszym uruchomieniu `SchemaMigrationService` automatycznie pilnuje aktualności schematu.
4. Otwórz w przeglądarce `http://localhost/amateur-sports-league-manager/index.php`.

## Konta testowe

Plik `database/seed.sql` ładuje 3 przykładowe ligi (piłka nożna, koszykówka 3x3, siatkówka) wraz z drużynami, zawodnikami, meczami i zdarzeniami. Hasło dla wszystkich kont to `password`.

| E-mail | Rola / opis |
| --- | --- |
| `admin@liga.local` | Administrator systemu |
| `organizator@liga.local` | Organizator (pakiet *Organizator Pro*, liga piłkarska i koszykówki 3x3) |
| `organizator2@liga.local` | Organizator (pakiet *Pakiet Start*, liga siatkówki) |
| `trener@liga.local` | Trener drużyn |
| `trener2@liga.local` | Trener drużyn |
| `trener3@liga.local` | Trener drużyn |
| `trener4@liga.local` | Trener drużyn |
| `trener5@liga.local` | Trener drużyn |
| `trener6@liga.local` | Trener drużyn |
| `trener7@liga.local` | Trener drużyn |
| `sedzia@liga.local` | Sędzia przypisany do ligi |
| `sedzia2@liga.local` | Sędzia przypisany do lig |

## Testy

Zestaw 16 testów jednostkowych i integracyjnych działa na bazie SQLite w pamięci (`tests/run_tests.php`):

```powershell
C:\xampp\php\php.exe tests/run_tests.php
```
