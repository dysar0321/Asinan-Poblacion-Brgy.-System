<?php
/** Expects $page, $totalPages and $pagerBase (URL without &p=). Shows a window of page links. */
if (($totalPages ?? 1) > 1):
    $from = max(1, $page - 3);
    $to   = min($totalPages, $page + 3);
    $link = static fn(int $n): string => e($pagerBase . '&p=' . $n);
?>
<nav class="pagination" aria-label="Pages">
    <?php if ($page > 1): ?><a href="<?= $link($page - 1) ?>" aria-label="Previous page">‹ Prev</a><?php endif; ?>
    <?php if ($from > 1): ?><a href="<?= $link(1) ?>">1</a><?php if ($from > 2): ?><span class="gap">…</span><?php endif; ?><?php endif; ?>
    <?php for ($i = $from; $i <= $to; $i++): ?>
        <a href="<?= $link($i) ?>" class="<?= $i === $page ? 'active' : '' ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($to < $totalPages): ?><?php if ($to < $totalPages - 1): ?><span class="gap">…</span><?php endif; ?><a href="<?= $link($totalPages) ?>"><?= $totalPages ?></a><?php endif; ?>
    <?php if ($page < $totalPages): ?><a href="<?= $link($page + 1) ?>" aria-label="Next page">Next ›</a><?php endif; ?>
</nav>
<?php endif; ?>
