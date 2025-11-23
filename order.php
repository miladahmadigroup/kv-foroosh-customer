<?php
// customer/order.php
require_once '../config/config.php';

// بررسی ورود کاربر
if (!is_logged_in()) {
    redirect(SITE_URL . 'login.php');
}

// بررسی نقش مشتری
if (get_user_role() != 'customer') {
    redirect(SITE_URL . 'admin/');
}

$product = new Product($db);
$category = new Category($db);
$orderRule = new OrderRule($db);
$wallet = new Wallet($db);

// دریافت محصولات
$products = $product->getAll();
$categories = $category->getAll();

// دریافت موجودی کیف پول
$wallet_balance = $wallet->getBalance($_SESSION['user_id']);

// حداقل مبلغ سفارش
$min_order_amount = $settings->get('min_order_amount') ?: 150000000;

$customer_type = get_customer_type();
$page_title = 'ثبت سفارش جدید';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- سایدبار دسته‌بندی‌ها -->
        <nav class="col-md-2 d-md-block sidebar collapse">
            <div class="position-sticky pt-3">
                <h6 class="sidebar-heading px-3 mt-2 mb-1 text-muted">
                    <span>دسته‌بندی‌ها</span>
                </h6>
                <ul class="nav flex-column mb-2">
                    <li class="nav-item">
                        <a class="nav-link active" href="#" onclick="filterByCategory('all')">
                            <i class="fas fa-list"></i> همه محصولات
                        </a>
                    </li>
                    <?php foreach ($categories as $cat): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="filterByCategory(<?php echo $cat['id']; ?>)">
                                <i class="fas fa-tag"></i>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </nav>

        <!-- محتوای اصلی -->
        <main class="col-md-10 ms-sm-auto px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">ثبت سفارش جدید</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-outline-info" onclick="clearOrder()">
                            <i class="fas fa-trash me-1"></i>پاک کردن سفارش
                        </button>
                    </div>
                </div>
            </div>

            <!-- جستجو -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <label class="form-label">جستجو در محصولات</label>
                            <input type="text" class="form-control" id="product_search" 
                                   placeholder="نام محصول، کد یا توضیحات...">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="button" class="btn btn-outline-primary" onclick="searchProducts()">
                                <i class="fas fa-search me-1"></i>جستجو
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- جدول محصولات اصلی -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-table me-2"></i>جدول محصولات
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="products-table">
                            <thead class="table-light">
                                <tr>
                                    <th width="15%">تصویر</th>
                                    <th width="25%">عنوان</th>
                                    <th width="15%">کد محصول</th>
                                    <th width="20%">قیمت (ریال)</th>
                                    <th width="15%">تعداد</th>
                                    <th width="10%">عملیات</th>
                                </tr>
                            </thead>
                            <tbody id="products-tbody">
                                <?php foreach ($products as $prod): ?>
                                    <?php 
                                    $price = $product->getPrice($prod['id'], $customer_type);
                                    $categories_list = $product->getProductCategories($prod['id']);
                                    $category_ids = array_column($categories_list, 'id');
                                    ?>
                                    <tr class="product-row" 
                                        data-product-id="<?php echo $prod['id']; ?>"
                                        data-categories="<?php echo implode(',', $category_ids); ?>">
                                        <td>
                                            <div class="product-image-cell">
                                                <?php if (!empty($prod['main_image_url'])): ?>
                                                    <img src="<?php echo htmlspecialchars($prod['main_image_url']); ?>" 
                                                         class="product-thumbnail" 
                                                         alt="<?php echo htmlspecialchars($prod['name']); ?>">
                                                <?php else: ?>
                                                    <div class="no-image-placeholder">
                                                        <i class="fas fa-image text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="product-title">
                                                <strong><?php echo htmlspecialchars($prod['name']); ?></strong>
                                                <?php if (!empty($prod['description'])): ?>
                                                    <br><small class="text-muted">
                                                        <?php echo substr(strip_tags($prod['description']), 0, 50) . '...'; ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <code class="product-code"><?php echo htmlspecialchars($prod['code']); ?></code>
                                        </td>
                                        <td>
                                            <div class="product-price" data-price="<?php echo $price; ?>">
                                                <strong><?php echo format_price($price); ?></strong>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="quantity-input-group">
                                                <input type="number" 
                                                       class="form-control quantity-input" 
                                                       value="0" 
                                                       min="0" 
                                                       step="1"
                                                       data-product-id="<?php echo $prod['id']; ?>"
                                                       data-product-name="<?php echo htmlspecialchars($prod['name']); ?>"
                                                       data-product-code="<?php echo htmlspecialchars($prod['code']); ?>"
                                                       data-unit-price="<?php echo $price; ?>"
                                                       onchange="updateOrderTotal()">
                                            </div>
                                        </td>
                                        <td>
                                            <button type="button" 
                                                    class="btn btn-outline-primary btn-sm quick-add-btn"
                                                    onclick="quickAdd(<?php echo $prod['id']; ?>)"
                                                    title="اضافه کردن سریع">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- جدول سفارش -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-shopping-cart me-2"></i>سبد خرید شما
                    </h5>
                </div>
                <div class="card-body">
                    <div id="order-summary-container">
                        <div class="alert alert-info" id="min-order-alert">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>حداقل مبلغ سفارش:</strong> <?php echo format_price($min_order_amount); ?>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered" id="order-summary-table">
                                <thead class="table-secondary">
                                    <tr>
                                        <th>عنوان</th>
                                        <th>کد محصول</th>
                                        <th>قیمت واحد</th>
                                        <th>تعداد</th>
                                        <th>جمع</th>
                                    </tr>
                                </thead>
                                <tbody id="order-items-tbody">
                                    <tr id="empty-order-row">
                                        <td colspan="5" class="text-center text-muted py-4">
                                            <i class="fas fa-cart-plus fa-2x mb-2"></i>
                                            <br>هیچ محصولی انتخاب نشده است
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot id="order-total-row" style="display: none;">
                                    <tr class="table-success">
                                        <td colspan="4" class="text-end"><strong>مجموع کل:</strong></td>
                                        <td><strong id="order-total-amount">0 ریال</strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- امتیازات این سفارش -->
            <div class="card mb-4" id="order-benefits-card" style="display: none;">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-gift me-2"></i>امتیازات این سفارش
                    </h5>
                </div>
                <div class="card-body">
                    <div id="benefits-container">
                        <!-- محتوا توسط JavaScript تکمیل می‌شود -->
                    </div>
                </div>
            </div>

            <!-- تشویق برای سفارش بیشتر -->
            <div class="card mb-4" id="encouragement-card" style="display: none;">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-arrow-up me-2"></i>فرصت استثنایی!
                    </h5>
                </div>
                <div class="card-body">
                    <div id="encouragement-container">
                        <!-- محتوا توسط JavaScript تکمیل می‌شود -->
                    </div>
                </div>
            </div>

            <!-- کیف پول -->
            <?php if ($wallet_balance > 0): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-wallet me-2"></i>کیف پول شما
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <p class="mb-2">
                                <strong>موجودی کیف پول:</strong> <?php echo format_price($wallet_balance); ?>
                            </p>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="use_wallet" onchange="toggleWalletUsage()">
                                <label class="form-check-label" for="use_wallet">
                                    استفاده از موجودی کیف پول
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <input type="number" class="form-control" id="wallet_amount" 
                                   max="<?php echo $wallet_balance; ?>" min="0" step="1000" 
                                   placeholder="مبلغ مورد نظر" disabled onchange="updateOrderTotal()">
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- دکمه مشاهده فاکتور -->
            <div class="card mb-4">
                <div class="card-body text-center">
                    <button type="button" class="btn btn-success btn-lg" id="view-invoice-btn" 
                            onclick="viewInvoice()" disabled>
                        <i class="fas fa-file-invoice me-2"></i>مشاهده فاکتور
                    </button>
                    <div class="mt-2">
                        <small class="text-muted">برای مشاهده فاکتور حداقل مبلغ سفارش را رعایت کنید</small>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Modal انتخاب اکسسوری -->
<div class="modal fade" id="accessoryModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">انتخاب اکسسوری رایگان</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-gift me-2"></i>
                    می‌توانید تا <strong id="max-accessory-value">0</strong> ریال اکسسوری انتخاب کنید.
                    <br><small>مبلغ انتخاب شده: <span id="selected-accessory-value">0</span> ریال</small>
                </div>
                <div class="row" id="accessory-products"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                <button type="button" class="btn btn-primary" onclick="confirmAccessorySelection()">تایید انتخاب</button>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="../assets/css/order-styles.css">
<script src="../assets/js/order-scripts.js"></script>

<?php include '../includes/footer.php'; ?>