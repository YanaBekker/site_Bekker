<?php
session_start();

require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

$colorMarkups = [
    'Орех' => 1.1,
    'Дуб мореный' => 1.2,
    'Палисандр' => 1.3,
    'Эбеновое дерево' => 1.4,
    'Клен' => 1.5,
    'Лиственница' => 1.6
];

function createInvoiceExcel($order, $invoiceNumber) {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    $barcodeImage = __DIR__ . '/штрих.JPG';
    if (file_exists($barcodeImage)) {
        $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $drawing->setName('Barcode');
        $drawing->setDescription('Barcode');
        $drawing->setPath($barcodeImage);
        $drawing->setHeight(60);
        $drawing->setCoordinates('D1');
        $drawing->setOffsetX(10);
        $drawing->setWorksheet($sheet);
    }
    
    $sheet->mergeCells('A4:G4');
    $sheet->setCellValue('A4', 'НАКЛАДНАЯ № ' . $invoiceNumber);
    $sheet->getStyle('A4')->getFont()->setBold(true)->setSize(18);
    $sheet->getStyle('A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    $sheet->mergeCells('A5:G5');
    $sheet->setCellValue('A5', 'Адрес получения заказа: г. ' . $order['city'] . ', ' . $order['address']);
    $sheet->getStyle('A5')->getFont()->setSize(12);
    $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    
    $sheet->mergeCells('A6:G6');
    $sheet->setCellValue('A6', 'Дата получения заказа: ' . $order['delivery_date']);
    $sheet->getStyle('A6')->getFont()->setSize(12);
    $sheet->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $sheet->setCellValue('A7', '');
    
    $headers = ['№', 'Наименование товара', 'Цвет', 'Цена', 'Количество', 'Сумма'];
    $col = 'A';
    foreach ($headers as $header) {
        $sheet->setCellValue($col . '8', $header);
        $sheet->getStyle($col . '8')->getFont()->setBold(true);
        $sheet->getStyle($col . '8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($col . '8')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $col++;
    }
    
    $row = 9;
    $totalCost = 0;
    $itemsCount = count($order['items']);
    
    foreach ($order['items'] as $index => $item) {
        $basePrice = $item['price'];
        $quantity = $item['quantity'];
        $totalPrice = $basePrice * $quantity;
        
        $sheet->setCellValue('A' . $row, $index + 1);
        $sheet->setCellValue('B' . $row, $item['name']);
        $sheet->setCellValue('C' . $row, $item['color']);
        $sheet->setCellValue('D' . $row, $basePrice);
        $sheet->setCellValue('E' . $row, $quantity);
        $sheet->setCellValue('F' . $row, $totalPrice);
        
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('D' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('E' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        
        foreach (range('A', 'F') as $c) {
            $sheet->getStyle($c . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }
        
        $totalCost += $totalPrice;
        $row++;
    }
    
    $lastColor = end($order['items'])['color'];
    $lastMarkup = end($order['items'])['markup'];
    
    $sheet->setCellValue('A' . $row, '');
    $sheet->setCellValue('B' . $row, 'Цвет: ' . $lastColor);
    $sheet->mergeCells('D' . $row . ':E' . $row);
    $sheet->setCellValue('D' . $row, $lastMarkup);
    $sheet->setCellValue('F' . $row, $totalCost);
    
    $colorImage = __DIR__ . '/colors/' . $lastColor . '.png';
    if (file_exists($colorImage)) {
        $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $drawing->setName('Color');
        $drawing->setDescription('Color');
        $drawing->setPath($colorImage);
        $drawing->setHeight(30);
        $drawing->setCoordinates('C' . $row);
        $drawing->setOffsetX(10);
        $drawing->setWorksheet($sheet);
    }
    $sheet->getStyle('С')->getStartColor()->setARGB('FFFF0000');

    $row++;
    $sheet->mergeCells('A' . $row . ':E' . $row);
    $sheet->setCellValue('A' . $row, 'ИТОГО:');
    $sheet->getStyle('A' . $row)->getFont()->setBold(true);
    $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $sheet->setCellValue('F' . $row, $totalCost * $lastMarkup);
    $sheet->getStyle('F' . $row)->getFont()->setBold(true);
    
    $row++;
    $row++;
    $row++;
    $sheet->mergeCells('A' . $row . ':F' . $row);
    $sheet->setCellValue('A' . $row, 'Всего наименований ' . $itemsCount . ' на сумму ' . number_format($totalCost, 2, ',', ' ') . ' руб.');
    $sheet->getStyle('A' . $row)->getFont()->setItalic(true);
    
    $row += 2;
    $sheet->setCellValue('A' . $row, 'Информация о гарантийном обслуживании:');
    $sheet->getStyle('A' . $row)->getFont()->setBold(true);
    
    $guaranteeFile = __DIR__ . '/Гарантийное обслуживание.txt';
    if (file_exists($guaranteeFile)) {
        $guarantee = file_get_contents($guaranteeFile);
        $lines = explode("\n", $guarantee);
        $gRow = $row + 1;
        foreach ($lines as $line) {
            $sheet->setCellValue('A' . $gRow, trim($line));
            $sheet->mergeCells('A' . $gRow . ':F' . $gRow);
            $gRow++;
        }
    }
    
    foreach (range('A', 'F') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    
    
    

    return $spreadsheet;
}

if (isset($_GET['download_all']) && isset($_SESSION['orders_history']) && !empty($_SESSION['orders_history'])) {
    $ordersHistory = $_SESSION['orders_history'];
    
    $excelFiles = [];
    foreach ($ordersHistory as $order) {
        $invoiceNumber = $order['invoice_number'];
        $spreadsheet = createInvoiceExcel($order, $invoiceNumber);
        $excelFile = __DIR__ . '/Накладная_' . $invoiceNumber . '.xlsx';
        $excelWriter = new Xlsx($spreadsheet);
        $excelWriter->save($excelFile);
        $excelFiles[] = $excelFile;
    }
    
    $phpWord = new PhpWord();
    
    $tableStyle = array(
        'borderSize' => 1,
        'borderColor' => '000000',
        'cellMargin' => 80,
        'alignment' => Jc::CENTER
    );
    
    $phpWord->addTableStyle('myTable', $tableStyle);
    
    $section = $phpWord->addSection();
    $table = $section->addTable('myTable');
    
    $table->addRow();
    $table->addCell(800)->addText('№', array('bold' => true), array('alignment' => Jc::CENTER));
    $table->addCell(2000)->addText('№ накладной', array('bold' => true), array('alignment' => Jc::CENTER));
    $table->addCell(2000)->addText('Город', array('bold' => true), array('alignment' => Jc::CENTER));
    $table->addCell(3000)->addText('Адрес', array('bold' => true), array('alignment' => Jc::CENTER));
    $table->addCell(2000)->addText('Итоговая сумма', array('bold' => true), array('alignment' => Jc::CENTER));
    
    foreach ($ordersHistory as $index => $order) {
        $table->addRow();
        $table->addCell(800)->addText($index + 1, array(), array('alignment' => Jc::CENTER));
        $table->addCell(2000)->addText($order['invoice_number'], array(), array('alignment' => Jc::CENTER));
        $table->addCell(2000)->addText($order['city'], array(), array('alignment' => Jc::CENTER));
        $table->addCell(3000)->addText($order['address']);
        $table->addCell(2000)->addText(number_format($order['total'], 2, ',', ' ') . ' руб.', array(), array('alignment' => Jc::RIGHT));
    }
    
    $wordFile = __DIR__ . '/Запись_о_документах.docx';
    $phpWord->save($wordFile, 'Word2007');
    
    $pdfFile = __DIR__ . '/Запись_о_документах.pdf';
    
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Запись о документах</title>
        <style>
            body { font-family: dejavusans, freeserif, sans-serif; margin: 20px; }
            h2 { text-align: center; margin-bottom: 20px; color: #333; }
            table { border-collapse: collapse; width: 100%; margin-top: 10px; }
            th, td { border: 1px solid #000000; padding: 10px; }
            th { background-color: #f2f2f2; text-align: center; font-weight: bold; }
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .footer { margin-top: 30px; font-size: 10px; text-align: center; color: #666; }
        </style>
    </head>
    <body>
        <table>
            <thead>
                <tr>
                    <th>№</th>
                    <th>№ накладной</th>
                    <th>Город</th>
                    <th>Адрес</th>
                    <th>Итоговая сумма</th>
                </tr>
            </thead>
            <tbody>';
    
    foreach ($ordersHistory as $index => $order) {
        $html .= '<tr>';
        $html .= '<td class="text-center">' . ($index + 1) . '</td>';
        $html .= '<td class="text-center">' . htmlspecialchars($order['invoice_number']) . '</td>';
        $html .= '<td class="text-center">' . htmlspecialchars($order['city']) . '</td>';
        $html .= '<td>' . htmlspecialchars($order['address']) . '</td>';
        $html .= '<td class="text-right">' . number_format($order['total'], 2, ',', ' ') . ' руб.</td>';
        $html .= '</tr>';
    }
    
    $html .= '</tbody>
        </table>
    </body>
    </html>';
    
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('Мебельный магазин');
    $pdf->SetAuthor('Мебельный магазин');
    $pdf->SetTitle('Запись о документах');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->AddPage();
    $pdf->SetFont('freeserif', '', 11);
    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output($pdfFile, 'F');
    
    if (!file_exists($pdfFile)) {
        die('Ошибка: PDF файл не создался. Проверьте права на запись в папку.');
    }
    
    $zip = new ZipArchive();
    $randomNumber = rand(1000, 9999);
    $zipName = __DIR__ . '/Документ_на_выдачу_№' . $randomNumber . '.zip';
    
    if ($zip->open($zipName, ZipArchive::CREATE) === TRUE) {
        foreach ($excelFiles as $file) {
            if (file_exists($file)) {
                $zip->addFile($file, basename($file));
            }
        }
        if (file_exists($wordFile)) {
            $zip->addFile($wordFile, 'Запись_о_документах.docx');
        }
        if (file_exists($pdfFile)) {
            $zip->addFile($pdfFile, 'Запись_о_документах.pdf');
        }
        $zip->close();
        
        if (file_exists($zipName)) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="Документ_на_выдачу_№' . $randomNumber . '.zip"');
            header('Content-Length: ' . filesize($zipName));
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Expires: 0');
            
            readfile($zipName);
            
            foreach ($excelFiles as $file) {
                if (file_exists($file)) unlink($file);
            }
            if (file_exists($wordFile)) unlink($wordFile);
            if (file_exists($pdfFile)) unlink($pdfFile);
            if (file_exists($zipName)) unlink($zipName);
            exit;
        }
    }
    echo 'Ошибка создания архива';
} else {
    header('Location: index.php');
    exit;
}
?>