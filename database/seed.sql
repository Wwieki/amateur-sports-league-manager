USE amateur_league_db;

-- Default password for all demo accounts: password
INSERT INTO users (id, email, password_hash, full_name, role) VALUES
(1, 'admin@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jan Kowalski (Admin)', 'admin'),
(2, 'organizator@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Marek Nowak', 'organizer'),
(3, 'trener@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Tomasz Zieliński', 'coach'),
(4, 'sedzia@liga.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Piotr Wiśniewski', 'referee');

INSERT INTO leagues (id, organizer_id, name, discipline, season, points_win, points_draw, points_loss, status) VALUES
(1, 2, 'Amatorska Liga Sportowa Nowogród', 'Piłka nożna', 'Jesień 2026', 3, 1, 0, 'active');

INSERT INTO teams (id, league_id, coach_id, name, is_approved) VALUES
(1, 1, 3, 'Błękitni Nowogród', 1),
(2, 1, 3, 'Iskra Staroleśna', 1),
(3, 1, NULL, 'Grom Złotopole', 1),
(4, 1, NULL, 'Korona Srebrna Góra', 1);

-- Round 1 & 2 finished, Round 3 scheduled
INSERT INTO matches (id, league_id, round_number, home_team_id, away_team_id, referee_id, match_date, venue, home_score, away_score, status) VALUES
(1, 1, 1, 1, 2, 4, '2026-10-03 18:00:00', 'Boisko Miejskie nr 1, Nowogród', 3, 1, 'finished'),
(2, 1, 1, 3, 4, 4, '2026-10-03 19:15:00', 'Boisko Miejskie nr 1, Nowogród', 2, 2, 'finished'),
(3, 1, 2, 1, 3, 4, '2026-10-10 18:00:00', 'Boisko Osiedlowe, Staroleśna', 2, 0, 'finished'),
(4, 1, 2, 4, 2, 4, '2026-10-10 19:15:00', 'Boisko Osiedlowe, Staroleśna', 1, 2, 'finished'),
(5, 1, 3, 1, 4, 4, '2026-11-28 18:00:00', 'Boisko Miejskie nr 1, Nowogród', NULL, NULL, 'scheduled'),
(6, 1, 3, 2, 3, 4, '2026-11-28 19:15:00', 'Boisko Miejskie nr 1, Nowogród', NULL, NULL, 'scheduled');
