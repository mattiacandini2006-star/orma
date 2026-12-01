<?php if ($page->uid() !== 'archivio') return; ?>
<nav class="orma-archive-menu" aria-label="Filtri archivio">
  <div class="orma-archive-menu__drawer" aria-hidden="true">
    <div class="orma-archive-menu__drawer-inner">
      <ul class="orma-archive-menu__sublist" data-submenu="aa" hidden>
        <li><button type="button" class="orma-archive-menu__item" data-aa="2025/26" tabindex="-1">2025/26</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-aa="2026/27" tabindex="-1">2026/27</button></li>
      </ul>
      <ul class="orma-archive-menu__sublist" data-submenu="anno" hidden>
        <li><button type="button" class="orma-archive-menu__item" data-anno="primo" tabindex="-1">PRIMO</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-anno="secondo" tabindex="-1">SECONDO</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-anno="terzo" tabindex="-1">TERZO</button></li>
      </ul>
      <ul class="orma-archive-menu__sublist" data-submenu="sezione" hidden>
        <li><button type="button" class="orma-archive-menu__item" data-sezione="aaaaa" tabindex="-1">AAAAA</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-sezione="bbbbb" tabindex="-1">BBBBB</button></li>
      </ul>
      <ul class="orma-archive-menu__sublist orma-archive-menu__sublist--corso" data-submenu="corso" hidden>
        <li><button type="button" class="orma-archive-menu__item" data-corso="geometria-per-il-design" tabindex="-1">Geometria per il Design</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-corso="laboratorio-di-design-della-comunicazione-1" tabindex="-1">Laboratorio di design della comunicazione 1</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-corso="laboratorio-di-design-del-prodotto-1" tabindex="-1">Laboratorio di design del prodotto 1</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-corso="laboratorio-di-disegno-per-il-progetto" tabindex="-1">Laboratorio di disegno per il progetto</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-corso="modellistica-per-il-design" tabindex="-1">Modellistica per il design</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-corso="rappresentazione-digitale-2d" tabindex="-1">Rappresentazione digitale 2d</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-corso="rappresentazione-digitale-3d" tabindex="-1">Rappresentazione digitale 3d</button></li>
      </ul>
    </div>
  </div>
  <div class="orma-archive-menu__bar">
    <ul class="orma-archive-menu__list">
      <li><button type="button" class="orma-archive-menu__item" data-filter="aa" aria-expanded="false">A.A.</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="anno" aria-expanded="false">ANNO</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="sezione" aria-expanded="false">SEZIONE</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="corso" aria-expanded="false">CORSO</button></li>
    </ul>
  </div>
</nav>
