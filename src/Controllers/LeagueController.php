<?php

class LeagueController
{
    private $leagueRepository;
    private $matchRepository;

    public function __construct($leagueRepository, $matchRepository)
    {
        $this->leagueRepository = $leagueRepository;
        $this->matchRepository = $matchRepository;
    }

    public function getHomeData($selectedLeagueId)
    {
        $leagues = $this->leagueRepository->findAll();
        $activeLeague = null;

        if ($selectedLeagueId !== null) {
            $activeLeague = $this->leagueRepository->findById($selectedLeagueId);
        }
        if ($activeLeague === null && count($leagues) > 0) {
            $activeLeague = $leagues[0];
        }

        $matches = [];
        if ($activeLeague !== null) {
            $matches = $this->matchRepository->findByLeagueId($activeLeague->id);
        }

        return [
            'leagues' => $leagues,
            'activeLeague' => $activeLeague,
            'matches' => $matches,
        ];
    }
}
