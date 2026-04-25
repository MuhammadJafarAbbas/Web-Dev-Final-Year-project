<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireStaff();

$order_id = intval($_GET['id']);
$order = $conn->query("SELECT o.*, u.full_name, u.phone, u.address FROM orders o JOIN users u ON o.customer_id = u.id WHERE o.id=$order_id")->fetch_assoc();
$items = $conn->query("SELECT oi.*, m.name FROM order_items oi JOIN menu_items m ON oi.menu_id = m.id WHERE oi.order_id=$order_id");
?>
<!DOCTYPE html>
<html><head><title>Invoice #<?php echo $order['invoice_number']; ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body>
<div class="container mt-5">
    <div class="card"><div class="card-header bg-dark text-white"><h3>Visakh Restaurant - Invoice</h3></div>
    <div class="card-body">
        <p><strong>Invoice No:</strong> <?php echo $order['invoice_number']; ?><br>
        <strong>Date:</strong> <?php echo date('d-m-Y', strtotime($order['order_date'])); ?><br>
        <strong>Customer:</strong> <?php echo $order['full_name']; ?><br>
        <strong>Phone:</strong> <?php echo $order['phone']; ?><br>
        <strong>Address:</strong> <?php echo $order['delivery_address']; ?></p>
        <table class="table table-bordered">
            <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
            <tbody>
                <?php 
                $total = 0;
                while($item = $items->fetch_assoc()): 
                    $total += $item['subtotal'];
                ?>
                <tr><td><?php echo $item['name']; ?></td><td><?php echo $item['quantity']; ?></td><td>Rs. <?php echo number_format($item['price'], 0); ?></td><td>Rs. <?php echo number_format($item['subtotal'], 0); ?></td></tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot><tr><td colspan="3" class="text-end"><strong>Total:</strong></td><td><strong>Rs. <?php echo number_format($total, 0); ?></strong></td></tr></tfoot>
        </table>
        <p><strong>Payment Method:</strong> <?php echo $order['payment_method']; ?> | <strong>Status:</strong> <?php echo $order['payment_status']; ?></p>
        <button class="btn btn-primary" onclick="window.print()">Print Invoice</button>
        <a href="orders.php" class="btn btn-secondary">Back</a>
    </div></div>
</div>
</body>
</html>