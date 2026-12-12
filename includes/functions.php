<?php
declare(strict_types=1);

function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function displayValue(mixed $v): string { return is_scalar($v) && trim((string)$v)!=='' ? trim((string)$v) : 'Niet beschikbaar'; }
function validVersionObject(mixed $v): bool { if(!is_array($v)) return false; foreach(['major','minor','patch'] as $part) if(!array_key_exists($part,$v)||!is_int($v[$part])||$v[$part]<0)return false; return true; }
function versionString(mixed $v, bool $omitZero=false): string { if(!validVersionObject($v)) return 'Onbekend'; $p=[(string)$v['major'],(string)$v['minor'],(string)$v['patch']]; if($omitZero&&$p[2]==='0') array_pop($p); return implode('.',$p); }
function compatibleThrough(mixed $v): string { return validVersionObject($v)?'NVDA '.$v['major'].'.x':'Onbekend'; }
function safeUrl(mixed $url): ?string { if(!is_string($url)||trim($url)==='') return null; $p=parse_url(trim($url)); return $p&&strtolower($p['scheme']??'')==='https'&&!empty($p['host'])?trim($url):null; }
function linkOrText(mixed $url,string $label): string { $u=safeUrl($url); return $u?'<a href="'.h($u).'">'.h($label).'</a>':'Niet beschikbaar'; }
function recordKey(array $i): string { return implode('|',[(string)($i['addonId']??''),(string)($i['channel']??''),(string)($i['addonVersionName']??''),versionString($i['addonVersionNumber']??null)]); }
function cachePath(string $c): string { return CACHE_DIR.'/'.$c.'.json'; }
function readCache(string $c): ?array { $p=cachePath($c); if(!is_file($p)) return null; $d=json_decode((string)file_get_contents($p),true); return is_array($d)&&isset($d['items'],$d['updatedAt'])&&is_array($d['items'])?$d:null; }

/**
 * Haalt stabiele NVDA-releases op uit het officiële downloadarchief.
 * De 'stable'-verwijzing in de directory-index bepaalt de actuele standaardversie.
 * Alleen reguliere versienummers met de notatie YYYY.MINOR[.PATCH] worden opgenomen.
 */
function loadNvdaReleases(string $url): array {
    $cacheFile = CACHE_DIR . '/nvda-releases.json';
    $cache = null;

    if (is_file($cacheFile)) {
        $decoded = json_decode((string) file_get_contents($cacheFile), true);
        if (
            is_array($decoded)
            && isset($decoded['versions'], $decoded['latest'], $decoded['updatedAt'])
            && is_array($decoded['versions'])
            && is_string($decoded['latest'])
            && is_int($decoded['updatedAt'])
            && $decoded['versions'] !== []
        ) {
            $validVersions = array_values(array_filter(
                $decoded['versions'],
                static fn($version) => is_string($version)
                    && preg_match('/^\d{4}\.\d+(?:\.\d+)?$/', $version) === 1
            ));
            if ($validVersions !== [] && in_array($decoded['latest'], $validVersions, true)) {
                $cache = [
                    'versions' => $validVersions,
                    'latest' => $decoded['latest'],
                    'updatedAt' => $decoded['updatedAt'],
                ];
            }
        }
    }

    if ($cache !== null && time() - $cache['updatedAt'] < NVDA_RELEASES_CACHE_TTL) {
        return [
            'versions' => $cache['versions'],
            'latest' => $cache['latest'],
            'cached' => true,
            'error' => null,
        ];
    }

    $urlParts = parse_url($url);
    if (
        !$urlParts
        || strtolower($urlParts['scheme'] ?? '') !== 'https'
        || empty($urlParts['host'])
    ) {
        return [
            'versions' => $cache['versions'] ?? [],
            'latest' => $cache['latest'] ?? '',
            'cached' => $cache !== null,
            'error' => 'De URL van het NVDA-downloadarchief is ongeldig.',
        ];
    }

    $context = stream_context_create([
        'http' => [
            'timeout' => API_TIMEOUT,
            'ignore_errors' => true,
            'header' => "User-Agent: NVDA-NL-Addonverkenner/1.0\r\n",
        ],
    ]);

    $body = @file_get_contents($url, false, $context);
    $status = 0;
    foreach ($http_response_header ?? [] as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $match)) {
            $status = (int) $match[1];
        }
    }

    if ($body === false || $status < 200 || $status >= 300) {
        return [
            'versions' => $cache['versions'] ?? [],
            'latest' => $cache['latest'] ?? '',
            'cached' => $cache !== null,
            'error' => 'Het NVDA-downloadarchief is niet bereikbaar of reageert niet correct.',
        ];
    }

    $versions = [];
    $latest = '';

    // De directory-index groepeert iedere map in een <li>. Bij de symlink
    // 'stable' staat de doelversie in het daaropvolgende element .target,
    // niet in de href (die alleen naar stable/ verwijst).
    if (preg_match_all('/<li\b[^>]*>(.*?)<\/li>/is', $body, $entries, PREG_SET_ORDER)) {
        foreach ($entries as $entry) {
            $entryHtml = $entry[1];

            if (!preg_match('/<a\b[^>]*>(.*?)<\/a>/is', $entryHtml, $anchor)) {
                continue;
            }

            $label = trim(html_entity_decode(strip_tags($anchor[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            if ($label === 'stable') {
                if (preg_match('/<span\b[^>]*class\s*=\s*["\'][^"\']*\btarget\b[^"\']*["\'][^>]*>(.*?)<\/span>/is', $entryHtml, $targetMatch)) {
                    $targetText = trim(html_entity_decode(strip_tags($targetMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if (preg_match('/(\d{4}\.\d+(?:\.\d+)?)\s*$/', $targetText, $versionMatch)) {
                        $latest = $versionMatch[1];
                    }
                }
                continue;
            }

            // Hiermee vallen beta's, release candidates en de afwijkende 0.x-versies af.
            if (preg_match('/^\d{4}\.\d+(?:\.\d+)?$/', $label)) {
                $versions[$label] = $label;
            }
        }
    }

    if ($latest === '') {
        return [
            'versions' => $cache['versions'] ?? [],
            'latest' => $cache['latest'] ?? '',
            'cached' => $cache !== null,
            'error' => 'De actuele stabiele NVDA-versie kon niet uit het downloadarchief worden vastgesteld.',
        ];
    }

    // Neem de stabiele verwijzing altijd op, ook als de directory-index de doelmap niet apart vermeldt.
    $versions[$latest] = $latest;
    $versions = array_values($versions);
    usort($versions, static fn($a, $b) => version_compare($b, $a));

    if (!in_array($latest, $versions, true) || $versions === []) {
        return [
            'versions' => $cache['versions'] ?? [],
            'latest' => $cache['latest'] ?? '',
            'cached' => $cache !== null,
            'error' => 'De versielijst uit het NVDA-downloadarchief is onvolledig.',
        ];
    }

    if (!is_dir(CACHE_DIR)) {
        @mkdir(CACHE_DIR, 0750, true);
    }

    $cacheData = [
        'versions' => $versions,
        'latest' => $latest,
        'updatedAt' => time(),
    ];

    if (is_dir(CACHE_DIR)) {
        $temporaryFile = $cacheFile . '.' . bin2hex(random_bytes(5)) . '.tmp';
        $json = json_encode($cacheData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json !== false && @file_put_contents($temporaryFile, $json, LOCK_EX) !== false) {
            @rename($temporaryFile, $cacheFile);
        }
    }

    return [
        'versions' => $versions,
        'latest' => $latest,
        'cached' => false,
        'error' => null,
    ];
}

function validPayload(string $body, string $expectedChannel): ?array { try{$d=json_decode($body,true,512,JSON_THROW_ON_ERROR);}catch(Throwable){return null;} if(!is_array($d)||!array_is_list($d))return null; $stringFields=['displayName','URL','description','sha256','addonVersionName','channel','publisher','sourceURL','license','homepage','licenseURL']; foreach($d as $i){if(!is_array($i)||!isset($i['addonId'])||!is_string($i['addonId'])||trim($i['addonId'])===''||!isset($i['channel'])||!is_string($i['channel'])||$i['channel']!==$expectedChannel)return null; foreach($stringFields as $field)if(array_key_exists($field,$i)&&!is_string($i[$field]))return null; foreach(['minNVDAVersion','lastTestedVersion','addonVersionNumber'] as $field)if(array_key_exists($field,$i)&&!validVersionObject($i[$field]))return null; if(array_key_exists('submissionTime',$i)&&!is_int($i['submissionTime']))return null;} return $d; }
function fetchChannel(string $c): array { $cache=readCache($c); if($cache&&time()-(int)$cache['updatedAt']<CACHE_TTL)return ['items'=>$cache['items'],'updatedAt'=>$cache['updatedAt'],'cached'=>false,'error'=>null]; $ctx=stream_context_create(['http'=>['timeout'=>API_TIMEOUT,'ignore_errors'=>true,'header'=>"Accept: application/json\r\nUser-Agent: NVDA-NL-Addonverkenner/1.0\r\n"]]); $body=@file_get_contents(API_ENDPOINTS[$c],false,$ctx); $status=0; foreach($http_response_header??[] as $head)if(preg_match('/^HTTP\/\S+\s+(\d{3})/',$head,$m))$status=(int)$m[1]; $items=$body!==false&&$status>=200&&$status<300?validPayload($body,$c):null; if($items!==null){if(!is_dir(CACHE_DIR))@mkdir(CACHE_DIR,0750,true);$r=['items'=>$items,'updatedAt'=>time()];$tmp=cachePath($c).'.'.bin2hex(random_bytes(5)).'.tmp';if(@file_put_contents($tmp,json_encode($r,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),LOCK_EX)!==false)@rename($tmp,cachePath($c));return ['items'=>$items,'updatedAt'=>time(),'cached'=>false,'error'=>null];} $reason=$body===false?'De API is niet bereikbaar of reageert te laat.':(($status<200||$status>=300)?'De API gaf een foutstatus terug.':'De API stuurde ongeldige of onverwachte gegevens.'); if($cache)return ['items'=>$cache['items'],'updatedAt'=>$cache['updatedAt'],'cached'=>true,'error'=>$reason]; return ['items'=>[],'updatedAt'=>null,'cached'=>false,'error'=>$reason]; }
function loadChannels(array $channels): array { $items=$updates=$errors=[];$used=false;foreach($channels as $c){$r=fetchChannel($c);foreach($r['items'] as $i)$items[recordKey($i)]=$i;if($r['updatedAt'])$updates[]=(int)$r['updatedAt'];if($r['cached'])$used=true;if($r['error'])$errors[]=ucfirst($c).': '.$r['error'];}return ['items'=>array_values($items),'updatedAt'=>$updates?min($updates):null,'cached'=>$used,'errors'=>$errors]; }
function nlDate(?int $ts): string { if(!$ts)return 'Niet beschikbaar';$m=[1=>'januari','februari','maart','april','mei','juni','juli','augustus','september','oktober','november','december'];$d=(new DateTimeImmutable('@'.$ts))->setTimezone(new DateTimeZone('Europe/Amsterdam'));return $d->format('j').' '.$m[(int)$d->format('n')].' '.$d->format('Y'); }
function detailUrl(array $i, array $returnParams = []): string {
    $allowed = ['zoek', 'kanaal', 'compatibel_met', 'sorteer', 'richting', 'toepassen'];
    $returnParams = array_intersect_key($returnParams, array_flip($allowed));
    $returnParams = array_filter($returnParams, static fn($value) => is_scalar($value));

    $params = [
        'id' => $i['addonId'] ?? '',
        'kanaal' => $i['channel'] ?? '',
        'versie' => $i['addonVersionName'] ?? '',
    ];

    if ($returnParams !== []) {
        $params['terug'] = http_build_query($returnParams);
    }

    return 'addon.php?' . http_build_query($params);
}

function indexReturnUrl(mixed $query): string {
    if (!is_string($query) || $query === '') {
        return 'index.php';
    }

    parse_str($query, $params);

    $allowed = ['zoek', 'kanaal', 'compatibel_met', 'sorteer', 'richting', 'toepassen'];
    $returnParams = [];

    foreach ($allowed as $key) {
        if (!array_key_exists($key, $params) || !is_scalar($params[$key])) {
            continue;
        }

        $value = (string) $params[$key];

        if ($key === 'kanaal' && !in_array($value, ['stable', 'beta', 'dev', 'all'], true)) {
            continue;
        }
        if ($key === 'compatibel_met' && $value !== 'alle' && preg_match('/^\\d{4}\\.\\d+(?:\\.\\d+)?$/', $value) !== 1) {
            continue;
        }
        if ($key === 'sorteer' && !in_array($value, ['naam', 'versie', 'kanaal', 'min', 'getest', 'ontwikkelaar'], true)) {
            continue;
        }
        if ($key === 'richting' && !in_array($value, ['oplopend', 'aflopend'], true)) {
            continue;
        }
        if ($key === 'toepassen' && $value !== '1') {
            continue;
        }

        $returnParams[$key] = $value;
    }

    $queryString = http_build_query($returnParams);
    return 'index.php' . ($queryString !== '' ? '?' . $queryString : '');
}
function layoutStart(string $title): void { ?><!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=h($title)?> | <?=h(APP_TITLE)?></title><link rel="stylesheet" href="assets/style.css"></head><body><a class="skip" href="#inhoud">Ga naar de inhoud</a><header class="site-header"><div class="container"><a class="brand" href="index.php"><?=h(APP_TITLE)?></a></div></header><main id="inhoud" class="container"><?php }
function layoutEnd(): void { ?></main><footer class="site-footer"><div class="container"><p>Een initiatief van <a href="https://www.nvdanl.org">NVDA-NL</a>.</p><p><a href="https://www.nvdanl.org/addons">Informatie over add-ons</a> · <a href="https://www.nvdanl.org/privacy">Privacyverklaring</a></p></div></footer></body></html><?php }
