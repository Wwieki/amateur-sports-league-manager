USE amateur_league_db;

SET FOREIGN_KEY_CHECKS = 0;
DELETE FROM notifications;
DELETE FROM league_invitations;
DELETE FROM league_coaches;
DELETE FROM league_referees;
DELETE FROM user_subscriptions;
DELETE FROM subscription_plans;
DELETE FROM match_events;
DELETE FROM matches;
DELETE FROM players;
DELETE FROM teams;
DELETE FROM leagues;
DELETE FROM users;
SET FOREIGN_KEY_CHECKS = 1;

-- Default password for all demo accounts: password
INSERT INTO users (id, email, password_hash, first_name, last_name, full_name, role, is_active) VALUES
(1, 'admin@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Robert', 'Kwiatkowski', 'Robert Kwiatkowski', 'admin', 1),
(2, 'organizator@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Marek', 'Nowak', 'Marek Nowak', 'user', 1),
(3, 'trener@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Paweł', 'Zieliński', 'Paweł Zieliński', 'user', 1),
(4, 'sedzia@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Piotr', 'Wiśniewski', 'Piotr Wiśniewski', 'user', 1),
(5, 'trener2@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Michał', 'Kamiński', 'Michał Kamiński', 'user', 1),
(6, 'sedzia2@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Krzysztof', 'Majewski', 'Krzysztof Majewski', 'user', 1),
(7, 'organizator2@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Grzegorz', 'Kaczmarczyk', 'Grzegorz Kaczmarczyk', 'user', 1),
(8, 'trener3@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Artur', 'Woźniak', 'Artur Woźniak', 'user', 1),
(9, 'trener4@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Andrzej', 'Grabowski', 'Andrzej Grabowski', 'user', 1),
(10, 'trener5@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Kamil', 'Kowalczyk', 'Kamil Kowalczyk', 'user', 1),
(11, 'trener6@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Łukasz', 'Dąbrowski', 'Łukasz Dąbrowski', 'user', 1),
(12, 'trener7@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mateusz', 'Jankowski', 'Mateusz Jankowski', 'user', 1);

INSERT INTO subscription_plans (id, code, name, description, price_pln, duration_days, max_leagues, max_teams_per_league, max_referees_per_league, features_json, is_popular) VALUES
(1, 'start', 'Pakiet Start', 'Idealny na początek dla lokalnych rozgrywek osiedlowych lub szkolnych.', 49.00, 180, 1, 12, 3, '["1 aktywna liga w systemie","Do 12 drużyn w lidze","Do 3 sędziów przypisanych do ligi","Automatyczny generator terminarza","Publiczna tabela i statystyki zawodników"]', 0),
(2, 'pro', 'Organizator Pro', 'Pełne możliwości dla regularnych lig amatorskich i animatorów sportu.', 119.00, 365, 5, 32, 15, '["Do 5 lig jednocześnie","Do 32 drużyn w każdej lidze","Do 15 sędziów w lidze","Pełna obsługa protokołów i sporów","Priorytetowe wsparcie techniczne"]', 1),
(3, 'club', 'Klub / Związek', 'Rozwiązanie bez limitów dla dużych związków sportowych i rozgrywek wielosezonowych.', 249.00, 365, 999, 999, 999, '["Nielimitowana liczba lig","Nielimitowana liczba drużyn","Nielimitowana liczba sędziów","Pełna obsługa wielosezonowa","Dostęp do wszystkich funkcji administracyjnych"]', 0);

INSERT INTO user_subscriptions (id, user_id, plan_id, plan_code, plan_name, price_paid, max_leagues, max_teams_per_league, max_referees_per_league, payment_method, starts_at, expires_at, status) VALUES
(1, 2, 2, 'pro', 'Organizator Pro', 119.00, 5, 32, 15, 'card', '2026-01-01 00:00:00', '2027-12-31 23:59:59', 'active'),
(2, 7, 1, 'start', 'Pakiet Start', 49.00, 1, 12, 3, 'blik', '2026-06-01 00:00:00', '2027-12-31 23:59:59', 'active');

INSERT INTO leagues (id, organizer_id, name, discipline, season, points_win, points_draw, points_loss, rules, status) VALUES
(1, 2, 'Amatorska Liga Piłkarska Nowogród', 'Piłka nożna', 'Jesień 2026', 3, 1, 0, 'Czas gry: 2 x 45 minut. Minimalna kadra zespołu: 11 zawodników podstawowych oraz zawodnicy rezerwowi. System rozgrywek: każdy z każdym. O kolejności w tabeli decydują kolejno: punkty, mecze bezpośrednie, bilans bramek oraz bramki zdobyte.', 'active'),
(2, 2, 'Osiedlowa Liga Koszykówki 3x3 Złotopole', 'Koszykówka', 'Zima 2026/2027', 2, 0, 1, 'Mecze rozgrywane do 21 punktów lub 10 minut czasu gry. Kadra: 3 zawodników podstawowych i rezerwowi.', 'registration'),
(3, 7, 'Letnia Liga Siatkówki Staroleśna', 'Siatkówka', 'Lato 2026', 3, 0, 0, 'Spotkania rozgrywane do 2 wygranych setów (tie-break do 15 punktów). Kadra: 6 zawodników podstawowych i rezerwowi.', 'finished');

INSERT INTO teams (id, league_id, coach_id, name, is_approved) VALUES
(1, 1, 3, 'Błękitni Nowogród', 1),
(2, 1, 9, 'Iskra Staroleśna', 1),
(3, 1, 5, 'Grom Złotopole', 1),
(4, 1, 10, 'Korona Srebrna Góra', 1),
(5, 1, 8, 'Pogoń Brzeziny', 1),
(6, 1, 11, 'Sokół Dębowiec', 1),
(7, 1, 12, 'Wicher Kamionka', 0),

(8, 2, 3, 'Nowogród Hawks', 1),
(9, 2, 5, 'Złotopole Bulls', 1),
(10, 2, 8, 'Srebrna Góra Rockets', 1),
(11, 2, 9, 'Brzeziny Falcons', 1),

(12, 3, 3, 'Set Staroleśna', 1),
(13, 3, 5, 'As Nowogród', 1),
(14, 3, 8, 'Blok Dębowiec', 1),
(15, 3, 10, 'Siatka Kamionka', 1);

INSERT INTO players (id, team_id, first_name, last_name, jersey_number, position) VALUES
-- Team 1: Blekitni Nowogrod (11 podstawowych + 3 rezerwowych)
(1, 1, 'Łukasz', 'Krawczyk', 1, 'Bramkarz'),
(2, 1, 'Adam', 'Mazur', 2, 'Obrońca'),
(3, 1, 'Patryk', 'Kubiak', 3, 'Obrońca'),
(4, 1, 'Mateusz', 'Sawicki', 4, 'Obrońca'),
(5, 1, 'Rafał', 'Lis', 5, 'Obrońca'),
(6, 1, 'Damian', 'Kaczmarek', 6, 'Pomocnik'),
(7, 1, 'Karol', 'Górski', 7, 'Pomocnik'),
(8, 1, 'Jakub', 'Stasiak', 8, 'Pomocnik'),
(9, 1, 'Dawid', 'Sobczak', 10, 'Pomocnik'),
(10, 1, 'Kamil', 'Wójcik', 9, 'Napastnik'),
(11, 1, 'Filip', 'Michalak', 11, 'Napastnik'),
(12, 1, 'Sebastian', 'Błaszczyk', 12, 'Bramkarz (rezerwowy)'),
(13, 1, 'Oskar', 'Krupa', 14, 'Obrońca (rezerwowy)'),
(14, 1, 'Norbert', 'Chojnacki', 17, 'Napastnik (rezerwowy)'),

-- Team 2: Iskra Starolesna (11 podstawowych + 3 rezerwowych)
(15, 2, 'Rafał', 'Wieczorek', 1, 'Bramkarz'),
(16, 2, 'Dawid', 'Król', 2, 'Obrońca'),
(17, 2, 'Szymon', 'Urban', 3, 'Obrońca'),
(18, 2, 'Bartosz', 'Czarnecki', 4, 'Obrońca'),
(19, 2, 'Kacper', 'Nowicki', 5, 'Obrońca'),
(20, 2, 'Maciej', 'Wesołowski', 6, 'Pomocnik'),
(21, 2, 'Mateusz', 'Zając', 8, 'Pomocnik'),
(22, 2, 'Igor', 'Kucharski', 10, 'Pomocnik'),
(23, 2, 'Hubert', 'Mazurek', 7, 'Pomocnik'),
(24, 2, 'Jakub', 'Lewandowski', 11, 'Napastnik'),
(25, 2, 'Adrian', 'Kowal', 9, 'Napastnik'),
(26, 2, 'Konrad', 'Klimek', 12, 'Bramkarz (rezerwowy)'),
(27, 2, 'Daniel', 'Gajewski', 15, 'Pomocnik (rezerwowy)'),
(28, 2, 'Cezary', 'Bielski', 19, 'Napastnik (rezerwowy)'),

-- Team 3: Grom Zlotopole (11 podstawowych + 3 rezerwowych)
(29, 3, 'Maciej', 'Jaworski', 1, 'Bramkarz'),
(30, 3, 'Sebastian', 'Dudek', 2, 'Obrońca'),
(31, 3, 'Mikołaj', 'Szulc', 3, 'Obrońca'),
(32, 3, 'Olaf', 'Kubiak', 4, 'Obrońca'),
(33, 3, 'Dominik', 'Kowalewski', 5, 'Obrońca'),
(34, 3, 'Bartosz', 'Wróbel', 6, 'Pomocnik'),
(35, 3, 'Eryk', 'Wysocki', 8, 'Pomocnik'),
(36, 3, 'Tobiasz', 'Kołodziej', 10, 'Pomocnik'),
(37, 3, 'Błażej', 'Makowski', 7, 'Pomocnik'),
(38, 3, 'Szymon', 'Stępień', 9, 'Napastnik'),
(39, 3, 'Krystian', 'Szewczyk', 11, 'Napastnik'),
(40, 3, 'Jacek', 'Brzeziński', 12, 'Bramkarz (rezerwowy)'),
(41, 3, 'Przemysław', 'Piątek', 14, 'Obrońca (rezerwowy)'),
(42, 3, 'Dariusz', 'Laskowski', 18, 'Napastnik (rezerwowy)'),

-- Team 4: Korona Srebrna Gora (11 podstawowych + 3 rezerwowych)
(43, 4, 'Konrad', 'Sikora', 1, 'Bramkarz'),
(44, 4, 'Patryk', 'Walczak', 2, 'Obrońca'),
(45, 4, 'Julian', 'Piotrowski', 3, 'Obrońca'),
(46, 4, 'Arkadiusz', 'Zięba', 4, 'Obrońca'),
(47, 4, 'Mariusz', 'Cieślak', 5, 'Obrońca'),
(48, 4, 'Oskar', 'Michalski', 6, 'Pomocnik'),
(49, 4, 'Radosław', 'Kalinowski', 8, 'Pomocnik'),
(50, 4, 'Wojciech', 'Sadowski', 10, 'Pomocnik'),
(51, 4, 'Grzegorz', 'Kopeć', 7, 'Pomocnik'),
(52, 4, 'Filip', 'Pawlak', 9, 'Napastnik'),
(53, 4, 'Kamil', 'Malinowski', 11, 'Napastnik'),
(54, 4, 'Paweł', 'Borowski', 12, 'Bramkarz (rezerwowy)'),
(55, 4, 'Piotr', 'Adamski', 16, 'Pomocnik (rezerwowy)'),
(56, 4, 'Michał', 'Głowacki', 20, 'Napastnik (rezerwowy)'),

-- Team 5: Pogon Brzeziny (11 podstawowych + 3 rezerwowych)
(57, 5, 'Marek', 'Kozłowski', 1, 'Bramkarz'),
(58, 5, 'Hubert', 'Ostrowski', 2, 'Obrońca'),
(59, 5, 'Robert', 'Włodarczyk', 3, 'Obrońca'),
(60, 5, 'Artur', 'Jasiński', 4, 'Obrońca'),
(61, 5, 'Krzysztof', 'Borkowski', 5, 'Obrońca'),
(62, 5, 'Igor', 'Rutkowski', 6, 'Pomocnik'),
(63, 5, 'Adam', 'Kowalski', 8, 'Pomocnik'),
(64, 5, 'Łukasz', 'Bednarek', 10, 'Pomocnik'),
(65, 5, 'Damian', 'Wierzbicki', 7, 'Pomocnik'),
(66, 5, 'Karol', 'Baran', 9, 'Napastnik'),
(67, 5, 'Jakub', 'Krajewski', 11, 'Napastnik'),
(68, 5, 'Mateusz', 'Stefański', 12, 'Bramkarz (rezerwowy)'),
(69, 5, 'Rafał', 'Kaczmar', 13, 'Obrońca (rezerwowy)'),
(70, 5, 'Szymon', 'Orłowski', 17, 'Napastnik (rezerwowy)'),

-- Team 6: Sokol Debowiec (11 podstawowych + 3 rezerwowych)
(71, 6, 'Dawid', 'Kruk', 1, 'Bramkarz'),
(72, 6, 'Julian', 'Sokołowski', 2, 'Obrońca'),
(73, 6, 'Bartosz', 'Sowa', 3, 'Obrońca'),
(74, 6, 'Kacper', 'Wilk', 4, 'Obrońca'),
(75, 6, 'Maciej', 'Chmiel', 5, 'Obrońca'),
(76, 6, 'Norbert', 'Pietrzak', 6, 'Pomocnik'),
(77, 6, 'Oskar', 'Kuchta', 8, 'Pomocnik'),
(78, 6, 'Daniel', 'Płachta', 10, 'Pomocnik'),
(79, 6, 'Cezary', 'Mróz', 7, 'Pomocnik'),
(80, 6, 'Adrian', 'Witkowski', 9, 'Napastnik'),
(81, 6, 'Dominik', 'Ziółkowski', 11, 'Napastnik'),
(82, 6, 'Filip', 'Czerwiński', 12, 'Bramkarz (rezerwowy)'),
(83, 6, 'Sebastian', 'Bielak', 15, 'Pomocnik (rezerwowy)'),
(84, 6, 'Patryk', 'Kłos', 21, 'Napastnik (rezerwowy)'),

-- Team 7: Wicher Kamionka (pending, 11 podstawowych + 3 rezerwowych)
(85, 7, 'Konrad', 'Kowalczyk', 1, 'Bramkarz'),
(86, 7, 'Eryk', 'Zalewski', 2, 'Obrońca'),
(87, 7, 'Olaf', 'Grabowski', 3, 'Obrońca'),
(88, 7, 'Tobiasz', 'Bąk', 4, 'Obrońca'),
(89, 7, 'Błażej', 'Chmielewski', 5, 'Obrońca'),
(90, 7, 'Cezary', 'Szymański', 6, 'Pomocnik'),
(91, 7, 'Krystian', 'Jankowski', 8, 'Pomocnik'),
(92, 7, 'Jacek', 'Kołodziej', 10, 'Pomocnik'),
(93, 7, 'Przemysław', 'Szewczyk', 7, 'Pomocnik'),
(94, 7, 'Kacper', 'Dąbrowski', 9, 'Napastnik'),
(95, 7, 'Dariusz', 'Brzeziński', 11, 'Napastnik'),
(96, 7, 'Arkadiusz', 'Lis', 12, 'Bramkarz (rezerwowy)'),
(97, 7, 'Mariusz', 'Kubiak', 14, 'Obrońca (rezerwowy)'),
(98, 7, 'Radosław', 'Urban', 19, 'Napastnik (rezerwowy)'),

-- League 2: Koszykowka 3x3 (3 podstawowych + 1 rezerwowy)
(99, 8, 'Daniel', 'Jankowski', 23, 'Rozgrywający'),
(100, 8, 'Mikołaj', 'Chmielewski', 7, 'Skrzydłowy'),
(101, 8, 'Kamil', 'Sadowski', 34, 'Środkowy'),
(102, 8, 'Patryk', 'Górski', 10, 'Skrzydłowy (rezerwowy)'),

(103, 9, 'Błażej', 'Kowalczyk', 15, 'Rozgrywający'),
(104, 9, 'Dominik', 'Bąk', 32, 'Środkowy'),
(105, 9, 'Filip', 'Kalinowski', 5, 'Skrzydłowy'),
(106, 9, 'Oskar', 'Zięba', 11, 'Skrzydłowy (rezerwowy)'),

(107, 10, 'Olaf', 'Grabowski', 11, 'Rozgrywający'),
(108, 10, 'Adam', 'Cieślak', 24, 'Skrzydłowy'),
(109, 10, 'Jakub', 'Borowski', 44, 'Środkowy'),
(110, 10, 'Igor', 'Adamski', 8, 'Rozgrywający (rezerwowy)'),

(111, 11, 'Eryk', 'Zalewski', 21, 'Środkowy'),
(112, 11, 'Karol', 'Głowacki', 3, 'Rozgrywający'),
(113, 11, 'Mateusz', 'Malinowski', 14, 'Skrzydłowy'),
(114, 11, 'Łukasz', 'Kopeć', 9, 'Skrzydłowy (rezerwowy)'),

-- League 3: Siatkowka (6 podstawowych + 2 rezerwowych)
(115, 12, 'Tobiasz', 'Kołodziej', 5, 'Rozgrywający'),
(116, 12, 'Krystian', 'Szewczyk', 12, 'Atakujący'),
(117, 12, 'Damian', 'Sawicki', 4, 'Przyjmujący'),
(118, 12, 'Rafał', 'Stasiak', 7, 'Przyjmujący'),
(119, 12, 'Dawid', 'Sobczak', 9, 'Środkowy'),
(120, 12, 'Szymon', 'Krupa', 1, 'Libero'),
(121, 12, 'Bartosz', 'Chojnacki', 14, 'Przyjmujący (rezerwowy)'),
(122, 12, 'Maciej', 'Błaszczyk', 16, 'Środkowy (rezerwowy)'),

(123, 13, 'Jacek', 'Brzeziński', 4, 'Przyjmujący'),
(124, 13, 'Kacper', 'Wesołowski', 8, 'Rozgrywający'),
(125, 13, 'Sebastian', 'Mazurek', 11, 'Atakujący'),
(126, 13, 'Adrian', 'Klimek', 3, 'Przyjmujący'),
(127, 13, 'Hubert', 'Gajewski', 15, 'Środkowy'),
(128, 13, 'Konrad', 'Bielski', 2, 'Libero'),
(129, 13, 'Norbert', 'Czarnecki', 17, 'Przyjmujący (rezerwowy)'),
(130, 13, 'Cezary', 'Nowicki', 19, 'Środkowy (rezerwowy)'),

(131, 14, 'Przemysław', 'Lis', 8, 'Środkowy'),
(132, 14, 'Marek', 'Wysocki', 5, 'Rozgrywający'),
(133, 14, 'Robert', 'Makowski', 10, 'Atakujący'),
(134, 14, 'Paweł', 'Piątek', 6, 'Przyjmujący'),
(135, 14, 'Piotr', 'Laskowski', 13, 'Przyjmujący'),
(136, 14, 'Michał', 'Kowalewski', 1, 'Libero'),
(137, 14, 'Artur', 'Szulc', 18, 'Przyjmujący (rezerwowy)'),
(138, 14, 'Grzegorz', 'Kruk', 20, 'Środkowy (rezerwowy)'),

(139, 15, 'Dariusz', 'Kubiak', 14, 'Libero'),
(140, 15, 'Wojciech', 'Sowa', 6, 'Rozgrywający'),
(141, 15, 'Arkadiusz', 'Wilk', 9, 'Atakujący'),
(142, 15, 'Mariusz', 'Chmiel', 7, 'Przyjmujący'),
(143, 15, 'Radosław', 'Kuchta', 12, 'Przyjmujący'),
(144, 15, 'Julian', 'Mróz', 15, 'Środkowy'),
(145, 15, 'Krzysztof', 'Płachta', 3, 'Przyjmujący (rezerwowy)'),
(146, 15, 'Adam', 'Kłos', 17, 'Środkowy (rezerwowy)');

INSERT INTO matches (id, league_id, round_number, home_team_id, away_team_id, referee_id, match_date, venue, home_score, away_score, status, protocol_status, dispute_note, verified_by_home, verified_by_away) VALUES
(1, 1, 1, 1, 6, 4, '2026-10-03 17:00:00', 'Boisko Miejskie nr 1, Nowogród', 3, 1, 'finished', 'verified', NULL, 1, 1),
(2, 1, 1, 2, 5, 4, '2026-10-03 18:15:00', 'Boisko Miejskie nr 1, Nowogród', 2, 2, 'finished', 'verified', NULL, 1, 1),
(3, 1, 1, 3, 4, 6, '2026-10-03 19:30:00', 'Boisko Osiedlowe, Złotopole', 1, 0, 'finished', 'verified', NULL, 1, 1),

(4, 1, 2, 1, 5, 4, '2026-10-10 17:00:00', 'Boisko Miejskie nr 1, Nowogród', 2, 0, 'finished', 'verified', NULL, 1, 1),
(5, 1, 2, 6, 4, 6, '2026-10-10 18:15:00', 'Boisko Leśne, Dębowiec', 1, 3, 'finished', 'verified', NULL, 1, 1),
(6, 1, 2, 2, 3, 4, '2026-10-10 19:30:00', 'Boisko Osiedlowe, Staroleśna', 2, 1, 'finished', 'submitted', NULL, 1, 0),

(7, 1, 3, 1, 4, 4, '2026-10-17 17:00:00', 'Boisko Miejskie nr 1, Nowogród', 2, 2, 'finished', 'verified', NULL, 1, 1),
(8, 1, 3, 5, 3, 6, '2026-10-17 18:15:00', 'Boisko Gminne, Brzeziny', 1, 2, 'finished', 'disputed', 'Bramka z 42. minuty powinna być zapisana na konto Igora Rutkowskiego.', 1, 0),
(9, 1, 3, 6, 2, 6, '2026-10-17 19:30:00', 'Boisko Leśne, Dębowiec', 0, 2, 'finished', 'submitted', NULL, 0, 1),

(10, 1, 4, 1, 3, 4, '2026-12-12 17:00:00', 'Boisko Miejskie nr 1, Nowogród', NULL, NULL, 'scheduled', 'none', NULL, 0, 0),
(11, 1, 4, 4, 2, 6, '2026-12-12 18:15:00', 'Boisko Górskie, Srebrna Góra', NULL, NULL, 'scheduled', 'none', NULL, 0, 0),
(12, 1, 4, 5, 6, 4, '2026-12-12 19:30:00', 'Boisko Gminne, Brzeziny', NULL, NULL, 'scheduled', 'none', NULL, 0, 0),

(13, 1, 5, 1, 2, 4, '2026-12-19 17:00:00', 'Boisko Miejskie nr 1, Nowogród', NULL, NULL, 'scheduled', 'none', NULL, 0, 0),
(14, 1, 5, 3, 6, 6, '2026-12-19 18:15:00', 'Boisko Osiedlowe, Złotopole', NULL, NULL, 'scheduled', 'none', NULL, 0, 0),
(15, 1, 5, 4, 5, 4, '2026-12-19 19:30:00', 'Boisko Górskie, Srebrna Góra', NULL, NULL, 'scheduled', 'none', NULL, 0, 0),

(16, 3, 1, 12, 13, 6, '2026-07-04 16:00:00', 'Hala Sportowa, Staroleśna', 2, 0, 'finished', 'verified', NULL, 1, 1),
(17, 3, 1, 14, 15, 6, '2026-07-04 17:30:00', 'Hala Sportowa, Staroleśna', 2, 1, 'finished', 'verified', NULL, 1, 1),
(18, 3, 2, 12, 14, 6, '2026-07-11 16:00:00', 'Hala Sportowa, Staroleśna', 2, 1, 'finished', 'verified', NULL, 1, 1),
(19, 3, 2, 15, 13, 6, '2026-07-11 17:30:00', 'Hala Sportowa, Staroleśna', 0, 2, 'finished', 'verified', NULL, 1, 1),
(20, 3, 3, 12, 15, 6, '2026-07-18 16:00:00', 'Hala Sportowa, Staroleśna', 2, 0, 'finished', 'verified', NULL, 1, 1),
(21, 3, 3, 13, 14, 6, '2026-07-18 17:30:00', 'Hala Sportowa, Staroleśna', 2, 1, 'finished', 'verified', NULL, 1, 1);

INSERT INTO match_events (match_id, player_id, event_type, minute) VALUES
(1, 10, 'goal', 11),
(1, 6, 'assist', 11),
(1, 10, 'goal', 29),
(1, 11, 'goal', 52),
(1, 10, 'assist', 52),
(1, 80, 'goal', 38),
(1, 77, 'yellow_card', 47),

(2, 24, 'goal', 14),
(2, 21, 'assist', 14),
(2, 24, 'goal', 41),
(2, 66, 'goal', 22),
(2, 62, 'assist', 22),
(2, 67, 'goal', 56),

(3, 38, 'goal', 33),
(3, 34, 'assist', 33),
(3, 46, 'yellow_card', 49),

(4, 10, 'goal', 18),
(4, 8, 'assist', 18),
(4, 6, 'goal', 44),
(4, 60, 'yellow_card', 51),

(5, 80, 'goal', 9),
(5, 52, 'goal', 21),
(5, 48, 'assist', 21),
(5, 52, 'goal', 39),
(5, 53, 'goal', 54),

(6, 24, 'goal', 16),
(6, 21, 'goal', 48),
(6, 38, 'goal', 27),
(6, 32, 'red_card', 58),

(7, 10, 'goal', 12),
(7, 11, 'goal', 35),
(7, 52, 'goal', 24),
(7, 49, 'goal', 59),

(8, 66, 'goal', 42),
(8, 38, 'goal', 19),
(8, 39, 'goal', 50),

(9, 24, 'goal', 25),
(9, 21, 'goal', 46),
(9, 78, 'yellow_card', 53),

(16, 116, 'goal', 12),
(16, 115, 'assist', 12),
(16, 117, 'goal', 28),
(16, 115, 'assist', 28),
(16, 125, 'yellow_card', 34),
(17, 133, 'goal', 15),
(17, 132, 'assist', 15),
(17, 134, 'goal', 39),
(17, 141, 'goal', 26),
(17, 140, 'assist', 26),
(18, 116, 'goal', 14),
(18, 115, 'assist', 14),
(18, 118, 'goal', 41),
(18, 133, 'goal', 29),
(18, 132, 'assist', 29),
(19, 125, 'goal', 18),
(19, 124, 'assist', 18),
(19, 123, 'goal', 36),
(19, 124, 'assist', 36),
(19, 142, 'yellow_card', 40),
(20, 116, 'goal', 11),
(20, 115, 'assist', 11),
(20, 119, 'goal', 32),
(20, 117, 'assist', 32),
(21, 125, 'goal', 19),
(21, 124, 'assist', 19),
(21, 126, 'goal', 43),
(21, 133, 'goal', 27),
(21, 135, 'yellow_card', 45);

INSERT INTO league_referees (league_id, user_id, assigned_by) VALUES
(1, 4, 2),
(1, 6, 2),
(3, 6, 7);

INSERT INTO league_coaches (league_id, user_id, assigned_by) VALUES
(1, 3, 2),
(1, 9, 2),
(1, 5, 2),
(1, 10, 2),
(1, 8, 2),
(1, 11, 2),
(1, 12, 2),
(2, 3, 2),
(2, 5, 2),
(2, 8, 2),
(2, 9, 2),
(3, 3, 7),
(3, 5, 7),
(3, 8, 7),
(3, 10, 7);

INSERT INTO league_invitations (id, league_id, invited_user_id, invited_by, invite_role, status) VALUES
(1, 2, 10, 2, 'coach', 'pending'),
(2, 2, 4, 2, 'referee', 'pending');

INSERT INTO notifications (user_id, type, title, message, invitation_id, league_id, is_dismissed) VALUES
(10, 'league_invitation', 'Prośba o dołączenie jako trener', 'Organizator Marek Nowak zaprasza Cię do pełnienia roli trenera w lidze "Osiedlowa Liga Koszykówki 3x3 Złotopole".', 1, 2, 0),
(4, 'league_invitation', 'Prośba o dołączenie jako sędzia', 'Organizator Marek Nowak zaprasza Cię do pełnienia roli sędziego w lidze "Osiedlowa Liga Koszykówki 3x3 Złotopole".', 2, 2, 0);
