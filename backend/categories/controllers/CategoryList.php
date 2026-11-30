<?php
// GET /api/categories   -> the category tree (public)
// Query: ?personalized=1  -> reorder categories by gender + view history (logged-in users only)
//        ?view=1          -> mark the listed categories as viewed by the logged-in user

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$personalized = !empty($_GET['personalized']);
$markViewed   = !empty($_GET['view']);

$userId = null;
if ($personalized || $markViewed) {
    $user = Auth::user();   // may be null
    if ($user) {
        $userId = $user['id'];
    } elseif ($personalized) {
        // Guests get the default ordering; personalization requires a user.
        $personalized = false;
    }
}

$stmt = db()->prepare('SELECT * FROM categories ORDER BY parent_id IS NULL DESC, sort_order ASC, name ASC');
$stmt->execute();
$rows = $stmt->fetchAll();

// Nest children beneath their parent so the client gets a ready-to-render tree.
$byId = [];
$tree = [];
foreach ($rows as $row) {
    $row['children'] = [];
    $byId[$row['id']] = $row;
}
foreach ($rows as $row) {
    if ($row['parent_id'] !== null && isset($byId[$row['parent_id']])) {
        $byId[$row['parent_id']]['children'][] = &$byId[$row['id']];
    } else {
        $tree[] = $byId[$row['id']];
    }
}

// ----- Personalization: reorder top-level categories by rank -----
if ($personalized && $userId !== null) {
    $rankedIds = CategoryRankingService::rankCategoryIds($userId);
    $rankMap   = array_flip($rankedIds);   // id -> position (lower = more relevant)

    usort($tree, fn ($a, $b) =>
        ($rankMap[$a['id']] ?? PHP_INT_MAX) <=> ($rankMap[$b['id']] ?? PHP_INT_MAX)
            ?: strcasecmp($a['name'], $b['name'])
    );

    // Re-sort children within each parent too.
    array_walk($tree, function (&$node) use ($rankMap) {
        usort($node['children'], fn ($a, $b) =>
            ($rankMap[$a['id']] ?? PHP_INT_MAX) <=> ($rankMap[$b['id']] ?? PHP_INT_MAX)
                ?: strcasecmp($a['name'], $b['name'])
        );
    });
}

// ----- Mark categories as viewed -----
if ($markViewed && $userId !== null) {
    foreach ($tree as $node) {
        CategoryRankingService::recordView($userId, $node['id']);
        foreach ($node['children'] as $child) {
            CategoryRankingService::recordView($userId, $child['id']);
        }
    }
}

json_response(['categories' => $tree]);
