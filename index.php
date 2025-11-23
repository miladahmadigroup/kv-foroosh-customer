<?php
require_once '../config/config.php';

if (!is_logged_in()) {
    redirect(SITE_URL . 'login.php');
}

if (get_user_role() != 'customer') {
    redirect(SITE_URL . 'admin/');
}

$product = new Product($db);
$category = new Category($db);
$wallet = new Wallet($db);
$walletRule = new WalletRule($db);
$order = new Order($db);
$settings = new Settings($db);

$total_products = $product->count();
$categories_list = $category->getMainCategories();
$recent_products = $product->getAll(6, 0);

// اطلاعات کیف پول
$wallet_balance = $wallet->getBalance($_SESSION['user_id']);
$applicable_rules = $walletRule->getApplicableRulesForUser($_SESSION['user_id']);

// آمار سفارش‌ها - استفاده از متد موجود
$user_orders = $order->getUserOrders($_SESSION['user_id'], 5);
$total_orders = count($user_orders);

$customer_type = get_customer_type();
$customer_type_fa = translate_customer_type($customer_type);

$page_title = 'پنل مشتری';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <main class="col-12 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">پنل مشتری</h1>
                <div class="btn-toolbar">
                    <small class="text-muted">
                        خوش آمدید، <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        <br>
                        <span class="badge bg-info"><?php echo $customer_type_fa; ?></span>
                    </small>
                </div>
            </div>

            <!-- آمار سریع -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card bg-primary text-white h-100 dashboard-card">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col mr-2">
                                    <div class="font-weight-bold text-uppercase mb-1">کل محصولات</div>
                                    <div class="h5 mb-0"><?php echo number_format($total_products); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-box fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card bg-success text-white h-100 dashboard-card">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col mr-2">
                                    <div class="font-weight-bold text-uppercase mb-1">سفارش‌های من</div>
                                    <div class="h5 mb-0"><?php echo number_format($total_orders); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-shopping-cart fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card bg-warning text-white h-100 dashboard-card">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col mr-2">
                                    <div class="font-weight-bold text-uppercase mb-1">کیف پول</div>
                                    <div class="h5 mb-0"><?php echo number_format($wallet_balance); ?></div>
                                    <small>ریال</small>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-wallet fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card bg-info text-white h-100 dashboard-card">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col mr-2">
                                    <div class="font-weight-bold text-uppercase mb-1">دسته‌بندی‌ها</div>
                                    <div class="h5 mb-0"><?php echo number_format(count($categories_list)); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-tags fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- کیف پول شگفت‌انگیز -->
            <?php if (!empty($applicable_rules) || $wallet_balance > 0): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card border-warning">
                        <div class="card-header bg-warning text-dark">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-star me-2"></i>کیف پول شگفت‌انگیز
                                </h5>
                                <a href="wallet.php" class="btn btn-outline-dark btn-sm">
                                    مشاهده کامل
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="text-center">
                                        <h3 class="text-warning"><?php echo format_price($wallet_balance); ?></h3>
                                        <small class="text-muted">موجودی فعلی</small>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <?php if (!empty($applicable_rules)): ?>
                                        <h6>فرصت‌های پاداش:</h6>
                                        <?php
                                        $top_rules = array_slice($applicable_rules, 0, 2);
                                        foreach ($top_rules as $rule):
                                            $is_qualified = $rule['user_progress']['is_qualified'];
                                            $already_applied = $rule['user_progress']['already_applied'];
                                        ?>
                                            <div class="mb-2 p-2 rounded <?php echo $is_qualified ? 'bg-light-success' : 'bg-light'; ?>">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($rule['name']); ?></strong>
                                                        <br><small class="text-success">پاداش: <?php echo format_price($rule['reward_amount']); ?></small>
                                                    </div>
                                                    <div class="text-center">
                                                        <?php if ($already_applied): ?>
                                                            <span class="badge bg-success">اعمال شده</span>
                                                        <?php elseif ($is_qualified): ?>
                                                            <span class="badge bg-warning">واجد شرایط</span>
                                                        <?php else: ?>
                                                            <small class="text-muted">
                                                                <?php if ($rule['user_progress']['orders_needed'] > 0): ?>
                                                                    <?php echo $rule['user_progress']['orders_needed']; ?> سفارش دیگر
                                                                <?php endif; ?>
                                                                <?php if ($rule['user_progress']['amount_needed'] > 0): ?>
                                                                    <br><?php echo format_price($rule['user_progress']['amount_needed']); ?> خرید بیشتر
                                                                <?php endif; ?>
                                                            </small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <div class="text-center mt-3">
                                            <a href="order.php" class="btn btn-primary btn-sm me-2">
                                                <i class="fas fa-shopping-cart me-1"></i>شروع خرید
                                            </a>
                                            <a href="wallet.php" class="btn btn-outline-warning btn-sm">
                                                <i class="fas fa-eye me-1"></i>مشاهده همه قوانین
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted mb-2">با ثبت سفارش‌های بیشتر، از پاداش‌های ویژه بهره‌مند شوید!</p>
                                        <a href="order.php" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus me-1"></i>ثبت سفارش
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- دسترسی‌های سریع و اطلاعات -->
            <div class="row mb-4">
                <div class="col-lg-8 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">دسترسی‌های سریع</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <a href="order.php" class="btn btn-outline-primary btn-lg w-100 quick-access-btn">
                                        <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                                        <br>ثبت سفارش جدید
                                    </a>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <a href="products.php" class="btn btn-outline-success btn-lg w-100 quick-access-btn">
                                        <i class="fas fa-shopping-bag fa-2x mb-2"></i>
                                        <br>مشاهده محصولات
                                    </a>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <a href="my_orders.php" class="btn btn-outline-info btn-lg w-100 quick-access-btn">
                                        <i class="fas fa-list-alt fa-2x mb-2"></i>
                                        <br>سفارش‌های من
                                    </a>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <a href="profile.php" class="btn btn-outline-warning btn-lg w-100 quick-access-btn">
                                        <i class="fas fa-user-edit fa-2x mb-2"></i>
                                        <br>ویرایش پروفایل
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">اطلاعات شما</h5>
                        </div>
                        <div class="card-body">
                            <div class="list-group list-group-flush">
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>نام:</span>
                                    <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>نام کاربری:</span>
                                    <code><?php echo htmlspecialchars($_SESSION['username']); ?></code>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>نوع مشتری:</span>
                                    <span class="badge bg-info"><?php echo $customer_type_fa; ?></span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <span>کیف پول:</span>
                                    <strong class="text-warning"><?php echo number_format($wallet_balance); ?> ریال</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- سفارش‌های اخیر -->
            <?php if (!empty($user_orders)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">آخرین سفارش‌ها</h5>
                            <a href="my_orders.php" class="btn btn-sm btn-outline-primary">
                                مشاهده همه
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>شماره</th>
                                            <th>تاریخ</th>
                                            <th>تعداد آیتم</th>
                                            <th>مبلغ نهایی</th>
                                            <th>وضعیت</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($user_orders as $order_item): ?>
                                            <tr>
                                                <td>#<?php echo $order_item['order_number'] ?? $order_item['id']; ?></td>
                                                <td><small><?php echo date('Y/m/d', strtotime($order_item['created_at'])); ?></small></td>
                                                <td><?php echo $order_item['items_count'] ?? 0; ?> محصول</td>
                                                <td><strong><?php echo format_price($order_item['final_amount']); ?></strong></td>
                                                <td>
                                                    <?php
                                                    $status_class = match($order_item['status']) {
                                                        'pending' => 'bg-warning',
                                                        'approved' => 'bg-success',
                                                        'cancelled' => 'bg-danger',
                                                        default => 'bg-secondary'
                                                    };
                                                    ?>
                                                    <span class="badge <?php echo $status_class; ?>">
                                                        <?php echo Order::translateStatus($order_item['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- دسته‌بندی‌های محصولات -->
            <?php if (!empty($categories_list)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">دسته‌بندی‌های محصولات</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($categories_list as $cat): ?>
                                    <div class="col-lg-3 col-md-4 col-sm-6 mb-3">
                                        <a href="products.php?category=<?php echo $cat['id']; ?>" 
                                           class="btn btn-outline-secondary w-100 p-3 category-btn">
                                            <i class="fas fa-tag fa-lg mb-2"></i>
                                            <br>
                                            <strong><?php echo htmlspecialchars($cat['name']); ?></strong>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- جدیدترین محصولات -->
            <?php if (!empty($recent_products)): ?>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between">
                            <h5 class="mb-0">جدیدترین محصولات</h5>
                            <a href="products.php" class="btn btn-sm btn-outline-primary">
                                مشاهده همه
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($recent_products as $product_item): ?>
                                    <div class="col-lg-4 col-md-6 mb-4">
                                        <div class="card h-100 product-preview-card">
                                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                                                 style="height: 200px;">
                                                <?php if ($product_item['main_image_url']): ?>
                                                    <img src="<?php echo htmlspecialchars($product_item['main_image_url']); ?>" 
                                                         class="img-fluid" style="max-height: 100%; object-fit: cover;">
                                                <?php else: ?>
                                                    <i class="fas fa-image fa-3x text-muted"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo htmlspecialchars($product_item['name']); ?></h6>
                                                <p class="card-text">
                                                    <small class="text-muted">
                                                        کد: <?php echo htmlspecialchars($product_item['code']); ?>
                                                    </small>
                                                </p>
                                                
                                                <div class="price-display">
                                                    <?php
                                                    $price = $product->getPrice($product_item['id'], $customer_type);
                                                    echo format_price($price);
                                                    ?>
                                                </div>
                                            </div>
                                            <div class="card-footer">
                                                <small class="text-muted">
                                                    دسته‌بندی: <?php echo htmlspecialchars($product_item['category_name'] ?? 'نامشخص'); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<style>
.bg-light-success {
    background-color: rgba(40, 167, 69, 0.1) !important;
}

.quick-access-btn {
    transition: all 0.3s ease;
    height: 120px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.quick-access-btn:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.category-btn {
    transition: all 0.3s ease;
    height: 100px;
}

.category-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
}

.product-preview-card {
    transition: transform 0.3s ease;
}

.product-preview-card:hover {
    transform: translateY(-5px);
}

.dashboard-card {
    transition: transform 0.3s ease;
}

.dashboard-card:hover {
    transform: translateY(-3px);
}

.price-display {
    font-size: 1.1rem;
    font-weight: 600;
    color: #28a745;
}
</style>

<?php include '../includes/footer.php'; ?>