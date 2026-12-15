<?php

use App\Models\ProductModel;

/** @var array<string, mixed> $product */
?>
<div class="col" data-product-category="<?= esc($product['category_slug']) ?>">
    <article class="se-product-card h-100 d-flex flex-column">
        <div class="se-product-thumb">
            <a href="<?= site_url('produk/' . $product['slug']) ?>" class="d-block w-100 h-100">
                <img src="<?= ProductModel::assetUrl($product['image']) ?>" alt="<?= esc($product['name']) ?>">
            </a>

            <?php if (! empty($product['badge'])): ?>
                <span class="se-badge-promo"><?= esc($product['badge']) ?></span>
            <?php endif; ?>

            <div class="coza-quick-add">
                <form action="<?= site_url('keranjang/tambah') ?>" method="post" class="m-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="slug" value="<?= esc($product['slug']) ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="coza-quick-btn" <?= (int) $product['stock'] < 1 ? 'disabled' : '' ?>>
                        <?= (int) $product['stock'] < 1 ? 'Stok Habis' : '+ Keranjang' ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="pt-3 d-flex flex-column flex-grow-1">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <a href="<?= site_url('kategori/' . $product['category_slug']) ?>" class="text-decoration-none text-muted" style="font-size: 12px;">
                    <?= esc($product['category_name']) ?>
                </a>
                <span style="font-size: 12px;" class="<?= (int) $product['stock'] <= 5 ? 'text-danger fw-medium' : 'text-muted' ?>">
                    Stok <?= esc($product['stock']) ?>
                </span>
            </div>

            <h3 class="mb-1" style="font-size: 14px; line-height: 1.4;">
                <a href="<?= site_url('produk/' . $product['slug']) ?>" class="coza-prod-title">
                    <?= esc($product['name']) ?>
                </a>
            </h3>

            <div class="d-flex align-items-baseline gap-2 mt-auto pt-1">
                <span class="se-price-current"><?= esc(ProductModel::formatRupiah($product['price'])) ?></span>
                <?php if (! empty($product['original_price']) && $product['original_price'] > $product['price']): ?>
                    <span class="se-price-old"><?= esc(ProductModel::formatRupiah($product['original_price'])) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </article>
</div>
