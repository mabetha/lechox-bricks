<?php
declare(strict_types=1);

// Single-page A4 layout for the one-product order model. All customer text
// is encoded as hex glyph IDs, never interpolated into PDF instructions.
final class InvoicePdfPage
{
    private array $metrics;
    private array $used = [];
    private string $content = "q 142 0 0 46 42 750 cm /Logo Do Q\n";

    public function __construct()
    {
        $this->metrics = json_decode(file_get_contents(__DIR__.'/invoice-assets/metrics.json'),true,8,JSON_THROW_ON_ERROR);
    }

    public function rule(int $y): void
    {
        $this->content .= "0.79 0.83 0.87 RG 0.7 w 42 $y m 553 $y l S\n";
    }

    public function text(int $x, int $y, string $value, int $size=11, bool $right=false, int $width=511): int
    {
        $lines = [];
        $line = [];
        $length = 0;
        $space = $this->metrics[' '][1];
        foreach (preg_split('/\s+/u',trim($value),-1,PREG_SPLIT_NO_EMPTY) as $word) {
            $letters = preg_split('//u',$word,-1,PREG_SPLIT_NO_EMPTY);
            $wordWidth = 0;
            foreach ($letters as $char) {
                if (!isset($this->metrics[$char])) throw new DomainException('Unsupported invoice character');
                $wordWidth += $this->metrics[$char][1];
            }
            if ($line && ($length+$space+$wordWidth)*$size > $width*1000) {
                $lines[] = [$line,$length];
                $line = [];
                $length = 0;
            }
            if ($line) array_unshift($letters,' ');
            foreach ($letters as $char) {
                [$glyph,$advance] = $this->metrics[$char];
                if (($length+$advance)*$size > $width*1000) {
                    $lines[] = [$line,$length];
                    $line = [];
                    $length = 0;
                }
                $this->used[$glyph] = [$char,$advance];
                $line[] = sprintf('%04X',$glyph);
                $length += $advance;
            }
        }
        $lines[] = [$line,$length];
        foreach ($lines as [$glyphs,$units]) {
            $left = $right ? $x-(int)round($units*$size/1000) : $x;
            $this->content .= "BT 0.09 0.20 0.31 rg /DM $size Tf $left $y Td <".implode('',$glyphs)."> Tj ET\n";
            $y -= $size+4;
        }
        return $y;
    }

    private static function stream(string $bytes, string $attributes=''): string
    {
        return "<< $attributes /Length ".strlen($bytes)." >>\nstream\n".$bytes."\nendstream";
    }

    public function render(): string
    {
        $font = file_get_contents(__DIR__.'/invoice-assets/dm.ttf');
        $logo = file_get_contents(__DIR__.'/invoice-assets/logo.jpg');
        [$w,$h] = getimagesizefromstring($logo);
        $widths = $mapping = [];
        ksort($this->used);
        foreach ($this->used as $glyph=>[$char,$advance]) {
            $widths[] = "$glyph [$advance]";
            $mapping[] = sprintf('<%04X> <%s>',$glyph,bin2hex(iconv('UTF-8','UTF-16BE',$char)));
        }
        $unicode = "/CIDInit /ProcSet findresource begin 12 dict begin begincmap\n".
            "/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n".
            "/CMapName /DM-UCS def /CMapType 2 def\n1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n";
        foreach (array_chunk($mapping,100) as $part) {
            $unicode .= count($part)." beginbfchar\n".implode("\n",$part)."\nendbfchar\n";
        }
        $unicode .= 'endcmap CMapName currentdict /CMap defineresource pop end end';
        $objects = [
            1=>'<< /Type /Catalog /Pages 2 0 R >>',
            2=>'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3=>'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /DM 5 0 R >> /XObject << /Logo 10 0 R >> >> >>',
            4=>self::stream($this->content),
            5=>'<< /Type /Font /Subtype /Type0 /BaseFont /DMSans /Encoding /Identity-H /DescendantFonts [6 0 R] /ToUnicode 9 0 R >>',
            6=>'<< /Type /Font /Subtype /CIDFontType2 /BaseFont /DMSans /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /CIDToGIDMap /Identity /FontDescriptor 7 0 R /W ['.implode(' ',$widths).'] >>',
            7=>'<< /Type /FontDescriptor /FontName /DMSans /Flags 32 /FontBBox [-500 -400 1500 1200] /ItalicAngle 0 /Ascent 1000 /Descent -300 /CapHeight 700 /StemV 85 /FontFile2 8 0 R >>',
            8=>self::stream($font,'/Length1 '.strlen($font)),
            9=>self::stream($unicode),
            10=>self::stream($logo,"/Type /XObject /Subtype /Image /Width $w /Height $h /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode"),
        ];
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $count = count($objects)+1;
        $xref = "xref\n0 $count\n0000000000 65535 f \n";
        foreach ($objects as $id=>$object) {
            $xref .= sprintf("%010d 00000 n \n",strlen($pdf));
            $pdf .= "$id 0 obj\n$object\nendobj\n";
        }
        return $pdf.$xref."trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
    }
}

function invoicePdf(array $invoice): string
{
    $bill = json_decode($invoice['snapshot'],true,8,JSON_THROW_ON_ERROR);
    $seller = $bill['supplier'];
    $total = $invoice['total_cents'];
    $vat = $invoice['vat_cents'];
    $isQuote = isset($invoice['valid_until']);
    $number = $isQuote ? quotationNumber($invoice['id']) : invoiceNumber($invoice['id']);
    $page = new InvoicePdfPage();
    $page->text(553,775,$isQuote ? 'Quotation' : ($bill['vat_rate'] ? 'Tax invoice' : 'Invoice'),24,true);
    $page->text(553,752,$number,13,true);
    $page->rule(733);
    $page->text(42,709,'Issued '.substr($invoice['issued_at'],0,10));
    if ($isQuote) {
        $page->text(553,709,'Valid through '.$invoice['valid_until'],11,true);
    } else {
        $page->text(247,709,'Order #'.$invoice['order_id']);
        $page->text(553,709,'PAID IN FULL',11,true);
    }
    $page->rule(692);
    $bottom = 0;
    foreach ([[42,'SUPPLIER',$seller['name'],$seller['address'],$seller['vat_number']],
              [309,$isQuote ? 'PREPARED FOR' : 'BILL TO',$bill['customer'],$bill['address'],$bill['customer_vat']]] as [$x,$label,$name,$address,$number]) {
        $page->text($x,662,$label,9);
        $y = $page->text($x,641,$name,11,false,244);
        $y = $page->text($x,$y-3,$address,10,false,244);
        if ($number) $y = $page->text($x,$y-4,'VAT No. '.$number,10);
        $bottom = $bottom ? min($bottom,$y) : $y;
    }
    $y = min(527,$bottom-24);
    $page->rule($y+19);
    $page->text(42,$y,'DESCRIPTION',9);
    $page->text(275,$y,'QTY',9,true);
    $page->text(411,$y,$bill['vat_rate'] ? 'UNIT PRICE INCL. VAT' : 'UNIT PRICE',9,true);
    $page->text(553,$y,'AMOUNT (ZAR)',9,true);
    $page->rule($y-10);
    $next = $page->text(42,$y-33,$bill['product'],11,false,159);
    $page->text(275,$y-33,number_format($bill['units']),10,true);
    $page->text(411,$y-33,invoiceRand($bill['price']),10,true);
    $page->text(553,$y-33,invoiceRand($total),10,true);
    if (!empty($bill['transport'])) {
        $next = $page->text(42,$next,invoiceTransportLine($bill),9);
    }
    $page->rule($next-4);
    $y = $next-34;
    $rows = $bill['vat_rate'] ? ['Excluding VAT'=>$total-$vat,'VAT ('.$bill['vat_rate'].'%)'=>$vat] : [];
    $rows['Total'] = $total;
    if (!$isQuote) $rows += ['Paid'=>$total,'Balance due'=>0];
    foreach ($rows as $label=>$amount) {
        $page->text(308,$y,$label);
        $page->text(553,$y,invoiceRand($amount),11,true);
        $y -= 21;
    }
    $page->rule($y);
    if ($isQuote) {
        $page->text(42,$y-24,'QUOTATION TERMS',9);
        $end = $page->text(42,$y-43,$bill['terms'],10);
        if ($end < 76) throw new DomainException('Quotation exceeds PDF page');
        $page->text(42,42,'To accept, call 063 917 6329 or email info@lechoxbricks.co.za and quote '.$number.'.',10);
        return $page->render();
    }
    $page->text(42,$y-24,($bill['payment_count'] ?? 1)>1 ? 'PAID IN '.$bill['payment_count'].' PAYMENTS · FINAL PAYMENT' : 'PAYMENT RECEIVED',9);
    $end = $page->text(42,$y-43,$invoice['paid_on'].' · '.PAYMENT_METHODS[$invoice['method']].' · '.$invoice['reference'],10);
    if ($end < 65) throw new DomainException('Address exceeds PDF page');
    $page->text(42,42,'Thank you for your business.');
    return $page->render();
}
