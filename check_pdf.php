<?php
require __DIR__ . '/vendor/autoload.php';

$parser = new \Smalot\PdfParser\Parser();
$pdf = $parser->parseFile(__DIR__ . '/storage/app/public/ebooks/KdXhaFXCrO0lgLisTEl6qPlaqM20Fb4uu1OjCi23.pdf');
$pages = $pdf->getPages();
echo "Total pages: " . count($pages) . "\n";
$images = $pdf->getObjectsByType('XObject', 'Image');
echo "Found images: " . count($images) . "\n";
foreach ($images as $i => $img) {
    echo "Image $i: size=" . strlen($img->getContent()) . "\n";
    if ($i < 3) {
        file_put_contents(__DIR__ . "/storage/app/public/test_img_$i.jpg", $img->getContent());
    }
}
