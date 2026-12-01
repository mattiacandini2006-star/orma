<?php if ($page->uid() !== 'archivio') return; ?>
<nav class="orma-archive-menu" aria-label="Filtri archivio">
  <div class="orma-archive-menu__drawer" data-submenu="aa" aria-hidden="true">
    <ul class="orma-archive-menu__sublist">
      <li><button type="button" class="orma-archive-menu__item" data-aa="2025/26" tabindex="-1">2025/26</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-aa="2026/27" tabindex="-1">2026/27</button></li>
    </ul>
  </div>
  <div class="orma-archive-menu__bar">
    <ul class="orma-archive-menu__list">
      <li><button type="button" class="orma-archive-menu__item" data-filter="aa" aria-expanded="false">A.A.</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="anno">ANNO</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="sezione">SEZIONE</button></li>
      <li><button type="button" class="orma-archive-menu__item" data-filter="corso">CORSO</button></li>
    </ul>
  </div>
</nav>
