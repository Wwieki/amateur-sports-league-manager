# Aplikacja do organizacji amatorskich lig sportowych (Prototyp #1)

Wstępny szkielet aplikacji webowej oraz bazy danych realizowany w ramach przedmiotu Inżynieria Oprogramowania (etap MS-P1).

## Zakres Prototypu #1

- Szkielet relacyjnej bazy danych (`users`, `leagues`, `teams`, `players`, `matches`, `match_events`).
- Połączenie z bazą danych przez PDO oraz podstawowa struktura warstwowa (Models / Repositories / Services / Controllers / Views).
- Logowanie na konta testowe z bazy danych (wszystkie role działają na tym etapie w trybie tylko do odczytu).
- Publiczny podgląd terminarza meczów pobieranego z bazy danych.

## Wykorzystane technologie

- **Backend:** PHP 8.x (PDO)
- **Baza danych:** MySQL / MariaDB (XAMPP)
- **Frontend:** HTML5, CSS3

## Uruchomienie lokalne (XAMPP)

1. Uruchom **Apache** oraz **MySQL** w panelu **XAMPP**.
2. Umieść folder projektu w `C:\xampp\htdocs\amateur-sports-league-manager`.
3. W `http://localhost/phpmyadmin` zaimportuj kolejno:
   - `database/schema.sql`
   - `database/seed.sql`
4. Otwórz w przeglądarce: `http://localhost/amateur-sports-league-manager/index.php`

### Konta testowe

Hasło dla wszystkich kont z `database/seed.sql`: `password`

- `organizator@liga.local`
- `trener@liga.local`
- `sedzia@liga.local`
- `admin@liga.local`
