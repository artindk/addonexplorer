<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';

$channels = [
    'stable' => 'Stabiel',
    'beta' => 'Beta',
    'dev' => 'Ontwikkeling',
    'all' => 'Alle kanalen',
];

$channel = isset($_GET['kanaal']) && isset($channels[(string) $_GET['kanaal']])
    ? (string) $_GET['kanaal']
    : 'stable';

$applied = isset($_GET['toepassen']);
$query = $applied ? trim((string) ($_GET['zoek'] ?? '')) : '';
$selectedNvdaVersion = $applied
    ? trim((string) ($_GET['compatibel_met'] ?? ''))
    : '';

$sort = $applied && in_array(
    $_GET['sorteer'] ?? '',
    ['naam', 'versie', 'kanaal', 'min', 'getest', 'ontwikkelaar'],
    true
) ? (string) $_GET['sorteer'] : 'naam';

$dir = $applied && ($_GET['richting'] ?? '') === 'aflopend'
    ? 'aflopend'
    : 'oplopend';

// Haal de stabiele NVDA-releases op. De URL staat in config.php;
// de ophaal- en cachelogica wordt in includes/functions.php afgehandeld.
$nvdaReleases = loadNvdaReleases(NVDA_RELEASES_URL);
$nvdaVersions = $nvdaReleases['versions'] ?? [];
$latestNvdaVersion = (string) ($nvdaReleases['latest'] ?? '');

if ($latestNvdaVersion === '' && $nvdaVersions !== []) {
    $latestNvdaVersion = (string) $nvdaVersions[0];
}

// De nieuwste stabiele NVDA-versie is de standaardselectie.
// 'alle' schakelt de compatibiliteitscontrole uit.
if ($selectedNvdaVersion === '') {
    $selectedNvdaVersion = $latestNvdaVersion;
}

if (
    $selectedNvdaVersion !== 'alle'
    && !in_array($selectedNvdaVersion, $nvdaVersions, true)
) {
    $selectedNvdaVersion = $latestNvdaVersion;
}

$data = loadChannels($channel === 'all' ? ['stable', 'beta', 'dev'] : [$channel]);
$items = $data['items'];

// Zoek op naam, ontwikkelaar of beschrijving.
if ($query !== '') {
    $items = array_values(array_filter($items, static function ($i) use ($query) {
        $searchable = implode(' ', array_map(
            static fn($v) => is_scalar($v) ? (string) $v : '',
            [
                $i['displayName'] ?? '',
                $i['publisher'] ?? '',
                $i['description'] ?? '',
            ]
        ));

        return mb_stripos($searchable, $query, 0, 'UTF-8') !== false;
    }));
}

// Filter op de geselecteerde NVDA-versie.
// De minimale vereiste versie moet gelijk aan of lager zijn dan de selectie.
// De hoofdserie van de laatst geteste versie moet gelijk aan of hoger zijn.
if ($selectedNvdaVersion !== '' && $selectedNvdaVersion !== 'alle') {
    preg_match('/^(\d{4})\./', $selectedNvdaVersion, $selectedSeries);
    $selectedMajor = isset($selectedSeries[1]) ? (int) $selectedSeries[1] : 0;

    $items = array_values(array_filter($items, static function ($i) use ($selectedNvdaVersion, $selectedMajor) {
        $minimumVersion = versionString($i['minNVDAVersion'] ?? null, true);
        if ($minimumVersion === 'Onbekend' || version_compare($minimumVersion, $selectedNvdaVersion, '>')) {
            return false;
        }

        $lastTestedVersion = versionString($i['lastTestedVersion'] ?? null, true);
        if (!preg_match('/^(\d{4})\./', $lastTestedVersion, $testedSeries)) {
            return false;
        }

        return (int) $testedSeries[1] >= $selectedMajor;
    }));
}

$sortVal = static fn($i) => match ($sort) {
    'versie' => (string) ($i['addonVersionName'] ?? ''),
    'kanaal' => (string) ($i['channel'] ?? ''),
    'min' => versionString($i['minNVDAVersion'] ?? null),
    'getest' => versionString($i['lastTestedVersion'] ?? null),
    'ontwikkelaar' => (string) ($i['publisher'] ?? ''),
    default => (string) ($i['displayName'] ?? ''),
};

usort(
    $items,
    static fn($a, $b) => strnatcasecmp($sortVal($a), $sortVal($b))
        * ($dir === 'aflopend' ? -1 : 1)
);

layoutStart('Add-ons doorzoeken');
?>
<section class="intro">
    <p class="eyebrow">De officiële NV Access Add-on Store, in het Nederlands</p>
    <h1><?= h(APP_TITLE) ?></h1>
    <p>Je kunt de functionaliteit van NVDA uitbreiden met zogenoemde add-ons. Dit zijn kleine programma's die je binnen NVDA installeert. Ze kunnen functies aan NVDA toevoegen, de werking met specifieke programma's verbeteren, of ondersteuning toevoegen voor extra brailleleesregels of TTS-stemmen.</p>
    <p>De NVDA-NL Add-onverkenner is een door NVDA-NL ontwikkelde Nederlandstalige webinterface voor de officiële NV Access Add-on Store. Hiermee kun je beschikbare add-ons doorzoeken en informatie over de verschillende add-ons en versies bekijken.</p>
    <p>De officiële Add-on Store is ook rechtstreeks vanuit NVDA toegankelijk via de optie ‘Add-on store’ onder het menu Extra.</p>
</section>

<div class="notice" role="note" aria-labelledby="veiligheidswaarschuwing">
    <strong id="veiligheidswaarschuwing">Let op: veiligheid en verantwoordelijkheid</strong>
    <p>Add-ons in de Add-on Store zijn ontwikkeld door derden. NV Access voert een basiscontrole uit op de metadata, maar de ontwikkelaar blijft verantwoordelijk voor de juiste werking van een add-on.</p>
    <p>Daarnaast worden add-ons automatisch gescand via VirusTotal. De resultaten van deze scans zijn ook beschikbaar vanuit de ingebouwde Add-on Store in NVDA.</p>
    <p>Ook voor de veiligheid van een add-on blijft de ontwikkelaar verantwoordelijk. NV Access en NVDA-NL kunnen de veiligheid van add-ons niet garanderen.</p>
</div>

<section class="panel" aria-labelledby="zoekkop">
    <h2 id="zoekkop">Add-ons zoeken en filteren</h2>
    <form method="get" action="index.php">
        <div class="form-grid">
            <div class="field">
                <label for="zoek">Zoeken op naam, ontwikkelaar of beschrijving</label>
                <input id="zoek" name="zoek" type="search" value="<?= h($query) ?>">
            </div>

            <div class="field">
                <label for="kanaal">Releasekanaal</label>
                <select id="kanaal" name="kanaal">
                    <?php foreach ($channels as $k => $v): ?>
                        <option value="<?= h($k) ?>" <?= $channel === $k ? 'selected' : '' ?>><?= h($v) ?></option>
                    <?php endforeach ?>
                </select>
            </div>

            <div class="field">
                <label for="compatibel_met">Compatibel met</label>
                <select id="compatibel_met" name="compatibel_met">
                    <?php if ($latestNvdaVersion !== ''): ?>
                        <option value="<?= h($latestNvdaVersion) ?>" <?= $selectedNvdaVersion === $latestNvdaVersion ? 'selected' : '' ?>>NVDA <?= h($latestNvdaVersion) ?></option>
                    <?php endif ?>
                    <?php foreach ($nvdaVersions as $version): ?>
                        <?php if ((string) $version === $latestNvdaVersion) continue; ?>
                        <option value="<?= h((string) $version) ?>" <?= $selectedNvdaVersion === (string) $version ? 'selected' : '' ?>>NVDA <?= h((string) $version) ?></option>
                    <?php endforeach ?>
                    <option value="alle" <?= $selectedNvdaVersion === 'alle' ? 'selected' : '' ?>>Alle versies</option>
                </select>
            </div>

            <div class="field">
                <label for="sorteer">Sorteren op</label>
                <select id="sorteer" name="sorteer">
                    <?php foreach ([
                        'naam' => 'Naam',
                        'versie' => 'Versie',
                        'kanaal' => 'Releasekanaal',
                        'min' => 'Minimale NVDA-versie',
                        'getest' => 'Laatst geteste NVDA-versie',
                        'ontwikkelaar' => 'Ontwikkelaar',
                    ] as $k => $v): ?>
                        <option value="<?= h($k) ?>" <?= $sort === $k ? 'selected' : '' ?>><?= h($v) ?></option>
                    <?php endforeach ?>
                </select>
            </div>

            <div class="field">
                <label for="richting">Sorteervolgorde</label>
                <select id="richting" name="richting">
                    <option value="oplopend" <?= $dir === 'oplopend' ? 'selected' : '' ?>>Oplopend</option>
                    <option value="aflopend" <?= $dir === 'aflopend' ? 'selected' : '' ?>>Aflopend</option>
                </select>
            </div>
        </div>

        <div class="actions">
            <button type="submit" name="toepassen" value="1">Toepassen</button>
            <a class="button secondary" href="index.php">Wissen</a>
        </div>
    </form>
</section>

<section>
    <div class="section-heading">
        <div>
            <h2>Beschikbare add-ons</h2>
            <p class="muted">Kanaal: <?= h($channels[$channel]) ?> · <?= count($items) ?> <?= count($items) === 1 ? 'add-on gevonden' : 'add-ons gevonden' ?></p>
        </div>
        <p class="muted">Gegevens bijgewerkt: <?= h(nlDate($data['updatedAt'])) ?><?= $data['cached'] ? ' (cache)' : '' ?></p>
    </div>

    <?php if ($data['errors']): ?>
        <div class="notice" role="status">
            <strong>Niet alle gegevens konden worden vernieuwd.</strong>
            <?= h(implode(' ', $data['errors'])) ?>
            <?php if ($data['cached']): ?>
                Eerder opgeslagen gegevens uit de cache worden getoond waar beschikbaar.
            <?php endif ?>
        </div>
    <?php endif ?>

    <?php if (!$data['items'] && $data['errors']): ?>
        <p class="notice">De Add-on Store is nu niet bereikbaar en er is geen eerder opgeslagen lijst beschikbaar. Probeer het later opnieuw.</p>
    <?php elseif (!$data['items']): ?>
        <p class="notice" role="status">De Add-on Store heeft op dit moment geen add-ons in dit kanaal.</p>
    <?php elseif (!$items): ?>
        <p class="notice" role="status">Geen add-ons gevonden voor deze zoekopdracht en filters. Pas je instellingen aan en probeer het opnieuw.</p>
    <?php else: ?>
        <div class="table-wrap" role="region" aria-label="Add-onresultaten" tabindex="0">
            <table>
                <caption class="visually-hidden">Add-ons in kanaal <?= h($channels[$channel]) ?></caption>
                <thead>
                    <tr>
                        <th scope="col">Naam</th>
                        <th scope="col">Versie</th>
                        <th scope="col">Kanaal</th>
                        <th scope="col">Minimale NVDA-versie</th>
                        <th scope="col">Compatibel t/m</th>
                        <th scope="col">Ontwikkelaar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $i): ?>
                        <tr>
                            <th scope="row">
                                <a href="<?= h(detailUrl($i, $_GET)) ?>"><?= h(displayValue($i['displayName'] ?? null)) ?></a>
                            </th>
                            <td><?= h(displayValue($i['addonVersionName'] ?? null)) ?></td>
                            <td><?= h(displayValue($i['channel'] ?? null)) ?></td>
                            <td><?= h(versionString($i['minNVDAVersion'] ?? null, true)) ?></td>
                            <td><?= h(compatibleThrough($i['lastTestedVersion'] ?? null)) ?></td>
                            <td><?= h(displayValue($i['publisher'] ?? null)) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>

<?php layoutEnd(); ?>
