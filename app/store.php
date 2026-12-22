<?php
declare(strict_types=1);

/**
 * Persistence layer. With MySQL configured: durable, owner-scoped rows.
 * Without it: clearly-labelled session demo mode (guest data lives only in
 * the browser session; accounts/admin/billing are disabled, not faked).
 * Every read/write is scoped by owner_key to prevent IDOR.
 */

function &session_store(): array
{
    if (!isset($_SESSION['store'])) {
        $_SESSION['store'] = ['briefs' => [], 'suggestions' => [], 'favorites' => [],
                              'domain_checks' => [], 'usage' => [], 'seq' => 1];
    }
    return $_SESSION['store'];
}

/* ---------- usage / daily limit (server-enforced, atomic in DB mode) ---------- */

function usage_today(): int
{
    $pdo = db();
    if ($pdo) {
        $st = $pdo->prepare("SELECT COUNT(*) c FROM usage_events
            WHERE event_type='generation' AND event_date=UTC_DATE()
              AND (owner_key=? OR ip_hash=?)");
        $st->execute([owner_key(), ip_hash()]);
        return (int)$st->fetch()['c'];
    }
    $s = &session_store();
    return (int)($s['usage'][gmdate('Y-m-d')] ?? 0);
}

/** Returns true if the generation may proceed (and records it). */
function consume_generation(): bool
{
    if (usage_today() >= daily_limit()) return false;
    $pdo = db();
    if ($pdo) {
        // Re-check the count inside the transaction before inserting.
        // (A hard atomic cap under heavy concurrency would need a per-day
        // counter row with SELECT ... FOR UPDATE; at shared-hosting scale
        // this count-then-insert is the honest, portable approach.)
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare("SELECT COUNT(*) c FROM usage_events
                WHERE event_type='generation' AND event_date=UTC_DATE()
                  AND (owner_key=? OR ip_hash=?)");
            $st->execute([owner_key(), ip_hash()]);
            if ((int)$st->fetch()['c'] >= daily_limit()) { $pdo->rollBack(); return false; }
            $ins = $pdo->prepare("INSERT INTO usage_events (owner_key, ip_hash, event_type, event_date, created_at)
                                  VALUES (?,?, 'generation', UTC_DATE(), UTC_TIMESTAMP())");
            $ins->execute([owner_key(), ip_hash()]);
            $pdo->commit();
            return true;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('usage record failed: ' . $ex->getMessage());
            return false;
        }
    }
    $s = &session_store();
    $today = gmdate('Y-m-d');
    $s['usage'][$today] = (int)($s['usage'][$today] ?? 0) + 1;
    return true;
}

/* ---------- briefs & suggestions ---------- */

function save_brief(array $brief, array $suggestions, string $source): int
{
    $pdo = db();
    if ($pdo) {
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('INSERT INTO naming_briefs
                (owner_key, user_id, industry, keywords, style, tone, length_pref, seed, source, created_at)
                VALUES (?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');
            $u = current_user();
            $st->execute([owner_key(), $u ? (int)$u['id'] : null, $brief['industry'], $brief['keywords'],
                          $brief['style'], $brief['tone'], $brief['length_pref'], (int)$brief['seed'], $source]);
            $briefId = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO name_suggestions
                (brief_id, owner_key, name, slug, style, score, rationale, tagline, created_at)
                VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');
            foreach ($suggestions as $s) {
                $ins->execute([$briefId, owner_key(), $s['name'], $s['slug'], $s['style'],
                               (int)$s['score'], $s['rationale'], $s['tagline']]);
            }
            $pdo->commit();
            audit('brief.created', 'brief #' . $briefId);
            return $briefId;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $ex;
        }
    }
    $s = &session_store();
    $id = $s['seq']++;
    $s['briefs'][$id] = $brief + ['id' => $id, 'source' => $source,
        'created_at' => gmdate('Y-m-d H:i:s')];
    foreach ($suggestions as $sug) {
        $sid = $s['seq']++;
        $s['suggestions'][$sid] = $sug + ['id' => $sid, 'brief_id' => $id];
    }
    return $id;
}

function get_brief(int $id): ?array
{
    $pdo = db();
    if ($pdo) {
        $st = $pdo->prepare('SELECT * FROM naming_briefs WHERE id=? AND owner_key=?');
        $st->execute([$id, owner_key()]);
        $brief = $st->fetch();
        if (!$brief) return null;
        $st = $pdo->prepare('SELECT s.*, EXISTS(SELECT 1 FROM shortlisted_names f
                WHERE f.suggestion_id=s.id AND f.owner_key=?) AS is_favorite
            FROM name_suggestions s WHERE s.brief_id=? AND s.owner_key=? ORDER BY s.score DESC');
        $st->execute([owner_key(), $id, owner_key()]);
        $brief['suggestions'] = $st->fetchAll();
        return $brief;
    }
    $s = &session_store();
    if (!isset($s['briefs'][$id])) return null;
    $brief = $s['briefs'][$id];
    $brief['suggestions'] = [];
    foreach ($s['suggestions'] as $sug) {
        if ((int)$sug['brief_id'] === $id) {
            $sug['is_favorite'] = isset($s['favorites'][(int)$sug['id']]) ? 1 : 0;
            $brief['suggestions'][] = $sug;
        }
    }
    usort($brief['suggestions'], static fn($a, $b) => $b['score'] <=> $a['score']);
    return $brief;
}

function list_briefs(int $limit = 20): array
{
    $pdo = db();
    if ($pdo) {
        $st = $pdo->prepare('SELECT b.*, COUNT(s.id) suggestion_count FROM naming_briefs b
            LEFT JOIN name_suggestions s ON s.brief_id=b.id
            WHERE b.owner_key=? GROUP BY b.id ORDER BY b.id DESC LIMIT ?');
        $st->bindValue(1, owner_key());
        $st->bindValue(2, $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }
    $s = &session_store();
    $rows = array_reverse(array_values($s['briefs']));
    foreach ($rows as &$r) {
        $r['suggestion_count'] = count(array_filter($s['suggestions'],
            static fn($x) => (int)$x['brief_id'] === (int)$r['id']));
    }
    return array_slice($rows, 0, $limit);
}

/* ---------- favorites / shortlist ---------- */

/** Toggle favorite; returns new state (true = favorited) or null if not owned. */
function toggle_favorite(int $suggestionId): ?bool
{
    $pdo = db();
    if ($pdo) {
        $st = $pdo->prepare('SELECT id FROM name_suggestions WHERE id=? AND owner_key=?');
        $st->execute([$suggestionId, owner_key()]);
        if (!$st->fetch()) return null;
        $st = $pdo->prepare('SELECT id FROM shortlisted_names WHERE suggestion_id=? AND owner_key=?');
        $st->execute([$suggestionId, owner_key()]);
        if ($st->fetch()) {
            $del = $pdo->prepare('DELETE FROM shortlisted_names WHERE suggestion_id=? AND owner_key=?');
            $del->execute([$suggestionId, owner_key()]);
            return false;
        }
        // Ensure the owner's default shortlist exists.
        $st = $pdo->prepare('SELECT id FROM shortlists WHERE owner_key=? ORDER BY id LIMIT 1');
        $st->execute([owner_key()]);
        $list = $st->fetch();
        if (!$list) {
            $ins = $pdo->prepare("INSERT INTO shortlists (owner_key, title, created_at) VALUES (?, 'My shortlist', UTC_TIMESTAMP())");
            $ins->execute([owner_key()]);
            $listId = (int)$pdo->lastInsertId();
        } else {
            $listId = (int)$list['id'];
        }
        $ins = $pdo->prepare('INSERT INTO shortlisted_names (shortlist_id, suggestion_id, owner_key, created_at)
                              VALUES (?,?,?,UTC_TIMESTAMP())');
        $ins->execute([$listId, $suggestionId, owner_key()]);
        return true;
    }
    $s = &session_store();
    if (!isset($s['suggestions'][$suggestionId])) return null;
    if (isset($s['favorites'][$suggestionId])) {
        unset($s['favorites'][$suggestionId]);
        return false;
    }
    $s['favorites'][$suggestionId] = gmdate('Y-m-d H:i:s');
    return true;
}

function shortlist_items(): array
{
    $pdo = db();
    if ($pdo) {
        $st = $pdo->prepare('SELECT s.*, b.industry, f.created_at AS favorited_at,
                (SELECT CONCAT(d.domain, ":", d.status) FROM domain_checks d
                 WHERE d.owner_key=f.owner_key AND d.suggestion_id=s.id
                 ORDER BY d.id DESC LIMIT 1) AS last_domain
            FROM shortlisted_names f
            JOIN name_suggestions s ON s.id=f.suggestion_id
            JOIN naming_briefs b ON b.id=s.brief_id
            WHERE f.owner_key=? ORDER BY s.score DESC');
        $st->execute([owner_key()]);
        return $st->fetchAll();
    }
    $s = &session_store();
    $out = [];
    foreach ($s['favorites'] as $sid => $when) {
        if (!isset($s['suggestions'][$sid])) continue;
        $item = $s['suggestions'][$sid];
        $item['industry'] = $s['briefs'][$item['brief_id']]['industry'] ?? 'other';
        $item['favorited_at'] = $when;
        $item['last_domain'] = null;
        foreach (array_reverse($s['domain_checks']) as $dc) {
            if ((int)($dc['suggestion_id'] ?? 0) === (int)$sid) {
                $item['last_domain'] = $dc['domain'] . ':' . $dc['status'];
                break;
            }
        }
        $out[] = $item;
    }
    usort($out, static fn($a, $b) => $b['score'] <=> $a['score']);
    return $out;
}

/* ---------- domain checks & reports ---------- */

function save_domain_check(?int $suggestionId, array $result): void
{
    $pdo = db();
    if ($pdo) {
        // Only attach to a suggestion the caller owns.
        if ($suggestionId !== null) {
            $st = $pdo->prepare('SELECT id FROM name_suggestions WHERE id=? AND owner_key=?');
            $st->execute([$suggestionId, owner_key()]);
            if (!$st->fetch()) $suggestionId = null;
        }
        $st = $pdo->prepare('INSERT INTO domain_checks (owner_key, suggestion_id, domain, status, message, checked_at)
                             VALUES (?,?,?,?,?,UTC_TIMESTAMP())');
        $st->execute([owner_key(), $suggestionId, $result['domain'], $result['status'], $result['message']]);
        return;
    }
    $s = &session_store();
    $s['domain_checks'][] = $result + ['suggestion_id' => $suggestionId];
}

function record_report(string $format, int $itemCount): void
{
    $pdo = db();
    if (!$pdo) return;
    $st = $pdo->prepare('INSERT INTO reports (owner_key, format, item_count, created_at) VALUES (?,?,?,UTC_TIMESTAMP())');
    $st->execute([owner_key(), $format, $itemCount]);
    audit('report.exported', $format . ' x' . $itemCount);
}

function owner_stats(): array
{
    $pdo = db();
    if ($pdo) {
        $q = static function (string $sql) use ($pdo): int {
            $st = $pdo->prepare($sql);
            $st->execute([owner_key()]);
            return (int)$st->fetch()['c'];
        };
        return [
            'briefs' => $q('SELECT COUNT(*) c FROM naming_briefs WHERE owner_key=?'),
            'favorites' => $q('SELECT COUNT(*) c FROM shortlisted_names WHERE owner_key=?'),
            'domain_checks' => $q('SELECT COUNT(*) c FROM domain_checks WHERE owner_key=?'),
            'reports' => $q('SELECT COUNT(*) c FROM reports WHERE owner_key=?'),
        ];
    }
    $s = &session_store();
    return ['briefs' => count($s['briefs']), 'favorites' => count($s['favorites']),
            'domain_checks' => count($s['domain_checks']), 'reports' => 0];
}

/* ---------- users (DB mode only) ---------- */

function create_user(string $name, string $email, string $password, string $role = 'user'): ?int
{
    $pdo = db();
    if (!$pdo) return null;
    $st = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, plan, created_at)
                         VALUES (?,?,?,?,?,UTC_TIMESTAMP())');
    try {
        $st->execute([$name, strtolower($email), password_hash($password, PASSWORD_DEFAULT), $role, 'free']);
    } catch (PDOException $ex) {
        if ((string)$ex->getCode() === '23000') return null; // duplicate email
        throw $ex;
    }
    return (int)$pdo->lastInsertId();
}

function find_user_by_email(string $email): ?array
{
    $pdo = db();
    if (!$pdo) return null;
    $st = $pdo->prepare('SELECT * FROM users WHERE email=?');
    $st->execute([strtolower($email)]);
    return $st->fetch() ?: null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'],
        'email' => $user['email'], 'role' => $user['role'], 'plan' => $user['plan'] ?? 'free'];
    // Carry guest work into the account: re-scope owner_key rows is complex;
    // session demo data stays in-session. DB guest rows keep guest key —
    // documented limitation, favorites should be made after login to persist.
    audit('user.login', (string)$user['email']);
}
