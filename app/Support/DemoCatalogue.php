<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/** Data-only mapping for the owner-approved local demonstration batch. */
final class DemoCatalogue
{
    public const BATCH = 'samass-demo-v1';
    public const FIRST_ID = 10001;
    public const DATE = '2026-11-25';

    /** Repository-owned synthetic input; independent of cwd and user profile. */
    public static function sourceDirectory(): string
    {
        return dirname(__DIR__, 2).'/fixtures/catalogue/'.self::BATCH;
    }

    public static function identifier(string $value, string $prefix, int $maximum): int
    {
        if (!preg_match('/^'.preg_quote($prefix, '/').'-(\d{2,3})$/D', $value, $m)
            || (int) $m[1] < 1 || (int) $m[1] > $maximum) {
            throw new RuntimeException('Invalid demonstration identifier.');
        }
        return 10000 + (int) $m[1];
    }

    public static function price(string $value): string
    {
        if (!preg_match('/^[1-9][0-9]{0,15}$/D', $value)) {
            throw new RuntimeException('Demonstration prices must be positive whole FCFA within DECIMAL(18,2).');
        }
        return $value.'.00';
    }

    public static function image(string $root, string $relative): string
    {
        if (!preg_match('~^(?:products/batch-[0-9]{2}|categories|shops|branding)/[a-z0-9][a-z0-9.-]*\.(?:jpg|png)$~D', $relative)) {
            throw new RuntimeException('Unsafe demonstration image path.');
        }
        $base = str_replace('\\', '/', (string) realpath($root));
        $path = str_replace('\\', '/', (string) realpath($root.'/'.$relative));
        if ($base === '' || !str_starts_with($path, $base.'/') || !is_file($path)) {
            throw new RuntimeException('Demonstration image missing or outside its source directory.');
        }
        $size = getimagesize($path);
        $mime = str_ends_with($relative, '.png') ? 'image/png' : 'image/jpeg';
        if ($size === false || $size['mime'] !== $mime || $size[0] < 100 || $size[1] < 100) {
            throw new RuntimeException('Invalid demonstration image.');
        }
        return $path;
    }

    private static function csv(string $path, string $key, int $count): array
    {
        $stream = fopen($path, 'rb');
        if ($stream === false) { throw new RuntimeException('Catalogue CSV is not readable.'); }
        try {
            $header = fgetcsv($stream, 0, ',', '"', '');
            if (!is_array($header)) { throw new RuntimeException('Catalogue header missing.'); }
            $header[0] = ltrim($header[0], "\xEF\xBB\xBF");
            $rows = [];
            while (($values = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                if ($values === [null]) { continue; }
                if (count($values) !== count($header)) { throw new RuntimeException('Catalogue field count mismatch.'); }
                $row = array_combine($header, $values);
                if (!isset($row[$key]) || isset($rows[$row[$key]])) { throw new RuntimeException('Duplicate or missing catalogue key.'); }
                foreach ($row as $value) {
                    if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) { throw new RuntimeException('Invalid catalogue text.'); }
                }
                $rows[$row[$key]] = $row;
            }
            if (count($rows) !== $count) { throw new RuntimeException('Unexpected catalogue record count.'); }
            return $rows;
        } finally { fclose($stream); }
    }

    public static function load(string $root): array
    {
        $categories = self::csv($root.'/catalogue/samass-category-catalogue.csv', 'category_id', 22);
        $shops = self::csv($root.'/catalogue/samass-shop-catalogue.csv', 'shop_id', 4);
        $products = self::csv($root.'/catalogue/samass-product-catalogue.csv', 'product_id', 99);
        $rows = ['categorie' => [], 'client' => [], 'information' => [], 'produit' => []];
        $files = $sourceHashes = [];
        $addImage = static function (string $relative, string $destination) use ($root, &$files): void {
            $path = self::image($root, $relative);
            if (isset($files[$destination])) { throw new RuntimeException('Duplicate image destination.'); }
            $files[$destination] = ['source' => $path, 'sha256' => hash_file('sha256', $path)];
        };
        foreach ($categories as $source => $c) {
            $image = 'Image_categorie/'.self::BATCH.'/'.basename($c['relative_image_path']);
            $addImage($c['relative_image_path'], $image);
            $rows['categorie'][] = ['id' => self::identifier($source, 'CAT', 22), 'libelle_fr' => $c['name_fr'], 'libelle_en' => $c['name_en'], 'image_categorie' => $image];
        }
        foreach ($shops as $source => $s) {
            $image = 'Image_produit/'.self::BATCH.'/shops/'.basename($s['relative_logo_path']);
            $addImage($s['relative_logo_path'], $image);
            // Public display labels only. NULL credentials never create a usable account.
            $rows['client'][] = ['id' => self::identifier($source, 'SHP', 4), 'nom' => $s['shop_name'], 'prenom' => 'Demo',
                'raison_sociale' => $s['shop_name'], 'profil' => 'Vendeur', 'photo' => $image, 'etat' => 'Inactif',
                'roles' => 0, 'email' => null, 'password' => null, 'code' => null];
        }
        $categoryCounts = $shopCounts = [];
        $provisional = [];
        foreach ($products as $source => $p) {
            if (!isset($categories[$p['category_id']], $shops[$p['shop_id']])
                || $p['category_en'] !== $categories[$p['category_id']]['name_en'] || $p['shop_name'] !== $shops[$p['shop_id']]['shop_name']
                || basename($p['relative_image_path']) !== $p['filename']) {
                throw new RuntimeException('Catalogue relationship or filename mismatch.');
            }
            foreach (['name_en', 'name_fr'] as $field) {
                if (trim($p[$field]) === '' || mb_strlen($p[$field]) > 255) { throw new RuntimeException('Invalid product name.'); }
            }
            $image = 'Image_produit/'.self::BATCH.'/'.$p['filename'];
            $addImage($p['relative_image_path'], $image);
            $rows['produit'][] = ['id' => self::identifier($source, 'SMP', 99), 'designation_en' => $p['name_en'], 'designation_fr' => $p['name_fr'],
                'description_en' => $p['description_en'], 'description_fr' => $p['description_fr'], 'prix' => self::price($p['price_fcfa']),
                'categorie_id' => self::identifier($p['category_id'], 'CAT', 22), 'fou_id' => self::identifier($p['shop_id'], 'SHP', 4),
                'client_id' => null, 'image_produit' => $image, 'nom_image_produit' => $p['filename'], 'etat_pub' => 'Publié',
                'dispo' => 'Oui', 'etat_dispo' => 'Vente', 'dateent' => self::DATE, 'statent' => 'Nouveau'];
            $categoryCounts[$p['category_id']] = ($categoryCounts[$p['category_id']] ?? 0) + 1;
            $shopCounts[$p['shop_id']] = ($shopCounts[$p['shop_id']] ?? 0) + 1;
            if ($p['image_status'] !== 'generated') { $provisional[$source] = $p['image_status']; }
        }
        foreach ([$categories, $shops] as $group) {
            foreach ($group as $key => $record) {
                if ((int) $record['product_count'] !== ($categoryCounts[$key] ?? $shopCounts[$key] ?? 0)) {
                    throw new RuntimeException('Declared catalogue totals do not match product relationships.');
                }
            }
        }
        $logo = 'Image_logo/'.self::BATCH.'/samass-market-logo.png';
        $addImage('branding/samass-market-logo.png', $logo);
        $rows['information'][] = ['id' => 10001, 'logo' => $logo, 'nom_logo' => 'samass-market-logo.png'];
        foreach (glob($root.'/catalogue/*.csv') as $csv) { $sourceHashes[basename($csv)] = hash_file('sha256', $csv); }
        return compact('rows', 'files', 'sourceHashes', 'provisional');
    }
}
