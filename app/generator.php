<?php
declare(strict_types=1);

/**
 * Built-in naming engine (no external service required).
 * If an owner-configured AI endpoint is set, it is tried first and any
 * failure falls back here with the source disclosed to the user.
 * Suggestions are ideas only — never a trademark/legal clearance.
 */

function naming_styles(): array
{
    return [
        'modern'  => ['label' => 'Modern',  'parts' => ['Nova', 'Nex', 'Flux', 'Loop', 'Pulse', 'Vertex', 'Orbit', 'Shift']],
        'classic' => ['label' => 'Classic', 'parts' => ['Heritage', 'Sterling', 'Crown', 'Trust', 'Legacy', 'Royal', 'Prime', 'Union']],
        'playful' => ['label' => 'Playful', 'parts' => ['Bloop', 'Ziggy', 'Poppy', 'Wobble', 'Sunny', 'Peppy', 'Mango', 'Bubbles']],
        'premium' => ['label' => 'Premium', 'parts' => ['Aurelia', 'Velvet', 'Opal', 'Maison', 'Elite', 'Lumiere', 'Regal', 'Noir']],
        'tech'    => ['label' => 'Tech',    'parts' => ['Byte', 'Stack', 'Cloud', 'Data', 'Pixel', 'Kernel', 'Circuit', 'Vector']],
        'eco'     => ['label' => 'Eco',     'parts' => ['Verda', 'Leaf', 'Terra', 'Bloom', 'Root', 'Meadow', 'Fern', 'Sprout']],
        'minimal' => ['label' => 'Minimal', 'parts' => ['Arc', 'Mono', 'Form', 'Line', 'Pure', 'Nord', 'Aero', 'Kite']],
        'bold'    => ['label' => 'Bold',    'parts' => ['Forge', 'Titan', 'Blaze', 'Summit', 'Iron', 'Vantage', 'Apex', 'Strike']],
    ];
}

function naming_industries(): array
{
    return [
        'technology' => 'Technology / SaaS', 'retail' => 'Retail / E-commerce',
        'food' => 'Food & Beverage', 'health' => 'Health & Wellness',
        'finance' => 'Finance', 'realestate' => 'Real Estate',
        'education' => 'Education', 'beauty' => 'Beauty & Salon',
        'fashion' => 'Fashion', 'logistics' => 'Logistics',
        'consulting' => 'Consulting', 'hospitality' => 'Hospitality / Travel',
        'fitness' => 'Fitness', 'creative' => 'Creative / Media', 'other' => 'Other',
    ];
}

function industry_words(string $industry): array
{
    $map = [
        'technology' => ['Soft', 'Systems', 'Labs', 'Works', 'Hub'],
        'retail' => ['Mart', 'Store', 'Kart', 'Bazaar', 'Nest'],
        'food' => ['Kitchen', 'Taste', 'Fork', 'Oven', 'Spice'],
        'health' => ['Care', 'Well', 'Clinic', 'Vita', 'Heal'],
        'finance' => ['Capital', 'Wealth', 'Fin', 'Ledger', 'Vault'],
        'realestate' => ['Homes', 'Estates', 'Properties', 'Nest', 'Spaces'],
        'education' => ['Academy', 'Learn', 'Scholars', 'Mind', 'Class'],
        'beauty' => ['Glow', 'Studio', 'Bliss', 'Aura', 'Sheen'],
        'fashion' => ['Thread', 'Vogue', 'Atelier', 'Wear', 'Label'],
        'logistics' => ['Cargo', 'Move', 'Freight', 'Route', 'Port'],
        'consulting' => ['Advisory', 'Partners', 'Group', 'Edge', 'Bridge'],
        'hospitality' => ['Stay', 'Suites', 'Voyage', 'Haven', 'Inn'],
        'fitness' => ['Fit', 'Strong', 'Motion', 'Pulse', 'Gym'],
        'creative' => ['Studio', 'Media', 'Canvas', 'Frame', 'Craft'],
        'other' => ['Works', 'Group', 'Co', 'Hub', 'Studio'],
    ];
    return $map[$industry] ?? $map['other'];
}

function clean_word(string $w): string
{
    $w = preg_replace('/[^A-Za-z]/', '', $w) ?? '';
    return $w === '' ? '' : ucfirst(strtolower($w));
}

function keyword_roots(array $keywords): array
{
    $roots = [];
    foreach ($keywords as $k) {
        $c = clean_word($k);
        if (strlen($c) < 3) continue;
        $roots[] = $c;
        if (strlen($c) > 5) $roots[] = substr($c, 0, 5);
        if (strlen($c) > 4) $roots[] = substr($c, 0, 4) . 'a';
        // Drop a trailing vowel variant for coined forms
        if (preg_match('/[aeiou]$/i', $c) && strlen($c) > 4) $roots[] = substr($c, 0, -1);
    }
    return array_values(array_unique($roots));
}

function name_slug(string $name): string
{
    $s = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $name) ?? '');
    return $s;
}

function score_name(string $name, array $keywords): int
{
    $len = strlen($name);
    $score = 70;
    if ($len >= 5 && $len <= 10) $score += 12;
    elseif ($len > 14) $score -= 10;
    $vowels = preg_match_all('/[aeiou]/i', $name);
    $ratio = $len ? $vowels / $len : 0;
    if ($ratio >= 0.3 && $ratio <= 0.55) $score += 10;   // pronounceable balance
    if (preg_match('/[^aeiou]{4,}/i', $name)) $score -= 12; // hard consonant cluster
    if (preg_match('/(.)\1\1/', $name)) $score -= 8;
    foreach ($keywords as $k) {
        if ($k !== '' && stripos($name, $k) !== false) { $score += 6; break; }
    }
    return max(35, min(98, $score));
}

/**
 * @param array $brief industry, keywords(string), style, tone, length_pref, seed(int page)
 * @return array<int,array{name:string,style:string,score:int,rationale:string,tagline:string,slug:string}>
 */
function generate_names_local(array $brief, int $count = 24): array
{
    $industry = (string)($brief['industry'] ?? 'other');
    $style = (string)($brief['style'] ?? 'modern');
    $styles = naming_styles();
    if (!isset($styles[$style])) $style = 'modern';
    $keywords = array_filter(array_map('trim', preg_split('/[,\s]+/', (string)($brief['keywords'] ?? '')) ?: []));
    $roots = keyword_roots($keywords);
    $styleParts = $styles[$style]['parts'];
    $indWords = industry_words($industry);
    $seed = (int)($brief['seed'] ?? 0);
    $lengthPref = (string)($brief['length_pref'] ?? 'any');

    // Deterministic shuffle so "more names" (seed+1) yields a fresh, stable set.
    $rng = static function (array $arr, int $salt) use ($seed): array {
        usort($arr, static fn($a, $b) => strcmp(
            hash('sha256', $seed . '|' . $salt . '|' . $a),
            hash('sha256', $seed . '|' . $salt . '|' . $b)
        ));
        return $arr;
    };
    $roots = $rng($roots ?: ['Bright'], 1);
    $styleParts = $rng($styleParts, 2);
    $indWords = $rng($indWords, 3);
    $otherStyles = $rng(array_keys(array_diff_key($styles, [$style => true])), 4);

    $candidates = []; // name => style key
    $add = static function (string $name, string $st) use (&$candidates): void {
        $name = preg_replace('/\s+/', ' ', trim($name)) ?? '';
        if (strlen(str_replace(' ', '', $name)) < 4) return;
        $candidates[strtolower($name)] ??= ['name' => $name, 'style' => $st];
    };

    foreach ($roots as $r) {
        foreach ($styleParts as $p) { $add($r . $p, $style); $add($p . $r, $style); }
        foreach ($indWords as $w) { $add($r . ' ' . $w, $style); $add($r . $w, $style); }
        $add($r . 'ly', $style); $add($r . 'ora', $style); $add($r . 'io', $style);
    }
    foreach ($styleParts as $p) {
        foreach ($indWords as $w) { $add($p . ' ' . $w, $style); $add($p . $w, $style); }
    }
    // A few cross-style options so style filtering has something to show.
    foreach (array_slice($otherStyles, 0, 3) as $os) {
        foreach (array_slice($styles[$os]['parts'], 0, 4) as $p) {
            $add($roots[0] . $p, $os);
            $add($p . ' ' . $indWords[0], $os);
        }
    }

    $list = array_values($candidates);
    $list = $rng(array_map(static fn($c) => $c['name'], $list), 5);
    $byName = [];
    foreach ($candidates as $c) $byName[$c['name']] = $c;

    $out = [];
    $indLabel = naming_industries()[$industry] ?? 'your industry';
    foreach ($list as $name) {
        $compact = strlen(str_replace(' ', '', $name));
        if ($lengthPref === 'short' && $compact > 8) continue;
        if ($lengthPref === 'long' && $compact < 9) continue;
        $st = $byName[$name]['style'];
        $out[] = [
            'name' => $name,
            'style' => $st,
            'score' => score_name(str_replace(' ', '', $name), $keywords),
            'rationale' => sprintf('%s feel, built for %s%s.', $styles[$st]['label'], $indLabel,
                $keywords ? ' around “' . implode(', ', array_slice($keywords, 0, 2)) . '”' : ''),
            'tagline' => tagline_for($name, $industry),
            'slug' => name_slug($name),
        ];
        if (count($out) >= $count) break;
    }
    usort($out, static fn($a, $b) => $b['score'] <=> $a['score']);
    return $out;
}

function tagline_for(string $name, string $industry): string
{
    $first = explode(' ', $name)[0];
    $map = [
        'technology' => "$first — software that moves at your speed.",
        'retail' => "$first — shop smart, live well.",
        'food' => "$first — made fresh, served with love.",
        'health' => "$first — care you can trust.",
        'finance' => "$first — grow with confidence.",
        'realestate' => "$first — find your place.",
        'education' => "$first — learn beyond limits.",
        'beauty' => "$first — glow, every day.",
        'fashion' => "$first — wear your story.",
        'logistics' => "$first — delivered, on time.",
        'consulting' => "$first — clarity for growth.",
        'hospitality' => "$first — stay a little longer.",
        'fitness' => "$first — stronger every day.",
        'creative' => "$first — ideas, beautifully made.",
    ];
    return $map[$industry] ?? "$first — built for what's next.";
}

/**
 * Optional AI provider call. Returns [suggestions|null, sourceLabel].
 * Never fabricates a provider success: any error returns null for fallback.
 */
function generate_names_ai(array $brief, int $count = 24): array
{
    $endpoint = (string)cfg('ai.endpoint', '');
    $key = (string)cfg('ai.api_key', '');
    $model = (string)cfg('ai.model', '');
    if ($endpoint === '' || $key === '' || $model === '' || !function_exists('curl_init')) {
        return [null, 'built-in generator'];
    }
    $prompt = 'Suggest ' . $count . ' original business names. Industry: ' . ($brief['industry'] ?? '')
        . '. Keywords: ' . ($brief['keywords'] ?? '') . '. Style: ' . ($brief['style'] ?? '')
        . '. Tone: ' . ($brief['tone'] ?? '') . '. Reply ONLY with a JSON array of objects '
        . '{"name":"...","rationale":"one short sentence","tagline":"..."}. No trademark claims.';
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
        CURLOPT_POSTFIELDS => json_encode([
            'model' => $model,
            'messages' => [['role' => 'user', 'content' => $prompt]],
            'temperature' => 0.9,
        ]),
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($body === false || $code < 200 || $code >= 300) return [null, 'built-in generator (AI provider unavailable)'];
    $data = json_decode((string)$body, true);
    $text = $data['choices'][0]['message']['content'] ?? '';
    if (!preg_match('/\[.*\]/s', (string)$text, $m)) return [null, 'built-in generator (AI reply unusable)'];
    $rows = json_decode($m[0], true);
    if (!is_array($rows)) return [null, 'built-in generator (AI reply unusable)'];
    $keywords = array_filter(array_map('trim', preg_split('/[,\s]+/', (string)($brief['keywords'] ?? '')) ?: []));
    $out = [];
    foreach ($rows as $r) {
        $name = trim((string)($r['name'] ?? ''));
        if ($name === '' || strlen($name) > 60) continue;
        $out[] = [
            'name' => $name, 'style' => (string)($brief['style'] ?? 'modern'),
            'score' => score_name(str_replace(' ', '', $name), $keywords),
            'rationale' => mb_substr((string)($r['rationale'] ?? ''), 0, 200),
            'tagline' => mb_substr((string)($r['tagline'] ?? tagline_for($name, (string)($brief['industry'] ?? 'other'))), 0, 120),
            'slug' => name_slug($name),
        ];
        if (count($out) >= $count) break;
    }
    return $out ? [$out, 'AI provider'] : [null, 'built-in generator (AI reply empty)'];
}

function generate_names(array $brief, int $count = 24): array
{
    [$ai, $source] = generate_names_ai($brief, $count);
    if ($ai !== null) return [$ai, $source];
    return [generate_names_local($brief, $count), $source];
}
