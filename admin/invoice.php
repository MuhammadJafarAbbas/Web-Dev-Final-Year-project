<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireStaff();

$order_id = intval($_GET['id']);
$order = $conn->query("SELECT o.*, u.full_name, u.phone, u.address FROM orders o JOIN users u ON o.customer_id = u.id WHERE o.id=$order_id")->fetch_assoc();
$items = $conn->query("SELECT oi.*, m.name FROM order_items oi JOIN menu_items m ON oi.menu_id = m.id WHERE oi.order_id=$order_id");

if (!$order) {
    die("Order not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo htmlspecialchars($order['invoice_number']); ?> | Visakh Restaurant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7fb;
            padding: 30px 20px;
        }
        .invoice-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .invoice-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05);
            overflow: hidden;
            transition: transform 0.2s;
        }
        .invoice-header {
            background: linear-gradient(135deg, #1a202c 0%, #2d3748 100%);
            color: white;
            padding: 28px 32px;
        }
        .invoice-header h3 {
            font-weight: 700;
            margin: 0;
            font-size: 1.8rem;
        }
        .invoice-header h3 i {
            color: #f9a826;
            margin-right: 10px;
        }
        .invoice-header p {
            margin: 5px 0 0;
            opacity: 0.8;
            font-size: 0.85rem;
        }
        .invoice-body {
            padding: 32px;
        }
        .invoice-details {
            background: #f8fafc;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 25px;
        }
        .invoice-details p {
            margin-bottom: 8px;
            font-size: 0.9rem;
            color: #1e293b;
        }
        .invoice-details strong {
            color: #f9a826;
        }
        .table-custom {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 20px;
        }
        .table-custom thead th {
            background: #f1f5f9;
            padding: 14px 16px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #475569;
            border-bottom: 1px solid #e2e8f0;
        }
        .table-custom tbody td {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            font-size: 0.9rem;
        }
        .table-custom tfoot td {
            padding: 14px 16px;
            font-weight: 600;
            border-top: 2px solid #e2e8f0;
        }
        .badge-status {
            padding: 4px 12px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            background: #f9a826;
            color: #1e2a32;
        }
        .btn-print {
            background: #f9a826;
            border: none;
            border-radius: 40px;
            padding: 10px 24px;
            font-weight: 600;
            color: #1e2a32;
            transition: all 0.2s;
        }
        .btn-print:hover {
            background: #f6c90e;
            transform: translateY(-2px);
        }
        .btn-back {
            background: #64748b;
            border: none;
            border-radius: 40px;
            padding: 10px 24px;
            font-weight: 600;
            color: white;
        }
        .btn-back:hover {
            background: #475569;
        }
        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            .no-print {
                display: none;
            }
            .invoice-card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
            .invoice-header {
                background: #1a202c;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .badge-status {
                background: #f9a826;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
<div class="invoice-container">
    <div class="invoice-card">
        <div class="invoice-header">
            <h3><i class="fas fa-utensils"></i> Visakh Restaurant</h3>
            <p>Official Tax Invoice</p>
        </div>
        <div class="invoice-body">
            <!-- Order Details -->
            <div class="invoice-details">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Invoice No:</strong> <?php echo htmlspecialchars($order['invoice_number']); ?></p>
                        <p><strong>Order Date:</strong> <?php echo date('d-m-Y, h:i A', strtotime($order['order_date'])); ?></p>
                        <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['full_name']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                        <p><strong>Delivery Address:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
                        <p><strong>Status:</strong> <span class="badge-status"><?php echo htmlspecialchars($order['payment_status']); ?></span></p>
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <table class="table-custom">
                <thead>
                    <tr><th>Item</th><th>Qty</th><th>Price (PKR)</th><th>Subtotal (PKR)</th></tr>
                </thead>
                <tbody>
                    <?php 
                    $total = 0;
                    while($item = $items->fetch_assoc()): 
                        $total += $item['subtotal'];
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td><?php echo (int)$item['quantity']; ?></td>
                        <td>Rs. <?php echo number_format((float)$item['price'], 0); ?></td>
                        <td>Rs. <?php echo number_format((float)$item['subtotal'], 0); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr><td colspan="3" class="text-end"><strong>Total Amount:</strong></td><td><strong>Rs. <?php echo number_format($total, 0); ?></strong></td></tr>
                </tfoot>
            </table>

            <!-- Action Buttons (hidden when printing) -->
            <div class="no-print text-center mt-4">
                <button class="btn-print me-2" onclick="window.print()"><i class="fas fa-print"></i> Print Invoice</button>
                <a href="orders.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Orders</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>