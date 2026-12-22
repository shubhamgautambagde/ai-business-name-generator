<?php
declare(strict_types=1);
/** Native PHP test script: php tests/run.php  (no DB or network needed) */
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/generator.php';
require dirname(__DIR__) . '/app/domain.php';

$fail = 0;
function check(string $label, bool $ok): void
{
    global $fail;
    echo ($ok ? "PASS" : "FAIL") . "  $label\n";
    if (!$ok) $fail++;
}

$brief = ['industry' => 'food', 'keywords' => 'fresh, urban', 'style' => 'modern',
          'tone' => 'friendly', 'length_pref' => 'any', 'seed' => 0];
$names = generate_names_local($brief, 24);
check('generates 24 names', count($names) === 24);
check('names are unique', count(array_unique(array_column($names, 'name'))) === 24);
check('scores within 35..98', array_reduce($names, fn($c, $n) => $c && $n['score'] >= 35 && $n['score'] <= 98, true));
check('every name has slug/tagline/rationale', array_reduce($names,
    fn($c, $n) => $c && $n['slug'] !== '' && $n['tagline'] !== '' && $n['rationale'] !== '', true));
check('no legal-clearance claim in rationale', array_reduce($names,
    fn($c, $n) => $c && stripos($n['rationale'], 'trademark') === false, true));

$more = generate_names_local(array_merge($brief, ['seed' => 1]), 24);
check('seed+1 gives a different set (more names)', array_column($names, 'name') !== array_column($more, 'name'));

$short = generate_names_local(array_merge($brief, ['length_pref' => 'short']), 24);
check('short filter respected', array_reduce($short,
    fn($c, $n) => $c && strlen(str_replace(' ', '', $n['name'])) <= 8, true));

$styles = array_unique(array_column($names, 'style'));
check('cross-style options exist for filtering', count($styles) > 1);
check('slug strips spaces/punct', name_slug('Fresh Nova!') === 'freshnova');
check('valid domain label accepted', valid_domain_label('fresh-nova1'));
check('invalid domain labels rejected', !valid_domain_label('-bad') && !valid_domain_label('bad_label') && !valid_domain_label('a.b'));
$bad = check_domain('bad_label', 'com');
check('invalid domain returns invalid, not available', $bad['status'] === 'invalid');
$badTld = check_domain('example', 'exe');
check('unsupported TLD rejected', $badTld['status'] === 'invalid');
check('RDAP url is fixed-host', str_starts_with(rdap_url('example.com', 'com'), 'https://rdap.verisign.com/'));
check('AI disabled without config (honest fallback)', generate_names_ai($brief)[0] === null);
check('score rewards pronounceable names', score_name('Novara', []) > score_name('Xqzstrp', []));

echo $fail === 0 ? "\nAll tests passed.\n" : "\n$fail test(s) FAILED.\n";
exit($fail === 0 ? 0 : 1);
