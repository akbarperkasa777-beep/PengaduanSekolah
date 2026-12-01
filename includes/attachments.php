<?php
/**
 * Mengambil lampiran beberapa pengaduan dengan satu query.
 *
 * @return array<int, array<int, array{id: int, complaint_id: int}>>
 */
function complaint_attachments_by_complaint(PDO $pdo, array $complaintIds): array
{
    $complaintIds = array_values(array_unique(array_filter(
        array_map('intval', $complaintIds),
        static fn(int $id): bool => $id > 0
    )));

    if ($complaintIds === []) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($complaintIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT id, complaint_id FROM complaint_attachments WHERE complaint_id IN ($placeholders) ORDER BY id ASC"
    );
    $stmt->execute($complaintIds);

    $attachments = [];
    foreach ($stmt->fetchAll() as $row) {
        $complaintId = (int) $row['complaint_id'];
        $attachments[$complaintId][] = [
            'id' => (int) $row['id'],
            'complaint_id' => $complaintId,
        ];
    }

    return $attachments;
}
