<?php if ($page->uid() !== 'archivio') return; ?>
<nav class="orma-archive-menu" aria-label="Filtri archivio">
  <div class="orma-archive-menu__drawer" aria-hidden="true">
    <div class="orma-archive-menu__drawer-inner">
      <ul class="orma-archive-menu__sublist" data-submenu="aa" hidden>
        <li><button type="button" class="orma-archive-menu__item" data-option="2025/26" tabindex="-1">2025/26</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-option="2026/27" tabindex="-1">2026/27</button></li>
        <li class="orma-archive-menu__clear-slot"><button type="button" class="orma-archive-menu__item orma-archive-menu__clear" data-clear-filter="aa" aria-label="Deseleziona A.A." tabindex="-1">x</button></li>
      </ul>
      <ul class="orma-archive-menu__sublist" data-submenu="anno" hidden>
        <li><button type="button" class="orma-archive-menu__item" data-option="PRIMO" tabindex="-1">PRIMO</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-option="SECONDO" tabindex="-1">SECONDO</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-option="TERZO" tabindex="-1">TERZO</button></li>
        <li class="orma-archive-menu__clear-slot"><button type="button" class="orma-archive-menu__item orma-archive-menu__clear" data-clear-filter="anno" aria-label="Deseleziona Anno" tabindex="-1">x</button></li>
      </ul>
      <ul class="orma-archive-menu__sublist" data-submenu="sezione" hidden>
        <li><button type="button" class="orma-archive-menu__item" data-option="AAAAA" tabindex="-1">AAAAA</button></li>
        <li><button type="button" class="orma-archive-menu__item" data-option="BBBBB" tabindex="-1">BBBBB</button></li>
        <li class="orma-archive-menu__clear-slot"><button type="button" class="orma-archive-menu__item orma-archive-menu__clear" data-clear-filter="sezione" aria-label="Deseleziona Sezione" tabindex="-1">x</button></li>
      </ul>
      <ul class="orma-archive-menu__sublist orma-archive-menu__sublist--corso" data-submenu="corso" hidden>
        <li data-year="PRIMO"><button type="button" class="orma-archive-menu__item" data-option="Geometria per il Design" tabindex="-1">Geometria per il Design</button></li>
        <li data-year="PRIMO"><button type="button" class="orma-archive-menu__item" data-option="Laboratorio di design della comunicazione 1" tabindex="-1">Laboratorio di design della comunicazione 1</button></li>
        <li data-year="PRIMO"><button type="button" class="orma-archive-menu__item" data-option="Laboratorio di design del prodotto 1" tabindex="-1">Laboratorio di design del prodotto 1</button></li>
        <li data-year="PRIMO"><button type="button" class="orma-archive-menu__item" data-option="Laboratorio di disegno per il progetto" tabindex="-1">Laboratorio di disegno per il progetto</button></li>
        <li data-year="PRIMO"><button type="button" class="orma-archive-menu__item" data-option="Modellistica per il design" tabindex="-1">Modellistica per il design</button></li>
        <li data-year="PRIMO"><button type="button" class="orma-archive-menu__item" data-option="Rappresentazione digitale 2d" tabindex="-1">Rappresentazione digitale 2d</button></li>
        <li data-year="PRIMO"><button type="button" class="orma-archive-menu__item" data-option="Rappresentazione digitale 3d" tabindex="-1">Rappresentazione digitale 3d</button></li>
        <li data-year="SECONDO"><button type="button" class="orma-archive-menu__item" data-option="Laboratorio di design della comunicazione 2" tabindex="-1">Laboratorio di design della comunicazione 2</button></li>
        <li data-year="SECONDO"><button type="button" class="orma-archive-menu__item" data-option="Laboratorio di design del prodotto 2" tabindex="-1">Laboratorio di design del prodotto 2</button></li>
        <li data-year="SECONDO"><button type="button" class="orma-archive-menu__item" data-option="Laboratorio di video e multimedia" tabindex="-1">Laboratorio di video e multimedia</button></li>
        <li data-year="SECONDO"><button type="button" class="orma-archive-menu__item" data-option="Laboratorio web design e multimedia" tabindex="-1">Laboratorio web design e multimedia</button></li>
        <li data-year="SECONDO"><button type="button" class="orma-archive-menu__item" data-option="Tecnologia dei materiali per il design" tabindex="-1">Tecnologia dei materiali per il design</button></li>
        <li data-year="TERZO"><button type="button" class="orma-archive-menu__item" data-option="Laboratorio di design della comunicazione 3" tabindex="-1">Laboratorio di design della comunicazione 3</button></li>
        <li data-year="TERZO"><button type="button" class="orma-archive-menu__item" data-option="Laboratorio di design della comunicazione 4" tabindex="-1">Laboratorio di design della comunicazione 4</button></li>
        <li data-year="TERZO"><button type="button" class="orma-archive-menu__item" data-option="Laboratorio di design del prodotto 3" tabindex="-1">Laboratorio di design del prodotto 3</button></li>
        <li data-year="TERZO"><button type="button" class="orma-archive-menu__item" data-option="Laboratorio di design del prodotto 4" tabindex="-1">Laboratorio di design del prodotto 4</button></li>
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
