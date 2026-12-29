<?php
namespace PishfactorForooshgah;

if (!defined('ABSPATH')) {
    exit;
}

function persian_digits(string $value): string {
    return strtr($value, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
}

function money(int $value): string {
    return persian_digits(str_replace(',', '٬', number_format($value, 0, '.', ',')));
}

function whole($raw, int $max, bool $grouping = true): ?int {
    if (!is_string($raw) || strlen($raw) > 64) {
        return null;
    }
    $s = trim(strtr($raw, [
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        '٬'=>',',
    ]));
    if ($s === '') {
        return 0;
    }
    if (!preg_match($grouping ? '/^(?:[0-9]+|[0-9]{1,3}(?:,[0-9]{3})+)$/D' : '/^[0-9]+$/D', $s)) {
        return null;
    }
    $s = ltrim(str_replace(',', '', $s), '0');
    $limit = (string) $max;
    if (strlen($s) > strlen($limit) || (strlen($s) === strlen($limit) && strcmp($s, $limit) > 0)) {
        return null;
    }
    return (int) $s;
}

function calculation_fields(): array {
    $price = 500000000;
    return [
        'base' => ['طراحی و راه‌اندازی فروشگاه', $price, true],
        'count' => ['تعداد محصولات برای ورود', 1000, false],
        'product_rate' => ['هزینهٔ ورود هر محصول', $price, true],
        'payment' => ['اتصال درگاه پرداخت', $price, true],
        'shipping' => ['پیکربندی روش‌های ارسال', $price, true],
        'content' => ['آماده‌سازی و ورود محتوای صفحات', $price, true],
        'training' => ['آموزش مدیریت فروشگاه', $price, true],
        'support' => ['پشتیبانی پس از تحویل', $price, true],
        'discount' => ['تخفیف', 100, false],
        'deposit' => ['پیش‌پرداخت', 100, false],
        'validity' => ['اعتبار پیشنهاد', 365, false],
    ];
}

// All arithmetic stays in integer toman. Round half up without multiplying the entire total by 100.
function percent(int $amount, int $rate): int {
    return intdiv($amount, 100) * $rate + intdiv(($amount % 100) * $rate + 50, 100);
}

function calculate(array $input): array {
    $fields = calculation_fields();
    $n = $errors = [];
    foreach ($fields as $key => [$title, $limit, $grouping]) {
        $n[$key] = whole($input[$key] ?? '', $limit, $grouping);
        if ($n[$key] === null) {
            $errors[$key] = 'عدد صحیحی بین ۰ تا ' . money($limit) . ' وارد کنید.';
        }
    }
    if ($errors) {
        return ['errors' => $errors, 'quote' => null];
    }
    if ($n['product_rate'] > 0 && $n['count'] === 0) {
        $errors['count'] = 'برای نرخ ورود محصول، تعداد محصولات را هم وارد کنید.';
    }
    if ($n['count'] > 0 && $n['product_rate'] === 0) {
        $errors['product_rate'] = 'اگر ورود محصولات در قیمت پایه است، تعداد را در توضیحات بنویسید؛ در غیر این صورت نرخ را وارد کنید.';
    }
    if ($n['validity'] < 1) {
        $errors['validity'] = 'مدت اعتبار را از ۱ تا ۳۶۵ روز تعیین کنید.';
    }
    // A conservative bound keeps every intermediate calculation valid even on 32-bit PHP.
    $ceiling = 1000000000;
    if ($n['count'] && $n['product_rate'] > intdiv($ceiling, $n['count'])) {
        $errors['product_rate'] = 'جمع هزینهٔ ورود محصول نباید بیش از یک میلیارد تومان باشد.';
    }
    if ($errors) {
        return ['errors' => $errors, 'quote' => null];
    }
    $rows = [];
    $subtotal = 0;
    foreach (['base','products','payment','shipping','content','training','support'] as $key) {
        $qty = $key === 'products' ? $n['count'] : 1;
        $rate = $key === 'products' ? $n['product_rate'] : $n[$key];
        $line = $qty * $rate;
        if ($line > $ceiling - $subtotal) {
            return ['errors' => ['total' => 'سقف جمع خدمات یک میلیارد تومان است.'], 'quote' => null];
        }
        if ($line > 0) {
            $rows[] = ['name' => $key === 'products' ? 'ورود محصولات' : $fields[$key][0],
                'qty' => $qty, 'rate' => $rate, 'amount' => $line];
            $subtotal += $line;
        }
    }
    if (!$rows) {
        return ['errors' => ['total' => 'حداقل یک خدمت با مبلغ بیشتر از صفر وارد کنید.'], 'quote' => null];
    }
    $discount = percent($subtotal, $n['discount']);
    $total = $subtotal - $discount;
    $deposit = percent($total, $n['deposit']);
    return ['errors' => [], 'quote' => ['rows'=>$rows, 'subtotal'=>$subtotal,
        'discount_rate'=>$n['discount'], 'discount'=>$discount, 'total'=>$total,
        'deposit_rate'=>$n['deposit'], 'deposit'=>$deposit, 'balance'=>$total-$deposit, 'validity'=>$n['validity']]];
}
