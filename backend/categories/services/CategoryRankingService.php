<?php

// Central service: ranks categories for a user based on gender + view history.
// Pluggable into any module's category listing. No dependency on auth.

class CategoryRankingService
{
    // Weights for the simple ranking algorithm.
    const BASE_SCORE       = 1.0;
    const GENDER_MATCH     = 2.0;   // user's gender == category gender
    const GENDER_UNISEX    = 1.0;   // category is unisex (always relevant)
    const GENDER_MISMATCH  = -1.0;  // opposite gender (deprioritise, don't hide)
    const VIEW_PER_COUNT   = 0.5;   // per recorded view
    const RECENT_DAYS      = 7;     // views within this window count fully
    const RECENT_BONUS     = 1.0;   // extra boost for recent views

    /**
     * Returns category IDs ranked by relevance for $userId.
     * If $userId is null (guest), returns all categories ordered by sort_order then name.
     *
     * @return array<string> category IDs in ranked order
     */
    public static function rankCategoryIds(?string $userId): array
    {
        $categories = self::fetchAllCategories();

        if ($userId === null) {
            usort($categories, fn ($a, $b) =>
                ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0)
                    ?: strcasecmp($a['name'] ?? '', $b['name'] ?? '')
            );
            return array_column($categories, 'id');
        }

        $views   = self::fetchUserViews($userId);
        $userGender = self::fetchUserGender($userId);

        $now = new DateTime('now', new DateTimeZone('UTC'));
        $recentCutoff = (clone $now)->modify('-' . self::RECENT_DAYS . ' days')->format('Y-m-d H:i:s');

        $scored = [];
        foreach ($categories as $cat) {
            $score = self::BASE_SCORE;

            // ----- Gender component -----
            $catGender = $cat['gender'] ?? 'unisex';
            if ($catGender === 'unisex') {
                $score += self::GENDER_UNISEX;
            } elseif ($userGender !== null && $catGender === $userGender) {
                $score += self::GENDER_MATCH;
            } elseif ($userGender !== null) {
                $score += self::GENDER_MISMATCH;
            }

            // ----- View-history component -----
            $view = $views[$cat['id']] ?? null;
            if ($view !== null) {
                $score += (int) $view['view_count'] * self::VIEW_PER_COUNT;
                if ($view['viewed_at'] >= $recentCutoff) {
                    $score += self::RECENT_BONUS;
                }
            }

            $scored[] = [
                'id'   => $cat['id'],
                'name' => $cat['name'] ?? '',
                'score'=> $score,
            ];
        }

        usort($scored, fn ($a, $b) =>
            $b['score'] <=> $a['score']
                ?: strcasecmp($a['name'], $b['name'])
        );

        return array_column($scored, 'id');
    }

    /**
     * Returns full category rows (id, name, gender, sort_order, ...), optionally
     * filtered to a subset of IDs preserving the given order.
     */
    public static function fetchCategories(array $ids = null): array
    {
        if ($ids === null || count($ids) === 0) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare(
            "SELECT * FROM categories WHERE id IN ($placeholders) ORDER BY name ASC"
        );
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    /** Records (or increments) that $userId viewed $categoryId right now. */
    public static function recordView(string $userId, string $categoryId): void
    {
        $stmt = db()->prepare(
            'SELECT id, view_count FROM category_views
             WHERE user_id = ? AND category_id = ? LIMIT 1'
        );
        $stmt->execute([$userId, $categoryId]);
        $row = $stmt->fetch();

        if ($row === false) {
            db()->prepare(
                'INSERT INTO category_views (id, user_id, category_id, viewed_at, view_count)
                 VALUES (?, ?, ?, datetime(\'now\'), 1)'
            )->execute([uuid4(), $userId, $categoryId]);
        } else {
            db()->prepare(
                'UPDATE category_views
                 SET view_count = view_count + 1, viewed_at = datetime(\'now\')
                 WHERE id = ?'
            )->execute([$row['id']]);
        }
    }

    /* ---------- Private helpers ---------- */

    private static function fetchAllCategories(): array
    {
        $stmt = db()->prepare('SELECT * FROM categories ORDER BY sort_order ASC, name ASC');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private static function fetchUserViews(string $userId): array
    {
        $stmt = db()->prepare(
            'SELECT category_id, view_count, MAX(viewed_at) AS viewed_at
             FROM category_views
             WHERE user_id = ?
             GROUP BY category_id'
        );
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[$row['category_id']] = $row;
        }
        return $out;
    }

    private static function fetchUserGender(string $userId): ?string
    {
        $stmt = db()->prepare('SELECT gender FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? ($row['gender'] ?? null) : null;
    }
}
