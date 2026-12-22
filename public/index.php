<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/generator.php';
require dirname(__DIR__) . '/app/domain.php';
require dirname(__DIR__) . '/app/store.php';

security_headers();
$route = (string)($_GET['r'] ?? 'home');
$siteName = (string)setting_get('site_name', (string)cfg('site_name', 'NameForge AI'));
$demoMode = !db_configured();
$dbDown = !empty($GLOBALS['DB_ERROR']);

function url(string $r, array $params = []): string
{
    return 'index.php?r=' . $r . ($params ? '&' . http_build_query($params) : '');
}

function layout(string $title, string $body, string $desc = ''): void
{
    global $siteName, $demoMode, $dbDown, $route;
    $u = current_user();
    $desc = $desc ?: 'Generate business name ideas, check domains via RDAP, shortlist favorites and export a report for trademark review.';
    $nav = [
        ['home', 'Generator'], ['shortlist', 'Shortlist'], ['pricing', 'Pricing'], ['faq', 'FAQ'],
    ];
    if ($u) $nav[] = ['dashboard', 'Dashboard'];
    if ($u && ($u['role'] ?? '') === 'admin') $nav[] = ['admin', 'Admin'];
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . ' · ' . e($siteName) . '</title>'
        . '<meta name="description" content="' . e($desc) . '">'
        . '<meta property="og:title" content="' . e($title . ' · ' . $siteName) . '">'
        . '<meta property="og:description" content="' . e($desc) . '">'
        . '<meta property="og:type" content="website">'
        . '<meta name="csrf-token" content="' . e(csrf_token()) . '">'
        . (in_array($route, ['login', 'register', 'dashboard', 'admin', 'shortlist', 'results'], true)
            ? '<meta name="robots" content="noindex,nofollow">' : '')
        . '<link rel="stylesheet" href="assets/css/app.css"></head><body>'
        . '<a class="skip" href="#main">Skip to content</a>'
        . '<header class="top"><a class="brand" href="' . url('home') . '"><span class="mark">N</span>' . e($siteName) . '</a>'
        . '<nav aria-label="Main">';
    foreach ($nav as [$r, $label]) {
        echo '<a href="' . url($r) . '"' . ($route === $r ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    if ($u) {
        echo '<span class="who">' . e($u['name']) . '</span>'
            . '<form method="post" action="' . url('logout') . '" class="inline">' . csrf_field()
            . '<button class="linkbtn" type="submit">Log out</button></form>';
    } elseif (!$demoMode) {
        echo '<a href="' . url('login') . '">Log in</a><a class="btn small" href="' . url('register') . '">Sign up free</a>';
    }
    echo '</nav></header>';
    if ($demoMode) {
        echo '<div class="banner" role="status">Demo mode: no database configured, so work is kept only in this browser session and accounts are disabled. '
            . 'Run <code>/install</code> or add MySQL details in <code>config/config.php</code> for persistence.</div>';
    }
    if ($dbDown) {
        echo '<div class="banner danger" role="alert">Database is configured but unreachable. Saved data, accounts and limits are unavailable right now — nothing is being stored. Check the DB settings.</div>';
    }
    foreach (take_flashes() as $f) {
        echo '<div class="flash ' . e($f['type']) . '" role="status">' . e($f['msg']) . '</div>';
    }
    echo '<main id="main">' . $body . '</main>'
        . '<footer><p>' . e($siteName) . ' suggests name ideas only. Domain results come from public RDAP and are timestamped; '
        . 'they are <strong>not trademark or legal clearance</strong>. Get independent trademark review before registering or investing in a name.</p>'
        . '<nav aria-label="Footer"><a href="' . url('faq') . '">FAQ</a> <a href="' . url('privacy') . '">Privacy</a> '
        . '<a href="' . url('terms') . '">Terms</a> <a href="' . url('contact') . '">Contact</a></nav></footer>'
        . '<script src="assets/js/app.js" defer></script></body></html>';
}

function brief_form(array $old = []): string
{
    $industries = naming_industries();
    $styles = naming_styles();
    $h = '<form method="post" action="' . url('generate') . '" class="card form" id="brief-form">' . csrf_field();
    $h .= '<div class="grid2"><div><label for="industry">Industry</label><select id="industry" name="industry" required>';
    foreach ($industries as $k => $label) {
        $h .= '<option value="' . e($k) . '"' . (($old['industry'] ?? '') === $k ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    $h .= '</select></div><div><label for="style">Naming style</label><select id="style" name="style" required>';
    foreach ($styles as $k => $s) {
        $h .= '<option value="' . e($k) . '"' . (($old['style'] ?? 'modern') === $k ? ' selected' : '') . '>' . e($s['label']) . '</option>';
    }
    $h .= '</select></div></div>';
    $h .= '<label for="keywords">Keywords <span class="hint">(comma separated, up to 5 — e.g. fresh, urban, trust)</span></label>'
        . '<input id="keywords" name="keywords" maxlength="255" value="' . e($old['keywords'] ?? '') . '" placeholder="fresh, urban, trust">';
    $h .= '<div class="grid2"><div><label for="tone">Tone</label><select id="tone" name="tone">';
    foreach (['friendly', 'professional', 'luxury', 'energetic', 'calm'] as $t) {
        $h .= '<option value="' . $t . '"' . (($old['tone'] ?? 'friendly') === $t ? ' selected' : '') . '>' . ucfirst($t) . '</option>';
    }
    $h .= '</select></div><div><label for="length_pref">Name length</label><select id="length_pref" name="length_pref">';
    foreach (['any' => 'Any length', 'short' => 'Short (≤8 letters)', 'long' => 'Longer / descriptive'] as $k => $label) {
        $h .= '<option value="' . $k . '"' . (($old['length_pref'] ?? 'any') === $k ? ' selected' : '') . '>' . $label . '</option>';
    }
    $h .= '</select></div></div>';
    $left = max(0, daily_limit() - usage_today());
    $h .= '<button class="btn big" type="submit">Generate names</button>'
        . '<p class="hint">' . $left . ' of ' . daily_limit() . ' free generations left today. No account needed to try.</p></form>';
    return $h;
}

function suggestion_card(array $s, int $briefId): string
{
    $fav = !empty($s['is_favorite']);
    $h = '<article class="card name-card" data-style="' . e($s['style']) . '" data-score="' . (int)$s['score'] . '">'
        . '<div class="name-head"><h3>' . e($s['name']) . '</h3>'
        . '<span class="score" title="Memorability / pronounceability score">' . (int)$s['score'] . '</span></div>'
        . '<p class="tagline">' . e($s['tagline']) . '</p>'
        . '<p class="why">' . e($s['rationale']) . '</p>'
        . '<p class="meta">Style: ' . e(naming_styles()[$s['style']]['label'] ?? $s['style']) . ' · ' . e($s['slug']) . '.com</p>'
        . '<div class="actions">'
        . '<form method="post" action="' . url('favorite') . '" class="inline">' . csrf_field()
        . '<input type="hidden" name="suggestion_id" value="' . (int)$s['id'] . '">'
        . '<input type="hidden" name="brief_id" value="' . $briefId . '">'
        . '<button class="btn ' . ($fav ? '' : 'ghost') . ' small" type="submit" aria-pressed="' . ($fav ? 'true' : 'false') . '">'
        . ($fav ? '★ Shortlisted' : '☆ Shortlist') . '</button></form>'
        . '<button class="btn ghost small" type="button" data-copy="' . e($s['name']) . '">Copy</button>'
        . '<span class="domain-check"><label class="sr" for="tld-' . (int)$s['id'] . '">Domain extension for ' . e($s['name']) . '</label>'
        . '<select id="tld-' . (int)$s['id'] . '" data-tld>';
    foreach (allowed_tlds() as $tld) $h .= '<option value="' . e($tld) . '">.' . e($tld) . '</option>';
    $h .= '</select><button class="btn ghost small" type="button" data-domain="' . e($s['slug']) . '" data-suggestion="' . (int)$s['id'] . '">Check domain</button></span>'
        . '</div><p class="domain-result" aria-live="polite"></p></article>';
    return $h;
}

/* ---------------- routes ---------------- */

try {
switch ($route) {

case 'home': {
    $stats = owner_stats();
    $body = '<section class="hero"><h1>Find a business name worth building on</h1>'
        . '<p>Tell us your industry and keywords. Get scored name ideas, check domains live via RDAP, '
        . 'shortlist favorites, compare them side by side, and export a report for trademark review.</p></section>'
        . brief_form()
        . '<section class="grid3">'
        . '<div class="card"><h2>1 · Brief</h2><p>Industry, keywords, style and tone shape every suggestion.</p></div>'
        . '<div class="card"><h2>2 · Check</h2><p>Timestamped RDAP domain checks. Unknown stays unknown — never guessed.</p></div>'
        . '<div class="card"><h2>3 · Shortlist &amp; export</h2><p>Compare favorites and export CSV or a printable report. '
        . 'You currently have ' . (int)$stats['favorites'] . ' shortlisted.</p></div></section>';
    layout('AI Business Name Generator', $body);
    break;
}

case 'generate': {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(url('home'));
    csrf_check();
    $brief = [
        'industry' => array_key_exists($_POST['industry'] ?? '', naming_industries()) ? $_POST['industry'] : 'other',
        'style' => array_key_exists($_POST['style'] ?? '', naming_styles()) ? $_POST['style'] : 'modern',
        'keywords' => mb_substr(trim((string)($_POST['keywords'] ?? '')), 0, 255),
        'tone' => in_array($_POST['tone'] ?? '', ['friendly', 'professional', 'luxury', 'energetic', 'calm'], true) ? $_POST['tone'] : 'friendly',
        'length_pref' => in_array($_POST['length_pref'] ?? '', ['any', 'short', 'long'], true) ? $_POST['length_pref'] : 'any',
        'seed' => max(0, (int)($_POST['seed'] ?? 0)),
    ];
    $kw = array_filter(array_map('trim', preg_split('/[,\s]+/', $brief['keywords']) ?: []));
    if (count($kw) > 5) { flash('Use up to 5 keywords.', 'error'); redirect(url('home')); }
    if (!consume_generation()) {
        flash('Daily generation limit reached (' . daily_limit() . '). Try again tomorrow or upgrade when premium is enabled.', 'error');
        redirect(url('pricing'));
    }
    [$suggestions, $source] = generate_names($brief, 24);
    if (!$suggestions) { flash('No names matched that brief. Loosen the length filter and retry.', 'error'); redirect(url('home')); }
    $id = save_brief($brief, $suggestions, $source);
    redirect(url('results', ['id' => $id]));
}

case 'results': {
    $id = (int)($_GET['id'] ?? 0);
    $brief = get_brief($id);
    if (!$brief) { http_response_code(404); layout('Not found', '<h1>Brief not found</h1><p>It may belong to another session or account.</p>'); break; }
    $styleFilter = (string)($_GET['style'] ?? '');
    $minScore = (int)($_GET['min_score'] ?? 0);
    $items = array_filter($brief['suggestions'], static function ($s) use ($styleFilter, $minScore) {
        return ($styleFilter === '' || $s['style'] === $styleFilter) && (int)$s['score'] >= $minScore;
    });
    $body = '<h1>Name ideas</h1><p class="meta">' . e(naming_industries()[$brief['industry']] ?? $brief['industry'])
        . ' · ' . e(naming_styles()[$brief['style']]['label'] ?? $brief['style'])
        . ($brief['keywords'] ? ' · keywords: ' . e($brief['keywords']) : '')
        . ' · source: ' . e($brief['source'] ?? 'built-in generator') . '</p>'
        . '<form method="get" class="card filters"><input type="hidden" name="r" value="results"><input type="hidden" name="id" value="' . $id . '">'
        . '<label>Style <select name="style"><option value="">All styles</option>';
    foreach (naming_styles() as $k => $s) {
        $body .= '<option value="' . e($k) . '"' . ($styleFilter === $k ? ' selected' : '') . '>' . e($s['label']) . '</option>';
    }
    $body .= '</select></label><label>Min score <input type="number" name="min_score" min="0" max="98" value="' . $minScore . '"></label>'
        . '<button class="btn small" type="submit">Filter</button>'
        . '<a class="btn ghost small" href="' . url('shortlist') . '">View shortlist</a></form>';
    if (!$items) $body .= '<div class="card"><p>No names match these filters. <a href="' . url('results', ['id' => $id]) . '">Clear filters</a>.</p></div>';
    $body .= '<section class="grid3">';
    foreach ($items as $s) $body .= suggestion_card($s, $id);
    $body .= '</section>'
        . '<form method="post" action="' . url('generate') . '" class="card">' . csrf_field()
        . '<input type="hidden" name="industry" value="' . e($brief['industry']) . '">'
        . '<input type="hidden" name="style" value="' . e($brief['style']) . '">'
        . '<input type="hidden" name="keywords" value="' . e($brief['keywords']) . '">'
        . '<input type="hidden" name="tone" value="' . e($brief['tone']) . '">'
        . '<input type="hidden" name="length_pref" value="' . e($brief['length_pref']) . '">'
        . '<input type="hidden" name="seed" value="' . ((int)$brief['seed'] + 1) . '">'
        . '<button class="btn" type="submit">Generate more names like these</button></form>';
    layout('Name ideas', $body);
    break;
}

case 'favorite': {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(url('home'));
    csrf_check();
    $sid = (int)($_POST['suggestion_id'] ?? 0);
    $state = toggle_favorite($sid);
    if ($state === null) { flash('That name is not in your workspace.', 'error'); }
    else flash($state ? 'Added to your shortlist.' : 'Removed from your shortlist.');
    $back = (string)($_POST['back'] ?? '');
    if ($back === 'shortlist') redirect(url('shortlist'));
    redirect(url('results', ['id' => (int)($_POST['brief_id'] ?? 0)]));
}

case 'domain': { // JSON endpoint (Fetch)
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
    csrf_check();
    $label = name_slug((string)($_POST['label'] ?? ''));
    $tld = (string)($_POST['tld'] ?? 'com');
    $result = check_domain($label, $tld);
    $sid = isset($_POST['suggestion_id']) ? (int)$_POST['suggestion_id'] : null;
    save_domain_check($sid ?: null, $result);
    header('Content-Type: application/json');
    echo json_encode($result);
    break;
}

case 'shortlist': {
    $items = shortlist_items();
    $body = '<h1>Your shortlist</h1>';
    if (!$items) {
        $body .= '<div class="card"><p>Nothing shortlisted yet. Generate names and tap ☆ Shortlist — choices are preserved here.</p>'
            . '<a class="btn" href="' . url('home') . '">Generate names</a></div>';
    } else {
        $body .= '<p class="meta">' . count($items) . ' name(s). Tick up to 4 to compare, or export the full shortlist.</p>'
            . '<form method="get" action="index.php"><input type="hidden" name="r" value="compare">'
            . '<div class="tablewrap"><table><thead><tr><th>Compare</th><th>Name</th><th>Score</th><th>Style</th><th>Industry</th><th>Last domain check</th><th></th></tr></thead><tbody>';
        foreach ($items as $s) {
            $dom = '—';
            if (!empty($s['last_domain'])) {
                [$d, $st] = array_pad(explode(':', (string)$s['last_domain'], 2), 2, '');
                $dom = e($d) . ' (' . e(str_replace('_', ' ', $st)) . ')';
            }
            $body .= '<tr><td><input type="checkbox" name="ids[]" value="' . (int)$s['id'] . '" aria-label="Compare ' . e($s['name']) . '"></td>'
                . '<td><strong>' . e($s['name']) . '</strong><br><span class="meta">' . e($s['tagline']) . '</span></td>'
                . '<td>' . (int)$s['score'] . '</td><td>' . e(naming_styles()[$s['style']]['label'] ?? $s['style']) . '</td>'
                . '<td>' . e(naming_industries()[$s['industry']] ?? $s['industry']) . '</td><td>' . $dom . '</td>'
                . '<td><form method="post" action="' . url('favorite') . '" class="inline">' . csrf_field()
                . '<input type="hidden" name="suggestion_id" value="' . (int)$s['id'] . '">'
                . '<input type="hidden" name="back" value="shortlist">'
                . '<button class="btn ghost small" type="submit">Remove</button></form> '
                . '<button class="btn ghost small" type="button" data-domain="' . e($s['slug']) . '" data-suggestion="' . (int)$s['id'] . '" data-tld-fixed="com">Check .com</button>'
                . '<p class="domain-result" aria-live="polite"></p></td></tr>';
        }
        $body .= '</tbody></table></div><button class="btn" type="submit">Compare selected</button> '
            . '<a class="btn ghost" href="' . url('export', ['format' => 'csv']) . '">Export CSV</a> '
            . '<a class="btn ghost" href="' . url('export', ['format' => 'html']) . '">Export printable report</a></form>';
    }
    layout('Shortlist', $body);
    break;
}

case 'compare': {
    $ids = array_map('intval', (array)($_GET['ids'] ?? []));
    $items = array_values(array_filter(shortlist_items(),
        static fn($s) => in_array((int)$s['id'], $ids, true)));
    if (count($items) < 2) {
        flash('Pick at least 2 shortlisted names to compare.', 'error');
        redirect(url('shortlist'));
    }
    $items = array_slice($items, 0, 4);
    $rows = ['Name' => 'name', 'Score' => 'score', 'Style' => 'style', 'Tagline' => 'tagline',
             'Why it works' => 'rationale', 'Domain base' => 'slug'];
    $body = '<h1>Compare shortlisted names</h1><div class="tablewrap"><table><tbody>';
    foreach ($rows as $label => $key) {
        $body .= '<tr><th scope="row">' . e($label) . '</th>';
        foreach ($items as $s) {
            $v = $key === 'style' ? (naming_styles()[$s['style']]['label'] ?? $s['style'])
                : ($key === 'slug' ? $s['slug'] . '.com' : $s[$key]);
            $body .= '<td>' . e($v) . '</td>';
        }
        $body .= '</tr>';
    }
    $body .= '</tbody></table></div><p class="hint">Scores rate memorability/pronounceability only — not legal availability.</p>'
        . '<a class="btn ghost" href="' . url('shortlist') . '">Back to shortlist</a>';
    layout('Compare names', $body);
    break;
}

case 'export': {
    $format = ($_GET['format'] ?? 'csv') === 'html' ? 'html' : 'csv';
    $items = shortlist_items();
    if (!$items) { flash('Shortlist is empty — nothing to export.', 'error'); redirect(url('shortlist')); }
    record_report($format, count($items));
    $disclaimer = 'Name ideas only. Domain status (if shown) is from public RDAP at check time and is NOT trademark or legal clearance. Obtain independent trademark review.';
    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="business-name-shortlist.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Name', 'Score', 'Style', 'Industry', 'Tagline', 'Rationale', 'Domain base', 'Last domain check']);
        foreach ($items as $s) {
            fputcsv($out, [$s['name'], $s['score'], $s['style'], $s['industry'], $s['tagline'],
                           $s['rationale'], $s['slug'] . '.com', $s['last_domain'] ?? '']);
        }
        fputcsv($out, []);
        fputcsv($out, [$disclaimer]);
        fclose($out);
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="business-name-report.html"');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Business name shortlist report</title>'
        . '<style>body{font-family:system-ui,sans-serif;max-width:800px;margin:2rem auto;padding:0 1rem}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ccc;padding:.5rem;text-align:left}</style></head><body>'
        . '<h1>Business name shortlist</h1><p>Generated ' . e(gmdate('Y-m-d H:i') . ' UTC') . ' by ' . e($siteName) . '.</p>'
        . '<table><tr><th>Name</th><th>Score</th><th>Style</th><th>Tagline</th><th>Last domain check</th></tr>';
    foreach ($items as $s) {
        echo '<tr><td><strong>' . e($s['name']) . '</strong></td><td>' . (int)$s['score'] . '</td><td>'
            . e($s['style']) . '</td><td>' . e($s['tagline']) . '</td><td>' . e($s['last_domain'] ?? 'not checked') . '</td></tr>';
    }
    echo '</table><p><em>' . e($disclaimer) . '</em></p></body></html>';
    exit;
}

case 'pricing': {
    $plans = (array)cfg('plans', []);
    $currency = (string)cfg('currency', 'INR');
    $symbol = $currency === 'INR' ? '₹' : $currency . ' ';
    $body = '<h1>Pricing</h1><section class="grid2">';
    foreach ($plans as $p) {
        $body .= '<div class="card"><h2>' . e($p['name']) . '</h2><p class="price">'
            . ($p['price'] > 0 ? $symbol . number_format((float)$p['price']) . '<span>/' . e($p['period']) . '</span>' : 'Free')
            . '</p><ul>';
        foreach ((array)$p['features'] as $f) $body .= '<li>' . e($f) . '</li>';
        $body .= '</ul>';
        $body .= $p['price'] > 0
            ? '<p class="hint">Online payment is not enabled yet (no gateway configured by the owner). '
              . 'No charge will be taken here.' . (cfg('support_email') ? ' Contact ' . e(cfg('support_email')) . ' to upgrade.' : '') . '</p>'
            : '<a class="btn" href="' . url('home') . '">Start free</a>';
        $body .= '</div>';
    }
    $body .= '</section><p class="hint">Prices are owner-configurable in <code>config/config.php</code>; taxes, if any, are set by the owner.</p>';
    layout('Pricing', $body);
    break;
}

case 'faq': {
    $qa = [
        ['Are these names legally available to use?', 'Not guaranteed. Suggestions are ideas. Domain checks use public RDAP and only indicate registration status at that moment. Always run an independent trademark search (and company-name registry check) before investing in a name.'],
        ['What does "likely available" mean for a domain?', 'No RDAP record was found for that exact domain. It is probably registrable, but confirm price and availability at a registrar — premium/reserved names can still be unavailable.'],
        ['What if a domain check says "unknown"?', 'The registry lookup failed or timed out. We show unknown rather than guessing. Try again later.'],
        ['Do I need an account?', 'No. Guests can generate, shortlist, check domains and export. An account (when the owner enables the database) keeps history across devices.'],
        ['Is there a daily limit?', 'Yes — ' . daily_limit() . ' generations per day on your current plan, enforced on the server to prevent abuse.'],
        ['Where do names come from?', 'A built-in naming engine combining your keywords, industry and style. If the owner configures an AI provider, results are labelled "AI provider"; otherwise the source is shown as the built-in generator.'],
    ];
    $body = '<h1>Frequently asked questions</h1>';
    foreach ($qa as [$q, $a]) $body .= '<div class="card"><h2>' . e($q) . '</h2><p>' . e($a) . '</p></div>';
    layout('FAQ', $body);
    break;
}

case 'privacy':
case 'terms': {
    $title = $route === 'privacy' ? 'Privacy policy' : 'Terms of use';
    $body = '<h1>' . $title . '</h1><div class="card"><p><strong>Placeholder for owner review.</strong> '
        . 'The site owner must replace this with their actual ' . strtolower($title) . ' before public launch. '
        . 'In brief, this app stores the briefs, shortlisted names and domain checks you create (in your session in demo mode, '
        . 'or in the owner\'s MySQL database when configured), plus account email and a hashed password if you register. '
        . 'Name suggestions are ideas only and carry no trademark or legal clearance.</p></div>';
    layout($title, $body);
    break;
}

case 'contact': {
    $email = (string)cfg('support_email', '');
    $body = '<h1>Contact / help</h1><div class="card">'
        . ($email !== '' ? '<p>Email us at <a href="mailto:' . e($email) . '">' . e($email) . '</a>.</p>'
                         : '<p>Support email is not configured yet by the site owner. See the <a href="' . url('faq') . '">FAQ</a> meanwhile.</p>')
        . '</div>';
    layout('Contact', $body);
    break;
}

case 'register': {
    if ($demoMode || $dbDown) { flash('Accounts need the database. Owner: run /install first.', 'error'); redirect(url('home')); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120);
        $email = trim((string)($_POST['email'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 10) {
            flash('Enter your name, a valid email, and a password of at least 10 characters.', 'error');
        } else {
            $id = create_user($name, $email, $pass);
            if ($id === null) flash('That email is already registered. Log in instead.', 'error');
            else {
                $newUser = find_user_by_email($email);
                if ($newUser) login_user($newUser);
                flash('Welcome! Your account keeps briefs and shortlists across devices.');
                redirect(url('dashboard'));
            }
        }
    }
    $body = '<h1>Create account</h1><form method="post" class="card form">' . csrf_field()
        . '<label for="name">Name</label><input id="name" name="name" required autocomplete="name">'
        . '<label for="email">Email</label><input id="email" name="email" type="email" required autocomplete="email">'
        . '<label for="password">Password <span class="hint">(10+ characters)</span></label>'
        . '<input id="password" name="password" type="password" required minlength="10" autocomplete="new-password">'
        . '<button class="btn big" type="submit">Sign up free</button></form>';
    layout('Sign up', $body);
    break;
}

case 'login': {
    if ($demoMode || $dbDown) { flash('Accounts need the database. Owner: run /install first.', 'error'); redirect(url('home')); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        // Simple per-session throttle; production owners should add IP rate limiting at the server.
        $_SESSION['login_tries'] = (int)($_SESSION['login_tries'] ?? 0) + 1;
        if ($_SESSION['login_tries'] > 10) { flash('Too many attempts. Wait a few minutes and retry.', 'error'); redirect(url('login')); }
        $user = find_user_by_email(trim((string)($_POST['email'] ?? '')));
        if ($user && password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
            unset($_SESSION['login_tries']);
            login_user($user);
            redirect(url('dashboard'));
        }
        flash('Email or password is incorrect.', 'error');
    }
    $body = '<h1>Log in</h1><form method="post" class="card form">' . csrf_field()
        . '<label for="email">Email</label><input id="email" name="email" type="email" required autocomplete="email">'
        . '<label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password">'
        . '<button class="btn big" type="submit">Log in</button>'
        . '<p class="hint"><a href="' . url('forgot') . '">Forgot password?</a> · <a href="' . url('register') . '">Create account</a></p></form>';
    layout('Log in', $body);
    break;
}

case 'logout': {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        audit('user.logout');
        unset($_SESSION['user']);
        session_regenerate_id(true);
        flash('Logged out.');
    }
    redirect(url('home'));
}

case 'forgot': {
    if ($demoMode || $dbDown) redirect(url('home'));
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $email = trim((string)($_POST['email'] ?? ''));
        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? find_user_by_email($email) : null;
        if ($user && cfg('mail.enabled')) {
            $token = bin2hex(random_bytes(32));
            $pdo = db();
            $st = $pdo->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at)
                                 VALUES (?,?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR), UTC_TIMESTAMP())');
            $st->execute([(int)$user['id'], hash('sha256', $token)]);
            $link = rtrim((string)cfg('site_url', ''), '/') . '/index.php?r=reset&token=' . $token;
            @mail($email, $siteName . ' password reset',
                "Reset your password within 1 hour:\n$link\nIf you did not request this, ignore this email.",
                'From: ' . (string)cfg('mail.from', 'no-reply@localhost'));
        }
        // Same message either way: no account enumeration, no fake "sent" claim.
        flash(cfg('mail.enabled')
            ? 'If that email has an account, a reset link is on its way (valid 1 hour).'
            : 'Password reset email is not enabled by the owner yet. Contact support to recover your account.');
        redirect(url('login'));
    }
    $body = '<h1>Forgot password</h1><form method="post" class="card form">' . csrf_field()
        . '<label for="email">Account email</label><input id="email" name="email" type="email" required>'
        . '<button class="btn big" type="submit">Send reset link</button></form>';
    layout('Forgot password', $body);
    break;
}

case 'reset': {
    if ($demoMode || $dbDown) redirect(url('home'));
    $token = (string)($_REQUEST['token'] ?? '');
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM password_reset_tokens
        WHERE token_hash=? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()');
    $st->execute([hash('sha256', $token)]);
    $row = $st->fetch();
    if (!$row) { flash('Reset link is invalid or expired.', 'error'); redirect(url('forgot')); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $pass = (string)($_POST['password'] ?? '');
        if (strlen($pass) < 10) { flash('Password must be at least 10 characters.', 'error'); }
        else {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')
                ->execute([password_hash($pass, PASSWORD_DEFAULT), (int)$row['user_id']]);
            $pdo->prepare('UPDATE password_reset_tokens SET used_at=UTC_TIMESTAMP() WHERE id=?')
                ->execute([(int)$row['id']]);
            $pdo->commit();
            flash('Password updated. Log in with your new password.');
            redirect(url('login'));
        }
    }
    $body = '<h1>Set a new password</h1><form method="post" class="card form">' . csrf_field()
        . '<input type="hidden" name="token" value="' . e($token) . '">'
        . '<label for="password">New password <span class="hint">(10+ characters)</span></label>'
        . '<input id="password" name="password" type="password" required minlength="10" autocomplete="new-password">'
        . '<button class="btn big" type="submit">Update password</button></form>';
    layout('Reset password', $body);
    break;
}

case 'dashboard': {
    $u = current_user();
    if (!$u) redirect(url('login'));
    $stats = owner_stats();
    $briefs = list_briefs(10);
    $body = '<h1>Dashboard</h1><section class="grid3">'
        . '<div class="card stat"><strong>' . (int)$stats['briefs'] . '</strong><span>briefs</span></div>'
        . '<div class="card stat"><strong>' . (int)$stats['favorites'] . '</strong><span>shortlisted</span></div>'
        . '<div class="card stat"><strong>' . usage_today() . ' / ' . daily_limit() . '</strong><span>generations today</span></div>'
        . '<div class="card stat"><strong>' . (int)$stats['domain_checks'] . '</strong><span>domain checks</span></div>'
        . '<div class="card stat"><strong>' . (int)$stats['reports'] . '</strong><span>reports exported</span></div>'
        . '<div class="card stat"><strong>' . e(ucfirst((string)($u['plan'] ?? 'free'))) . '</strong><span>plan</span></div></section>'
        . '<h2>Recent briefs</h2>';
    if (!$briefs) $body .= '<div class="card"><p>No briefs yet. <a href="' . url('home') . '">Generate your first names</a>.</p></div>';
    else {
        $body .= '<div class="tablewrap"><table><thead><tr><th>When (UTC)</th><th>Industry</th><th>Style</th><th>Keywords</th><th>Names</th><th></th></tr></thead><tbody>';
        foreach ($briefs as $b) {
            $body .= '<tr><td>' . e($b['created_at']) . '</td><td>' . e(naming_industries()[$b['industry']] ?? $b['industry']) . '</td>'
                . '<td>' . e($b['style']) . '</td><td>' . e($b['keywords']) . '</td><td>' . (int)$b['suggestion_count'] . '</td>'
                . '<td><a href="' . url('results', ['id' => (int)$b['id']]) . '">Open</a></td></tr>';
        }
        $body .= '</tbody></table></div>';
    }
    layout('Dashboard', $body);
    break;
}

case 'admin': {
    $u = current_user();
    if (!$u || ($u['role'] ?? '') !== 'admin') { http_response_code(403); layout('Forbidden', '<h1>Admins only</h1>'); break; }
    $pdo = db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $allowed = ['site_name', 'free_daily_limit', 'premium_daily_limit'];
        foreach ($allowed as $key) {
            if (!isset($_POST[$key])) continue;
            $val = mb_substr(trim((string)$_POST[$key]), 0, 200);
            if (str_ends_with($key, '_limit')) $val = (string)max(1, min(10000, (int)$val));
            $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
                           ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')
                ->execute([$key, $val]);
        }
        audit('admin.settings', 'updated site settings');
        flash('Settings saved.');
        redirect(url('admin'));
    }
    $count = static fn(string $t): int => (int)$pdo->query("SELECT COUNT(*) c FROM $t")->fetch()['c'];
    $body = '<h1>Admin</h1><section class="grid3">'
        . '<div class="card stat"><strong>' . $count('users') . '</strong><span>users</span></div>'
        . '<div class="card stat"><strong>' . $count('naming_briefs') . '</strong><span>briefs</span></div>'
        . '<div class="card stat"><strong>' . $count('domain_checks') . '</strong><span>domain checks</span></div>'
        . '<div class="card stat"><strong>' . $count('reports') . '</strong><span>reports</span></div></section>'
        . '<h2>Settings</h2><form method="post" class="card form">' . csrf_field()
        . '<label for="site_name">Site name</label><input id="site_name" name="site_name" value="' . e(setting_get('site_name', $siteName)) . '">'
        . '<label for="free_daily_limit">Free generations / day</label><input id="free_daily_limit" name="free_daily_limit" type="number" min="1" value="' . e(setting_get('free_daily_limit', '20')) . '">'
        . '<label for="premium_daily_limit">Premium generations / day</label><input id="premium_daily_limit" name="premium_daily_limit" type="number" min="1" value="' . e(setting_get('premium_daily_limit', '200')) . '">'
        . '<button class="btn" type="submit">Save settings</button>'
        . '<p class="hint">AI provider, payment gateway and mail are configured in <code>config/config.php</code> (secrets stay out of the database). '
        . 'Promote an admin with: <code>UPDATE users SET role=\'admin\' WHERE email=\'...\'</code></p></form>'
        . '<h2>Recent audit log</h2><div class="tablewrap"><table><thead><tr><th>When (UTC)</th><th>Owner</th><th>Action</th><th>Detail</th></tr></thead><tbody>';
    foreach ($pdo->query('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 25') as $row) {
        $body .= '<tr><td>' . e($row['created_at']) . '</td><td>' . e($row['owner_key']) . '</td>'
            . '<td>' . e($row['action']) . '</td><td>' . e($row['detail']) . '</td></tr>';
    }
    $body .= '</tbody></table></div>';
    layout('Admin', $body);
    break;
}

case 'sitemap': {
    header('Content-Type: application/xml; charset=utf-8');
    $base = rtrim((string)cfg('site_url', ''), '/');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach (['home', 'pricing', 'faq', 'privacy', 'terms', 'contact'] as $r) {
        echo '<url><loc>' . e($base . '/index.php?r=' . $r) . '</loc></url>';
    }
    echo '</urlset>';
    break;
}

case 'robots': {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nAllow: /\nDisallow: /index.php?r=dashboard\nDisallow: /index.php?r=admin\nDisallow: /index.php?r=results\n";
    break;
}

case 'health': {
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'php' => PHP_VERSION, 'db_configured' => db_configured(),
                      'db_connected' => db() !== null, 'demo_mode' => $demoMode]);
    break;
}

default: {
    http_response_code(404);
    layout('Page not found', '<h1>404 — page not found</h1><p><a href="' . url('home') . '">Go to the generator</a>.</p>');
}

}
} catch (Throwable $ex) {
    error_log('Unhandled: ' . $ex->getMessage());
    http_response_code(500);
    $detail = cfg('debug') ? '<pre>' . e($ex->getMessage()) . '</pre>' : '';
    layout('Something went wrong', '<h1>Something went wrong</h1><p>Please retry. If it persists, contact the site owner.</p>' . $detail);
}
