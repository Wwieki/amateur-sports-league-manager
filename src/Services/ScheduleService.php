<?php

declare(strict_types=1);

class ScheduleService
{
    private MatchRepository $matchRepository;
    private LeagueRepository $leagueRepository;

    public function __construct(MatchRepository $matchRepository, LeagueRepository $leagueRepository)
    {
        $this->matchRepository = $matchRepository;
        $this->leagueRepository = $leagueRepository;
    }

    /**
     * Generates a single or double round-robin schedule using the circle method.
     *
     * @param Team[] $teams
     */
    public function generateRoundRobin(
        League $league,
        array $teams,
        string $startDate = '2026-12-05 18:00:00',
        string $venue = 'Boisko główne',
        int $daysInterval = 7,
        bool $doubleRound = false,
        ?int $refereeId = null
    ): int {
        $approvedTeams = array_values(array_filter($teams, static fn(Team $t): bool => $t->isApproved));
        $teamIds = array_map(static fn(Team $t): int => $t->id, $approvedTeams);
        $count = count($teamIds);

        if ($count < 2) {
            return 0;
        }

        if ($count % 2 !== 0) {
            $teamIds[] = null;
            $count++;
        }

        $this->matchRepository->deleteByLeagueId($league->id);

        $roundsPerLeg = $count - 1;
        $matchesPerRound = (int) ($count / 2);
        $daysInterval = max(1, $daysInterval);
        $baseTimestamp = strtotime($startDate) ?: time();
        $createdCount = 0;

        $legs = $doubleRound ? 2 : 1;
        $workingIds = $teamIds;

        for ($leg = 0; $leg < $legs; $leg++) {
            for ($round = 1; $round <= $roundsPerLeg; $round++) {
                $globalRound = ($leg * $roundsPerLeg) + $round;
                $roundTimestamp = strtotime('+' . (($globalRound - 1) * $daysInterval) . ' days', $baseTimestamp);

                for ($i = 0; $i < $matchesPerRound; $i++) {
                    $home = $workingIds[$i];
                    $away = $workingIds[$count - 1 - $i];

                    if ($home === null || $away === null) {
                        continue;
                    }

                    if ($round % 2 === 0 && $i === 0) {
                        [$home, $away] = [$away, $home];
                    }

                    if ($leg === 1) {
                        [$home, $away] = [$away, $home];
                    }

                    $matchTime = date('Y-m-d H:i:s', $roundTimestamp + ($i * 4500));
                    $this->matchRepository->create(
                        $league->id,
                        $globalRound,
                        $home,
                        $away,
                        $matchTime,
                        $venue,
                        $refereeId
                    );
                    $createdCount++;
                }

                $fixed = $workingIds[0];
                $rotating = array_slice($workingIds, 1);
                $last = array_pop($rotating);
                array_unshift($rotating, $last);
                $workingIds = array_merge([$fixed], $rotating);
            }
        }

        $this->leagueRepository->updateStatus($league->id, 'active');

        return $createdCount;
    }
}
