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
    public function getProtocolPageData(?int $selectedLeagueId, ?int $selectedMatchId, ?int $editEventId = null): array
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
                'editEvent' => null,
                'goalCounts' => ['home' => 0, 'away' => 0],
                'isLeagueOrganizer' => false,
                'isLeagueReferee' => false,
                'canEditProtocol' => false,
                'isCoachForMatch' => false,
                'refereeSections' => null,
                'coachSections' => null,
                'coachMatchState' => [
                    'isHomeCoach' => false,
                    'isAwayCoach' => false,
                    'hasCurrentCoachVerified' => false,
                    'hasOtherCoachVerified' => false,
                ],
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
        $editEvent = null;
        $goalCounts = ['home' => 0, 'away' => 0];
        $isLeagueOrganizer = false;
        $isLeagueReferee = false;
        $canEditProtocol = false;
        $isCoachForMatch = false;
        $refereeSections = null;
        $coachSections = null;
        $coachMatchState = [
            'isHomeCoach' => false,
            'isAwayCoach' => false,
            'hasCurrentCoachVerified' => false,
            'hasOtherCoachVerified' => false,
        ];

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

            if ($isLeagueOrganizer || $isLeagueReferee) {
                $refereeSections = [
                    'pending_fill' => [],
                    'waiting_coaches' => [],
                    'disputed' => [],
                    'verified' => [],
                ];
                foreach ($matches as $m) {
                    $isRefForThis = $isLeagueOrganizer || $m->refereeId === null || $m->refereeId === $currentUser->id;
                    if (!$isRefForThis) {
                        continue;
                    }
                    if ($m->protocolStatus === 'disputed') {
                        $refereeSections['disputed'][] = $m;
                    } elseif ($m->status === 'finished' && $m->protocolStatus === 'verified') {
                        $refereeSections['verified'][] = $m;
                    } elseif ($m->status === 'finished' && $m->protocolStatus === 'submitted') {
                        $refereeSections['waiting_coaches'][] = $m;
                    } else {
                        $refereeSections['pending_fill'][] = $m;
                    }
                }
            }

            $coachedList = [];
            foreach ($matches as $m) {
                if ($m->homeCoachId === $currentUser->id || $m->awayCoachId === $currentUser->id) {
                    $coachedList[] = $m;
                }
            }
            if (count($coachedList) > 0) {
                $coachSections = [
                    'referee_filling' => [],
                    'to_approve' => [],
                    'waiting_other_coach' => [],
                    'disputed' => [],
                    'verified' => [],
                ];
                foreach ($coachedList as $m) {
                    $isHome = $m->homeCoachId === $currentUser->id;
                    $isAway = $m->awayCoachId === $currentUser->id;
                    $currentVerified = ($isHome && $m->verifiedByHome) || ($isAway && $m->verifiedByAway);
                    $otherVerified = ($isHome && $m->verifiedByAway) || ($isAway && $m->verifiedByHome);

                    if ($m->protocolStatus === 'disputed') {
                        $coachSections['disputed'][] = $m;
                    } elseif ($m->status === 'finished' && $m->protocolStatus === 'verified') {
                        $coachSections['verified'][] = $m;
                    } elseif ($m->status === 'finished' && $m->protocolStatus === 'submitted') {
                        if ($currentVerified && !$otherVerified) {
                            $coachSections['waiting_other_coach'][] = $m;
                        } elseif ($currentVerified && $otherVerified) {
                            $coachSections['verified'][] = $m;
                        } else {
                            $coachSections['to_approve'][] = $m;
                        }
                    } else {
                        $coachSections['referee_filling'][] = $m;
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

            if ($activeMatch === null && !$isLeagueOrganizer && !$isLeagueReferee && $coachSections !== null) {
                if (count($coachSections['to_approve']) > 0) {
                    $activeMatch = $coachSections['to_approve'][0];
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
                $goalCounts = $this->matchRepository->getGoalCountsByMatchId(
                    $activeMatch->id,
                    $activeMatch->homeTeamId,
                    $activeMatch->awayTeamId
                );

                $isRefereeForMatch = $isLeagueReferee
                    && ($activeMatch->refereeId === null || $activeMatch->refereeId === $currentUser->id);
                $canEditProtocol = $isLeagueOrganizer || $isRefereeForMatch;
                $isHomeCoach = $activeMatch->homeCoachId === $currentUser->id;
                $isAwayCoach = $activeMatch->awayCoachId === $currentUser->id;
                $isCoachForMatch = $isHomeCoach || $isAwayCoach;

                $hasCurrentCoachVerified = ($isHomeCoach && $activeMatch->verifiedByHome)
                    || ($isAwayCoach && $activeMatch->verifiedByAway);
                $hasOtherCoachVerified = ($isHomeCoach && $activeMatch->verifiedByAway)
                    || ($isAwayCoach && $activeMatch->verifiedByHome);

                $coachMatchState = [
                    'isHomeCoach' => $isHomeCoach,
                    'isAwayCoach' => $isAwayCoach,
                    'hasCurrentCoachVerified' => $hasCurrentCoachVerified,
                    'hasOtherCoachVerified' => $hasOtherCoachVerified,
                ];

                if ($canEditProtocol && $editEventId !== null && $editEventId > 0) {
                    foreach ($matchEvents as $ev) {
                        if ($ev->id === $editEventId) {
                            $editEvent = $ev;
                            break;
                        }
                    }
                }
            }
        }

        return [
            'leagues' => $leagues,
            'activeLeague' => $activeLeague,
            'matches' => $matches,
            'activeMatch' => $activeMatch,
            'matchPlayers' => $matchPlayers,
            'matchEvents' => $matchEvents,
            'editEvent' => $editEvent,
            'goalCounts' => $goalCounts,
            'isLeagueOrganizer' => $isLeagueOrganizer,
            'isLeagueReferee' => $isLeagueReferee,
            'canEditProtocol' => $canEditProtocol,
            'isCoachForMatch' => $isCoachForMatch,
            'refereeSections' => $refereeSections,
            'coachSections' => $coachSections,
            'coachMatchState' => $coachMatchState,
        ];
    }

    public function validateScoreAgainstGoals(MatchGame $match, int $homeScore, int $awayScore): ?string
    {
        if ($homeScore < 0 || $awayScore < 0) {
            return 'Wynik meczu nie może być ujemny.';
        }

        $goalCounts = $this->matchRepository->getGoalCountsByMatchId(
            $match->id,
            $match->homeTeamId,
            $match->awayTeamId
        );
        $homeGoals = $goalCounts['home'];
        $awayGoals = $goalCounts['away'];

        $mismatches = [];
        $homeName = $match->homeTeamName ?? 'Gospodarz';
        $awayName = $match->awayTeamName ?? 'Gość';

        if ($homeScore !== $homeGoals) {
            $mismatches[] = $homeName . ' (wpisany wynik: ' . $homeScore . ', bramki w protokole: ' . $homeGoals . ')';
        }
        if ($awayScore !== $awayGoals) {
            $mismatches[] = $awayName . ' (wpisany wynik: ' . $awayScore . ', bramki w protokole: ' . $awayGoals . ')';
        }

        if (count($mismatches) > 0) {
            return 'Nie można zaakceptować wyniku - liczba bramek nie zgadza się ze zdarzeniami "Bramka" w protokole dla: '
                . implode('; ', $mismatches)
                . '. Dodaj lub usuń zdarzenia "Bramka" albo popraw wynik.';
        }

        return null;
    }

    /**
     * @return array{playerId: int, eventType: string, minute: ?int, error: ?string}
     */
    private function validateEventInput(MatchGame $match): array
    {
        $playerId = (int) ($_POST['player_id'] ?? 0);
        $eventType = (string) ($_POST['event_type'] ?? 'goal');
        $minuteRaw = trim((string) ($_POST['minute'] ?? ''));
        $minute = $minuteRaw !== '' ? (int) $minuteRaw : null;

        $allowedTypes = ['goal', 'assist', 'yellow_card', 'red_card'];
        if ($playerId <= 0 || !in_array($eventType, $allowedTypes, true)) {
            return ['playerId' => 0, 'eventType' => $eventType, 'minute' => $minute, 'error' => 'Wybierz zawodnika i typ zdarzenia.'];
        }

        $player = $this->playerRepository->findById($playerId);
        if ($player === null || !in_array($player->teamId, [$match->homeTeamId, $match->awayTeamId], true)) {
            return ['playerId' => 0, 'eventType' => $eventType, 'minute' => $minute, 'error' => 'Wybrany zawodnik nie należy do drużyn grających w tym meczu.'];
        }

        if ($minute !== null && ($minute < 1 || $minute > 130)) {
            return ['playerId' => $playerId, 'eventType' => $eventType, 'minute' => $minute, 'error' => 'Minuta zdarzenia musi być w zakresie od 1 do 130.'];
        }

        return ['playerId' => $playerId, 'eventType' => $eventType, 'minute' => $minute, 'error' => null];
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
        $editorRole = $currentUser->isAdmin() ? 'admin' : ($league->organizerId === $currentUser->id ? 'organizer' : 'referee');

        if (in_array($action, ['save_score', 'add_event', 'update_event', 'delete_event', 'resolve_dispute'], true)) {
            if (!$isLeagueOrganizer && !$isAssignedReferee) {
                $_SESSION['flash_error'] = 'Brak uprawnień do edycji tego protokołu meczowego.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }
        }

        if ($action === 'save_score') {
            $homeRaw = trim((string) ($_POST['home_score'] ?? ''));
            $awayRaw = trim((string) ($_POST['away_score'] ?? ''));

            if ($homeRaw === '' || $awayRaw === '' || !preg_match('/^-?\d+$/', $homeRaw) || !preg_match('/^-?\d+$/', $awayRaw)) {
                $_SESSION['flash_error'] = 'Wynik meczu musi być liczbą całkowitą nieujemną.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            $homeScore = (int) $homeRaw;
            $awayScore = (int) $awayRaw;

            $validationError = $this->validateScoreAgainstGoals($match, $homeScore, $awayScore);
            if ($validationError !== null) {
                $_SESSION['flash_error'] = $validationError;
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            $refereeToSave = ($isLeagueReferee && !$isLeagueOrganizer) ? $currentUser->id : $match->refereeId;
            $this->matchRepository->updateScore($matchId, $homeScore, $awayScore, $refereeToSave);
            $this->matchRepository->recordProtocolEdit($matchId, $currentUser->id, $editorRole, false);
            $_SESSION['flash_success'] = 'Zatwierdzono protokół meczu. Trafił on do sekcji "Oczekujące na zatwierdzenie przez trenerów" - tabela ligowa zostanie przeliczona po potwierdzeniu przez obu trenerów.';
            header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
            exit;
        }

        if ($action === 'add_event') {
            $parsed = $this->validateEventInput($match);
            if ($parsed['error'] !== null) {
                $_SESSION['flash_error'] = $parsed['error'];
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            $this->matchRepository->addEvent($matchId, $parsed['playerId'], $parsed['eventType'], $parsed['minute']);
            if ($parsed['eventType'] === 'goal') {
                $goalCounts = $this->matchRepository->getGoalCountsByMatchId(
                    $matchId,
                    $match->homeTeamId,
                    $match->awayTeamId
                );
                $this->matchRepository->syncScoreFromEvents($matchId, $goalCounts['home'], $goalCounts['away']);
                $this->matchRepository->recordProtocolEdit($matchId, $currentUser->id, $editorRole, true);
                $_SESSION['flash_success'] = 'Dodano bramkę do protokołu. Wynik został zaktualizowany na '
                    . $goalCounts['home'] . ':' . $goalCounts['away'] . '.';
            } else {
                $this->matchRepository->recordProtocolEdit($matchId, $currentUser->id, $editorRole, true);
                $_SESSION['flash_success'] = 'Dodano zdarzenie do protokołu meczowego.';
            }
            header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
            exit;
        }

        if ($action === 'update_event') {
            $eventId = (int) ($_POST['event_id'] ?? 0);
            $event = $eventId > 0 ? $this->matchRepository->findEventById($eventId) : null;
            if ($event === null || $event->matchId !== $matchId) {
                $_SESSION['flash_error'] = 'Wybrane zdarzenie nie istnieje w tym protokole.';
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                exit;
            }

            $parsed = $this->validateEventInput($match);
            if ($parsed['error'] !== null) {
                $_SESSION['flash_error'] = $parsed['error'];
                header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId . '&edit_event_id=' . $eventId);
                exit;
            }

            $wasGoal = $event->eventType === 'goal';
            $isNowGoal = $parsed['eventType'] === 'goal';
            $this->matchRepository->updateEvent($eventId, $parsed['playerId'], $parsed['eventType'], $parsed['minute']);

            if ($wasGoal || $isNowGoal) {
                $goalCounts = $this->matchRepository->getGoalCountsByMatchId(
                    $matchId,
                    $match->homeTeamId,
                    $match->awayTeamId
                );
                $this->matchRepository->syncScoreFromEvents($matchId, $goalCounts['home'], $goalCounts['away']);
                $this->matchRepository->recordProtocolEdit($matchId, $currentUser->id, $editorRole, true);
                $_SESSION['flash_success'] = 'Zaktualizowano zdarzenie w protokole. Wynik został zaktualizowany na '
                    . $goalCounts['home'] . ':' . $goalCounts['away'] . '.';
            } else {
                $this->matchRepository->recordProtocolEdit($matchId, $currentUser->id, $editorRole, true);
                $_SESSION['flash_success'] = 'Zaktualizowano zdarzenie w protokołu meczowym.';
            }
            header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
            exit;
        }

        if ($action === 'delete_event') {
            $eventId = (int) ($_POST['event_id'] ?? 0);
            $event = $eventId > 0 ? $this->matchRepository->findEventById($eventId) : null;
            if ($event !== null && $event->matchId === $matchId) {
                $this->matchRepository->deleteEvent($eventId);
                if ($event->eventType === 'goal') {
                    $goalCounts = $this->matchRepository->getGoalCountsByMatchId(
                        $matchId,
                        $match->homeTeamId,
                        $match->awayTeamId
                    );
                    $this->matchRepository->syncScoreFromEvents($matchId, $goalCounts['home'], $goalCounts['away']);
                    $this->matchRepository->recordProtocolEdit($matchId, $currentUser->id, $editorRole, true);
                    $_SESSION['flash_success'] = 'Usunięto bramkę z protokołu. Wynik został zaktualizowany na '
                        . $goalCounts['home'] . ':' . $goalCounts['away'] . '.';
                } else {
                    $this->matchRepository->recordProtocolEdit($matchId, $currentUser->id, $editorRole, true);
                    $_SESSION['flash_success'] = 'Usunięto zdarzenie z protokołu.';
                }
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
            $this->matchRepository->recordProtocolEdit($matchId, $currentUser->id, $editorRole, false);
            $_SESSION['flash_success'] = 'Spór został rozstrzygnięty, protokół oznaczono jako zatwierdzony i przeliczono tabelę ligową.';
            header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
            exit;
        }

        if ($action === 'verify_protocol' || $action === 'dispute_protocol') {
            $isHomeCoach = $match->homeCoachId === $currentUser->id;
            $isAwayCoach = $match->awayCoachId === $currentUser->id;

            if (!$isHomeCoach && !$isAwayCoach) {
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
                $alreadyVerified = ($side === 'home' && $match->verifiedByHome) || ($side === 'away' && $match->verifiedByAway);
                if ($alreadyVerified) {
                    $otherVerified = $side === 'home' ? $match->verifiedByAway : $match->verifiedByHome;
                    $_SESSION['flash_success'] = $otherVerified
                        ? 'Protokół meczowy został już w pełni zatwierdzony przez obie drużyny.'
                        : 'Już zatwierdziłeś ten protokół. Oczekuje na zatwierdzenie drugiego trenera.';
                    header('Location: index.php?page=protocol&league_id=' . $league->id . '&match_id=' . $matchId);
                    exit;
                }

                $this->matchRepository->verifyProtocolByCoach($matchId, $side);
                $updatedMatch = $this->matchRepository->findById($matchId);
                if ($updatedMatch !== null && $updatedMatch->protocolStatus === 'verified') {
                    $_SESSION['flash_success'] = 'Protokół meczowy został potwierdzony przez obie drużyny. Tabela ligowa została przeliczona.';
                } else {
                    $_SESSION['flash_success'] = 'Protokół został przez Ciebie zatwierdzony. Oczekuje teraz na zatwierdzenie drugiego trenera.';
                }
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
