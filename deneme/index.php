<?php
try {
    $db = new PDO('mysql:host=127.0.0.1;dbname=deneme;charset=utf8mb4', 'root', '');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    $db = null;
}

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    if (!$db) {
        http_response_code(500);
        exit;
    }

    $ara = trim($_GET['ara'] ?? '');
    $kategori = (int)($_GET['kategori'] ?? 0);
    $stok = $_GET['stok'] ?? '';
    $min = $_GET['min_fiyat'] ?? '';
    $max = $_GET['max_fiyat'] ?? '';
    $sira = $_GET['sira'] ?? 'yeni';

    $where = ['p.is_published = 1', 'p.is_draft = 0'];
    $params = [];

    if ($ara !== '') {
        $where[] = '(p.name LIKE ? OR p.summary LIKE ?)';
        $params[] = "%$ara%";
        $params[] = "%$ara%";
    }
    if ($kategori > 0) {
        $where[] = 'p.category_id = ?';
        $params[] = $kategori;
    }
    if (in_array($stok, ['in_stock', 'limited', 'out_of_stock', 'pre_order'])) {
        $where[] = 'p.stock_status = ?';
        $params[] = $stok;
    }
    if ($min !== '' && is_numeric($min)) {
        $where[] = 'p.price >= ?';
        $params[] = (float)$min;
    }
    if ($max !== '' && is_numeric($max)) {
        $where[] = 'p.price <= ?';
        $params[] = (float)$max;
    }

    $siralar = [
        'fiyat_artan' => 'p.price ASC',
        'fiyat_azalan' => 'p.price DESC',
        'ad_az' => 'p.name ASC',
        'yeni' => 'p.created_at DESC'
    ];
    $orderBy = $siralar[$sira] ?? 'p.created_at DESC';

    $sql = "SELECT p.name, p.price, p.stock_status, c.name AS category_name
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY $orderBy LIMIT 48";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
    exit;
}

$kategoriler = $db ? $db->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürün Filtreleme</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="kapsayici">
    <h1>Ürün Filtreleme</h1>

    <form id="filtreForm" class="filtre-cubugu">
        <div class="alan">
            <label for="ara">Arama</label>
            <input type="text" id="ara" name="ara" placeholder="Ürün ara">
        </div>
        <div class="alan">
            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori">
                <option value="">Tümü</option>
                <?php foreach ($kategoriler as $k): ?>
                    <option value="<?= (int)$k['id'] ?>"><?= htmlspecialchars($k['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="alan">
            <label for="stok">Stok Durumu</label>
            <select id="stok" name="stok">
                <option value="">Tümü</option>
                <option value="in_stock">Stokta Var</option>
                <option value="limited">Sınırlı Stok</option>
                <option value="out_of_stock">Tükendi</option>
                <option value="pre_order">Ön Sipariş</option>
            </select>
        </div>
        <div class="alan-dar">
            <label for="min_fiyat">Min Fiyat</label>
            <input type="number" id="min_fiyat" name="min_fiyat" placeholder="Min">
        </div>
        <div class="alan-dar">
            <label for="max_fiyat">Max Fiyat</label>
            <input type="number" id="max_fiyat" name="max_fiyat" placeholder="Max">
        </div>
        <div class="alan">
            <label for="sira">Sıralama</label>
            <select id="sira" name="sira">
                <option value="yeni">En Yeniler</option>
                <option value="fiyat_artan">Fiyat: Artan</option>
                <option value="fiyat_azalan">Fiyat: Azalan</option>
                <option value="ad_az">İsim: A-Z</option>
            </select>
        </div>
        <button type="button" id="temizleBtn" class="btn-temizle">Temizle</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Ürün Adı</th>
                <th>Kategori</th>
                <th>Fiyat</th>
                <th>Stok Durumu</th>
            </tr>
        </thead>
        <tbody id="urunTablosu"></tbody>
    </table>
</div>
<script src="app.js"></script>
</body>
</html>
