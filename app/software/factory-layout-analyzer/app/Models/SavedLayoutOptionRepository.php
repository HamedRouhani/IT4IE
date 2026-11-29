<?php

declare(strict_types=1);

namespace App\Software\FactoryLayoutAnalyzer\Models;

use App\Core\Database;
use PDO;

/** Stores auditable snapshots of generated block-layout alternatives. */
final class SavedLayoutOptionRepository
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
            'SELECT o.* FROM SLP_layout_options o
             INNER JOIN SLP_projects p ON p.id = o.project_id
             WHERE p.user_id = ? AND p.id = ? ORDER BY o.created_at DESC, o.id DESC'
        );
        $stmt->execute([$userId, $projectId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $decoded = json_decode((string) ($row['snapshot_json'] ?? ''), true);
            $row['snapshot'] = is_array($decoded) ? $decoded : [];
        }
        unset($row);
        return $rows;
    }

    public function countForProject(int $projectId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM SLP_layout_options WHERE project_id = ?');
        $stmt->execute([$projectId]);
        return (int) $stmt->fetchColumn();
    }

    public function create(int $projectId, string $name, string $optionLabel, array $snapshot, string $notes): void
    {
        $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $stmt = $this->db->prepare(
            'INSERT INTO SLP_layout_options (project_id, name, option_label, snapshot_json, notes)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$projectId, $name, $optionLabel, $json, $notes]);
    }

    /** @return array<string,mixed>|null */
    public function findForUser(int $userId, int $layoutId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.* FROM SLP_layout_options o
             INNER JOIN SLP_projects p ON p.id = o.project_id
             WHERE p.user_id = ? AND o.id = ? LIMIT 1'
        );
        $stmt->execute([$userId, $layoutId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public function delete(int $layoutId, int $projectId): void
    {
        $stmt = $this->db->prepare('DELETE FROM SLP_layout_options WHERE id = ? AND project_id = ?');
        $stmt->execute([$layoutId, $projectId]);
        if ($stmt->rowCount() !== 1) throw new \InvalidArgumentException('نسخهٔ چیدمان پیدا نشد یا پیش‌تر حذف شده است.');
    }
}
