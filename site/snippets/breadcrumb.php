<nav class="site-breadcrumb" aria-label="Percorso di navigazione">
  <ol class="site-breadcrumb__list">
    <li class="site-breadcrumb__item">
      <a
        class="site-breadcrumb__link"
        href="<?= $page->url() ?>"
        aria-current="page"
      ><?= $page->title()->esc() ?></a>
    </li>
  </ol>
</nav>
