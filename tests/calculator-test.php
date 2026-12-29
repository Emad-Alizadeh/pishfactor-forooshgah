<?php
namespace PishfactorForooshgah;

if (PHP_SAPI !== 'cli') {
    exit;
}
if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__);
}
require_once __DIR__ . '/../includes/calculator.php';
$checks = 0;
function check($actual, $expected, string $test): void {
    global $checks;
    ++$checks;
    if ($actual !== $expected) {
        fwrite(STDERR, 'آزمون ناموفق: ' . $test . PHP_EOL);
        fwrite(STDERR, var_export(['actual'=>$actual, 'expected'=>$expected], true) . PHP_EOL);
        exit(1);
    }
}
check(whole(' ۱۲٬۵۰۰٬۰۰۰ ', 500000000), 12500000, 'رقم فارسی و جداکننده');
check(whole('١٢,٥٠٠', 500000000), 12500, 'رقم عربی');
check(whole('0007', 500000000), 7, 'صفر ابتدایی');
check(whole('', 100), 0, 'ورودی اختیاری خالی');
check(whole('۱۲,۳۴', 500000000), null, 'گروه‌بندی غلط');
check(whole('۵۰.۵', 100), null, 'عدد صحیح');
check(whole('-1', 100), null, 'مبلغ منفی');
check(whole('101', 100, false), null, 'درصد خارج از بازه');
check(whole(['20'], 100, false), null, 'نوع ورودی نامعتبر');
check(whole('500000001', 500000000), null, 'مبلغ بیش از سقف هر خدمت');
check(money(12500000), '۱۲٬۵۰۰٬۰۰۰', 'فرمت مبلغ');
check(percent(5, 10), 1, 'گردکردن نیم تومان');
check(percent(4, 10), 0, 'گردکردن کمتر از نیم تومان');
$sample = ['base'=>'۱۲٬۰۰۰٬۰۰۰','count'=>'۲۰','product_rate'=>'۱۵۰٬۰۰۰',
    'payment'=>'۱٬۰۰۰٬۰۰۰','support'=>'۲٬۰۰۰٬۰۰۰','discount'=>'۱۰','deposit'=>'۳۰','validity'=>'۱۴'];
$r = calculate($sample);
check($r['errors'], [], 'نمونه بدون خطا');
foreach (['subtotal'=>18000000,'discount'=>1800000,'total'=>16200000,'deposit'=>4860000,'balance'=>11340000] as $k => $v) {
    check($r['quote'][$k], $v, 'مبلغ ' . $k);
}
check(count($r['quote']['rows']), 4, 'حذف موارد صفر');
check(isset(calculate(['count'=>'20', 'validity'=>'14'])['errors']['product_rate']), true, 'تعداد بدون نرخ');
check(isset(calculate(['product_rate'=>'150000','validity'=>'14'])['errors']['count']), true, 'نرخ بدون تعداد');
check(isset(calculate(['base'=>'5','validity'=>'0'])['errors']['validity']), true, 'اعتبار صفر');
check(isset(calculate(['base'=>'500000000','payment'=>'500000000','content'=>'1','validity'=>'14'])['errors']['total']), true, 'سقف جمع');
check(isset(calculate(['count'=>'1000','product_rate'=>'500000000','validity'=>'14'])['errors']['product_rate']), true, 'سقف ورود محصولات');
check(isset(calculate(['validity'=>'14'])['errors']['total']), true, 'فرم بدون مبلغ');
check(calculate(['base'=>'100','discount'=>'100','validity'=>'14'])['quote']['total'], 0, 'تخفیف صد درصد');
check(calculate(['base'=>'100','deposit'=>'100','validity'=>'14'])['quote']['balance'], 0, 'پیش‌پرداخت صد درصد');
echo "همهٔ {$checks} بررسی محاسبات موفق بود." . PHP_EOL;
