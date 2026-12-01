<?php if ($page->uid() !== 'archivio') return; ?>
<nav class="orma-archive-menu" aria-label="Filtri archivio">
  <div class="orma-archive-menu__drawer" aria-hidden="true">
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
  </div>
  <div class="orma-archive-menu__bar">
    <ul class="orma-archive-menu__list">
      <li><button type="button" class="orma-archive-menu__item" data-filter="aa" aria-expanded="false">A.A.</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="anno" aria-expanded="false">ANNO</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="sezione" aria-expanded="false">SEZIONE</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="corso">CORSO</button></li>
    </ul>
  </div>
</nav>
