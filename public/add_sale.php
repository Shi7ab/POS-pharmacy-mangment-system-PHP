<?php
// add_sale.php  — استخدم هذا الملف لمعالجة طلب إضافة البيع (POST)
session_start();
include_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = (int) $_SESSION['user_id'];

// تأمين قيم من POST
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity   = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;

// تحقق من القيم الأساسية
if ($product_id <= 0 || $quantity <= 0) {
    die("Invalid product or quantity.");
}

// ====== 1) جلب شفت مفتوح للمستخدم أو إنشاء شفت جديد تلقائياً ======
function getOrCreateActiveShift($conn, $user_id) {
    // نبحث عن شفت مفتوح: نتحقق من كلتا الحالتين status='open' أو end_time IS NULL
    $sql = "SELECT * FROM shifts WHERE user_id = ? AND (status = 'open' OR end_time IS NULL) ORDER BY id DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($res) return $res; // وجدنا شفت مفتوح

    // لو ما في شفت مفتوح — ننشئ شفت جديد تلقائياً
    $default_type = 'morning'; // ممكن تغيّر أو تأخذ من POST
    $ins = $conn->prepare("INSERT INTO shifts (user_id, type, start_time, end_time, total_sales, invoice_count, status) VALUES (?, ?, NOW(), NULL, 0, 0, 'open')");
    $ins->bind_param("is", $user_id, $default_type);
    $ins->execute();
    $new_id = $ins->insert_id;
    $ins->close();

    // جلب بيانات الشفت الجديد
    $stmt2 = $conn->prepare("SELECT * FROM shifts WHERE id = ? LIMIT 1");
    $stmt2->bind_param("i", $new_id);
    $stmt2->execute();
    $new_shift = $stmt2->get_result()->fetch_assoc();
    $stmt2->close();

    return $new_shift;
}

$shift = getOrCreateActiveShift($conn, $user_id);
$shift_id = (int)$shift['id'];

// ====== 2) جلب سعر المنتج الحالي (من products) ======
$stmt = $conn->prepare("SELECT price, name FROM products WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$prod = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$prod) {
    die("Product not found.");
}

$price = (float)$prod['price'];
$product_name = $prod['name'];
$total = $price * $quantity;

// ====== 3) إدخال البيع في جدول sales مع shift_id وuser_id وsold_by ======
// تأكد من أسماء الأعمدة لديك: هنا استعملت names: product_id, quantity, total, sold_by, date/created_at, shift_id, user_id
$insSale = $conn->prepare("
    INSERT INTO sales (product_id, quantity, total_price, sold_by, date, shift_id, user_id, created_at)
    VALUES (?, ?, ?, ?, NOW(), ?, ?, NOW())
");
$sold_by = $user_id; // أو غيره لو يوجد cashier مختلف
$insSale->bind_param("iidsii", $product_id, $quantity, $total, $sold_by, $shift_id, $user_id);
$ok = $insSale->execute();
if (!$ok) {
    // خطأ مفصل لو حصل
    die("Insert sale failed: (" . $insSale->errno . ") " . $insSale->error);
}
$sale_id = $insSale->insert_id;
$insSale->close();

// ===============================
// INSERT INTO invoices
// ===============================
$invoice_sql = "INSERT INTO invoices (sale_id, total_amount, created_at, user_id, shift_id)
                VALUES (?, ?, NOW(), ?, ?)";
$invoice_stmt = $conn->prepare($invoice_sql);
$invoice_stmt->bind_param("idii", $sale_id, $total, $user_id, $shift_id);

if (!$invoice_stmt->execute()) {
    echo "Invoice Error: " . $invoice_stmt->error;
    exit();
};

// ====== 4) تحديث إجمالي الشفت وعدد الفواتير في جدول shifts ======
$upd = $conn->prepare("UPDATE shifts SET total_sales = COALESCE(total_sales,0) + ?, invoice_count = COALESCE(invoice_count,0) + 1 WHERE id = ?");
$upd->bind_param("di", $total, $shift_id);
$upd->execute();
$upd->close();

// ====== 5) (اختياري) خصم من المخزون في products ======
$updStock = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
$updStock->bind_param("ii", $quantity, $product_id);
$updStock->execute();
$updStock->close();

// ====== 6) تحويل المستخدم لصفحة الفاتورة للعرض والطباعة ======
header("Location: invoice.php?sale_id=" . $sale_id);
exit();
?>