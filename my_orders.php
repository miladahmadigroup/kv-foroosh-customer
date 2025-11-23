<?php
// customer/my_orders.php
require_once '../config/config.php';

// بررسی ورود کاربر
if (!is_logged_in()) {
    redirect(SITE_URL . 'login.php');
}

// بررسی نقش مشتری
if (get_user_role() != 'customer') {
    redirect(SITE_URL . 'admin/');
}

$order = new Order($db);

// تنظیمات صفحه‌بندی
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// دریافت سفارش‌های کاربر
$orders = $order->getUserOrders($_SESSION['user_id'], $per_page, $offset);
$total_orders = $order->count();
$total_pages = ceil($total_orders / $per_page);

$page_title = 'سفارش‌های من';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <main class="col-12 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">سفارش‌های من</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="order.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>سفارش جدید
                    </a>
                </div>
            </div>

            <?php if (!empty($orders)): ?>
                <!-- آمار سریع -->
                <div class="row mb-4">
                    <?php
                    $pending_orders = array_filter($orders, function($o) { return $o['status'] == 'pending'; });
                    $approved_orders = array_filter($orders, function($o) { return $o['status'] == 'approved'; });
                    $total_amount = array_sum(array_column($orders, 'final_amount'));
                    ?>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <div class="display-6"><?php echo count($orders); ?></div>
                                <small>کل سفارش‌ها</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <div class="display-6"><?php echo count($pending_orders); ?></div>
                                <small>در حال بررسی</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <div class="display-6"><?php echo count($approved_orders); ?></div>
                                <small>تایید شده</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <div class="display-6"><?php echo number_format($total_amount); ?></div>
                                <small>مجموع خرید (ریال)</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- لیست سفارش‌ها -->
                <div class="row">
                    <?php foreach ($orders as $order_item): ?>
                        <div class="col-lg-6 mb-4">
                            <div class="card h-100 order-card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0">سفارش #<?php echo $order_item['order_number']; ?></h6>
                                        <small class="text-muted"><?php echo date('Y/m/d H:i', strtotime($order_item['created_at'])); ?></small>
                                    </div>
                                    <div>
                                        <?php
                                        $status_class = match($order_item['status']) {
                                            'pending' => 'bg-warning',
                                            'approved' => 'bg-success', 
                                            'cancelled' => 'bg-danger',
                                            'preparing' => 'bg-info',
                                            'ready' => 'bg-primary',
                                            'shipped' => 'bg-secondary',
                                            'delivered' => 'bg-dark',
                                            default => 'bg-light'
                                        };
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>">
                                            <?php echo Order::translateStatus($order_item['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="card-body">
                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <small class="text-muted">تعداد آیتم‌ها:</small>
                                            <br><strong><?php echo $order_item['items_count']; ?> محصول</strong>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">مجموع تعداد:</small>
                                            <br><strong><?php echo $order_item['total_quantity']; ?> عدد</strong>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-12">
                                            <small class="text-muted">مبلغ کل:</small>
                                            <br><strong class="text-success"><?php echo format_price($order_item['total_amount']); ?></strong>
                                        </div>
                                    </div>

                                    <?php if ($order_item['discount_amount'] > 0): ?>
                                        <div class="row mb-2">
                                            <div class="col-12">
                                                <small class="text-muted">تخفیف:</small>
                                                <span class="text-success">- <?php echo format_price($order_item['discount_amount']); ?></span>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($order_item['wallet_used'] > 0): ?>
                                        <div class="row mb-2">
                                            <div class="col-12">
                                                <small class="text-muted">کیف پول:</small>
                                                <span class="text-info">- <?php echo format_price($order_item['wallet_used']); ?></span>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="row">
                                        <div class="col-12">
                                            <hr class="my-2">
                                            <small class="text-muted">مبلغ پرداختی:</small>
                                            <br><strong class="text-primary"><?php echo format_price($order_item['final_amount']); ?></strong>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card-footer">
                                    <button type="button" class="btn btn-outline-primary btn-sm" 
                                            onclick="viewOrderDetails(<?php echo $order_item['id']; ?>)">
                                        <i class="fas fa-eye me-1"></i>جزئیات
                                    </button>
                                    
                                    <?php if ($order_item['status'] == 'pending'): ?>
                                        <small class="text-muted ms-2">در انتظار تایید مدیران</small>
                                    <?php elseif ($order_item['status'] == 'approved'): ?>
                                        <small class="text-success ms-2">تایید شده</small>
                                    <?php elseif ($order_item['status'] == 'shipped'): ?>
                                        <small class="text-info ms-2">ارسال شده</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- صفحه‌بندی -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="صفحه‌بندی سفارش‌ها" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page-1; ?>">قبلی</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php
                            $start = max(1, $page - 2);
                            $end = min($total_pages, $page + 2);
                            
                            for ($i = $start; $i <= $end; $i++):
                            ?>
                                <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page+1; ?>">بعدی</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php else: ?>
                <!-- صفحه خالی -->
                <div class="text-center py-5">
                    <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">هیچ سفارشی ثبت نکرده‌اید</h5>
                    <p class="text-muted">اولین سفارش خود را ثبت کنید و از مزایای ویژه بهره‌مند شوید</p>
                    <a href="order.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-plus me-2"></i>ثبت اولین سفارش
                    </a>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Modal جزئیات سفارش -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">جزئیات سفارش</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="order-details-content">
                    <div class="text-center">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                        <br><small>در حال بارگذاری...</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">بستن</button>
            </div>
        </div>
    </div>
</div>

<style>
.order-card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.order-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.display-6 {
    font-size: 1.75rem;
    font-weight: 600;
}

.card-header {
    background-color: rgba(0,123,255,0.05);
    border-bottom: 1px solid rgba(0,123,255,0.1);
}

.badge {
    font-size: 0.75em;
    padding: 0.5em 0.75em;
}

.btn-outline-primary:hover {
    transform: translateY(-1px);
}

hr {
    margin: 0.5rem 0;
    opacity: 0.5;
}
</style>

<script>
function viewOrderDetails(orderId) {
    const modal = new bootstrap.Modal(document.getElementById('orderDetailsModal'));
    const content = document.getElementById('order-details-content');
    
    // نمایش loading
    content.innerHTML = `
        <div class="text-center">
            <i class="fas fa-spinner fa-spin fa-2x"></i>
            <br><small>در حال بارگذاری...</small>
        </div>
    `;
    
    modal.show();
    
    // درخواست جزئیات سفارش
    fetch(`../ajax/get_order_details.php?id=${orderId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayOrderDetails(data.order);
            } else {
                content.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        خطا در دریافت جزئیات سفارش
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('خطا:', error);
            content.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    خطا در ارتباط با سرور
                </div>
            `;
        });
}

function displayOrderDetails(order) {
    const content = document.getElementById('order-details-content');
    
    let html = `
        <div class="row mb-4">
            <div class="col-md-6">
                <h6>اطلاعات سفارش:</h6>
                <ul class="list-unstyled">
                    <li><strong>شماره سفارش:</strong> #${order.order_number}</li>
                    <li><strong>تاریخ ثبت:</strong> ${new Date(order.created_at).toLocaleDateString('fa-IR')}</li>
                    <li><strong>وضعیت:</strong> <span class="badge bg-info">${translateStatus(order.status)}</span></li>
                    <li><strong>نحوه پرداخت:</strong> ${translatePaymentMethod(order.payment_method)}</li>
                </ul>
            </div>
            <div class="col-md-6">
                <h6>مبالغ:</h6>
                <ul class="list-unstyled">
                    <li><strong>مجموع کل:</strong> ${formatPrice(order.total_amount)}</li>
                    ${order.discount_amount > 0 ? `<li><strong>تخفیف:</strong> ${formatPrice(order.discount_amount)}</li>` : ''}
                    ${order.wallet_used > 0 ? `<li><strong>کیف پول:</strong> ${formatPrice(order.wallet_used)}</li>` : ''}
                    <li><strong>مبلغ نهایی:</strong> <span class="text-success">${formatPrice(order.final_amount)}</span></li>
                </ul>
            </div>
        </div>
        
        <h6>آیتم‌های سفارش:</h6>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>محصول</th>
                        <th>کد</th>
                        <th>قیمت واحد</th>
                        <th>تعداد</th>
                        <th>جمع</th>
                        <th>نوع</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    order.items.forEach(item => {
        html += `
            <tr>
                <td>
                    <div class="d-flex align-items-center">
                        ${item.main_image_url ? 
                            `<img src="${item.main_image_url}" class="me-2 rounded" style="width: 40px; height: 40px; object-fit: cover;">` :
                            `<div class="bg-light me-2 rounded d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;"><i class="fas fa-image text-muted"></i></div>`
                        }
                        <div>
                            <strong>${item.product_name}</strong>
                        </div>
                    </div>
                </td>
                <td><code>${item.product_code}</code></td>
                <td>${formatPrice(item.unit_price)}</td>
                <td class="text-center">${item.quantity}</td>
                <td>${formatPrice(item.total_price)}</td>
                <td>
                    ${item.is_accessory == 1 ? 
                        '<span class="badge bg-success">رایگان</span>' : 
                        '<span class="badge bg-primary">اصلی</span>'
                    }
                </td>
            </tr>
        `;
    });
    
    html += `
                </tbody>
            </table>
        </div>
    `;
    
    // نمایش تاریخچه تایید
    if (order.warehouse_approved || order.sales_approved || order.financial_approved) {
        html += `
            <h6 class="mt-4">وضعیت تاییدها:</h6>
            <div class="row">
                <div class="col-md-4">
                    <div class="card ${order.warehouse_approved ? 'border-success' : 'border-warning'}">
                        <div class="card-body text-center py-2">
                            <i class="fas fa-warehouse ${order.warehouse_approved ? 'text-success' : 'text-warning'}"></i>
                            <br><small>انبار</small>
                            <br><strong class="${order.warehouse_approved ? 'text-success' : 'text-warning'}">
                                ${order.warehouse_approved ? 'تایید شده' : 'در انتظار'}
                            </strong>
                            ${order.warehouse_approved_at ? `<br><small class="text-muted">${new Date(order.warehouse_approved_at).toLocaleDateString('fa-IR')}</small>` : ''}
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card ${order.sales_approved ? 'border-success' : 'border-warning'}">
                        <div class="card-body text-center py-2">
                            <i class="fas fa-chart-line ${order.sales_approved ? 'text-success' : 'text-warning'}"></i>
                            <br><small>فروش</small>
                            <br><strong class="${order.sales_approved ? 'text-success' : 'text-warning'}">
                                ${order.sales_approved ? 'تایید شده' : 'در انتظار'}
                            </strong>
                            ${order.sales_approved_at ? `<br><small class="text-muted">${new Date(order.sales_approved_at).toLocaleDateString('fa-IR')}</small>` : ''}
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card ${order.financial_approved ? 'border-success' : 'border-warning'}">
                        <div class="card-body text-center py-2">
                            <i class="fas fa-calculator ${order.financial_approved ? 'text-success' : 'text-warning'}"></i>
                            <br><small>مالی</small>
                            <br><strong class="${order.financial_approved ? 'text-success' : 'text-warning'}">
                                ${order.financial_approved ? 'تایید شده' : 'در انتظار'}
                            </strong>
                            ${order.financial_approved_at ? `<br><small class="text-muted">${new Date(order.financial_approved_at).toLocaleDateString('fa-IR')}</small>` : ''}
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
    
    content.innerHTML = html;
}

function translateStatus(status) {
    const statuses = {
        'pending': 'در حال بررسی',
        'approved': 'تایید شده',
        'cancelled': 'لغو شده',
        'preparing': 'در حال آماده‌سازی',
        'ready': 'آماده ارسال',
        'shipped': 'ارسال شده',
        'delivered': 'تحویل داده شده'
    };
    return statuses[status] || status;
}

function translatePaymentMethod(method) {
    const methods = {
        'cash': 'نقدی',
        'check': 'چکی',
        'wallet': 'کیف پول'
    };
    return methods[method] || method;
}

function formatPrice(price) {
    return new Intl.NumberFormat('fa-IR').format(price) + ' ریال';
}
</script>

<?php include '../includes/footer.php'; ?>