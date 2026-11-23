<?php

class User
{
    public $id;
    public $email;
    public $passwordHash;
    public $fullName;
    public $role;
    public $createdAt;

    public function __construct($data = [])
    {
        $this->id = isset($data['id']) ? (int) $data['id'] : 0;
        $this->email = isset($data['email']) ? $data['email'] : '';
        $this->passwordHash = isset($data['password_hash']) ? $data['password_hash'] : '';
        $this->fullName = isset($data['full_name']) ? $data['full_name'] : '';
        $this->role = isset($data['role']) ? $data['role'] : 'coach';
        $this->createdAt = isset($data['created_at']) ? $data['created_at'] : '';
    }

    public function getRoleLabel()
    {
        switch ($this->role) {
            case 'admin':
                return 'Administrator';
            case 'organizer':
                return 'Organizator Ligi';
            case 'coach':
                return 'Trener Drużyny';
            case 'referee':
                return 'Sędzia';
            default:
                return 'Użytkownik';
        }
    }
}
