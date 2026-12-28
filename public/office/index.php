<?php
declare(strict_types=1);
ini_set('display_errors', '0');
$root = dirname(__DIR__, 2);
foreach (['common','db','session','operations','dashboard','navigation'] as $file) {
    require "$root/app/$file.php";
}
set_exception_handler(function (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    echo 'Staff services are temporarily unavailable. Contact your administrator.';
});
startOffice();
$db = database();
$user = currentUser($db);
$products = require "$root/app/products.php";
$navigation = officeNavigation($user['role'] ?? '');
$pages = array_merge(...array_values($navigation));
$page = is_string($_GET['page'] ?? null) && isset($pages[$_GET['page']]) ? $_GET['page'] : 'overview';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['token'], $_POST['token'])) {
        http_response_code(403);
        exit('This form expired. Reload the page and try again.');
    }
    $inlineRole = $page === 'employees' && ($_POST['action'] ?? '') === 'job_role'
        && !isset($_POST['role_id']) && ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
    if ($inlineRole) header('Content-Type: application/json');
    try {
        if (array_filter($_POST, 'is_array')) throw new DomainException('Invalid form.');
        $action = field($_POST, 'action');
        if ($action === 'logout') {
            $_SESSION = [];
            session_destroy();
        } elseif (!$user && $action === 'login') {
            login($db, field($_POST, 'email', 190), $_POST['password'] ?? '');
        } elseif ($user) {
            $result = record($db, $user, $action, $_POST);
            if ($inlineRole) {
                $_SESSION['token'] = bin2hex(random_bytes(32));
                echo json_encode(['role'=>$result, 'token'=>$_SESSION['token']]);
                exit;
            }
            if ($action === 'quote' || $action === 'accept_quote') {
                unset($_SESSION['token']);
                $target = $action === 'quote' ? 'quotations&quote='.$result['quotation'] : 'orders&q=%23'.$result['order'];
                header('Location: /office/?page='.$target,true,303);
                exit;
            }
            if ($action === 'payment') {
                unset($_SESSION['token'],$_SESSION['notice']);
                header('Location: /office/?page=orders&invoice='.(int)$_POST['order'],true,303);
                exit;
            }
            if ($action === 'recalculate') {
                $_SESSION['info'] = 'Material costs recalculated. Stock and material balances are unchanged.';
            } else {
                $_SESSION['notice'] = 'Saved successfully.';
            }
            unset($_SESSION['token']);
        } else {
            throw new DomainException('Sign in again.');
        }
    } catch (DomainException $error) {
        if ($inlineRole) {
            http_response_code(422);
            echo json_encode(['error'=>$error->getMessage()]);
            exit;
        }
        $_SESSION['error'] = $error->getMessage();
    } catch (PDOException $error) {
        error_log($error->getMessage());
        if ($inlineRole) {
            http_response_code(500);
            exit(json_encode(['error'=>'Could not save this role. Please try again.']));
        }
        if (($error->errorInfo[1] ?? null) === 1062 && in_array($action ?? '', ['customer', 'create', 'rename_user'], true)) {
            $_SESSION['warning'] = $action === 'customer'
                ? 'A customer with those details already exists.' : ($action === 'rename_user' ? 'This username is taken.' : 'This username or email is already registered.');
        } else {
            $_SESSION['error'] = 'Could not save. Check your records and retry.';
        }
    }
    $redirect = '/office/?page=' . $page;
    if ($page === 'yard' && ($action ?? '') === 'produce' && !isset($_SESSION['error'])) {
        $redirect .= '&day=' . rawurlencode(trim($_POST['production_date'])) . '#hourly';
    } elseif (in_array($page, ['margins','yard','timesheet','attendance'], true) && is_string($_GET['day'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $_GET['day'])) {
        $redirect .= '&day=' . $_GET['day'];
    }
    if ($page === 'timesheet' && is_string($_GET['product'] ?? null) && isset($products[$_GET['product']])) {
        $redirect .= '&product=' . rawurlencode($_GET['product']);
    }
    if ($page === 'yard' && ($action ?? '') === 'recalculate') {
        $redirect .= '&offset=' . max(0, min(1000000, (int)($_GET['offset'] ?? 0)));
    }
    if ($page === 'quotations' && is_string($_GET['customer'] ?? null)) {
        $redirect .= '&customer='.(int)$_GET['customer'];
    }
    if ($page === 'orders' && ($action ?? '') === 'payment') {
        $redirect .= '&pay='.(int)($_POST['order'] ?? 0);
    }
    if ($page === 'orders' && in_array($action ?? '', ['dispatch','cancel'], true)) {
        foreach (['status','q'] as $key) {
            if (is_string($_GET[$key] ?? null)) $redirect .= '&'.$key.'='.rawurlencode($_GET[$key]);
        }
    }
    header('Location: ' . $redirect, true, 303);
    exit;
}
if ($user) {
    $manager = permitted($user['role'], 'order');
    $quotation = $page === 'quotations' && isset($_GET['quote']);
    if ($quotation || ($page === 'orders' && isset($_GET['invoice']))) {
        if (!$manager) { http_response_code(403); exit('Manager access required.'); }
        $documentId = filter_var($_GET[$quotation ? 'quote' : 'invoice'],FILTER_VALIDATE_INT);
        $sql = $quotation ? 'SELECT * FROM quotations WHERE id=?' : 'SELECT * FROM paid_invoices WHERE order_id=?';
        $invoice = $documentId ? query($db,$sql,[$documentId])->fetch() : null;
        if (!$invoice) { http_response_code(404); exit('Document not found.'); }
        if (($_GET['download'] ?? '') === 'pdf') {
            require "$root/app/invoice-pdf.php";
            try {
                $pdf = invoicePdf($invoice);
            } catch (DomainException $error) {
                $printFallback = true;
                require "$root/views/office/invoice.php";
                exit;
            }
            $filename = $quotation ? quotationNumber($invoice['id']) : invoiceNumber($invoice['id']);
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="'.$filename.'.pdf"');
            header('X-Content-Type-Options: nosniff');
            echo $pdf;
            exit;
        }
        require "$root/views/office/invoice.php";
        exit;
    }
    $offset = max(0, min(1000000, (int)($_GET['offset'] ?? 0)));
    $day = is_string($_GET['day'] ?? null) ? $_GET['day'] : '';
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $day);
    if (!$parsed || $parsed->format('Y-m-d') !== $day || $day < '0001-01-01' || $day > date('Y-m-d')) {
        $day = date('Y-m-d');
    }
    $days = ($_GET['period'] ?? '') === 'month' ? 30 : 7;
    $data = dashboard($db, $page, $offset, $manager, $day, $days, $_GET);
}
require "$root/views/office/layout.php";
