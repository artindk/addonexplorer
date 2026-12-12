<?php
declare(strict_types=1); require __DIR__.'/config.php'; require __DIR__.'/includes/functions.php';
$id=trim((string)($_GET['id']??''));$channel=(string)($_GET['kanaal']??'');$version=trim((string)($_GET['versie']??''));$channels=isset(API_ENDPOINTS[$channel])?[$channel]:['stable','beta','dev'];$data=loadChannels($channels);$addon=null;
foreach($data['items']as$i)if(($i['addonId']??null)===$id&&($i['channel']??null)===$channel&&(string)($i['addonVersionName']??'')===$version){$addon=$i;break;}
http_response_code($addon?200:404);layoutStart($addon?displayValue($addon['displayName']??null):'Add-on niet gevonden'); ?>
<p class="back"><a href="<?=h(indexReturnUrl($_GET['terug']??null))?>">← Terug naar het add-onoverzicht</a></p><?php if(!$addon):?><h1>Add-on niet gevonden</h1><p>Deze add-on is niet meer beschikbaar in de actuele lijst. Ga terug naar het overzicht om beschikbare add-ons te bekijken.</p><?php else:
$translationParams = [
    'addon' => (string)($addon['displayName'] ?? ''),
    'dev' => (string)($addon['publisher'] ?? ''),
    'addonstore' => 'Ja',
];

$homepage = trim((string)($addon['homepage'] ?? ''));
if ($homepage !== '') {
    $translationParams['downloadlink'] = $homepage;
}

$translationUrl = 'https://www.nvdanl.org/addons/vertalingen?' .
    http_build_query($translationParams, '', '&', PHP_QUERY_RFC3986);
?><article><p class="eyebrow">Add-oninformatie</p><h1><?=h(displayValue($addon['displayName']??null))?></h1><dl class="details">
<dt>Download</dt><dd><?=linkOrText($addon['URL']??null,'Download de add-on')?></dd><dt>Broncode</dt><dd><?=linkOrText($addon['sourceURL']??null,'Bekijk de broncode')?></dd><dt>Homepage</dt><dd><?=linkOrText($addon['homepage']??null,'Bezoek de homepage')?></dd>
<dt>Beschrijving</dt><dd class="description"><?=h(displayValue($addon['description']??null))?></dd><dt>Ontwikkelaar</dt><dd><?=h(displayValue($addon['publisher']??null))?></dd><dt>Versie</dt><dd><?=h(displayValue($addon['addonVersionName']??null))?></dd><dt>Kanaal</dt><dd><?=h(displayValue($addon['channel']??null))?></dd>
<dt>Licentie</dt><dd><?php if(safeUrl($addon['licenseURL']??null)):?><a href="<?=h(safeUrl($addon['licenseURL']))?>"><?=h(displayValue($addon['license']??null))?></a><?php else:?><?=h(displayValue($addon['license']??null))?><?php endif?></dd>
<dt>Compatibel met</dt><dd><?php $min=versionString($addon['minNVDAVersion']??null,true);$max=compatibleThrough($addon['lastTestedVersion']??null);if($min==='Onbekend'&&$max==='Onbekend')echo 'Niet beschikbaar';elseif($min==='Onbekend')echo 'Compatibel volgens de metadata tot en met '.h($max).'.';elseif($max==='Onbekend')echo 'NVDA '.h($min).' en hoger. De bovengrens is niet beschikbaar.';else echo 'NVDA '.h($min).' en hoger (tot en met '.h($max).').';?></dd>
<dt>Laatst getest met</dt><dd><?php $tested=versionString($addon['lastTestedVersion']??null,true);echo $tested==='Onbekend'?'Niet beschikbaar':'NVDA '.h($tested);?></dd><dt>SHA256-controlesom</dt><dd><?=h(displayValue($addon['sha256']??null))?></dd>
<dt>Bijgewerkt</dt><dd><?php $ts=$addon['submissionTime']??null;echo h(is_numeric($ts)?nlDate((int)floor((float)$ts/1000)):'Niet beschikbaar');?></dd></dl>
<p><a href="<?=h($translationUrl)?>">Vertaling voor deze add-on aanvragen</a></p>
</article><?php endif?><?php layoutEnd();
