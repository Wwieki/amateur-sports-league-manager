<?php

class LeagueRepository
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function findAll()
    {
        $stmt = $this->db->query('SELECT * FROM leagues ORDER BY id DESC');
        $rows = $stmt->fetchAll();

        $leagues = [];
        foreach ($rows as $row) {
            $leagues[] = new League($row);
        }

        return $leagues;
    }

    public function findById($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM leagues WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if ($row) {
            return new League($row);
        }

        return null;
    }
}
