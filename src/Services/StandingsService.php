<?php

declare(strict_types=1);

class StandingsService
{
    private MatchRepository $matchRepository;

    public function __construct(MatchRepository $matchRepository)
    {
        $this->matchRepository = $matchRepository;
    }

    /**
     * @param Team[] $teams
     * @param MatchGame[] $matches
     * @return array<int, array<string, mixed>>
     */
    public function calculateStandings(League $league, array $teams, array $matches): array
    {
        $table = [];

        foreach ($teams as $team) {
            if (!$team->isApproved) {
                continue;
            }
            $table[$team->id] = [
                'team_id' => $team->id,
                'team_name' => $team->name,
                'played' => 0,
                'won' => 0,
                'drawn' => 0,
                'lost' => 0,
                'goals_for' => 0,
                'goals_against' => 0,
                'goal_diff' => 0,
                'points' => 0,
                'form' => [],
            ];
        }

        $finishedMatches = [];
        foreach ($matches as $match) {
            if (
                $match->status !== 'finished'
                || $match->protocolStatus !== 'verified'
                || $match->homeScore === null
                || $match->awayScore === null
            ) {
                continue;
            }
            if (!isset($table[$match->homeTeamId], $table[$match->awayTeamId])) {
                continue;
            }

            $finishedMatches[] = $match;
            $homeId = $match->homeTeamId;
            $awayId = $match->awayTeamId;
            $homeGoals = $match->homeScore;
            $awayGoals = $match->awayScore;

            $table[$homeId]['played']++;
            $table[$awayId]['played']++;

            $table[$homeId]['goals_for'] += $homeGoals;
            $table[$homeId]['goals_against'] += $awayGoals;
            $table[$awayId]['goals_for'] += $awayGoals;
            $table[$awayId]['goals_against'] += $homeGoals;

            if ($homeGoals > $awayGoals) {
                $table[$homeId]['won']++;
                $table[$homeId]['points'] += $league->pointsWin;
                $table[$homeId]['form'][] = 'W';

                $table[$awayId]['lost']++;
                $table[$awayId]['points'] += $league->pointsLoss;
                $table[$awayId]['form'][] = 'L';
            } elseif ($homeGoals < $awayGoals) {
                $table[$awayId]['won']++;
                $table[$awayId]['points'] += $league->pointsWin;
                $table[$awayId]['form'][] = 'W';

                $table[$homeId]['lost']++;
                $table[$homeId]['points'] += $league->pointsLoss;
                $table[$homeId]['form'][] = 'L';
            } else {
                $table[$homeId]['drawn']++;
                $table[$homeId]['points'] += $league->pointsDraw;
                $table[$homeId]['form'][] = 'D';

                $table[$awayId]['drawn']++;
                $table[$awayId]['points'] += $league->pointsDraw;
                $table[$awayId]['form'][] = 'D';
            }
        }

        foreach ($table as &$row) {
            $row['goal_diff'] = $row['goals_for'] - $row['goals_against'];
            if (count($row['form']) > 5) {
                $row['form'] = array_slice($row['form'], -5);
            }
        }
        unset($row);

        $rows = array_values($table);

        // Group by points to apply head-to-head tie-breaker among tied teams
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['points']][] = $row;
        }
        krsort($groups);

        $sorted = [];
        foreach ($groups as $groupRows) {
            if (count($groupRows) > 1) {
                $tiedIds = array_column($groupRows, 'team_id');
                $h2h = $this->calculateHeadToHead($league, $tiedIds, $finishedMatches);

                usort($groupRows, static function (array $a, array $b) use ($h2h): int {
                    $aId = $a['team_id'];
                    $bId = $b['team_id'];

                    if ($h2h[$aId]['points'] !== $h2h[$bId]['points']) {
                        return $h2h[$bId]['points'] <=> $h2h[$aId]['points'];
                    }
                    if ($h2h[$aId]['goal_diff'] !== $h2h[$bId]['goal_diff']) {
                        return $h2h[$bId]['goal_diff'] <=> $h2h[$aId]['goal_diff'];
                    }
                    if ($a['goal_diff'] !== $b['goal_diff']) {
                        return $b['goal_diff'] <=> $a['goal_diff'];
                    }
                    if ($a['goals_for'] !== $b['goals_for']) {
                        return $b['goals_for'] <=> $a['goals_for'];
                    }

                    return strcmp($a['team_name'], $b['team_name']);
                });
            }

            foreach ($groupRows as $row) {
                $sorted[] = $row;
            }
        }

        return $sorted;
    }

    /**
     * @param int[] $teamIds
     * @param MatchGame[] $finishedMatches
     * @return array<int, array{points: int, goal_diff: int}>
     */
    private function calculateHeadToHead(League $league, array $teamIds, array $finishedMatches): array
    {
        $h2h = [];
        foreach ($teamIds as $id) {
            $h2h[$id] = ['points' => 0, 'goal_diff' => 0];
        }

        foreach ($finishedMatches as $match) {
            if (!isset($h2h[$match->homeTeamId], $h2h[$match->awayTeamId])) {
                continue;
            }

            $homeId = $match->homeTeamId;
            $awayId = $match->awayTeamId;
            $homeGoals = (int) $match->homeScore;
            $awayGoals = (int) $match->awayScore;

            $h2h[$homeId]['goal_diff'] += ($homeGoals - $awayGoals);
            $h2h[$awayId]['goal_diff'] += ($awayGoals - $homeGoals);

            if ($homeGoals > $awayGoals) {
                $h2h[$homeId]['points'] += $league->pointsWin;
                $h2h[$awayId]['points'] += $league->pointsLoss;
            } elseif ($homeGoals < $awayGoals) {
                $h2h[$awayId]['points'] += $league->pointsWin;
                $h2h[$homeId]['points'] += $league->pointsLoss;
            } else {
                $h2h[$homeId]['points'] += $league->pointsDraw;
                $h2h[$awayId]['points'] += $league->pointsDraw;
            }
        }

        return $h2h;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getPlayerStats(int $leagueId, string $sortBy = 'goals', int $limit = 20): array
    {
        return $this->matchRepository->getPlayerStatsByLeagueId($leagueId, $sortBy, $limit);
    }
}
