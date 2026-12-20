<?php

$path = __DIR__.'/../public/kuis-materi.docx';
$zip = new ZipArchive;
$zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$esc = fn (string $text): string => htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
$p = function (string $text, int $size = 21, string $color = '223459', bool $bold = false) use ($esc): string {
    return '<w:p><w:pPr><w:spacing w:before="90" w:after="90"/></w:pPr><w:r><w:rPr><w:color w:val="'.$color.'"/><w:sz w:val="'.$size.'"/>'.($bold ? '<w:b/>' : '').'</w:rPr><w:t>'.$esc($text).'</w:t></w:r></w:p>';
};
$body = $p('PKBM CSBI  /  TEMPLATE KUIS MATERI', 24, '175EBE', true);
$body .= $p('Cara mengisi kuis', 34, '192957', true);
$body .= $p('1. Satu baris berarti satu soal. Jangan mengubah judul kolom.', 21);
$body .= $p('2. Jenis soal hanya boleh PG, ESAI, atau PASANG.', 21);
$body .= $p('3. PG: isi Pertanyaan, pilihan A sampai D jika diperlukan, lalu tulis huruf kunci di kolom Kunci.', 21);
$body .= $p('4. ESAI: isi Pertanyaan saja. Kolom A sampai D dan Kunci dikosongkan.', 21);
$body .= $p('Soal bergambar: sisipkan gambar di kolom Pertanyaan. Untuk PG isi pilihan dan kunci. Untuk ESAI tulis pertanyaan bersama gambar.', 21, '526581');
$body .= $p('5. PASANG: tulis PASANG, sisipkan gambar soal di kolom Soal dan gambar pasangannya di kolom A. Buat minimal dua baris.', 21);
$body .= $p('Untuk gambar, pilih Sisipkan > Gambar > Sejajar dengan teks. Satu gambar per sel, JPG atau PNG, maksimal sekitar 3 MB total.', 21, '526581');
$body .= $p('Baris PASANG di bawah menunjukkan posisi gambar. Klik gambar lalu pilih Change Picture untuk menggantinya.', 21, '175EBE', true);
$body .= $p('Contoh pengisian', 28, '192957', true);
$widths = [1500,4150,1900,1900,1900,1900,1150];
$body .= '<w:tbl><w:tblPr><w:tblBorders>'.implode('', array_map(fn ($x) => '<w:'.$x.' w:val="single" w:sz="6" w:color="B9CCE6"/>', ['top','bottom','left','right','insideH','insideV'])).'</w:tblBorders></w:tblPr><w:tblGrid>'.implode('', array_map(fn ($w) => '<w:gridCol w:w="'.$w.'"/>', $widths)).'</w:tblGrid>';
$rows = [
    ['Jenis','Pertanyaan / gambar soal','A','B','C','D','Kunci'],
    ['PG','Berapakah 3 × 4?','7','10','12','14','C'],
    ['ESAI','Jelaskan cara menghitung 3 × 4.','','','','',''],
    ['PG','Bangun datar apakah ini? [[5]]','Persegi','Lingkaran','Segitiga','Balok','A'],
    ['ESAI','Jelaskan sifat bentuk ini. [[6]]','','','','',''],
    ['PASANG','[[1]]','[[2]]','','','',''],
    ['PASANG','[[3]]','[[4]]','','','',''],
];
$drawing = function (int $id): string {
    return '<w:p><w:r><w:drawing><wp:inline xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"><wp:extent cx="571500" cy="571500"/><wp:docPr id="'.$id.'" name="Square '.$id.'"/><a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:nvPicPr><pic:cNvPr id="'.$id.'" name="square'.$id.'.png"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="img'.$id.'"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="571500" cy="571500"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';
};
foreach ($rows as $i => $row) {
    $fill = $i === 0 ? '175EBE' : ($i % 2 ? 'F1F6FD' : 'FFFFFF');
    $body .= '<w:tr>'.implode('', array_map(function ($w, $text) use ($p, $drawing, $fill, $i) {
        $content = str_starts_with($text, '[[') ? $drawing((int) $text[2]) : $p(preg_replace('/\s*\[\[(\d)\]\]/', '', $text), 20, $i === 0 ? 'FFFFFF' : '192957', $i === 0);
        if (! str_starts_with($text, '[[') && preg_match('/\[\[(\d)\]\]/', $text, $match)) $content .= $drawing((int) $match[1]);
        return '<w:tc><w:tcPr><w:tcW w:w="'.$w.'" w:type="dxa"/><w:shd w:fill="'.$fill.'"/></w:tcPr>'.$content.'</w:tc>';
    }, $widths, $row)).'</w:tr>';
}
$body .= '</w:tbl>'.$p('Hapus baris contoh setelah memahami format, lalu tambahkan soalmu sendiri.', 20, 'C24A4A', true);
$body .= '<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/><w:pgMar w:top="950" w:left="1000" w:right="1000" w:bottom="950"/></w:sectPr>';
$xml = '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$body.'</w:body></w:document>';
$zip->addFromString('word/document.xml', $xml);
$rels = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
foreach (['2563EB','60A5FA','0F766E','2DD4BF','2563EB','0F766E'] as $index => $hex) {
    $id = $index + 1;
    $im = imagecreatetruecolor(100, 100);
    $color = imagecolorallocate($im, ...sscanf($hex, '%02x%02x%02x'));
    imagefill($im, 0, 0, $color);
    ob_start(); imagepng($im); $bytes = ob_get_clean(); imagedestroy($im);
    $zip->addFromString('word/media/square'.$id.'.png', $bytes);
    $rels .= '<Relationship Id="img'.$id.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/square'.$id.'.png"/>';
}
$rels .= '</Relationships>';
$zip->addFromString('word/_rels/document.xml.rels', $rels);
$zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
$zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="png" ContentType="image/png"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
$zip->close();
