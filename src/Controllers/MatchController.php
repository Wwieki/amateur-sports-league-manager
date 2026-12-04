<?php

declare(strict_types=1);

class MatchController
{
    private LeagueRepository $leagueRepository;
    private MatchRepository $matchRepository;
    private PlayerRepository $playerRepository;
    private AuthService $authService;

    public function __construct(
        LeagueRepository $leagueRepository,
        MatchRepository $matchRepository,
        PlayerRepository $playerRepository,
        AuthService $authService
    ) {
        $this->leagueRepository = $leagueRepository;
        $this->matchRepository = $matchRepository;
        $this->playerRepository = $playerRepository;
        $this->authService = $authService;
    }

    /**
     * @return array<string, mixed>
     */
    public function getProtocolPageData(?int $selectedLeagueId, ?int $selectedMatchId): array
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
        $matches = [];
        $activeMatch = null;
        $matchPlayers = [];
        $matchEvents = [];

        if ($activeLeague !== null) {
            $allMatches = $this->matchRepository->findByLeagueId($activeLeague->id);

            if ($currentUser !== null && $currentUser->role === 'coach') {
                foreach ($allMatches as $m) {
                    if ($m->homeCoachId === $currentUser->id || $m->awayCoachId === $currentUser->id) {
                        $matches[] = $m;
                    }
                }
            } else {
                $matches = $allMatches;
            }

            if ($selectedMatchId !== null) {
                $candidate = $this->matchRepository->findById($selectedMatchId);
                if ($candidate !== null && $candidate->leagueId === $activeLeague->id) {
                    $activeMatch = $candidate;
                }
            }

            if ($activeMatch === null) {
                foreach ($matches as $m) {
                    if ($m->status === 'scheduled' || $m->protocolStatus === 'submitted' || $m->protocolStatus === 'disputed') {
                        $activeMatch = $m;
                        break;
                    }
                }
            }
            if ($activeMatch === null && count($matches) > 0) {
                $activeMatch = $matches[0];
            }

            if ($activeMatch !== null) {
                $matchPlayers = [
                    'home' => $this->playerRepository->findByTeamId($activeMatch->homeTeamId),
                    'away' => $this->playerRepository->findByTeamId($activeMatch->awayTeamId),
                ];
                $matchEvents = $this->matchRepository->getEventsByMatchId($activeMatch->id);
            }
        }

        return [
            'leagues' => $leagues,
            'activeLeague' => $activeLeague,
            'matches' => $matches,
            'activeMatch' => $activeMatch,
            'matchPlayers' => $matchPlayers,
            'matchEvents' => $matchEvents,
        ];
    }

    public function handleProtocolAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null) {
            $_SESSION['flash_error'] = 'Zaloguj się, aby wykonywać akcje w protokole meczowym.';
            header('Location: index.php?page=login');
            exit;
        }

        $action = $_POST['protocol_action'] ?? '';
        $leagueId = (int) ($_POST['league_id'] ?? 0);
        $matchId = (int) ($_POST['match_id'] ?? 0);
        $match = $matchId > 0 ? $this->matchRepository->findById($matchId) : null;

        if ($match === null) {
            $_SESSION['flash_error'] = 'Wybrane spotkanie nie istnieje.';
            header('Location: index.php?page=protocol&league_id=' . $leagueId);
            exit;
        }

        $isOrganizerOrAdmin = in_array($currentUser->role, ['admin', 'organizer'], true);
        $isAssignedReferee = $currentUser->role === 'referee' && ($match->refereeId === null || $match->refereeId === $currentUser->id);

        if (in_array($action, ['save_score', 'add_event', 'delete_event', 'resolve_dispute'], true)) {
            if (!$isOrganizerOrAdmin && !$isAssignedReferee) {
                $_SESSION['flash_error'] = 'Brak uprawnień do edycji tego protokołu meczowego.';
                header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
                exit;
            }
        }

        if ($action === 'save_score') {
            $homeScore = (int) ($_POST['home_score'] ?? 0);
            $awayScore = (int) ($_POST['away_score'] ?? 0);

            if ($homeScore < 0 || $awayScore < 0) {
                $_SESSION['flash_error'] = 'Wynik meczu nie może być ujemny.';
                header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
                exit;
            }

            $refereeToSave = $currentUser->role === 'referee' ? $currentUser->id : $match->refereeId;
            $this->matchRepository->updateScore($matchId, $homeScore, $awayScore, $refereeToSave);
            $_SESSION['flash_success'] = 'Zatwierdzono wynik meczu. Tabela ligowa została zaktualizowana.';
            header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
            exit;
        }

        if ($action === 'add_event') {
            $playerId = (int) ($_POST['player_id'] ?? 0);
            $eventType = (string) ($_POST['event_type'] ?? 'goal');
            $minuteRaw = trim((string) ($_POST['minute'] ?? ''));
            $minute = $minuteRaw !== '' ? (int) $minuteRaw : null;

            $allowedTypes = ['goal', 'assist', 'yellow_card', 'red_card'];
            if ($playerId <= 0 || !in_array($eventType, $allowedTypes, true)) {
                $_SESSION['flash_error'] = 'Wybierz zawodnika i typ zdarzenia.';
                header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
                exit;
            }

            $this->matchRepository->addEvent($matchId, $playerId, $eventType, $minute);
            $_SESSION['flash_success'] = 'Dodano zdarzenie do protokołu meczowego.';
            header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
            exit;
        }

        if ($action === 'delete_event') {
            $eventId = (int) ($_POST['event_id'] ?? 0);
            $event = $eventId > 0 ? $this->matchRepository->findEventById($eventId) : null;
            if ($event !== null && $event->matchId === $matchId) {
                $this->matchRepository->deleteEvent($eventId);
                $_SESSION['flash_success'] = 'Usunięto zdarzenie z protokołu.';
            }
            header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
            exit;
        }

        if ($action === 'resolve_dispute') {
            if (!$isOrganizerOrAdmin) {
                $_SESSION['flash_error'] = 'Tylko Organizator Ligi lub Administrator może rozstrzygnąć spór.';
                header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
                exit;
            }

            $this->matchRepository->resolveDispute($matchId);
            $_SESSION['flash_success'] = 'Spór został rozstrzygnięty, a protokół oznaczono jako zatwierdzony.';
            header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
            exit;
        }

        if ($action === 'verify_protocol' || $action === 'dispute_protocol') {
            $isHomeCoach = $match->homeCoachId === $currentUser->id;
            $isAwayCoach = $match->awayCoachId === $currentUser->id;

            if (!$isOrganizerOrAdmin && !$isHomeCoach && !$isAwayCoach) {
                $_SESSION['flash_error'] = 'Tylko trener jednej z drużyn biorących udział w meczu może zweryfikować protokół.';
                header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
                exit;
            }

            if ($match->status !== 'finished') {
                $_SESSION['flash_error'] = 'Protokół można zweryfikować dopiero po wpisaniu wyniku przez sędziego.';
                header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
                exit;
            }

            if ($action === 'verify_protocol') {
                $side = $isAwayCoach && !$isHomeCoach ? 'away' : 'home';
                $this->matchRepository->verifyProtocolByCoach($matchId, $side);
                $_SESSION['flash_success'] = 'Protokół meczowy został potwierdzony.';
                header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
                exit;
            }

            if ($action === 'dispute_protocol') {
                $note = trim((string) ($_POST['dispute_note'] ?? ''));
                if ($note === '') {
                    $_SESSION['flash_error'] = 'Podaj uzasadnienie zgłoszenia sporu do protokołu.';
                    header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
                    exit;
                }

                $this->matchRepository->disputeProtocol($matchId, $note);
                $_SESSION['flash_success'] = 'Zgłoszono zastrzeżenie do protokołu. Organizator Ligi rozpatrzy sprawę.';
                header('Location: index.php?page=protocol&league_id=' . $leagueId . '&match_id=' . $matchId);
                exit;
            }
        }
    }
}
