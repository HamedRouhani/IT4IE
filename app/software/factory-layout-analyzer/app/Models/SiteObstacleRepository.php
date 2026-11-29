<?php

declare(strict_types=1);

namespace App\Software\FactoryLayoutAnalyzer\Models;

use App\Core\Database;
use PDO;

/** Stores fixed rectangular zones that layout blocks must avoid. */
final class SiteObstacleRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** @return list<array<string,mixed>> */
    public function listForUser(int $userId, int $projectId): array
    {
        $stmt = $this->db->prepare(
            'SELECT o.* FROM SLP_site_obstacles o
             INNER JOIN SLP_projects p ON p.id = o.project_id
             WHERE p.user_id = ? AND p.id = ? ORDER BY o.id'
        );
        $stmt->execute([$userId, $projectId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(int $projectId, array $data): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO SLP_site_obstacles (project_id, name, zone_type, x_m, y_m, length_m, width_m, required_clear_width_m, evidence, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$projectId, $data['name'], $data['zone_type'], $data['x_m'], $data['y_m'], $data['length_m'], $data['width_m'], $data['required_clear_width_m'], $data['evidence'], $data['notes']]);
    }

    /** @return array<string,mixed>|null */
    public function findForUser(int $userId, int $obstacleId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.* FROM SLP_site_obstacles o
             INNER JOIN SLP_projects p ON p.id = o.project_id
             WHERE p.user_id = ? AND o.id = ? LIMIT 1'
        );
        $stmt->execute([$userId, $obstacleId]);
        $obstacle = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($obstacle) ? $obstacle : null;
    }

    public function delete(int $obstacleId, int $projectId): void
    {
        $stmt = $this->db->prepare('DELETE FROM SLP_site_obstacles WHERE id = ? AND project_id = ?');
        $stmt->execute([$obstacleId, $projectId]);
        if ($stmt->rowCount() !== 1) throw new \InvalidArgumentException('ناحیهٔ ممنوع پیدا نشد یا پیش‌تر حذف شده است.');
    }
}
