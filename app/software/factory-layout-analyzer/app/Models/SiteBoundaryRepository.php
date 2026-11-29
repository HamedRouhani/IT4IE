<?php

declare(strict_types=1);

namespace App\Software\FactoryLayoutAnalyzer\Models;

use App\Core\Database;
use PDO;

/** Stores one documented rectangular usable planning envelope per project. */
final class SiteBoundaryRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** @return array<string,mixed>|null */
    public function findForUser(int $userId, int $projectId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT b.* FROM SLP_site_boundaries b
             INNER JOIN SLP_projects p ON p.id = b.project_id
             WHERE p.user_id = ? AND p.id = ? LIMIT 1'
        );
        $stmt->execute([$userId, $projectId]);
        $boundary = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($boundary) ? $boundary : null;
    }

    /** @param array{usable_length_m:float,usable_width_m:float,evidence:string,notes:string} $data */
    public function save(int $projectId, array $data): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO SLP_site_boundaries
                (project_id, usable_length_m, usable_width_m, evidence, notes)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                usable_length_m = VALUES(usable_length_m),
                usable_width_m = VALUES(usable_width_m),
                evidence = VALUES(evidence),
                notes = VALUES(notes)'
        );
        $stmt->execute([
            $projectId,
            $data['usable_length_m'],
            $data['usable_width_m'],
            $data['evidence'],
            $data['notes'],
        ]);
    }
}
