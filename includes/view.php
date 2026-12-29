<?php
namespace PishfactorForooshgah;

if (!defined('ABSPATH')) {
    exit;
}

$formUrl = admin_url('admin.php?page=pishfactor-forooshgah');
$value = static function (string $key) use ($values): string {
    return $values[$key] ?? '';
};
$attr = static function (string $key) use ($errors): void {
    if (isset($errors[$key])) {
        printf(' aria-invalid="true" aria-describedby="pff-error-%s"', esc_attr($key));
    }
};
$error = static function (string $key) use ($errors): void {
    if (isset($errors[$key])) {
        printf('<span class="pff-error" id="pff-error-%s">%s</span>', esc_attr($key), esc_html($errors[$key]));
    }
};
$num = static function (string $key, string $unit) use ($fields, $value, $attr, $error): void { ?>
    <label class="pff-field">
        <span><?php echo esc_html($fields[$key][0]); ?></span>
        <span class="pff-with-unit"><input name="pff[<?php echo esc_attr($key); ?>]" type="text"
             inputmode="numeric" maxlength="24" autocomplete="off" placeholder="۰"
             value="<?php echo esc_attr($value($key)); ?>"<?php $attr($key); ?>>
            <span><?php echo esc_html($unit); ?></span></span>
        <?php $error($key); ?>
    </label>
<?php };
?>
<div class="wrap pff" lang="fa" dir="rtl">
  <header class="pff-hero pff-screen">
    <div><p class="pff-kicker">ابزار قیمت‌گذاری پروژه</p><h1>پیش‌فاکتور فروشگاه</h1>
      <p>خدمات را ریز کن، نرخ‌ خودت را وارد کن و یک پیشنهاد مرتب برای مشتری آماده کن.</p></div>
    <div class="pff-ticket" aria-hidden="true"><span>برگهٔ برآورد</span><strong>تومان</strong><span>نسخهٔ قابل چاپ</span></div>
  </header>
  <div class="pff-workspace">
  <form method="post" action="<?php echo esc_url($formUrl); ?>" class="pff-form pff-screen" id="pff-form">
    <?php wp_nonce_field('pff_calculate', 'pff_nonce', false); ?>
    <?php if ($errors) : ?>
    <div class="pff-alert" role="alert">
      پیش‌فاکتور ساخته نشد. موارد مشخص‌شده را اصلاح کنید.
      <?php if (isset($errors['total'])) : ?><br><?php echo esc_html($errors['total']); ?><?php endif; ?>
    </div>
    <?php endif; ?>
    <fieldset><legend><span>۰۱</span> مشخصات پیشنهاد</legend><div class="pff-grid">
        <?php foreach (['project'=>['نام پروژه', 120], 'seller'=>['نام تهیه‌کننده', 120], 'client'=>['نام مشتری', 120], 'reference'=>['شمارهٔ پیش‌فاکتور', 40]] as $key => [$title, $length]) : ?>
        <label class="pff-field"><span><?php echo esc_html($title); ?><?php echo $key === 'project' ? ' (الزامی)' : ''; ?></span>
        <input type="text" name="pff[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($value($key)); ?>"
               maxlength="<?php echo esc_attr((string) $length); ?>"<?php if ($key === 'project') { echo ' required'; } ?><?php $attr($key); ?>>
        <?php $error($key); ?></label>
        <?php endforeach; ?>
    </div></fieldset>
    <fieldset><legend><span>۰۲</span> خدمات و نرخ‌ها</legend>
      <p class="pff-help">همهٔ مبلغ‌ها به تومان‌اند. برای خدماتی که ارائه نمی‌کنی، فیلد را خالی بگذار.</p>
      <div class="pff-grid">
        <?php $num('base', 'تومان'); $num('content', 'تومان'); ?>
        <?php $num('count', 'عدد'); $num('product_rate', 'تومان'); ?>
        <?php $num('payment', 'تومان'); $num('shipping', 'تومان'); ?>
        <?php $num('training', 'تومان'); $num('support', 'تومان'); ?>
      </div>
    </fieldset>
    <fieldset><legend><span>۰۳</span> شرایط پیشنهاد</legend>
      <div class="pff-grid pff-terms"><?php $num('discount', 'درصد'); $num('deposit', 'درصد'); $num('validity', 'روز'); ?></div>
      <label class="pff-field pff-notes"><span>توضیحات و موارد خارج از تعهد</span>
      <textarea name="pff[scope]" rows="4" maxlength="1500" placeholder="مثلاً: خرید دامنه و هاست در این مبلغ نیست."<?php $attr('scope'); ?>><?php echo esc_textarea($value('scope')); ?></textarea>
      <?php $error('scope'); ?></label>
    </fieldset>
    <button type="submit" class="pff-primary">محاسبه و ساخت پیش‌فاکتور</button>
    <?php if ($quote !== null) : ?>
      <a href="#pff-quote" class="pff-jump">رفتن به پیش‌فاکتور</a>
    <?php endif; ?>
    <p class="pff-help pff-postscript">اطلاعات فرم در پایگاه داده ذخیره نمی‌شود. برای نگهداری پیش‌فاکتور، PDF بگیر.</p>
  </form>
  <div class="pff-preview">
    <?php if ($quote !== null) : ?>
    <div class="pff-output-tools pff-screen" id="pff-preview-tools">
      <span>پیشنهاد آماده است</span>
      <button type="button" class="pff-outline" id="pff-print" hidden>چاپ / ذخیرهٔ PDF</button>
      <noscript>برای ذخیرهٔ PDF از دستور چاپ مرورگر استفاده کنید.</noscript>
    </div>
    <p class="pff-alert pff-screen" id="pff-stale" role="status" hidden>فرم تغییر کرده؛ برای چاپ دوباره محاسبه کنید.</p>
    <article class="pff-paper" id="pff-quote" aria-labelledby="pff-doc-title">
      <div class="pff-dochead">
        <div><p class="pff-kicker">پیشنهاد طراحی فروشگاه اینترنتی</p>
        <h2 id="pff-doc-title">پیش‌فاکتور خدمات</h2></div>
        <?php if ($value('reference') !== '') : ?><div class="pff-ref">شماره: <bdi><?php echo esc_html($value('reference')); ?></bdi></div><?php endif; ?>
      </div>
      <p class="pff-project"><?php echo esc_html($value('project')); ?></p>
      <dl class="pff-meta">
        <?php if ($value('seller') !== '') : ?><div><dt>تهیه‌کننده</dt><dd><?php echo esc_html($value('seller')); ?></dd></div><?php endif; ?>
        <?php if ($value('client') !== '') : ?><div><dt>مشتری</dt><dd><?php echo esc_html($value('client')); ?></dd></div><?php endif; ?>
        <div><dt>تاریخ صدور (میلادی)</dt><dd><bdi><?php echo esc_html($date); ?></bdi></dd></div>
        <div><dt>اعتبار از تاریخ صدور</dt><dd><?php echo esc_html(money($quote['validity'])); ?> روز</dd></div>
      </dl>
      <table class="pff-lines">
        <caption>ریز خدمات <span>مبالغ به تومان</span></caption>
        <thead><tr><th scope="col">شرح</th><th scope="col">تعداد</th><th scope="col">فی</th><th scope="col">مبلغ</th></tr></thead>
        <tbody>
        <?php foreach ($quote['rows'] as $row) : ?>
        <tr><th scope="row"><?php echo esc_html($row['name']); ?></th>
          <td><?php echo esc_html(money($row['qty'])); ?></td>
          <td><?php echo esc_html(money($row['rate'])); ?></td>
          <td><?php echo esc_html(money($row['amount'])); ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <dl class="pff-totals">
        <div><dt>جمع خدمات</dt><dd><?php echo esc_html(money($quote['subtotal'])); ?></dd></div>
        <?php if ($quote['discount_rate']) : ?>
        <div><dt>تخفیف (<?php echo esc_html(money($quote['discount_rate'])); ?>٪)</dt><dd><?php echo esc_html(money($quote['discount'])); ?></dd></div>
        <?php endif; ?>
        <div class="pff-total"><dt>مبلغ نهایی</dt><dd><?php echo esc_html(money($quote['total'])); ?> <small>تومان</small></dd></div>
        <div><dt>پیش‌پرداخت (<?php echo esc_html(money($quote['deposit_rate'])); ?>٪)</dt><dd><?php echo esc_html(money($quote['deposit'])); ?></dd></div>
        <div><dt>مانده</dt><dd><?php echo esc_html(money($quote['balance'])); ?></dd></div>
      </dl>
      <?php if ($value('scope') !== '') : ?><section class="pff-scope"><h3>توضیحات پیشنهاد</h3>
        <p><?php echo nl2br(esc_html($value('scope'))); ?></p></section><?php endif; ?>
      <p class="pff-footnote">این برگه پیشنهاد قیمت است، نه فاکتور رسمی یا رسید پرداخت.</p>
    </article>
    <?php else : ?>
    <aside class="pff-empty pff-screen" aria-label="پیش‌نمایش پیش‌فاکتور">
      <div class="pff-empty-icon" aria-hidden="true">▤</div>
      <h2>پیش‌نمایش اینجا می‌آید</h2>
      <p>نام پروژه و مبلغ خدمات را وارد کن. بعد از محاسبه، ریز خدمات و مبلغ نهایی همین‌جا نمایش داده می‌شود.</p>
      <p class="pff-help">نرخ آماده‌ای اعمال نمی‌شود؛ تعرفه با خودت است.</p>
    </aside>
    <?php endif; ?>
  </div>
  </div>
</div>
