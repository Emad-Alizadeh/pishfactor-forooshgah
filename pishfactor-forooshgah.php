<?php
/**
 * Plugin Name: پیش‌فاکتور فروشگاه
 * Description: ساخت و چاپ پیش‌فاکتور فارسی برای طراحی فروشگاه اینترنتی، بدون نیاز به ووکامرس.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: pishfactor-forooshgah
 */
namespace PishfactorForooshgah;

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/includes/calculator.php';

final class Admin {
    private const SLUG = 'pishfactor-forooshgah';
    private const CAP = 'manage_options';
    private const ACTION = 'pff_calculate';
    private const NONCE = 'pff_nonce';
    private static $hook = '';

    public static function boot(): void {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
    }

    public static function menu(): void {
        self::$hook = add_menu_page('پیش‌فاکتور فروشگاه', 'پیش‌فاکتور فروشگاه',
            self::CAP, self::SLUG, [self::class, 'page'], 'dashicons-clipboard', 58);
    }

    public static function assets(string $hook): void {
        if (!$hook || $hook !== self::$hook || !current_user_can(self::CAP)) {
            return;
        }
        wp_enqueue_style(self::SLUG, plugins_url('assets/admin.css', __FILE__), [], '1.0.0');
        wp_enqueue_script(self::SLUG, plugins_url('assets/admin.js', __FILE__), [], '1.0.0', true);
    }

    private static function clean(array $post): array {
        $state = [];
        foreach (array_keys(calculation_fields()) as $key) {
            $value = $post[$key] ?? '';
            // Keep malformed numeric fields distinguishable from empty fields.
            $state[$key] = is_string($value) && strlen($value) <= 64 ? wp_unslash($value) : '!';
        }
        foreach (['project', 'seller', 'client', 'reference', 'scope'] as $key) {
            $value = $post[$key] ?? '';
            $state[$key] = !is_string($value) ? '' : ($key === 'scope'
                ? sanitize_textarea_field(wp_unslash($value))
                : sanitize_text_field(wp_unslash($value)));
        }
        return $state;
    }

    public static function page(): void {
        if (!current_user_can(self::CAP)) {
            wp_die('شما اجازهٔ استفاده از این ابزار را ندارید.', '', ['response' => 403]);
        }
        $posted = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
        $values = ['project' => '', 'seller' => '', 'client' => '', 'reference' => '', 'scope' => '',
            'validity' => '۱۴', 'deposit' => '۳۰'];
        $quote = null;
        $errors = [];
        if ($posted) {
            $rawNonce = $_POST[self::NONCE] ?? '';
            if (!is_string($rawNonce) || !wp_verify_nonce(sanitize_key(wp_unslash($rawNonce)), self::ACTION)) {
                wp_die('اعتبار فرم تمام شده است. صفحه را دوباره باز کنید.', '', ['response' => 403]);
            }
            $raw = $_POST['pff'] ?? [];
            if (!is_array($raw)) {
                wp_die('داده‌های فرم معتبر نیست.', '', ['response' => 400]);
            }
            $values = self::clean($raw);
            $result = calculate($values);
            $errors = $result['errors'];
            if (trim($values['project']) === '') {
                $errors['project'] = 'نام پروژه را وارد کنید.';
            }
            foreach (['project' => 120, 'seller' => 120, 'client' => 120, 'reference' => 40, 'scope' => 1500] as $key => $limit) {
                if (preg_match_all('/./us', $values[$key]) > $limit) {
                    $errors[$key] = 'متن این فیلد طولانی‌تر از حد مجاز است.';
                }
            }
            if (!$errors) {
                $quote = $result['quote'];
            }
        }
        $fields = calculation_fields();
        $date = persian_digits(wp_date('Y-m-d'));
        require __DIR__ . '/includes/view.php';
    }
}

Admin::boot();
