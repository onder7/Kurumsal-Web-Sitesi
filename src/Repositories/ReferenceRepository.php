<?php
namespace App\Repositories;

use PDO;

class ReferenceRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getActiveByType(string $type): array
    {
        $stmt = $this->db->prepare("SELECT * FROM references_partners WHERE type = :type AND is_active = 1 ORDER BY id DESC");
        $stmt->execute([':type' => $type]);
        return $stmt->fetchAll();
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM references_partners ORDER BY type DESC, company_name ASC");
        return $stmt->fetchAll();
    }
}
