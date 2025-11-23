<?php
// customer/wallet.php
require_once '../config/config.php';

// بررسی ورود کاربر
if (!is_logged_in()) {
    redirect(SITE_URL . 'login.php');
}

// بررسی نقش مشتری
if (get_user_role() != 'customer') {
    redirect(SITE_URL . 'admin/');
}

$wallet = new Wallet($db);
$walletRule = new WalletRule($db);

// دریافت اطلاعات کیف پول
$wallet_balance = $wallet->getBalance($_SESSION['user_id']);
$transactions = $wallet->getTransactions($_SESSION['user_id'], 20);
$wallet_stats = $wallet->getUserWalletStats($_SESSION['user_id']);

// دریافت قوانین قابل اعمال
$applicable_rules = $walletRule->getApplicableRulesForUser($_SESSION['user_id']);

$page_title = 'کیف پول شگفت‌انگیز';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <main class="col-12 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fas fa-wallet me-2 text-warning"></i>کیف پول شگفت‌انگیز
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="order.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>سفارش جدید
                    </a>
                </div>
            </div>

            <!-- موجودی کیف پول -->
            <div class="row mb-4">
                <div class="col-lg-4">
                    <div class="card bg-gradient-primary text-white wallet-balance-card">
                        <div class="card-body text-center">
                            <i class="fas fa-wallet fa-3x mb-3"></i>
                            <h2 class="display-4 mb-2"><?php echo number_format($wallet_balance); ?></h2>
                            <h6 class="mb-0">ریال</h6>
                            <small>موجودی فعلی کیف پول</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-8">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <i class="fas fa-arrow-up fa-2x text-success mb-2"></i>
                                    <h5><?php echo number_format($wallet_stats['total_credited']); ?></h5>
                                    <small class="text-muted">کل دریافتی (ریال)</small>
                                    <br><small class="text-success"><?php echo $wallet_stats['total_credits']; ?> تراکنش</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <i class="fas fa-arrow-down fa-2x text-info mb-2"></i>
                                    <h5><?php echo number_format($wallet_stats['total_debited']); ?></h5>
                                    <small class="text-muted">کل استفاده (ریال)</small>
                                    <br><small class="text-info"><?php echo $wallet_stats['total_debits']; ?> تراکنش</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <i class="fas fa-percentage fa-2x text-warning mb-2"></i>
                                    <h5>
                                        <?php 
                                        $savings_percent = $wallet_stats['total_credited'] > 0 ? 
                                            round(($wallet_balance / $wallet_stats['total_credited']) * 100) : 0;
                                        echo $savings_percent; 
                                        ?>%
                                    </h5>
                                    <small class="text-muted">نرخ پس‌انداز</small>
                                    <br><small class="text-warning">از کل دریافتی</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- قوانین پاداش -->
            <div class="card mb-4">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-star me-2"></i>قوانین پاداش وفاداری
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($applicable_rules)): ?>
                        <div class="row">
                            <?php foreach ($applicable_rules as $rule): ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="card h-100 reward-rule-card <?php echo $rule['user_progress']['is_qualified'] ? 'border-success' : 'border-warning'; ?>">
                                        <div class="card-header text-center <?php echo $rule['user_progress']['is_qualified'] ? 'bg-success text-white' : 'bg-warning text-dark'; ?>">
                                            <h6 class="mb-0"><?php echo htmlspecialchars($rule['name']); ?></h6>
                                            <small>
                                                <?php echo $rule['user_progress']['already_applied'] ? 'اعمال شده' : ($rule['user_progress']['is_qualified'] ? 'واجد شرایط' : 'نیاز به سفارش بیشتر'); ?>
                                            </small>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <strong class="text-success">پاداش: <?php echo format_price($rule['reward_amount']); ?></strong>
                                            </div>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted">شرایط (در <?php echo $rule['days_period']; ?> روز گذشته):</small>
                                                <ul class="small">
                                                    <li>حداقل <?php echo $rule['min_orders']; ?> سفارش</li>
                                                    <li>حداقل <?php echo format_price($rule['min_amount']); ?></li>
                                                </ul>
                                            </div>
                                            
                                            <div class="progress-section">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <small>تعداد سفارش:</small>
                                                    <small><?php echo $rule['user_progress']['current_orders']; ?> / <?php echo $rule['min_orders']; ?></small>
                                                </div>
                                                <div class="progress mb-2" style="height: 8px;">
                                                    <div class="progress-bar <?php echo $rule['user_progress']['current_orders'] >= $rule['min_orders'] ? 'bg-success' : 'bg-warning'; ?>" 
                                                         style="width: <?php echo min(100, ($rule['user_progress']['current_orders'] / $rule['min_orders']) * 100); ?>%"></div>
                                                </div>
                                                
                                                <div class="d-flex justify-content-between mb-1">
                                                    <small>مبلغ خرید:</small>
                                                    <small><?php echo number_format($rule['user_progress']['current_amount']); ?> / <?php echo number_format($rule['min_amount']); ?></small>
                                                </div>
                                                <div class="progress mb-2" style="height: 8px;">
                                                    <div class="progress-bar <?php echo $rule['user_progress']['current_amount'] >= $rule['min_amount'] ? 'bg-success' : 'bg-warning'; ?>" 
                                                         style="width: <?php echo min(100, ($rule['user_progress']['current_amount'] / $rule['min_amount']) * 100); ?>%"></div>
                                                </div>
                                            </div>
                                            
                                            <?php if (!$rule['user_progress']['is_qualified']): ?>
                                                <div class="encouragement">
                                                    <small class="text-muted">برای دریافت پاداش نیاز دارید:</small>
                                                    <ul class="small text-primary">
                                                        <?php if ($rule['user_progress']['orders_needed'] > 0): ?>
                                                            <li><?php echo $rule['user_progress']['orders_needed']; ?> سفارش دیگر</li>
                                                        <?php endif; ?>
                                                        <?php if ($rule['user_progress']['amount_needed'] > 0): ?>
                                                            <li><?php echo format_price($rule['user_progress']['amount_needed']); ?> خرید بیشتر</li>
                                                        <?php endif; ?>
                                                    </ul>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- تشویق برای سفارش بیشتر -->
                        <?php 
                        $unqualified_rules = array_filter($applicable_rules, function($rule) {
                            return !$rule['user_progress']['is_qualified'] && !$rule['user_progress']['already_applied'];
                        });
                        ?>
                        
                        <?php if (!empty($unqualified_rules)): ?>
                            <div class="alert alert-info">
                                <h6><i class="fas fa-lightbulb me-2"></i>فرصت طلایی!</h6>
                                <p class="mb-2">با ثبت سفارش‌های بیشتر می‌توانید از پاداش‌های ارزشمند بهره‌مند شوید:</p>
                                <div class="text-center">
                                    <a href="order.php" class="btn btn-primary">
                                        <i class="fas fa-shopping-cart me-2"></i>شروع خرید
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-star fa-3x text-muted mb-3"></i>
                            <h6 class="text-muted">هیچ قانون پاداشی یافت نشد</h6>
                            <p class="text-muted">با ثبت سفارش‌های خود قوانین پاداش وفاداری فعال خواهد شد</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- تاریخچه تراکنش‌ها -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-history me-2"></i>تاریخچه تراکنش‌ها
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($transactions)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>تاریخ</th>
                                        <th>شرح</th>
                                        <th>نوع</th>
                                        <th>مبلغ</th>
                                        <th>منبع</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $transaction): ?>
                                        <tr>
                                            <td>
                                                <small><?php echo date('Y/m/d H:i', strtotime($transaction['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($transaction['description']); ?>
                                            </td>
                                            <td>
                                                <?php if ($transaction['transaction_type'] == 'credit'): ?>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-arrow-up me-1"></i>دریافت
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-info">
                                                        <i class="fas fa-arrow-down me-1"></i>استفاده
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong class="<?php echo $transaction['transaction_type'] == 'credit' ? 'text-success' : 'text-info'; ?>">
                                                    <?php echo $transaction['transaction_type'] == 'credit' ? '+' : '-'; ?>
                                                    <?php echo format_price($transaction['amount']); ?>
                                                </strong>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php if ($transaction['rule_name']): ?>
                                                        <i class="fas fa-star me-1"></i><?php echo htmlspecialchars($transaction['rule_name']); ?>
                                                    <?php elseif ($transaction['order_number']): ?>
                                                        <i class="fas fa-shopping-cart me-1"></i>سفارش #<?php echo $transaction['order_number']; ?>
                                                    <?php else: ?>
                                                        <i class="fas fa-cog me-1"></i>سیستم
                                                    <?php endif; ?>
                                                </small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if (count($transactions) >= 20): ?>
                            <div class="text-center">
                                <button class="btn btn-outline-primary" onclick="loadMoreTransactions()">
                                    <i class="fas fa-chevron-down me-1"></i>نمایش بیشتر
                                </button>
                            </div>
                        <?php endif; ?>
                        
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                            <h6 class="text-muted">هیچ تراکنشی ثبت نشده</h6>
                            <p class="text-muted">پس از ثبت اولین سفارش، تراکنش‌های کیف پول اینجا نمایش داده می‌شود</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
.bg-gradient-primary {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
}

.wallet-balance-card {
    box-shadow: 0 8px 30px rgba(0, 123, 255, 0.3);
    transform: translateY(-5px);
}

.reward-rule-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.reward-rule-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.progress {
    border-radius: 10px;
}

.progress-bar {
    border-radius: 10px;
}

.encouragement ul {
    padding-left: 1rem;
    margin-bottom: 0;
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
}

.badge {
    font-size: 0.8em;
}
</style>

<script>
let transactionOffset = 20;

function loadMoreTransactions() {
    fetch(`../ajax/get_wallet_transactions.php?offset=${transactionOffset}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.transactions.length > 0) {
                const tbody = document.querySelector('.table tbody');
                
                data.transactions.forEach(transaction => {
                    const row = document.createElement('tr');
                    
                    const transactionTypeClass = transaction.transaction_type === 'credit' ? 'text-success' : 'text-info';
                    const transactionTypeIcon = transaction.transaction_type === 'credit' ? 'arrow-up' : 'arrow-down';
                    const transactionTypeText = transaction.transaction_type === 'credit' ? 'دریافت' : 'استفاده';
                    const transactionTypeSign = transaction.transaction_type === 'credit' ? '+' : '-';
                    const badgeClass = transaction.transaction_type === 'credit' ? 'bg-success' : 'bg-info';
                    
                    let sourceIcon = 'fas fa-cog';
                    let sourceText = 'سیستم';
                    
                    if (transaction.rule_name) {
                        sourceIcon = 'fas fa-star';
                        sourceText = transaction.rule_name;
                    } else if (transaction.order_number) {
                        sourceIcon = 'fas fa-shopping-cart';
                        sourceText = `سفارش #${transaction.order_number}`;
                    }
                    
                    row.innerHTML = `
                        <td>
                            <small>${new Date(transaction.created_at).toLocaleDateString('fa-IR')} ${new Date(transaction.created_at).toLocaleTimeString('fa-IR', {hour: '2-digit', minute: '2-digit'})}</small>
                        </td>
                        <td>${transaction.description}</td>
                        <td>
                            <span class="badge ${badgeClass}">
                                <i class="fas fa-${transactionTypeIcon} me-1"></i>${transactionTypeText}
                            </span>
                        </td>
                        <td>
                            <strong class="${transactionTypeClass}">
                                ${transactionTypeSign}${formatPrice(transaction.amount)}
                            </strong>
                        </td>
                        <td>
                            <small class="text-muted">
                                <i class="${sourceIcon} me-