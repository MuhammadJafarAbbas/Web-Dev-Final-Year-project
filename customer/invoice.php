<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireLogin();

$order_id = intval($_GET['id']);
$order = $conn->query("SELECT o.*, u.full_name, u.phone, u.address FROM orders o JOIN users u ON o.customer_id = u.id WHERE o.id=$order_id AND o.customer_id={$_SESSION['user_id']}")->fetch_assoc();
if (!$order) die("Invalid invoice.");
$items = $conn->query("SELECT oi.*, m.name FROM order_items oi JOIN menu_items m ON oi.menu_id = m.id WHERE oi.order_id=$order_id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo $order['invoice_number']; ?> - Visakh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            font-family: 'Poppins', 'Segoe UI', system-ui, sans-serif;
            color: #e2e8f0;
            padding: 40px 20px;
            min-height: 100vh;
        }
        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="rgba(255,215,0,0.02)"><path d="M12 2L14 8H22L16 12L18 18L12 14L6 18L8 12L2 8H10L12 2Z"/></svg>');
            background-repeat: repeat;
            background-size: 40px;
            pointer-events: none;
            z-index: 0;
        }
        .invoice-card {
            max-width: 900px;
            margin: 0 auto;
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(249,168,38,0.2);
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            position: relative;
            z-index: 1;
        }
        .invoice-header {
            background: linear-gradient(95deg, #f9a826, #f6c90e);
            padding: 25px 30px;
            text-align: center;
            color: #1e2a32;
        }
        .invoice-header h3 {
            font-weight: 800;
            font-size: 1.8rem;
            margin: 0;
        }
        .invoice-header p {
            margin: 5px 0 0;
            font-weight: 500;
            opacity: 0.9;
        }
        .invoice-body {
            padding: 30px;
        }
        .info-block {
            background: rgba(255,255,255,0.08);
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid rgba(249,168,38,0.2);
        }
        .info-row {
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: 600;
            color: #f9a826;
            width: 140px;
            display: inline-block;
        }
        .info-value {
            color: #e2e8f0;
        }
        .table {
            color: #e2e8f0;
            border-color: rgba(249,168,38,0.2);
            margin-bottom: 25px;
        }
        .table thead th {
            border-bottom: 2px solid #f9a826;
            color: #f9a826;
            font-weight: 600;
        }
        .table td, .table th {
            border-color: rgba(249,168,38,0.15);
            vertical-align: middle;
        }
        .total-row {
            font-size: 1.2rem;
            font-weight: 800;
            color: #f9a826;
        }
        .payment-status {
            background: rgba(249,168,38,0.15);
            border-radius: 30px;
            padding: 5px 15px;
            display: inline-block;
            font-weight: 600;
        }
        .thankyou {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid rgba(249,168,38,0.3);
            font-style: italic;
            color: #cbd5e1;
        }
        @media print {
            body {
                background: white;
                color: black;
                padding: 0;
                margin: 0;
            }
            body::before { display: none; }
            .invoice-card {
                background: white;
                border: 1px solid #ddd;
                box-shadow: none;
                margin: 0;
                border-radius: 0;
            }
            .invoice-header {
                background: #f0f0f0;
                color: #333;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .info-block {
                background: #f8f9fa;
                border: 1px solid #ddd;
            }
            .info-label { color: #555; }
            .info-value { color: #333; }
            .table thead th { color: #333; border-bottom: 2px solid #333; }
            .table td, .table th { border-color: #ddd; color: #333; }
            .total-row { color: #333; }
            .btn-print { display: none; }
            .thankyou { border-top-color: #ddd; color: #666; }
        }
        .btn-print {
            background: linear-gradient(95deg, #f9a826, #f6c90e);
            border: none;
            border-radius: 40px;
            padding: 8px 20px;
            font-weight: 600;
            color: #1e2a32;
            margin-bottom: 20px;
            transition: 0.2s;
        }
        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(249,168,38,0.4);
        }
    </style>
</head>
<body onload="window.print()">
    <div class="container" style="max-width: 960px;">
        <div class="text-center mb-3">
            <button onclick="window.print()" class="btn btn-print"><i class="fas fa-print me-2"></i> Print / Save PDF</button>
        </div>
        <div class="invoice-card">
            <div class="invoice-header">
                <h3><i class="fas fa-utensils me-2"></i> Visakh Restaurant</h3>
                <p>Tax Invoice / Receipt</p>
            </div>
            <div class="invoice-body">
                <div class="info-block">
                    <div class="info-row"><span class="info-label">Invoice No:</span> <span class="info-value"><?php echo htmlspecialchars($order['invoice_number']); ?></span></div>
                    <div class="info-row"><span class="info-label">Date:</span> <span class="info-value"><?php echo date('d-m-Y', strtotime($order['order_date'])); ?></span></div>
                    <div class="info-row"><span class="info-label">Customer:</span> <span class="info-value"><?php echo htmlspecialchars($order['full_name']); ?></span></div>
                    <div class="info-row"><span class="info-label">Phone:</span> <span class="info-value"><?php echo htmlspecialchars($order['phone']); ?></span></div>
                    <div class="info-row"><span class="info-label">Delivery Address:</span> <span class="info-value"><?php echo htmlspecialchars($order['delivery_address']); ?></span></div>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr><th>Item</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr>
                        </thead>
                        <tbody>
                            <?php $total=0; while($item=$items->fetch_assoc()): $total+=$item['subtotal']; ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo (int)$item['quantity']; ?></td>
                                <td>Rs. <?php echo number_format((float)$item['price'],0); ?></td>
                                <td>Rs. <?php echo number_format((float)$item['subtotal'],0); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="text-end fw-bold">Total:</td>
                                <td class="total-row">Rs. <?php echo number_format((float)$total,0); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="text-center mb-3">
                    <span class="payment-status">
                        <i class="fas fa-credit-card me-1"></i> <?php echo htmlspecialchars($order['payment_method']); ?> | 
                        Status: <?php echo htmlspecialchars($order['payment_status']); ?>
                    </span>
                </div>
                <div class="thankyou">
                    <i class="fas fa-heart text-danger me-1"></i> Thank you for ordering from Visakh Restaurant! 
                    <i class="fas fa-smile-wink ms-1"></i>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>