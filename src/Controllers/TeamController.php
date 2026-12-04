<?php

declare(strict_types=1);

class TeamController
{
    private LeagueRepository $leagueRepository;
    private TeamRepository $teamRepository;
    private PlayerRepository $playerRepository;
    private AuthService $authService;

    public function __construct(
        LeagueRepository $leagueRepository,
        TeamRepository $teamRepository,
        PlayerRepository $playerRepository,
        AuthService $authService
    ) {
        $this->leagueRepository = $leagueRepository;
        $this->teamRepository = $teamRepository;
        $this->playerRepository = $playerRepository;
        $this->authService = $authService;
    }

    /**
     * @return array<string, mixed>
     */
    public function getTeamsPageData(?int $selectedLeagueId, ?int $editPlayerId = null): array
    {
        $leagues = $this->leagueRepository->findAll();
        $activeLeague = null;

        if ($selectedLeagueId !== null) {
            $activeLeague = $this->leagueRepository->findById($selectedLeagueId);
        }
        if ($activeLeague === null && count($leagues) > 0) {
            $activeLeague = $leagues[0];
        }

        $currentUser = $this->authService->getCurrentUser();
        $isOrganizerOrAdmin = $currentUser !== null && in_array($currentUser->role, ['admin', 'organizer'], true);

        $teamsWithPlayers = [];
        $manageableTeams = [];

        if ($activeLeague !== null) {
            $teams = $this->teamRepository->findByLeagueId($activeLeague->id, false);
            foreach ($teams as $team) {
                $isOwner = $currentUser !== null && $team->coachId === $currentUser->id;
                if (!$team->isApproved && !$isOrganizerOrAdmin && !$isOwner) {
                    continue;
                }

                $players = $this->playerRepository->findByTeamId($team->id);
                $teamsWithPlayers[] = [
                    'team' => $team,
                    'players' => $players,
                    'canManage' => $isOrganizerOrAdmin || $isOwner,
                ];

                if ($isOrganizerOrAdmin || $isOwner) {
                    $manageableTeams[] = $team;
                }
            }
        }

        $editPlayer = $editPlayerId !== null ? $this->playerRepository->findById($editPlayerId) : null;

        return [
            'leagues' => $leagues,
            'activeLeague' => $activeLeague,
            'teamsWithPlayers' => $teamsWithPlayers,
            'manageableTeams' => $manageableTeams,
            'editPlayer' => $editPlayer,
        ];
    }

    public function handleTeamAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null || !in_array($currentUser->role, ['admin', 'organizer', 'coach'], true)) {
            $_SESSION['flash_error'] = 'Brak uprawnień. Zaloguj się jako Trener Drużyny, Organizator lub Administrator.';
            header('Location: index.php?page=teams');
            exit;
        }

        $action = $_POST['team_action'] ?? '';
        $leagueId = (int) ($_POST['league_id'] ?? 0);
        $isOrganizerOrAdmin = in_array($currentUser->role, ['admin', 'organizer'], true);

        if ($action === 'create_team') {
            $name = trim((string) ($_POST['team_name'] ?? ''));
            if ($leagueId <= 0 || $name === '') {
                $_SESSION['flash_error'] = 'Wybierz ligę i podaj nazwę drużyny.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $autoApprove = $isOrganizerOrAdmin;
            $this->teamRepository->create($leagueId, $currentUser->id, $name, $autoApprove);

            $_SESSION['flash_success'] = $autoApprove
                ? 'Dodano i zatwierdzono drużynę "' . $name . '".'
                : 'Zgłoszono drużynę "' . $name . '". Oczekuje na zatwierdzenie przez Organizatora Ligi.';
            header('Location: index.php?page=teams&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'update_team') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            $name = trim((string) ($_POST['team_name'] ?? ''));
            $team = $teamId > 0 ? $this->teamRepository->findById($teamId) : null;

            if ($team === null || $name === '') {
                $_SESSION['flash_error'] = 'Podaj poprawną nazwę drużyny.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            if (!$isOrganizerOrAdmin && $team->coachId !== $currentUser->id) {
                $_SESSION['flash_error'] = 'Możesz edytować wyłącznie własną drużynę.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $this->teamRepository->updateName($team->id, $name);
            $_SESSION['flash_success'] = 'Zaktualizowano nazwę drużyny.';
            header('Location: index.php?page=teams&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'delete_team') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            $team = $teamId > 0 ? $this->teamRepository->findById($teamId) : null;

            if ($team === null) {
                $_SESSION['flash_error'] = 'Drużyna nie istnieje.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            if (!$isOrganizerOrAdmin && $team->coachId !== $currentUser->id) {
                $_SESSION['flash_error'] = 'Możesz usunąć wyłącznie własną drużynę.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $this->teamRepository->delete($team->id);
            $_SESSION['flash_success'] = 'Usunięto drużynę z rozgrywek.';
            header('Location: index.php?page=teams&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'add_player') {
            $teamId = (int) ($_POST['team_id'] ?? 0);
            $firstName = trim((string) ($_POST['first_name'] ?? ''));
            $lastName = trim((string) ($_POST['last_name'] ?? ''));
            $jerseyRaw = trim((string) ($_POST['jersey_number'] ?? ''));
            $position = trim((string) ($_POST['position'] ?? ''));

            $team = $teamId > 0 ? $this->teamRepository->findById($teamId) : null;
            if ($team === null || $firstName === '' || $lastName === '') {
                $_SESSION['flash_error'] = 'Wybierz drużynę oraz podaj imię i nazwisko zawodnika.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            if (!$isOrganizerOrAdmin && $team->coachId !== $currentUser->id) {
                $_SESSION['flash_error'] = 'Możesz dodawać zawodników wyłącznie do własnej drużyny.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $jerseyNumber = $jerseyRaw !== '' ? (int) $jerseyRaw : null;
            $this->playerRepository->create(
                $teamId,
                $firstName,
                $lastName,
                $jerseyNumber,
                $position !== '' ? $position : null
            );

            $_SESSION['flash_success'] = 'Dodano zawodnika ' . $firstName . ' ' . $lastName . ' do kadry.';
            header('Location: index.php?page=teams&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'update_player') {
            $playerId = (int) ($_POST['player_id'] ?? 0);
            $firstName = trim((string) ($_POST['first_name'] ?? ''));
            $lastName = trim((string) ($_POST['last_name'] ?? ''));
            $jerseyRaw = trim((string) ($_POST['jersey_number'] ?? ''));
            $position = trim((string) ($_POST['position'] ?? ''));

            $player = $playerId > 0 ? $this->playerRepository->findById($playerId) : null;
            $team = $player !== null ? $this->teamRepository->findById($player->teamId) : null;

            if ($player === null || $team === null || $firstName === '' || $lastName === '') {
                $_SESSION['flash_error'] = 'Nieprawidłowe dane zawodnika.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            if (!$isOrganizerOrAdmin && $team->coachId !== $currentUser->id) {
                $_SESSION['flash_error'] = 'Możesz edytować zawodników wyłącznie we własnej drużynie.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $jerseyNumber = $jerseyRaw !== '' ? (int) $jerseyRaw : null;
            $this->playerRepository->update(
                $player->id,
                $firstName,
                $lastName,
                $jerseyNumber,
                $position !== '' ? $position : null
            );

            $_SESSION['flash_success'] = 'Zaktualizowano dane zawodnika.';
            header('Location: index.php?page=teams&league_id=' . $leagueId);
            exit;
        }

        if ($action === 'delete_player') {
            $playerId = (int) ($_POST['player_id'] ?? 0);
            $player = $playerId > 0 ? $this->playerRepository->findById($playerId) : null;
            $team = $player !== null ? $this->teamRepository->findById($player->teamId) : null;

            if ($player === null || $team === null) {
                $_SESSION['flash_error'] = 'Zawodnik nie istnieje.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            if (!$isOrganizerOrAdmin && $team->coachId !== $currentUser->id) {
                $_SESSION['flash_error'] = 'Możesz usuwać zawodników wyłącznie z własnej drużyny.';
                header('Location: index.php?page=teams&league_id=' . $leagueId);
                exit;
            }

            $this->playerRepository->delete($player->id);
            $_SESSION['flash_success'] = 'Usunięto zawodnika z kadry.';
            header('Location: index.php?page=teams&league_id=' . $leagueId);
            exit;
        }
    }
}
