<?php

class League
{
    public $id;
    public $organizerId;
    public $name;
    public $discipline;
    public $season;
    public $pointsWin;
    public $pointsDraw;
    public $pointsLoss;
    public $status;
    public $createdAt;

    public function __construct($data = [])
    {
        $this->id = isset($data['id']) ? (int) $data['id'] : 0;
        $this->organizerId = isset($data['organizer_id']) ? (int) $data['organizer_id'] : 0;
        $this->name = isset($data['name']) ? $data['name'] : '';
        $this->discipline = isset($data['discipline']) ? $data['discipline'] : 'Piłka nożna';
        $this->season = isset($data['season']) ? $data['season'] : '';
        $this->pointsWin = isset($data['points_win']) ? (int) $data['points_win'] : 3;
        $this->pointsDraw = isset($data['points_draw']) ? (int) $data['points_draw'] : 1;
        $this->pointsLoss = isset($data['points_loss']) ? (int) $data['points_loss'] : 0;
        $this->status = isset($data['status']) ? $data['status'] : 'registration';
        $this->createdAt = isset($data['created_at']) ? $data['created_at'] : '';
    }
}
