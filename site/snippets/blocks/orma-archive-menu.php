<?php
$sheetUrl = trim((string)$block->content()->get('sheet_url')->value());
$corsiByYear = [];

if ($sheetUrl !== '' && class_exists('OrmaArchiveSheet')) {
  $filters = OrmaArchiveSheet::buildFilterOptions(OrmaArchiveSheet::getItems($sheetUrl));
  $aaItems = $filters['aa'];
  $annoItems = $filters['anno'];
  $sezioneItems = $filters['sezione'];
  $corsiByYear = $filters['corsiByYear'];
} else {
  $aaItems = $block->aa()->isNotEmpty()
    ? $block->aa()->split(',')
    : ['2025/2026', '2026/2027'];

  $annoItems = $block->anno()->isNotEmpty()
    ? $block->anno()->split(',')
    : ['Primo', 'Secondo', 'Terzo'];

  $sezioneItems = $block->sezione()->isNotEmpty()
    ? $block->sezione()->split(',')
    : ['A', 'B'];

  $extractCourses = function ($field, array $fallback) {
    if ($field->isNotEmpty()) {
      $list = [];
      foreach ($field->toStructure() as $item) {
        $title = trim($item->title()->value());
        if ($title !== '') {
          $list[] = $title;
        }
      }
      if (!empty($list)) {
        return $list;
      }
    }
    return $fallback;
  };

  $annoKey1 = strtoupper(trim($annoItems[0] ?? 'PRIMO'));
  $annoKey2 = strtoupper(trim($annoItems[1] ?? 'SECONDO'));
  $annoKey3 = strtoupper(trim($annoItems[2] ?? 'TERZO'));

  $corsiByYear = [
    $annoKey1 => $extractCourses($block->corsi_primo(), [
      'Geometria per il Design',
      'Laboratorio di design della comunicazione 1',
      'Laboratorio di design del prodotto 1',
      'Laboratorio di disegno per il progetto',
      'Modellistica per il design',
      'Rappresentazione digitale 2d',
      'Rappresentazione digitale 3d',
    ]),
    $annoKey2 => $extractCourses($block->corsi_secondo(), [
      'Laboratorio di design della comunicazione 2',
      'Laboratorio di design del prodotto 2',
      'Laboratorio di video e multimedia',
      'Laboratorio web design e multimedia',
      'Tecnologia dei materiali per il design',
    ]),
    $annoKey3 => $extractCourses($block->corsi_terzo(), [
      'Laboratorio di design della comunicazione 3',
      'Laboratorio di design della comunicazione 4',
      'Laboratorio di design del prodotto 3',
      'Laboratorio di design del prodotto 4',
    ]),
  ];
}
?>
<nav class="orma-archive-menu" aria-label="Filtri archivio">
  <div class="orma-archive-menu__drawer" aria-hidden="true">
    <div class="orma-archive-menu__drawer-inner">
      <ul class="orma-archive-menu__sublist" data-submenu="aa" hidden>
        <?php foreach ($aaItems as $val): $val = trim((string)$val); if ($val === '') continue; ?>
          <li><button type="button" class="orma-archive-menu__item" data-option="<?= esc($val, 'attr') ?>" tabindex="-1"><?= esc($val) ?></button></li>
        <?php endforeach ?>
        <li class="orma-archive-menu__clear-slot"><button type="button" class="orma-archive-menu__item orma-archive-menu__clear" data-clear-filter="aa" aria-label="Deseleziona A.A." tabindex="-1">x</button></li>
      </ul>
      <ul class="orma-archive-menu__sublist" data-submenu="anno" hidden>
        <?php foreach ($annoItems as $val): $val = mb_strtoupper(trim((string)$val), 'UTF-8'); if ($val === '') continue; ?>
          <li><button type="button" class="orma-archive-menu__item" data-option="<?= esc($val, 'attr') ?>" tabindex="-1"><?= esc($val) ?></button></li>
        <?php endforeach ?>
        <li class="orma-archive-menu__clear-slot"><button type="button" class="orma-archive-menu__item orma-archive-menu__clear" data-clear-filter="anno" aria-label="Deseleziona Anno" tabindex="-1">x</button></li>
      </ul>
      <ul class="orma-archive-menu__sublist" data-submenu="sezione" hidden>
        <?php foreach ($sezioneItems as $val): $val = mb_strtoupper(trim((string)$val), 'UTF-8'); if ($val === '') continue; ?>
          <li><button type="button" class="orma-archive-menu__item" data-option="<?= esc($val, 'attr') ?>" tabindex="-1"><?= esc($val) ?></button></li>
        <?php endforeach ?>
        <li class="orma-archive-menu__clear-slot"><button type="button" class="orma-archive-menu__item orma-archive-menu__clear" data-clear-filter="sezione" aria-label="Deseleziona Sezione" tabindex="-1">x</button></li>
      </ul>
      <ul class="orma-archive-menu__sublist orma-archive-menu__sublist--corso" data-submenu="corso" hidden>
        <?php foreach ($corsiByYear as $yearKey => $courses): ?>
          <?php foreach ($courses as $val): $val = trim((string)$val); if ($val === '') continue; ?>
            <li data-year="<?= esc($yearKey, 'attr') ?>"><button type="button" class="orma-archive-menu__item" data-option="<?= esc($val, 'attr') ?>" tabindex="-1"><?= esc($val) ?></button></li>
          <?php endforeach ?>
        <?php endforeach ?>
        <li class="orma-archive-menu__clear-slot"><button type="button" class="orma-archive-menu__item orma-archive-menu__clear" data-clear-filter="corso" aria-label="Deseleziona Corso" tabindex="-1">x</button></li>
      </ul>
    </div>
  </div>
  <div class="orma-archive-menu__bar">
    <ul class="orma-archive-menu__list">
      <li><button type="button" class="orma-archive-menu__item" data-filter="aa" data-default-label="A.A." aria-expanded="false">A.A.</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="anno" data-default-label="ANNO" aria-expanded="false">ANNO</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="sezione" data-default-label="SEZIONE" aria-expanded="false">SEZIONE</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="corso" data-default-label="CORSO" aria-expanded="false">CORSO</button></li>
    </ul>
  </div>
</nav>
