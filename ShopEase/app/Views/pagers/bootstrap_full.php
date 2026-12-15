<?php

use CodeIgniter\Pager\PagerRenderer;

/** @var PagerRenderer $pager */
$pager->setSurroundCount(2);
?>
<nav aria-label="Navigasi halaman produk">
    <ul class="pagination pagination-sm mb-0 justify-content-end">
        <?php if ($pager->hasPrevious()): ?>
            <li class="page-item">
                <a class="page-link" href="<?= esc($pager->getFirst()) ?>" aria-label="Pertama">
                    &laquo;
                </a>
            </li>
            <li class="page-item">
                <a class="page-link" href="<?= esc($pager->getPrevious()) ?>" aria-label="Sebelumnya">
                    &lsaquo;
                </a>
            </li>
        <?php endif; ?>

        <?php foreach ($pager->links() as $link): ?>
            <li class="page-item <?= $link['active'] ? 'active' : '' ?>">
                <a class="page-link" href="<?= esc($link['uri']) ?>">
                    <?= esc($link['title']) ?>
                </a>
            </li>
        <?php endforeach; ?>

        <?php if ($pager->hasNext()): ?>
            <li class="page-item">
                <a class="page-link" href="<?= esc($pager->getNext()) ?>" aria-label="Berikutnya">
                    &rsaquo;
                </a>
            </li>
            <li class="page-item">
                <a class="page-link" href="<?= esc($pager->getLast()) ?>" aria-label="Terakhir">
                    &raquo;
                </a>
            </li>
        <?php endif; ?>
    </ul>
</nav>
