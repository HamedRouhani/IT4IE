<?php
$source = array_merge(is_array($project) ? $project : [], is_array($old) ? $old : []);
$value = static fn(string $key, $default = '') => fl_e($source[$key] ?? $default);
$selected = static fn(string $key, string $candidate, string $default = '') => (string) ($source[$key] ?? $default) === $candidate ? 'selected' : '';
?>
<main class="fl-page" dir="rtl">
    <header class="fl-page-head"><div><span class="fl-eyebrow">گام ۱ · خط مبنا و تقویم</span><h1><i class="fa-solid fa-industry"></i> <?= $project ? 'ویرایش پروژهٔ چیدمان' : 'تعریف پروژهٔ چیدمان' ?></h1><p>ابتدا نوع سناریو، افق، هدف و دامنهٔ مطالعه را تثبیت کنید؛ دورهٔ مقدار تولید و تقویم کاری نیز مبنای محاسبات بعدی خواهند بود.</p></div><a class="fl-button fl-button-ghost" href="<?= fl_e(fl_url('project', 'index')) ?>"><i class="fa-solid fa-arrow-right"></i> بازگشت به پروژه‌ها</a></header>
    <?php if (!empty($flash)): ?><div class="fl-alert <?= fl_e($flash['type']) ?>" role="status"><?= fl_e($flash['message']) ?></div><?php endif; ?>

    <form class="fl-card fl-form" method="post" action="<?= fl_e(fl_url('project', $project ? 'update' : 'store', $project ? ['id' => (int) $project['id']] : [])) ?>">
        <?= $csrfField ?>
        <section class="fl-form-section"><span class="fl-eyebrow">شناخت مسئله</span><h2>مشخصات کارخانه و دامنه</h2><div class="fl-form-grid">
            <label>عنوان پروژه *<input name="title" maxlength="180" required value="<?= $value('title') ?>" placeholder="مثلاً طراحی مجدد چیدمان سالن مونتاژ"></label>
            <label>نام کارخانه یا سایت<input name="facility_name" maxlength="180" value="<?= $value('facility_name') ?>" placeholder="نام مجموعه یا محل تولید"></label>
            <label>صنعت<input name="industry" maxlength="120" value="<?= $value('industry') ?>" placeholder="مثلاً صنایع غذایی"></label>
            <label>موقعیت سایت<input name="site_location" maxlength="180" value="<?= $value('site_location') ?>" placeholder="شهر، شهرک صنعتی یا نشانی داخلی"></label>
            <label class="fl-span-2">دامنهٔ مطالعه *<textarea name="scope_description" rows="3" maxlength="5000" required placeholder="واحدها، خطوط، ساختمان‌ها و محدوده‌هایی که داخل یا خارج مطالعه‌اند را مشخص کنید."><?= $value('scope_description') ?></textarea><small>دامنه روشن می‌کند کدام بخش‌ها در تحلیل وارد می‌شوند.</small></label>
        </div><aside class="fl-inline-note"><i class="fa-solid fa-graduation-cap"></i><span>برای تفکیک سناریو، هدف، افق و قیدها، <a href="<?= fl_e(fl_url('learn', 'show', ['lesson' => 'planning-baseline'])) ?>">درس خط مبنای طرح‌ریزی</a> را ببینید.</span></aside></section>

        <section class="fl-form-section"><span class="fl-eyebrow">مبنای تصمیم</span><h2>سناریو، افق و هدف طرح‌ریزی</h2><div class="fl-form-grid">
            <label>نوع سناریوی کارخانه *<select name="planning_case" required><option value="" <?= in_array((string) ($source['planning_case'] ?? ''), ['', 'unspecified'], true) ? 'selected' : '' ?>>سناریو را انتخاب کنید</option><?php foreach ($planningCases as $key => $label): if ($key === 'unspecified') continue; ?><option value="<?= fl_e($key) ?>" <?= $selected('planning_case', $key) ?>><?= fl_e($label) ?></option><?php endforeach; ?></select><small>برای پروژه‌های قبلی، نوع سناریو را بر اساس وضعیت واقعی تعیین کنید.</small></label>
            <label>افق طرح‌ریزی (سال) *<input type="number" name="planning_horizon_years" min="1" max="50" step="1" required value="<?= fl_e(fl_latin_digits((string) ($source['planning_horizon_years'] ?? ''))) ?>" placeholder="مثلاً 10"><small>بازهٔ زمانی‌ای که تقاضا و ظرفیت هدف را برای آن برنامه‌ریزی می‌کنید.</small></label>
            <label class="fl-span-2">هدف تصمیم‌گیری *<textarea name="decision_objective" rows="3" maxlength="1000" required placeholder="مثلاً تعیین گزینهٔ توسعهٔ خط با ظرفیت هدف و حد سرمایه‌گذاری مشخص."><?= $value('decision_objective') ?></textarea><small>تصمیم موردنیاز و نتیجهٔ قابل‌سنجش مطالعه را بنویسید؛ اهداف متعارض را جداگانه ذکر کنید.</small></label>
        </div></section>

        <section class="fl-form-section"><span class="fl-eyebrow">ثبت فرض‌ها و شواهد</span><h2>مفروضات، قیود و منابع پایه</h2><div class="fl-form-grid">
            <label>مفروضات برنامه‌ریزی<textarea name="planning_assumptions" rows="3" maxlength="5000" placeholder="فرض‌هایی که فعلاً قطعی نیستند؛ هر مورد را جداگانه بنویسید."><?= $value('planning_assumptions') ?></textarea></label>
            <label>قیود قطعی شناخته‌شده<textarea name="hard_constraints" rows="3" maxlength="5000" placeholder="مانند بودجهٔ مصوب، سطح قابل‌استفاده، ممنوعیت توقف تولید یا الزامات محل."><?= $value('hard_constraints') ?></textarea></label>
            <label class="fl-span-2">منابع و مبنای اطلاعات<textarea name="baseline_sources" rows="3" maxlength="5000" placeholder="عنوان سند یا منبع، تاریخ/نسخه، مالک داده و مواردی که هنوز باید تأیید شوند."><?= $value('baseline_sources') ?></textarea><small>برای نمونه: برنامهٔ تولید مصوب، نقشهٔ وضع موجود یا برداشت میدانی؛ اطلاعات تأییدنشده را مشخص کنید.</small></label>
        </div><aside class="fl-inline-note"><i class="fa-solid fa-circle-info"></i><span>این اطلاعات، خط مبنای تصمیم‌ها و محاسبات بعدی است. واردکردن یک فرض به‌معنی تأیید صحت آن نیست؛ منبع و وضعیت تأیید باید روشن بماند.</span></aside></section>

        <?php if ($project): ?><section class="fl-form-section"><span class="fl-eyebrow">مدیریت پروژه</span><h2>وضعیت پروژه</h2><div class="fl-form-grid"><label>وضعیت فعلی<select name="status" required><?php foreach ($statuses as $key => $label): ?><option value="<?= fl_e($key) ?>" <?= $selected('status', $key, 'draft') ?>><?= fl_e($label) ?></option><?php endforeach; ?></select><small>وضعیت را متناسب با پیشرفت مطالعه به‌روز کنید.</small></label></div></section><?php endif; ?>
        <section class="fl-form-section"><span class="fl-eyebrow">گام T · زمان‌بندی</span><h2>مبنای تولید و تقویم کاری</h2><div class="fl-form-grid">
            <label>دورهٔ مبنای مقدار تولید *<select name="planning_period" required><?php foreach ($periods as $key => $label): ?><option value="<?= fl_e($key) ?>" <?= $selected('planning_period', $key, 'month') ?>><?= fl_e($label) ?></option><?php endforeach; ?></select><small>مقدار تولید هر محصول در گام بعد با همین دوره ثبت می‌شود.</small></label>
            <label>تعداد شیفت در روز *<input type="number" name="shifts_per_day" min="1" max="4" step="1" required value="<?= fl_e(fl_latin_digits((string) ($source['shifts_per_day'] ?? '1'))) ?>"><small>عدد صحیح از ۱ تا ۴.</small></label>
            <label>ساعت برنامه‌ریزی‌شده در هر شیفت *<input type="text" name="hours_per_shift" inputmode="decimal" pattern="[0-9۰-۹٠-٩]+([٫.][0-9۰-۹٠-٩]{1,2})?" required value="<?= fl_e(fl_latin_digits((string) ($source['hours_per_shift'] ?? '8.00'))) ?>" placeholder="مثلاً ۸ یا ۷٫۵"><small>بین ۰٫۲۵ تا ۲۴ ساعت؛ زمان استراحت را وارد نکنید.</small></label>
            <label>روز کاری در هفته *<input type="number" name="working_days_per_week" min="1" max="7" step="1" required value="<?= fl_e(fl_latin_digits((string) ($source['working_days_per_week'] ?? '5'))) ?>"><small>عدد صحیح از ۱ تا ۷.</small></label>
        </div><aside class="fl-inline-note"><i class="fa-solid fa-circle-info"></i><span>این تقویم، برنامهٔ اسمی هفتگی را توصیف می‌کند؛ تعطیلات، توقفات، استراحت، اضافه‌کاری و زمان قابل‌دسترس تجهیزات در مرحلهٔ ظرفیت و تحلیل فضا جداگانه بررسی می‌شوند.</span></aside></section>

        <div class="fl-form-actions"><button class="fl-button fl-button-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $project ? 'ذخیرهٔ تغییرات' : 'ذخیره و ادامه' ?></button><a class="fl-button fl-button-ghost" href="<?= fl_e(fl_url('project', 'index')) ?>">انصراف</a></div>
    </form>
</main>
