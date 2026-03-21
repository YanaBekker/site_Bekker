<?php
session_start();

function generateInvoiceNumber() {
    return rand(1000, 9999);
}

$colorMarkups = [
    'Орех' => 1.1,
    'Дуб мореный' => 1.2,
    'Палисандр' => 1.3,
    'Эбеновое дерево' => 1.4,
    'Клен' => 1.5,
    'Лиственница' => 1.6
];

function loadPricesFromCSV($filename) {
    $prices = [];
    if (file_exists($filename) && ($handle = fopen($filename, "r")) !== FALSE) {
        fgetcsv($handle, 1000, ";");
        $headers = fgetcsv($handle, 1000, ";");
        
        while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
            $prices[$data[0]] = (float)str_replace(',', '.', $data[1]);
        }
        fclose($handle);
    }
    return $prices;
}

if (isset($_GET['clear_history'])) {
    unset($_SESSION['orders_history']);
    unset($_SESSION['last_order']);
    unset($_SESSION['form_data']);
    unset($_SESSION['quantities']);
    unset($_SESSION['custom_prices']);
    header('Location: index.php');
    exit;
}

$prices = loadPricesFromCSV('price.csv');
$totalCost = 0;
$orderProcessed = false;

$formData = [
    'lastname' => 'Петров',
    'city' => 'Пермь',
    'address' => 'ул. Мира, д.5, кв.10',
    'date' => '2023-05-01',
    'global_color' => 'Орех'
];

$quantities = [];
foreach ($prices as $item => $price) {
    $quantities['item_' . $item] = 0;
}

if (!isset($_SESSION['orders_history'])) {
    $_SESSION['orders_history'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $_SESSION['form_data'] = [
        'lastname' => $_POST['lastname'] ?? 'Петров',
        'city' => $_POST['city'] ?? 'Пермь',
        'address' => $_POST['address'] ?? 'ул. Мира, д.5, кв.10',
        'date' => $_POST['date'] ?? '2023-05-01',
        'global_color' => $_POST['global_color'] ?? 'Орех'
    ];
    $formData = $_SESSION['form_data'];
    
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'item_') === 0) {
            $_SESSION['quantities'][$key] = (int)$value;
        }
    }
    $quantities = $_SESSION['quantities'];
    
    if (isset($_FILES['price_file']) && $_FILES['price_file']['error'] == 0) {
        $uploadedFile = $_FILES['price_file']['tmp_name'];
        $uploadedPrices = loadPricesFromCSV($uploadedFile);
        if (!empty($uploadedPrices)) {
            $prices = $uploadedPrices;
            $_SESSION['custom_prices'] = $prices;
        }
    } elseif (isset($_SESSION['custom_prices'])) {
        $prices = $_SESSION['custom_prices'];
    }
    
    $selectedItems = [];
    $globalColor = $_POST['global_color'] ?? 'Орех';
    $totalCost = 0;
    
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'item_') === 0 && !empty($value) && is_numeric($value) && (int)$value > 0) {
            $itemName = substr($key, 5);
            if (isset($prices[$itemName])) {
                $quantity = (int)$value;
                $markup = $colorMarkups[$globalColor] ?? 1.0;
                $itemPrice = $prices[$itemName];
                $itemTotal = $itemPrice * $quantity;
                
                $selectedItems[] = [
                    'name' => $itemName,
                    'quantity' => $quantity,
                    'price' => $prices[$itemName],
                    'color' => $globalColor,
                    'markup' => $markup,
                    'total' => $itemTotal
                ];
                
                $totalCost += $itemTotal;
            }
        }
    }
    
    if (!empty($selectedItems)) {
        $newOrder = [
            'items' => $selectedItems,
            'total' => $totalCost,
            'markup' => $markup,
            'invoice_number' => generateInvoiceNumber(),
            'timestamp' => date('Y-m-d H:i:s'),
            'lastname' => $_POST['lastname'] ?? 'Петров',
            'city' => $_POST['city'] ?? 'Пермь',
            'address' => $_POST['address'] ?? 'ул. Мира, д.5, кв.10',
            'delivery_date' => date('d.m.Y', strtotime($_POST['date'] ?? '2023-05-01'))
        ];
        
        $_SESSION['orders_history'][] = $newOrder;
        $_SESSION['last_order'] = $newOrder;
        
        $orderProcessed = true;
    }
    
    if ($orderProcessed) {
        header('Location: index.php?order_success=1');
        exit;
    } else {
        header('Location: index.php');
        exit;
    }
    
} elseif (isset($_SESSION['form_data'])) {
    $formData = $_SESSION['form_data'];
    $quantities = $_SESSION['quantities'] ?? $quantities;
    
    if (isset($_SESSION['custom_prices'])) {
        $prices = $_SESSION['custom_prices'];
    }
}

if (isset($_GET['order_success']) && isset($_SESSION['last_order'])) {
    $orderProcessed = true;
}

function loadComponent($filename) {
    $path = __DIR__ . '/../components/' . $filename;
    if (file_exists($path)) {
        return file_get_contents($path);
    }
    return '';
}

$ordersHistory = $_SESSION['orders_history'] ?? [];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оформление заказа мебели</title>
    <link rel="stylesheet" href="../styles/main.css">
    <link rel="stylesheet" href="../styles/order-style.css">
</head>
<body>
    <?php echo loadComponent('header.html'); ?>
    
    <div class="order-form">
        <h1>Заказ мебели</h1>
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label for="lastname">Фамилия:</label>
                    <input type="text" id="lastname" name="lastname" value="<?php echo htmlspecialchars($formData['lastname']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="city">Город доставки:</label>
                    <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($formData['city']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="date">Дата доставки:</label>
                    <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($formData['date']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="address">Адрес:</label>
                    <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($formData['address']); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="global_color">Выберите цвет мебели:</label>
                <select id="global_color" name="global_color">
                    <?php foreach ($colorMarkups as $color => $markup): ?>
                    <option value="<?php echo htmlspecialchars($color); ?>" <?php echo $formData['global_color'] == $color ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($color); ?> (x<?php echo $markup; ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="items-grid">
                <?php foreach ($prices as $item => $price): ?>
                <div class="item-card">
                    <h3><?php echo htmlspecialchars($item); ?></h3>
                    <div class="price-info">
                        Цена: <span><?php echo number_format($price, 0, ',', ' '); ?> руб.</span>
                    </div>
                    
                    <div class="form-group">
                        <label for="item_<?php echo htmlspecialchars($item); ?>">Количество:</label>
                        <input type="number" 
                               id="item_<?php echo htmlspecialchars($item); ?>" 
                               name="item_<?php echo htmlspecialchars($item); ?>" 
                               min="0" 
                               max="100" 
                               value="<?php echo isset($quantities['item_' . $item]) ? (int)$quantities['item_' . $item] : 0; ?>">
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="form-group">
                <label for="price_file">Выбрать файл с ценами (price.csv):</label>
                <input type="file" id="price_file" name="price_file" accept=".csv">
                <div class="file-info">Если файл не выбран, используются стандартные цены</div>
            </div>
            
            <button type="submit" class="submit-btn">Сформировать заказ</button>
        </form>
        
        <?php if ($orderProcessed && isset($_SESSION['last_order'])): 
            $order = $_SESSION['last_order'];
        ?>
        <div class="order-result">
            <h2>Заказ сформирован!</h2>
            
            <div class="invoice-number">
                Номер накладной: <?php echo $order['invoice_number']; ?>
            </div>
            
            <div class="order-details">
                <table>
                    <thead>
                        <tr>
                            <th>Наименование</th>
                            <th>Цвет</th>
                            <th>Кол-во</th>
                            <th>Цена базовая</th>
                            <th>Коэф.</th>
                            <th>Сумма</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $displayTotal = 0;
                        foreach ($order['items'] as $item): 
                            $basePrice = $item['price'];
                            $markup = $item['markup'];
                            $quantity = $item['quantity'];
                            $itemTotal = $basePrice * $markup * $quantity;
                            $displayTotal += $itemTotal;
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo htmlspecialchars($item['color']); ?></td>
                            <td><?php echo $quantity; ?></td>
                            <td><?php echo number_format($basePrice, 0, ',', ' '); ?> руб.</td>
                            <td>x<?php echo $markup; ?></td>
                            <td><?php echo number_format($itemTotal, 0, ',', ' '); ?> руб.</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div class="total-row">
                    Итого: <?php echo number_format($displayTotal, 0, ',', ' '); ?> руб.
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($ordersHistory)): ?>
        <div class="orders-history">
            <div class="history-header">
                <h2>История заказов</h2>
                <a href="?clear_history=1" class="clear-history-btn" onclick="return confirm('Вы уверены, что хотите очистить всю историю заказов?')">Очистить историю</a>
            </div>
            
            <?php foreach (array_reverse($ordersHistory) as $index => $order): ?>
            <div class="order-item">
                <div class="order-item-header">
                    <span class="order-number">Накладная № <?php echo $order['invoice_number']; ?></span>
                    <span class="order-date"><?php echo $order['timestamp']; ?></span>
                </div>
                <div class="order-summary">
                    <?php echo htmlspecialchars($order['lastname']); ?>, г. <?php echo htmlspecialchars($order['city']); ?>, 
                    сумма: <span><?php echo number_format($order['total'], 0, ',', ' '); ?> руб.</span>
                </div>
            </div>
            <?php endforeach; ?>
            
            <div style="text-align: center;">
                <a href="process_order.php?download_all=1" class="download-all-btn">
                    Скачать все документы
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php echo loadComponent('footer.html'); ?>
    
    <script src="../scripts/script.js"></script>
</body>
</html>