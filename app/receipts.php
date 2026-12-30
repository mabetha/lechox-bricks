<?php
declare(strict_types=1);

const PURCHASE_RECEIPT_MATERIALS = ['cement','crusher','sand'];

function receiptMime(string $bytes): string
{
    if (str_starts_with($bytes,'%PDF-')) {
        if (!preg_match('/^%PDF-(?:1\.[0-7]|2\.0)\s/',$bytes)
            || !preg_match('/startxref\s+(\d+)\s+%%EOF\s*\z/',substr($bytes,-1024),$match)
            || (int)$match[1] >= strlen($bytes)
            || !preg_match('/^(?:xref\s|\d+\s+\d+\s+obj\b)/',substr($bytes,(int)$match[1],64))) {
            throw new DomainException('This PDF appears incomplete. Choose another copy.');
        }
        return 'application/pdf';
    }
    $info = @getimagesizefromstring($bytes);
    if (!$info || !in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)
        || !$info[0] || !$info[1] || $info[0]*$info[1] > 25000000) {
        throw new DomainException('Choose a PDF or a JPEG, PNG or WebP photo up to 25 megapixels.');
    }
    return $info['mime'];
}

function saveReceipt(PDO $db, string $action, int $id, array $file, ?string $material = null): void
{
    if (($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return;
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)
        || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('Receipt upload failed. Try a smaller file under 2 MB.');
    }
    $bytes = file_get_contents($file['tmp_name'],false,null,0,2000001);
    if (!$bytes || strlen($bytes)>2000000) throw new DomainException('Choose a receipt file up to 2 MB.');
    $mime = receiptMime($bytes);
    if ($action === 'pricing' && $material !== null) {
        query($db,'INSERT INTO purchase_material_receipts (rate_id,material,mime_type,photo) VALUES(?,?,?,?)',
            [$id,$material,$mime,$bytes]);
        return;
    }
    $sql = match ($action) {
        'expense' => 'INSERT INTO expense_receipts (expense_id,mime_type,photo) VALUES(?,?,?)',
        'pricing' => 'INSERT INTO purchase_receipts (rate_id,mime_type,photo) VALUES(?,?,?)',
    };
    query($db,$sql,[$id,$mime,$bytes]);
}
