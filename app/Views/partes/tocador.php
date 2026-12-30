<?php // Ilustración del inicio: esmaltes y peine sobre el tocador. Cada frasco: x, ancho, alto, color, sombra.
$frascos = [[34, 92, 104, '#eda3b6', '#dc8aa0'], [138, 78, 132, '#f9c4cf', '#eeabba'], [228, 98, 96, '#bd6f86', '#a25a70'], [338, 82, 122, '#fffafb', '#f3dde3'], [432, 94, 108, '#e2909f', '#cd7888']]; ?>
<svg class="tocador" viewBox="0 0 560 320" preserveAspectRatio="xMidYMax meet" aria-hidden="true">
<g class="peine" transform="rotate(-24 300 120)"><rect x="60" y="34" width="470" height="44" rx="14"/><?php for ($i = 0; $i < 30; $i++): ?><path d="M<?= 74 + $i * 15 ?> 74h8v104q-4 9-8 0z"/><?php endfor ?></g>
<rect class="mesa" x="-1500" y="286" width="3500" height="34"/>
<?php foreach ($frascos as $i => [$x, $w, $h, $c, $s]): $y = 290 - $h; $m = $x + $w / 2; ?>
<path class="caida" d="M<?= $x + 10 ?> 290h<?= $w ?>l34 14h-<?= $w ?>z"/>
<clipPath id="f<?= $i ?>"><rect x="<?= $x ?>" y="<?= $y ?>" width="<?= $w ?>" height="<?= $h ?>" rx="20"/></clipPath>
<rect x="<?= $m - 13 ?>" y="<?= $y - 10 ?>" width="26" height="14" fill="<?= $s ?>"/>
<path class="tapa" d="M<?= $m - 19 ?> <?= $y - 6 ?>l5-88q14-8 28 0l5 88z"/><path class="brillo" d="M<?= $m - 12 ?> <?= $y - 12 ?>l4-78h6l-2 78z"/>
<g clip-path="url(#f<?= $i ?>)"><rect x="<?= $x ?>" y="<?= $y ?>" width="<?= $w ?>" height="<?= $h ?>" fill="<?= $c ?>"/><rect x="<?= $x + $w * .7 ?>" y="<?= $y ?>" width="<?= $w ?>" height="<?= $h ?>" fill="<?= $s ?>"/><rect x="<?= $x ?>" y="<?= 280 ?>" width="<?= $w ?>" height="12" fill="<?= $s ?>"/><rect x="<?= $x + 11 ?>" y="<?= $y + 16 ?>" width="7" height="<?= $h - 48 ?>" rx="3.5" fill="#fff" opacity=".55"/></g>
<?php endforeach ?></svg>
