<?php

declare(strict_types=1);

class MatchController
{
    private LeagueRepository $leagueRepository;
    private MatchRepository $matchRepository;
    private PlayerRepository $playerRepository;
    private LeagueRefereeRepository $leagueRefereeRepository;
    private AuthService $authService;

    public function __construct(
        LeagueRepository $leagueRepository,
        MatchRepository $matchRepository,
        PlayerRepository $playerRepository,
        LeagueRefereeRepository $leagueRefereeRepository,
        AuthService $authService
    ) {
        $this->leagueRepository = $leagueRepository;
        $this->matchRepository = $matchRepository;
        $this->playerRepository = $playerRepository;
        $this->leagueRefereeRepository = $leagueRefereeRepository;
        $this->authService = $authService;
    }

    /**
     * @return array<string, mixed>
     */
    public function getProtocolPageData(?int $selectedLeagueId, ?int $selectedMatchId): array
    {
        $currentUser = $this->authService->getCurrentUser();
        if ($currentUser === null) {
            return [
                'leagues' => [],
                'activeLeague' => null,
                'matches' => [],
                'activeMatch' => null,
                'matchPlayers' => [],
                'matchEvents' => [],
                'isLeagueOrganizer' => false,
                'isLeagueReferee' => false,
                'canEditProtocol' => false,
                'isCoachForMatch' => false,
            ];
        }

        $leagues = $currentUser->isAdmin()
            ? $this->leagueRepository->findAll()
            : $this->leagueRepository->findLeaguesForProtocolUser($currentUser->id);

        $activeLeague = null;
        if ($selectedLeagueId !== null) {
            foreach ($leagues as $l) {
                if ($l->id === $selectedLeagueId) {
                    $activeLeague = $l;
                    break;
                }
            }
        }
        if ($activeLeague === null && count($leagues) > 0) {
            $activeLeague = $leagues[0];
        }

        $matches = [];
        $activeMatch = null;
        $matchPlayers = [];
        $matchEvents = [];
        $isLeagueOrganizer = false;
        $isLeagueReferee = false;
        $canEditProtocol = false;
        $isCoachForMatch = false;

        if ($activeLeague !== null) {
            $isLeagueOrganizer = $currentUser->isAdmin() || $activeLeague->organizerId === $currentUser->id;
            $isLeagueReferee = $this->leagueRefereeRepository->isRefereeForLeague($activeLeague->id, $currentUser->id);

            $allMatches = $this->matchRepository->findByLeagueId($activeLeague->id);

            if ($isLeagueOrganizer) {
                $matches = $allMatches;
            } elseif ($isLeagueReferee) {
                foreach ($allMatches as $m) {
                    $isAssignedToMatch = $m->refereeId === null || $m->refereeId === $currentUser->id;
                    $isCoachInMatch = $m->homeCoachId === $currentUser->id || $m->awayCoachId === $currentUser->id;
                    if ($isAssignedToMatch || $isCoachInMatch) {
                        $matches[] = $m;
                    }
                }
            } else {
                foreach ($allMatches as $m) {
                    if ($m->homeCoachId === $currentUser->id || $m->awayCoachId === $currentUser->id) {
                        $matches[] = $m;
                    }
                }
            }

            if ($selectedMatchId !== null) {
                foreach ($matches as $m) {
                    if ($m->id === $selectedMatchId) {
                        $activeMatch = $m;
                        break;
                    }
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

                $isRefereeForMatch = $isLeagueReferee
                    && ($activeMatch->refereeId === null || $activeMatch->refereeId === $currentUser->id);
                $canEditProtocol = $isLeagueOrganizer || $isRefereeForMatch;
                $isCoachForMatch = $activeMatch->homeCoachId === $currentUser->id
                    || $activeMatch->awayCoachId === $currentUser->id;
            }
        }

        return [
            'leagues' => $leagues,
            'activeLeague' => $activeLeague,
            'matches' => $matches,
            'activeMatch' => $activeMatch,
            'matchPlayers' => $matchPlayers,
            'matchEvents' => $matchEvents,
            'isLeagueOrganizer' => $isLeagueOrganizer,
            'isLeagueReferee' => $isLeagueReferee,
            'canEditProtocol' => $canEditProtocol,
            'isCoachForMatch' => $isCoachForMatch,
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

        $league = $this->leagueRepository->findById($match->leagueId);
        if ($league === null) {
            $_SESSION['flash_error'] = 'Liga dla tego spotkania nie istnieje.';
            header('Location: index.php?page=protocol');
            exit;
        }

        $isLeagueOrganizer = $currentUser->isAdmin() || $league->organizerId === $currentUser->id;
        $isLeagueReferee = $this->leagueRefereeRepository->isRefereeForLeague($league->id, $currentUser->id);
        $isAssignedReferee = $isLeagueReferee && ($match->refereeId === null || $match->refereeId === $currentUser->id);

        if (in_array($action, ['save_score', 'add_event', 'delete_event', 'resolve_dispute'], true)) {
            if (!$isLeagueOrganizer && !$isAssignedReferee) {
                $_SESSION['flash_error'] = 'Brak uprawnień do edycji tego protokołu meczowego.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }
        }

        if ($action === 'save_score') {
            $homeScore = (int) ($_POST['home_score'] ?? 0);
            $awayScore = (int) ($_POST['away_score'] ?? 0);

            if ($homeScore < 0 || $awayScore < 0) {
                $_SESSION['flash_error'] = 'Wynik meczu nie może być ujemny.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            $refereeToSave = ($isLeagueReferee && !$isLeagueOrganizer) ? $currentUser->id : $match->refereeId;
            $this->matchRepository->updateScore($matchId, $homeScore, $awayScore, $refereeToSave);
            $_SESSION['flash_success'] = 'Zatwierdzono wynik meczu. Tabela ligowa została zaktualizowana.';
            header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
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
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            $player = $this->playerRepository->findById($playerId);
            if ($player === null || !in_array($player->teamId, [$match->homeTeamId, $match->awayTeamId], true)) {
                $_SESSION['flash_error'] = 'Wybrany zawodnik nie należy do drużyn grających w tym meczu.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            if ($minute !== null && ($minute < 1 || $minute > 130)) {
                $_SESSION['flash_error'] = 'Minuta zdarzenia musi być w zakresie od 1 do 130.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            $this->matchRepository->addEvent($matchId, $playerId, $eventType, $minute);
            $_SESSION['flash_success'] = 'Dodano zdarzenie do protokołu meczowego.';
            header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
            exit;
        }

        if ($action === 'delete_event') {
            $eventId = (int) ($_POST['event_id'] ?? 0);
            $event = $eventId > 0 ? $this->matchRepository->findEventById($eventId) : null;
            if ($event !== null && $event->matchId === $matchId) {
                $this->matchRepository->deleteEvent($eventId);
                $_SESSION['flash_success'] = 'Usunięto zdarzenie z protokołu.';
            }
            header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
            exit;
        }

        if ($action === 'resolve_dispute') {
            if (!$isLeagueOrganizer) {
                $_SESSION['flash_error'] = 'Tylko Organizator tej ligi lub Administrator może rozstrzygnąć spór.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            $this->matchRepository->resolveDispute($matchId);
            $_SESSION['flash_success'] = 'Spór został rozstrzygnięty, a protokół oznaczono jako zatwierdzony.';
            header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
            exit;
        }

        if ($action === 'verify_protocol' || $action === 'dispute_protocol') {
            $isHomeCoach = $match->homeCoachId === $currentUser->id;
            $isAwayCoach = $match->awayCoachId === $currentUser->id;

            if (!$isLeagueOrganizer && !$isHomeCoach && !$isAwayCoach) {
                $_SESSION['flash_error'] = 'Tylko opiekun jednej z drużyn biorących udział w meczu może zweryfikować protokół.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            if ($match->status !== 'finished') {
                $_SESSION['flash_error'] = 'Protokół można zweryfikować dopiero po wpisaniu wyniku przez sędziego.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            if ($action === 'verify_protocol') {
                $side = $isAwayCoach && !$isHomeCoach ? 'away' : 'home';
                $this->matchRepository->verifyProtocolByCoach($matchId, $side);
                $_SESSION['flash_success'] = 'Protokół meczowy został potwierdzony.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            if ($action === 'dispute_protocol') {
                $note = trim((string) ($_POST['dispute_note'] ?? ''));
                if ($note === '') {
                    $_SESSION['flash_error'] = 'Podaj uzasadnienie zgłoszenia sporu do protokołu.';
                    header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                    exit;
                }

                $this->matchRepository->disputeProtocol($matchId, $note);
                $_SESSION['flash_success'] = 'Zgłoszono zastrzeżenie do protokołu. Organizator rozpatrzy sprawę.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }
        }
    }
}
