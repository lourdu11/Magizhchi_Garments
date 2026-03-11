<?php
// Admin authentication
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

// Get report parameters
$report_type = isset($_GET['type']) ? $_GET['type'] : 'daily';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-7 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Generate report data
switch($report_type) {
    case 'daily':
        $query = "SELECT DATE(created_at) as date, 
                         COUNT(*) as order_count,
                         SUM(total_amount) as total_revenue,
                         AVG(total_amount) as avg_order_value
                  FROM orders 
                  WHERE DATE(created_at) BETWEEN ? AND ?
                  GROUP BY DATE(created_at)
                  ORDER BY date DESC";
        break;
        
    case 'status':
        $query = "SELECT status, 
                         COUNT(*) as order_count,
                         SUM(total_amount) as total_revenue
                  FROM orders 
                  WHERE DATE(created_at) BETWEEN ? AND ?
                  GROUP BY status
                  ORDER BY order_count DESC";
        break;
        
    case 'payment':
        $query = "SELECT payment_method, 
                         COUNT(*) as order_count,
                         SUM(total_amount) as total_revenue
                  FROM orders 
                  WHERE DATE(created_at) BETWEEN ? AND ?
                  GROUP BY payment_method
                  ORDER BY order_count DESC";
        break;
        
    case 'customer':
        $query = "SELECT u.name as customer_name,
                         COUNT(o.id) as order_count,
                         SUM(o.total_amount) as total_spent
                  FROM orders o
                  JOIN users u ON o.user_id = u.id
                  WHERE DATE(o.created_at) BETWEEN ? AND ?
                  GROUP BY u.id
                  ORDER BY total_spent DESC
                  LIMIT 10";
        break;
        
    default:
        $query = "SELECT DATE(created_at) as date, 
                         COUNT(*) as order_count,
                         SUM(total_amount) as total_revenue
                  FROM orders 
                  WHERE DATE(created_at) BETWEEN ? AND ?
                  GROUP BY DATE(created_at)
                  ORDER BY date DESC";
}

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$report_data = mysqli_stmt_get_result($stmt);

// Get summary statistics
$summary_sql = "SELECT 
                COUNT(*) as total_orders,
                SUM(total_amount) as total_revenue,
                AVG(total_amount) as avg_order_value,
                MIN(created_at) as first_order_date,
                MAX(created_at) as last_order_date
                FROM orders 
                WHERE DATE(created_at) BETWEEN ? AND ?";
$stmt2 = mysqli_prepare($conn, $summary_sql);
mysqli_stmt_bind_param($stmt2, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt2);
$summary = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">Sales Reports</h1>
        <a href="manage_orders.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i>Back to Orders
        </a>
    </div>

    <!-- Report Filters -->
    <div class="card shadow mb-4">
        <div class="card-header bg-primary text-white py-3">
            <h5 class="mb-0">Report Filters</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Report Type</label>
                    <select name="type" class="form-select" onchange="this.form.submit()">
                        <option value="daily" <?php echo $report_type === 'daily' ? 'selected' : ''; ?>>Daily Sales</option>
                        <option value="status" <?php echo $report_type === 'status' ? 'selected' : ''; ?>>Order Status</option>
                        <option value="payment" <?php echo $report_type === 'payment' ? 'selected' : ''; ?>>Payment Methods</option>
                        <option value="customer" <?php echo $report_type === 'customer' ? 'selected' : ''; ?>>Top Customers</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter me-1"></i>Generate Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Orders
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $summary['total_orders'] ?: 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-shopping-bag fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Revenue
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format($summary['total_revenue'] ?: 0, 2); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-rupee-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Avg Order Value
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format($summary['avg_order_value'] ?: 0, 2); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Date Range
                            </div>
                            <div class="h6 mb-0 font-weight-bold text-gray-800">
                                <?php echo date('M j, Y', strtotime($start_date)); ?> - 
                                <?php echo date('M j, Y', strtotime($end_date)); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Data -->
    <div class="card shadow">
        <div class="card-header bg-primary text-white py-3">
            <h5 class="mb-0">
                <?php 
                $report_titles = [
                    'daily' => 'Daily Sales Report',
                    'status' => 'Order Status Report',
                    'payment' => 'Payment Methods Report',
                    'customer' => 'Top Customers Report'
                ];
                echo $report_titles[$report_type];
                ?>
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <?php if ($report_type === 'daily'): ?>
                                <th>Date</th>
                                <th>Orders</th>
                                <th>Revenue</th>
                                <th>Avg Order Value</th>
                            <?php elseif ($report_type === 'status'): ?>
                                <th>Status</th>
                                <th>Orders</th>
                                <th>Revenue</th>
                                <th>% of Total</th>
                            <?php elseif ($report_type === 'payment'): ?>
                                <th>Payment Method</th>
                                <th>Orders</th>
                                <th>Revenue</th>
                                <th>% of Total</th>
                            <?php elseif ($report_type === 'customer'): ?>
                                <th>Customer</th>
                                <th>Orders</th>
                                <th>Total Spent</th>
                                <th>Avg Order Value</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_orders = $summary['total_orders'];
                        $total_revenue = $summary['total_revenue'];
                        
                        while($row = mysqli_fetch_assoc($report_data)): 
                        ?>
                        <tr>
                            <?php if ($report_type === 'daily'): ?>
                                <td><?php echo date('M j, Y', strtotime($row['date'])); ?></td>
                                <td><?php echo $row['order_count']; ?></td>
                                <td>₹<?php echo number_format($row['total_revenue'], 2); ?></td>
                                <td>₹<?php echo number_format($row['avg_order_value'], 2); ?></td>
                                
                            <?php elseif ($report_type === 'status'): ?>
                                <td><?php echo $row['status']; ?></td>
                                <td><?php echo $row['order_count']; ?></td>
                                <td>₹<?php echo number_format($row['total_revenue'], 2); ?></td>
                                <td><?php echo $total_orders > 0 ? number_format(($row['order_count'] / $total_orders) * 100, 1) : 0; ?>%</td>
                                
                            <?php elseif ($report_type === 'payment'): ?>
                                <td><?php echo $row['payment_method']; ?></td>
                                <td><?php echo $row['order_count']; ?></td>
                                <td>₹<?php echo number_format($row['total_revenue'], 2); ?></td>
                                <td><?php echo $total_orders > 0 ? number_format(($row['order_count'] / $total_orders) * 100, 1) : 0; ?>%</td>
                                
                            <?php elseif ($report_type === 'customer'): ?>
                                <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                <td><?php echo $row['order_count']; ?></td>
                                <td>₹<?php echo number_format($row['total_spent'], 2); ?></td>
                                <td>₹<?php echo number_format($row['total_spent'] / $row['order_count'], 2); ?></td>
                            <?php endif; ?>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Export Options -->
            <div class="mt-4 text-end">
                <a href="orders_report.php?type=<?php echo $report_type; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&export=csv" 
                   class="btn btn-success">
                    <i class="fas fa-file-csv me-1"></i>Export to CSV
                </a>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print me-1"></i>Print Report
                </button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
