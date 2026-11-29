<?php $reportMode = isset($_GET['report']) && is_scalar($_GET['report']) && (string) $_GET['report'] === '1' && ($activeStep ?? '') === 'layouts'; ?>
<main class="fl-page<?= $reportMode ? ' is-report-mode' : '' ?>" dir="rtl">
    <?php
    // Keep mixed deployments safe while PHP files are uploaded together.
    $siteBoundary = is_array($siteBoundary ?? null) ? $siteBoundary : null;
    $siteObstacles = is_array($siteObstacles ?? null) ? $siteObstacles : [];
    $oldSiteObstacle = is_array($oldSiteObstacle ?? null) ? $oldSiteObstacle : [];
    $savedLayoutOptions = is_array($savedLayoutOptions ?? null) ? $savedLayoutOptions : [];
    $currentLayoutFingerprint = is_string($currentLayoutFingerprint ?? null) ? $currentLayoutFingerprint : '';
    $oldLayoutRevision = is_array($oldLayoutRevision ?? null) ? $oldLayoutRevision : [];
    $oldSiteBoundary = is_array($oldSiteBoundary ?? null) ? $oldSiteBoundary : [];
    $siteBoundaryStepAvailable = in_array('site', is_array($workflowSteps ?? null) ? $workflowSteps : [], true);
    ?>
    <header class="fl-page-head"><div><span class="fl-eyebrow">پروژهٔ چیدمان · <?= fl_e($project['project_code'] ?: 'بدون کد') ?></span><h1><i class="fa-solid fa-industry"></i> <?= fl_e($project['title']) ?></h1><p><?= fl_e($project['facility_name'] ?: 'نام کارخانه ثبت نشده') ?><?= $project['industry'] ? ' · ' . fl_e($project['industry']) : '' ?></p></div><div class="fl-actions"><a class="fl-button fl-button-primary" href="<?= fl_e(fl_url('project', 'edit', ['id' => (int) $project['id']])) ?>"><i class="fa-solid fa-pen"></i> ویرایش مشخصات</a><a class="fl-button fl-button-ghost" href="<?= fl_e(fl_url('project', 'index')) ?>">همهٔ پروژه‌ها</a></div></header>
    <?php if (!empty($flash)): ?><div class="fl-alert <?= fl_e($flash['type']) ?>" role="status"><?= fl_e($flash['message']) ?></div><?php endif; ?>

    <?php
    $workflowLabels = [
        'overview' => ['title' => 'نمای کلی', 'description' => 'وضعیت و اطلاعات پروژه'],
        'products' => ['title' => 'محصولات و مقدار تولید', 'description' => 'گام P–Q'],
        'routes' => ['title' => 'مسیر عملیات', 'description' => 'گام R'],
        'flows' => ['title' => 'جریان مواد', 'description' => 'ماتریس From-To'],
        'services' => ['title' => 'خدمات پشتیبان', 'description' => 'گام S'],
        'relationships' => ['title' => 'روابط فعالیت‌ها', 'description' => 'نمودار و ماتریس REL'],
        'space' => ['title' => 'نیاز فضای تولید', 'description' => 'برآورد فضای بخش‌ها'],
        'site' => ['title' => 'محدودهٔ سایت', 'description' => 'مرز مستطیلی قابل‌استفاده'],
        'layouts' => ['title' => 'گزینه‌های چیدمان', 'description' => 'تولید بلوکی و رتبه‌بندی'],
    ];
    $layoutBoundaryVerified = !empty($layoutOptions['boundary_configured']);
    $registeredObstacleCount = count($layoutOptions['site_obstacles'] ?? []);
    $verifiedFeasibleLayoutCount = count(array_filter(
        $layoutOptions['options'],
        static fn(array $option): bool => !empty($option['boundary_fit']) && !empty($option['feasible'])
    ));
    $workflowDone = [
        'overview' => true,
        'products' => count($products) > 0,
        'routes' => count($products) > 0 && $slpReadiness['routedProducts'] === count($products),
        'flows' => count($materialFlows) > 0,
        'services' => count($supportServices) > 0,
        'relationships' => $slpReadiness['relationshipsComplete'],
        'space' => count($productionAreas) > 0 && $slpReadiness['documentedProductionAreas'] === count($productionAreas),
        'site' => $siteBoundaryStepAvailable && !empty($slpReadiness['siteBoundaryConfigured']) && $siteBoundary !== null,
        'layouts' => !empty($layoutOptions['ready']) && $verifiedFeasibleLayoutCount > 0,
    ];
    $activePosition = array_search($activeStep, $workflowSteps, true);
    $previousStep = $activePosition > 0 ? $workflowSteps[$activePosition - 1] : null;
    $nextStep = $activePosition < count($workflowSteps) - 1 ? $workflowSteps[$activePosition + 1] : null;
    $recommendedStep = null;
    foreach (array_slice($workflowSteps, 1) as $candidateStep) {
        if (!$workflowDone[$candidateStep]) {
            $recommendedStep = $candidateStep;
            break;
        }
    }
    $workflowGuidance = [
        'products' => 'محصول یا خانوادهٔ محصول را همراه مقدار تولید، واحد و دورهٔ برنامه‌ریزی وارد کنید.',
        'routes' => 'برای هر محصول، ایستگاه‌ها و فعالیت‌ها را به ترتیب واقعی فرایند ثبت کنید.',
        'services' => 'خدمات پشتیبان موردنیاز کارخانه را ثبت کنید و برای برآورد فضا، مبنا را مستند کنید.',
        'flows' => 'پس از تعریف فعالیت‌ها، جابه‌جایی‌های جهت‌دار بین مبدأ و مقصد را با دوره و منبع داده ثبت کنید.',
        'relationships' => 'برای زوج فعالیت‌ها کد نزدیکی و دلیل قابل بررسی ثبت کنید؛ زوج‌های ارزیابی‌نشده را با U اشتباه نگیرید.',
        'space' => 'برای هر بخش تولیدی، مساحت موردنیاز و اجزای منظورشده در برآورد را همراه با مبنا ثبت کنید.',
        'site' => 'طول و عرض مستطیل قابل‌استفاده را از نقشه یا برداشت معتبر ثبت کنید؛ محدوده باید نواحی غیرقابل‌استفاده را از قبل کنار گذاشته باشد.',
        'layouts' => 'پس از ثبت مساحت فعالیت‌ها و محدودهٔ قابل‌استفاده، گزینه‌های بلوکی مقدماتی را بسازید و جریان، روابط، مرز سایت و تعارض X را مقایسه کنید.',
    ];
    ?>
    <nav class="fl-workflow" aria-label="مراحل طراحی چیدمان">
        <div class="fl-workflow-heading"><div><span class="fl-eyebrow">فرایند طراحی چیدمان</span><h2><?= fl_e($workflowLabels[$activeStep]['title']) ?></h2></div><span class="fl-workflow-position">مرحلهٔ <?= (int) $activePosition + 1 ?> از <?= count($workflowSteps) ?></span></div>
        <ol class="fl-workflow-steps">
            <?php foreach ($workflowSteps as $index => $stepKey): ?>
                <li class="<?= $activeStep === $stepKey ? 'is-active' : '' ?> <?= $workflowDone[$stepKey] ? 'is-done' : '' ?>">
                    <a href="<?= fl_e(fl_url('project', 'show', ['id' => (int) $project['id'], 'step' => $stepKey])) ?>" <?= $activeStep === $stepKey ? 'aria-current="step"' : '' ?>>
                        <span class="fl-workflow-number"><?= $workflowDone[$stepKey] && $stepKey !== 'overview' ? '<i class="fa-solid fa-check"></i>' : (int) $index + 1 ?></span>
                        <span class="fl-workflow-copy"><strong><?= fl_e($workflowLabels[$stepKey]['title']) ?></strong><small><?= fl_e($workflowLabels[$stepKey]['description']) ?></small></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>

    <?php if ($activeStep === 'overview'): ?>
    <section class="fl-next-action" aria-labelledby="fl-next-action-title">
        <?php if ($recommendedStep !== null): ?>
            <div class="fl-next-action-copy"><span class="fl-eyebrow">پیشنهاد برای ادامه · <?= fl_e($workflowLabels[$recommendedStep]['title']) ?></span><h2 id="fl-next-action-title"><?= fl_e($workflowGuidance[$recommendedStep]) ?></h2></div>
            <a class="fl-button fl-button-primary" href="<?= fl_e(fl_url('project', 'show', ['id' => (int) $project['id'], 'step' => $recommendedStep])) ?>">رفتن به این گام <i class="fa-solid fa-arrow-left"></i></a>
        <?php else: ?>
            <div class="fl-next-action-copy"><span class="fl-eyebrow">ورودی اولیهٔ همهٔ گام‌ها ثبت شده</span><h2 id="fl-next-action-title">چک‌لیست آمادگی را مرور کنید و داده‌ها را با منابع واقعی پروژه تطبیق دهید.</h2></div>
            <span class="fl-workflow-position"><?= count($workflowSteps) - 1 ?> گام دارای داده</span>
        <?php endif; ?>
    </section>
    <?php
    $slpReadinessItems = [
        ['code' => 'BASE', 'label' => 'خط مبنای تصمیم', 'value' => $slpReadiness['planningCaseLabel'] . ' · افق ' . ($project['planning_horizon_years'] ?: '—') . ' سال', 'ready' => $slpReadiness['baselineConfigured']],
        ['code' => 'P–Q', 'label' => 'محصول و مقدار تولید', 'value' => $slpReadiness['products'] . ' محصول ثبت‌شده', 'ready' => $slpReadiness['products'] > 0],
        ['code' => 'R', 'label' => 'مسیر عملیات', 'value' => $slpReadiness['routedProducts'] . ' از ' . $slpReadiness['products'] . ' محصول دارای مسیر', 'ready' => $slpReadiness['products'] > 0 && $slpReadiness['routedProducts'] === $slpReadiness['products']],
        ['code' => 'From-To', 'label' => 'جریان‌های جهت‌دار مواد', 'value' => $slpReadiness['flows'] . ' مسیر دارای داده', 'ready' => $slpReadiness['flows'] > 0],
        ['code' => 'REL', 'label' => 'ارزیابی زوج‌های فعالیت', 'value' => $slpReadiness['ratedRelationshipPairCount'] . ' از ' . $slpReadiness['possibleRelationshipPairCount'] . ' زوج' . ($slpReadiness['staleRelationshipCount'] > 0 ? ' · ' . $slpReadiness['staleRelationshipCount'] . ' رابطهٔ قدیمی برای بازبینی' : ''), 'ready' => $slpReadiness['relationshipsComplete']],
        ['code' => 'S', 'label' => 'خدمات پشتیبان', 'value' => $slpReadiness['supportServices'] . ' خدمت ثبت‌شده', 'ready' => $slpReadiness['supportServices'] > 0],
        ['code' => 'A', 'label' => 'نیاز فضای تولیدی', 'value' => $slpReadiness['documentedProductionAreas'] . ' از ' . $slpReadiness['productionAreas'] . ' بخش دارای برآورد', 'ready' => $slpReadiness['productionAreas'] > 0 && $slpReadiness['documentedProductionAreas'] === $slpReadiness['productionAreas']],
        ['code' => 'T', 'label' => 'تقویم و زمان‌بندی', 'value' => $periodLabel . ' · ' . (int) $project['shifts_per_day'] . ' شیفت، ' . $project['hours_per_shift'] . ' ساعت', 'ready' => $slpReadiness['calendarConfigured']],
    ];
    if ($siteBoundaryStepAvailable) {
        $slpReadinessItems[] = ['code' => 'SITE', 'label' => 'محدودهٔ مستطیلی قابل‌استفاده', 'value' => $siteBoundary ? number_format((float) $siteBoundary['usable_length_m'], 2) . ' × ' . number_format((float) $siteBoundary['usable_width_m'], 2) . ' متر' : 'ثبت نشده', 'ready' => !empty($slpReadiness['siteBoundaryConfigured']) && $siteBoundary !== null];
    }
    ?>
    <section class="fl-card fl-readiness" aria-labelledby="slp-readiness-title">
        <div class="fl-card-head"><div><span class="fl-eyebrow">مبنای پروژه و SLP · کنترل ورودی‌ها</span><h2 id="slp-readiness-title">آمادگی داده‌های پروژه</h2></div><span class="fl-readiness-count"><?= count(array_filter($slpReadinessItems, static fn(array $item): bool => $item['ready'])) ?> از <?= count($slpReadinessItems) ?></span></div>
        <p class="fl-section-intro">این مرور، فقط وضعیت ثبت داده‌ها را نشان می‌دهد؛ کامل‌بودن فهرست خدمات را با مناسب‌بودن آن برای طرح نهایی اشتباه نگیرید.</p>
        <ul class="fl-readiness-list">
            <?php foreach ($slpReadinessItems as $item): ?>
                <li class="<?= $item['ready'] ? 'is-ready' : 'is-pending' ?>"><span class="fl-readiness-code"><?= fl_e($item['code']) ?></span><span class="fl-readiness-copy"><strong><?= fl_e($item['label']) ?></strong><small><?= fl_e($item['value']) ?></small></span><span class="fl-readiness-state"><?= $item['ready'] ? 'ثبت شده' : 'نیازمند بررسی' ?></span></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <?php $projectStatus = (string) ($project['status'] ?? 'draft'); ?>
    <section class="fl-card"><div class="fl-card-head"><div><span class="fl-eyebrow">مبنای مطالعه</span><h2>اطلاعات ثبت‌شده</h2></div><span class="fl-status status-<?= fl_e($projectStatus) ?>"><?= fl_e($statuses[$projectStatus] ?? 'نامشخص') ?></span></div>
        <dl class="fl-details">
            <div><dt>کارخانه یا سایت</dt><dd><?= fl_e($project['facility_name'] ?: 'ثبت نشده') ?></dd></div>
            <div><dt>صنعت</dt><dd><?= fl_e($project['industry'] ?: 'ثبت نشده') ?></dd></div>
            <div><dt>موقعیت</dt><dd><?= fl_e($project['site_location'] ?: 'ثبت نشده') ?></dd></div>
            <div><dt>نوع سناریو</dt><dd><?= fl_e($slpReadiness['planningCaseLabel']) ?></dd></div>
            <div><dt>افق طرح‌ریزی</dt><dd><?= $project['planning_horizon_years'] ? (int) $project['planning_horizon_years'] . ' سال' : 'ثبت نشده' ?></dd></div>
            <div><dt>دورهٔ ثبت مقدار تولید</dt><dd><?= fl_e($periodLabel) ?></dd></div>
            <div><dt>برنامهٔ شیفت</dt><dd><?= (int) $project['shifts_per_day'] ?> شیفت × <?= fl_e($project['hours_per_shift']) ?> ساعت</dd></div>
            <div><dt>روز کاری</dt><dd><?= (int) $project['working_days_per_week'] ?> روز در هفته</dd></div>
            <div class="fl-detail-wide"><dt>هدف تصمیم‌گیری</dt><dd><?= nl2br(fl_e($project['decision_objective'] ?: 'ثبت نشده است.')) ?></dd></div>
            <div class="fl-detail-wide"><dt>دامنهٔ مطالعه</dt><dd><?= nl2br(fl_e($project['scope_description'] ?: 'هنوز توضیحی ثبت نشده است.')) ?></dd></div>
            <div class="fl-detail-wide"><dt>مفروضات برنامه‌ریزی</dt><dd><?= nl2br(fl_e($project['planning_assumptions'] ?: 'ثبت نشده است.')) ?></dd></div>
            <div class="fl-detail-wide"><dt>قیود قطعی شناخته‌شده</dt><dd><?= nl2br(fl_e($project['hard_constraints'] ?: 'ثبت نشده است.')) ?></dd></div>
            <div class="fl-detail-wide"><dt>منابع و مبنای اطلاعات</dt><dd><?= nl2br(fl_e($project['baseline_sources'] ?: 'ثبت نشده است.')) ?></dd></div>
        </dl>
    </section>
    <?php endif; ?>

    <?php if ($activeStep === 'site'): $siteBoundaryForm = array_merge($siteBoundary ?? [], $oldSiteBoundary); ?>
    <section class="fl-card">
        <div class="fl-card-head"><div><span class="fl-eyebrow">گام هندسی مقدماتی</span><h2>محدودهٔ مستطیلی قابل‌استفاده</h2></div><span class="fl-status <?= $siteBoundary ? 'status-completed' : 'status-draft' ?>"><?= $siteBoundary ? 'ثبت شده' : 'نیازمند ثبت' ?></span></div>
        <p class="fl-section-intro">ابعاد مستطیل داخلی‌ای را وارد کنید که بلوک‌های فعالیت باید کاملاً در آن جا شوند. ستون‌ها، راهروها و نقاط دسترسی را در همین گام به‌صورت نواحی مستطیلی و جداگانه ثبت کنید؛ مرز نامنظم و ضوابط قانونی ایمنی در مدل هندسی پوشش داده نمی‌شوند.</p>
        <aside class="fl-inline-note"><i class="fa-solid fa-graduation-cap"></i><span>پیش از ثبت، <a href="<?= fl_e(fl_url('learn', 'show', ['lesson' => 'usable-site-boundary'])) ?>">درس تعریف محدودهٔ قابل‌استفاده</a> را ببینید؛ نسبت مساحت به‌تنهایی جاگیری بلوک‌ها را تضمین نمی‌کند.</span></aside>
        <?php if ($siteBoundary): ?><div class="fl-inline-note"><i class="fa-solid fa-ruler-combined"></i><span>مبنای ابعاد: <?= fl_e($siteBoundary['evidence']) ?><?= !empty($siteBoundary['notes']) ? ' · ' . fl_e($siteBoundary['notes']) : '' ?></span></div><?php endif; ?>
        <form class="fl-form" method="post" action="<?= fl_e(fl_url('project', 'saveSiteBoundary', ['id' => (int) $project['id']])) ?>">
            <?= $csrfField ?>
            <div class="fl-form-grid">
                <label>طول قابل‌استفاده (متر) *<input type="text" name="usable_length_m" inputmode="decimal" pattern="[0-9۰-۹٠-٩]+([٫.][0-9۰-۹٠-٩]{1,2})?" maxlength="13" required value="<?= fl_e(fl_latin_digits((string) ($siteBoundaryForm['usable_length_m'] ?? ''))) ?>" placeholder="مثلاً 60"><small>بعد طولی مستطیل در نمای بلوکی است.</small></label>
                <label>عرض قابل‌استفاده (متر) *<input type="text" name="usable_width_m" inputmode="decimal" pattern="[0-9۰-۹٠-٩]+([٫.][0-9۰-۹٠-٩]{1,2})?" maxlength="13" required value="<?= fl_e(fl_latin_digits((string) ($siteBoundaryForm['usable_width_m'] ?? ''))) ?>" placeholder="مثلاً 35"><small>بعد عرضی مستطیل در نمای بلوکی است.</small></label>
                <label class="fl-span-2">منبع برداشت یا نقشه *<input name="evidence" maxlength="500" required value="<?= fl_e($siteBoundaryForm['evidence'] ?? '') ?>" placeholder="مثلاً نقشهٔ معماری سالن، نسخهٔ ۲، برداشت ۱۴۰۵/۰۸/۲۰"></label>
                <label class="fl-span-2">توضیحات تکمیلی<textarea name="notes" rows="3" maxlength="5000" placeholder="توضیح دهید چه بخش‌هایی از محدوده حذف یا خارج از دسترس فرض شده‌اند."><?= fl_e($siteBoundaryForm['notes'] ?? '') ?></textarea></label>
            </div>
            <div class="fl-form-actions"><button class="fl-button fl-button-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> ذخیرهٔ محدوده</button></div>
        </form>
        <?php if ($siteBoundary): ?>
        <hr>
        <div class="fl-card-head"><div><span class="fl-eyebrow">قید هندسی داخل سایت</span><h3>موانع، راهروها و دسترسی‌ها</h3></div><span class="fl-workflow-position"><?= count($siteObstacles) ?> ناحیه</span></div>
        <p class="fl-section-intro">مختصات از گوشهٔ بالای چپ مستطیل سایت و بر حسب متر است. راهرو، ورودی و خروجی به شکل مستطیل ثبت می‌شوند؛ عرض آزاد حداقل را شما تعیین می‌کنید. برای امکان‌سنجی دسترسی، شبکه باید ورودی را به خروجی وصل کند و هر بلوک تولیدی به راهروی متصل برسد.</p>
        <?php if ($siteObstacles): ?><div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>ناحیه</th><th>نوع</th><th>مبدأ X, Y</th><th>ابعاد طول × عرض</th><th>عرض آزاد هدف</th><th>منبع</th><th>عملیات</th></tr></thead><tbody>
            <?php foreach ($siteObstacles as $obstacle): $zoneType = (string) ($obstacle['zone_type'] ?? 'obstacle'); $zoneLabels = ['obstacle' => 'مانع ثابت', 'aisle' => 'راهرو', 'entrance' => 'ورودی', 'exit' => 'خروجی']; ?><tr><td><strong><?= fl_e($obstacle['name']) ?></strong><?php if (!empty($obstacle['notes'])): ?><small><?= fl_e($obstacle['notes']) ?></small><?php endif; ?></td><td><?= fl_e($zoneLabels[$zoneType] ?? 'مانع ثابت') ?></td><td><?= fl_e($obstacle['x_m']) ?>، <?= fl_e($obstacle['y_m']) ?> متر</td><td><?= fl_e($obstacle['length_m']) ?> × <?= fl_e($obstacle['width_m']) ?> متر</td><td><?= !empty($obstacle['required_clear_width_m']) ? fl_e($obstacle['required_clear_width_m']) . ' متر' : '—' ?></td><td><?= fl_e($obstacle['evidence']) ?></td><td><form method="post" action="<?= fl_e(fl_url('project', 'deleteSiteObstacle', ['id' => (int) $obstacle['id']])) ?>" onsubmit="return confirm('این ناحیه حذف شود؟');"><?= $csrfField ?><button class="fl-button fl-button-danger" type="submit">حذف</button></form></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
        <?php $obstacleForm = $oldSiteObstacle; ?>
        <form class="fl-form" method="post" action="<?= fl_e(fl_url('project', 'saveSiteObstacle', ['id' => (int) $project['id']])) ?>">
            <?= $csrfField ?><div class="fl-form-grid">
                <label>نام ناحیهٔ ثابت *<input name="name" maxlength="180" required value="<?= fl_e($obstacleForm['name'] ?? '') ?>" placeholder="مثلاً راهروی اصلی A"></label>
                <label>نوع ناحیه *<select name="zone_type" id="fl-zone-type" required><option value="obstacle" <?= ($obstacleForm['zone_type'] ?? 'obstacle') === 'obstacle' ? 'selected' : '' ?>>مانع ثابت / ستون</option><option value="aisle" <?= ($obstacleForm['zone_type'] ?? '') === 'aisle' ? 'selected' : '' ?>>راهرو</option><option value="entrance" <?= ($obstacleForm['zone_type'] ?? '') === 'entrance' ? 'selected' : '' ?>>ورودی سایت</option><option value="exit" <?= ($obstacleForm['zone_type'] ?? '') === 'exit' ? 'selected' : '' ?>>خروجی سایت</option></select></label>
                <label>مختصات X از گوشهٔ چپ (متر) *<input name="x_m" inputmode="decimal" pattern="[0-9۰-۹٠-٩]+([٫.][0-9۰-۹٠-٩]{1,2})?" maxlength="13" required value="<?= fl_e(fl_latin_digits((string) ($obstacleForm['x_m'] ?? ''))) ?>"></label>
                <label>مختصات Y از گوشهٔ بالا (متر) *<input name="y_m" inputmode="decimal" pattern="[0-9۰-۹٠-٩]+([٫.][0-9۰-۹٠-٩]{1,2})?" maxlength="13" required value="<?= fl_e(fl_latin_digits((string) ($obstacleForm['y_m'] ?? ''))) ?>"></label>
                <label>طول مستطیل (متر) *<input name="length_m" inputmode="decimal" pattern="[0-9۰-۹٠-٩]+([٫.][0-9۰-۹٠-٩]{1,2})?" maxlength="13" required value="<?= fl_e(fl_latin_digits((string) ($obstacleForm['length_m'] ?? ''))) ?>"></label>
                <label>عرض مستطیل (متر) *<input name="width_m" inputmode="decimal" pattern="[0-9۰-۹٠-٩]+([٫.][0-9۰-۹٠-٩]{1,2})?" maxlength="13" required value="<?= fl_e(fl_latin_digits((string) ($obstacleForm['width_m'] ?? ''))) ?>"></label>
                <label><span id="fl-clear-width-label">حداقل عرض آزاد موردنیاز (متر)</span><input name="required_clear_width_m" id="fl-required-clear-width" inputmode="decimal" pattern="[0-9۰-۹٠-٩]+([٫.][0-9۰-۹٠-٩]{1,2})?" maxlength="13" value="<?= fl_e(fl_latin_digits((string) ($obstacleForm['required_clear_width_m'] ?? ''))) ?>" placeholder="مثلاً 1.20"><small id="fl-clear-width-help">برای راهرو، ورودی و خروجی اجباری است. عدد باید از عرض باریک‌تر مستطیل بیشتر نباشد؛ مثلاً برای عرض 1.2 متر، 1.20 وارد کنید.</small></label>
                <label class="fl-span-2">منبع نقشه یا برداشت *<input name="evidence" maxlength="500" required value="<?= fl_e($obstacleForm['evidence'] ?? '') ?>" placeholder="مثلاً نقشهٔ سازه، محور C3"></label>
                <label class="fl-span-2">یادداشت<textarea name="notes" rows="2" maxlength="1000"><?= fl_e($obstacleForm['notes'] ?? '') ?></textarea></label>
            </div><div class="fl-form-actions"><button class="fl-button fl-button-primary" type="submit"><i class="fa-solid fa-plus"></i> ثبت ناحیه</button></div>
        </form>
        <script>(() => { const type = document.getElementById('fl-zone-type'); const width = document.getElementById('fl-required-clear-width'); const label = document.getElementById('fl-clear-width-label'); const help = document.getElementById('fl-clear-width-help'); if (!type || !width || !label || !help) return; const sync = () => { const required = type.value !== 'obstacle'; width.required = required; label.textContent = required ? 'حداقل عرض آزاد موردنیاز (متر) *' : 'حداقل عرض آزاد موردنیاز (اختیاری، متر)'; help.textContent = required ? 'برای راهرو، ورودی و خروجی اجباری است. عدد باید از عرض باریک‌تر مستطیل بیشتر نباشد؛ مثلاً برای عرض 1.2 متر، 1.20 وارد کنید.' : 'برای مانع ثابت لازم نیست؛ برای راهرو، ورودی و خروجی این مقدار اجباری است.'; }; type.addEventListener('change', sync); sync(); })();</script>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if (in_array($activeStep, ['products', 'routes'], true)): ?>
    <section class="fl-card">
        <div class="fl-card-head">
            <div><span class="fl-eyebrow"><?= $activeStep === 'products' ? 'P–Q · محصول و مقدار تولید' : 'R · توالی عملیات' ?></span><h2><?= $activeStep === 'products' ? 'محصولات پروژه' : 'مسیر عملیات محصولات' ?></h2></div>
            <?php if ($activeStep === 'products'): ?><a class="fl-button fl-button-primary" href="<?= fl_e(fl_url('product', 'create', ['project_id' => (int) $project['id']])) ?>"><i class="fa-solid fa-plus"></i> افزودن محصول</a><?php endif; ?>
        </div>
        <p class="fl-section-intro"><?= $activeStep === 'products' ? 'هر ردیف یک محصول یا خانواده و مقدار تولید آن در دورهٔ ' . fl_e($periodLabel) . ' است. مقادیر با واحدهای متفاوت با هم جمع نمی‌شوند.' : 'برای هر محصول، ایستگاه‌ها و فعالیت‌ها را به ترتیب واقعی انجام فرایند ثبت کنید.' ?></p>
        <?php if ($products): ?>
            <?php if ($activeStep === 'products'): ?>
            <div class="fl-table-wrap"><table class="fl-table fl-product-table">
                <thead><tr><th>کد</th><th>محصول / خانواده</th><th>مقدار در هر <?= fl_e($periodLabel) ?></th><th>یادداشت</th><th>عملیات</th></tr></thead>
                <tbody><?php foreach ($products as $item): ?>
                    <tr>
                        <td><?= fl_e($item['product_code'] ?: '—') ?></td>
                        <td><strong><?= fl_e($item['name']) ?></strong></td>
                        <td><strong><?= fl_e($item['production_quantity']) ?></strong> <?= fl_e($item['production_unit']) ?></td>
                        <td><?= fl_e($item['notes'] ?: '—') ?></td>
                        <td><div class="fl-row-actions">
                            <a class="fl-button fl-button-ghost" href="<?= fl_e(fl_url('product', 'edit', ['id' => (int) $item['id']])) ?>">ویرایش</a>
                            <form method="post" action="<?= fl_e(fl_url('product', 'delete', ['id' => (int) $item['id']])) ?>" onsubmit="return confirm('این محصول از پروژه حذف شود؟');">
                                <?= $csrfField ?><button class="fl-button fl-button-danger" type="submit">حذف</button>
                            </form>
                        </div></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table></div>
            <?php endif; ?>
            <?php if ($activeStep === 'routes'): ?>
            <div class="fl-route-area">
                <div class="fl-route-heading"><div><span class="fl-eyebrow">R · مسیر عملیات</span><h3>توالی فعالیت‌ها برای هر محصول</h3></div><p>ترتیب واقعی حرکت و پردازش را ثبت کنید؛ جابه‌جایی گام‌ها از همین‌جا انجام می‌شود.</p></div>
                <?php $typeLabels = ['operation' => 'عملیات', 'inspection' => 'بازرسی', 'transport' => 'حمل‌ونقل', 'storage' => 'انبارش', 'delay' => 'تأخیر']; ?>
                <?php foreach ($products as $item): $steps = $routeStepsByProduct[(int) $item['id']] ?? []; ?>
                    <section class="fl-route-product">
                        <div class="fl-route-product-head"><h4><?= fl_e($item['name']) ?></h4><a class="fl-button fl-button-ghost" href="<?= fl_e(fl_url('route', 'create', ['product_id' => (int) $item['id']])) ?>"><i class="fa-solid fa-plus"></i> افزودن گام مسیر</a></div>
                        <?php if ($steps): ?>
                            <ol class="fl-route-steps">
                                <?php foreach ($steps as $position => $step): ?>
                                    <li>
                                        <span class="fl-route-number"><?= (int) $step['step_no'] ?></span>
                                        <div class="fl-route-copy"><strong><?= fl_e($step['area_name']) ?></strong><span class="fl-route-type"><?= fl_e($typeLabels[$step['activity_type']] ?? 'فعالیت') ?></span>
                                            <?php if (!empty($step['description'])): ?><small><?= fl_e($step['description']) ?></small><?php endif; ?>
                                            <?php if (!empty($step['notes'])): ?><small class="fl-route-notes">یادداشت: <?= fl_e($step['notes']) ?></small><?php endif; ?>
                                        </div>
                                        <div class="fl-row-actions fl-route-actions">
                                            <?php if ($position > 0): ?><form method="post" action="<?= fl_e(fl_url('route', 'move', ['id' => (int) $step['id']])) ?>"><?= $csrfField ?><input type="hidden" name="direction" value="up"><button class="fl-button fl-button-ghost fl-icon-button" type="submit" aria-label="انتقال گام به بالا" title="انتقال به بالا"><i class="fa-solid fa-arrow-up"></i></button></form><?php endif; ?>
                                            <?php if ($position < count($steps) - 1): ?><form method="post" action="<?= fl_e(fl_url('route', 'move', ['id' => (int) $step['id']])) ?>"><?= $csrfField ?><input type="hidden" name="direction" value="down"><button class="fl-button fl-button-ghost fl-icon-button" type="submit" aria-label="انتقال گام به پایین" title="انتقال به پایین"><i class="fa-solid fa-arrow-down"></i></button></form><?php endif; ?>
                                            <a class="fl-button fl-button-ghost" href="<?= fl_e(fl_url('route', 'edit', ['id' => (int) $step['id']])) ?>">ویرایش</a>
                                            <form method="post" action="<?= fl_e(fl_url('route', 'delete', ['id' => (int) $step['id']])) ?>" onsubmit="return confirm('این گام از مسیر محصول حذف شود؟');"><?= $csrfField ?><button class="fl-button fl-button-danger" type="submit">حذف</button></form>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        <?php else: ?>
                            <p class="fl-route-empty">برای این محصول هنوز مسیری ثبت نشده است. گام نخست را از ایستگاه یا فعالیتی که فرایند واقعاً از آن شروع می‌شود وارد کنید.</p>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="fl-empty"><i class="fa-solid fa-box-open"></i><strong>ابتدا محصول تعریف کنید</strong><span>ثبت مسیر عملیات پس از تعریف دست‌کم یک محصول یا خانوادهٔ محصول ممکن است.</span><a class="fl-button fl-button-primary" href="<?= fl_e(fl_url('product', 'create', ['project_id' => (int) $project['id']])) ?>">ثبت اولین محصول</a></div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($activeStep === 'services'): ?>
    <section class="fl-card">
        <div class="fl-card-head">
            <div><span class="fl-eyebrow">S · خدمات و فعالیت‌های پشتیبان</span><h2>نیازهای پشتیبان و برآورد فضا</h2></div>
            <a class="fl-button fl-button-primary" href="<?= fl_e(fl_url('service', 'create', ['project_id' => (int) $project['id']])) ?>"><i class="fa-solid fa-plus"></i> افزودن خدمت</a>
        </div>
        <p class="fl-section-intro">خدمات موردنیاز را از فضای تولیدی جدا ثبت کنید. برای مساحت برآوردی، واحد مترمربع و مبنای محاسبه ذخیره می‌شود؛ مقدار نامعلوم خالی می‌ماند.</p>
        <div class="fl-area-summary" aria-label="خلاصه برآورد فضای خدمات پشتیبان">
            <article><span>جمع مساحت‌های ثبت‌شده</span><strong><?= fl_e($supportAreaSummary['documentedTotalM2']) ?> <small>مترمربع</small></strong><small><?= (int) $supportAreaSummary['knownCount'] ?> خدمت دارای برآورد</small></article>
            <article class="<?= $supportAreaSummary['unknownCount'] > 0 ? 'has-unknown' : '' ?>"><span>نیازمند برآورد فضا</span><strong><?= (int) $supportAreaSummary['unknownCount'] ?></strong><small>خدمت بدون مقدار مساحت</small></article>
        </div>
        <p class="fl-area-caveat">این جمع فقط مجموع اعداد ثبت‌شده برای خدمات پشتیبان است؛ مساحت نهایی کارخانه یا مساحت ناخالص موردنیاز را نشان نمی‌دهد. هم‌پوشانی، مسیرهای دسترسی و الزامات اختصاصی باید جداگانه بررسی شوند.</p>
        <?php if ($supportServices): ?>
            <?php $serviceCategories = ['storage' => 'انبارش و انبار', 'maintenance' => 'تعمیرات و نگهداری', 'quality' => 'کنترل کیفیت و آزمایشگاه', 'utilities' => 'تأسیسات و انرژی', 'office' => 'اداری و سرپرستی', 'welfare' => 'رفاهی و خدمات کارکنان', 'safety' => 'ایمنی و محیط زیست', 'shipping' => 'دریافت و ارسال', 'other' => 'سایر خدمات']; ?>
            <?php $serviceRequirements = ['required' => 'الزامی', 'preferred' => 'ترجیحی', 'optional' => 'اختیاری']; ?>
            <div class="fl-table-wrap"><table class="fl-table fl-service-table">
                <thead><tr><th>خدمت پشتیبان</th><th>دسته</th><th>سطح الزام</th><th>مساحت</th><th>مبنا و ملاحظات</th><th>عملیات</th></tr></thead>
                <tbody><?php foreach ($supportServices as $service): ?>
                    <tr>
                        <td><strong><?= fl_e($service['name']) ?></strong></td>
                        <td><?= fl_e($serviceCategories[$service['category']] ?? 'سایر خدمات') ?></td>
                        <td><span class="fl-requirement <?= fl_e($service['requirement_level']) ?>"><?= fl_e($serviceRequirements[$service['requirement_level']] ?? 'نامشخص') ?></span></td>
                        <td><?= $service['area_m2'] === null ? 'برآورد نشده' : fl_e($service['area_m2']) . ' مترمربع' ?></td>
                        <td><?= fl_e($service['area_basis'] ?: $service['notes'] ?: '—') ?><?php if ($service['area_basis'] && $service['notes']): ?><small><?= fl_e($service['notes']) ?></small><?php endif; ?></td>
                        <td><div class="fl-row-actions">
                            <a class="fl-button fl-button-ghost" href="<?= fl_e(fl_url('service', 'edit', ['id' => (int) $service['id']])) ?>">ویرایش</a>
                            <form method="post" action="<?= fl_e(fl_url('service', 'delete', ['id' => (int) $service['id']])) ?>" onsubmit="return confirm('این خدمت پشتیبان از پروژه حذف شود؟');"><?= $csrfField ?><button class="fl-button fl-button-danger" type="submit">حذف</button></form>
                        </div></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php else: ?>
            <div class="fl-empty"><i class="fa-solid fa-screwdriver-wrench"></i><strong>هنوز خدمت پشتیبانی ثبت نشده است</strong><span>انبار، تعمیرات، کنترل کیفیت، تأسیسات و نیازهای مشابه را با سطح الزام مشخص کنید.</span><a class="fl-button fl-button-primary" href="<?= fl_e(fl_url('service', 'create', ['project_id' => (int) $project['id']])) ?>">ثبت اولین خدمت</a></div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($activeStep === 'flows'): ?>
    <section class="fl-card fl-flow-section">
        <div class="fl-card-head"><div><span class="fl-eyebrow">SLP · جریان مواد</span><h2>ثبت جریان و ماتریس From-To</h2></div><span class="fl-readiness-count"><?= count($materialFlows) ?> مسیر ثبت‌شده</span></div>
        <p class="fl-section-intro">برای هر مسیر جهت‌دار، تعداد جابه‌جایی بار، دورهٔ مشاهده و مبنای داده را ثبت کنید. ردیف A به B با B به A متفاوت است و خانهٔ ثبت‌نشده به معنی صفر حرکت نیست.</p>
        <aside class="fl-inline-note"><i class="fa-solid fa-circle-info"></i><span>واحد این نسخه «تعداد جابه‌جایی بار» است، نه وزن یا حجم مواد. صفر را فقط وقتی ثبت کنید که مسیر را در دورهٔ مشخص بررسی کرده‌اید و واقعاً حرکتی رخ نداده است؛ خانهٔ خالی یعنی هنوز داده‌ای ثبت نشده. برای مقایسهٔ معتبر، تعریف یک بار را بین مسیرها یکسان کنید.</span></aside>
        <?php if (count($activityAreas) >= 2): ?>
            <form class="fl-flow-form" method="post" action="<?= fl_e(fl_url('flow', 'store', ['project_id' => (int) $project['id']])) ?>">
                <?= $csrfField ?>
                <label>مبدأ<select name="from_area" required><option value="">انتخاب فعالیت</option><?php foreach ($activityAreas as $activityArea): ?><option value="<?= fl_e($activityArea) ?>"><?= fl_e($activityArea) ?></option><?php endforeach; ?></select></label>
                <label>مقصد<select name="to_area" required><option value="">انتخاب فعالیت</option><?php foreach ($activityAreas as $activityArea): ?><option value="<?= fl_e($activityArea) ?>"><?= fl_e($activityArea) ?></option><?php endforeach; ?></select></label>
                <label>تعداد جابه‌جایی بار (صفر مجاز است) *<input name="load_moves" type="text" inputmode="decimal" pattern="[0-9۰-۹٠-٩]+([٫.][0-9۰-۹٠-٩]{1,4})?" maxlength="15" required placeholder="مثلاً ۱۲۵ یا ۰"></label>
                <label>دورهٔ مشاهده *<select name="flow_period" required><?php foreach ($flowPeriods as $key => $label): ?><option value="<?= fl_e($key) ?>" <?= $key === $project['planning_period'] ? 'selected' : '' ?>><?= fl_e($label) ?></option><?php endforeach; ?></select></label>
                <label class="fl-flow-evidence">منبع یا مبنای داده *<input name="evidence" maxlength="500" required placeholder="مثلاً شمارش برگه‌های انتقال در هفتهٔ کاری نمونه"></label>
                <button class="fl-button fl-button-primary" type="submit"><i class="fa-solid fa-plus"></i> ثبت جریان</button>
            </form>
        <?php else: ?>
            <div class="fl-empty"><strong>برای ثبت جریان، دست‌کم دو فعالیت لازم است</strong><span>ابتدا مسیر عملیات محصولات یا خدمات پشتیبان را تعریف کنید.</span></div>
        <?php endif; ?>

        <?php if (count($activityAreas) >= 2): ?>
            <?php $flowByPair = []; foreach ($materialFlows as $flow) { $flowByPair[$flow['from_area']][$flow['to_area']] = $flow; } ?>
            <div class="fl-flow-matrix-block"><h3>ماتریس جهت‌دار جابه‌جایی‌ها</h3><div class="fl-table-wrap"><table class="fl-table fl-flow-matrix">
                <thead><tr><th scope="col">مبدأ ↓ / مقصد →</th><?php foreach ($activityAreas as $activityArea): ?><th scope="col" title="<?= fl_e($activityArea) ?>"><?= fl_e($activityArea) ?></th><?php endforeach; ?></tr></thead>
                <tbody><?php foreach ($activityAreas as $rowIndex => $fromArea): ?><tr><th scope="row"><?= fl_e($fromArea) ?></th><?php foreach ($activityAreas as $columnIndex => $toArea): ?>
                    <?php if ($rowIndex === $columnIndex): ?><td class="fl-flow-diagonal" aria-label="مبدأ و مقصد یکسان">—</td>
                    <?php elseif (isset($flowByPair[$fromArea][$toArea])): $matrixFlow = $flowByPair[$fromArea][$toArea]; $observedZero = (float) $matrixFlow['load_moves'] === 0.0; ?><td class="<?= $observedZero ? 'fl-flow-zero' : '' ?>" title="<?= fl_e($matrixFlow['evidence']) ?>"><strong><?= fl_e($matrixFlow['load_moves']) ?></strong><small><?= $observedZero ? 'صفرِ مشاهده‌شده · ' : '' ?><?= fl_e($flowPeriods[$matrixFlow['flow_period']] ?? 'دوره نامشخص') ?></small></td>
                    <?php else: ?><td class="fl-flow-unrecorded" title="جریانی ثبت نشده" aria-label="جریانی ثبت نشده">·</td><?php endif; ?>
                <?php endforeach; ?></tr><?php endforeach; ?></tbody>
            </table></div></div>
        <?php endif; ?>

        <?php if ($materialFlows): ?>
            <div class="fl-table-wrap"><table class="fl-table fl-flow-table"><thead><tr><th>مبدأ</th><th>مقصد</th><th>بار در دوره</th><th>دوره</th><th>منبع یا مبنا</th><th>عملیات</th></tr></thead><tbody>
                <?php foreach ($materialFlows as $flow): $flowDialogId = 'fl-flow-edit-' . (int) $flow['id']; ?>
                    <tr><td><?= fl_e($flow['from_area']) ?></td><td><?= fl_e($flow['to_area']) ?></td><td><?= fl_e($flow['load_moves']) ?></td><td><?= fl_e($flowPeriods[$flow['flow_period']] ?? 'نامشخص') ?></td><td><?= fl_e($flow['evidence']) ?></td>
                        <td><div class="fl-row-actions"><button class="fl-button fl-button-ghost" type="button" aria-haspopup="dialog" aria-controls="<?= fl_e($flowDialogId) ?>" onclick="document.getElementById('<?= fl_e($flowDialogId) ?>').showModal()">ویرایش</button><form method="post" action="<?= fl_e(fl_url('flow', 'delete', ['id' => (int) $flow['id']])) ?>" onsubmit="return confirm('این جریان از پروژه حذف شود؟');"><?= $csrfField ?><button class="fl-button fl-button-danger" type="submit">حذف</button></form></div></td></tr>
                <?php endforeach; ?>
            </tbody></table></div>
            <?php foreach ($materialFlows as $flow): $flowDialogId = 'fl-flow-edit-' . (int) $flow['id']; ?>
                <dialog class="fl-flow-dialog" id="<?= fl_e($flowDialogId) ?>" aria-labelledby="<?= fl_e($flowDialogId) ?>-title"><div class="fl-flow-dialog-card">
                    <div class="fl-flow-dialog-head"><div><span class="fl-eyebrow">ویرایش جریان جهت‌دار</span><h3 id="<?= fl_e($flowDialogId) ?>-title"><?= fl_e($flow['from_area']) ?> → <?= fl_e($flow['to_area']) ?></h3></div><button class="fl-button fl-button-ghost" type="button" aria-label="بستن پنجره" onclick="this.closest('dialog').close()">×</button></div>
                    <form method="post" action="<?= fl_e(fl_url('flow', 'update', ['id' => (int) $flow['id']])) ?>"><?= $csrfField ?>
                        <label>تعداد جابه‌جایی بار (صفر مجاز است) *<input name="load_moves" type="text" inputmode="decimal" pattern="[0-9۰-۹٠-٩]+([٫.][0-9۰-۹٠-٩]{1,4})?" maxlength="15" required value="<?= fl_e($flow['load_moves']) ?>"></label>
                        <label>دورهٔ مشاهده *<select name="flow_period" required><?php foreach ($flowPeriods as $key => $label): ?><option value="<?= fl_e($key) ?>" <?= $flow['flow_period'] === $key ? 'selected' : '' ?>><?= fl_e($label) ?></option><?php endforeach; ?></select></label>
                        <label>منبع یا مبنای داده *<input name="evidence" maxlength="500" required value="<?= fl_e($flow['evidence']) ?>"></label>
                        <div class="fl-flow-dialog-actions"><button class="fl-button fl-button-primary" type="submit">ذخیرهٔ تغییرات</button><button class="fl-button fl-button-ghost" type="button" onclick="this.closest('dialog').close()">انصراف</button></div>
                    </form>
                </div></dialog>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="fl-relationship-empty">هنوز جریان جهت‌داری ثبت نشده است. ماتریس خالی، به‌تنهایی به معنی نبود جابه‌جایی نیست.</p>
        <?php endif; ?>
        <p class="fl-area-caveat">اگر نام فعالیتی در مسیر محصول یا خدمات تغییر کرد، جریان‌های ثبت‌شده را بازبینی کنید؛ مبدأ و مقصد در زمان ثبت به‌صورت نام نگهداری می‌شوند.</p>
    </section>
    <?php endif; ?>

    <?php if ($activeStep === 'relationships'): ?>
    <section class="fl-card fl-relationship-section">
        <?php $relationshipLabels = ['A' => 'ضرورت مطلق', 'E' => 'اهمیت بسیار زیاد', 'I' => 'اهمیت زیاد', 'O' => 'اهمیت معمولی', 'U' => 'اهمیت ناچیز', 'X' => 'نامطلوب؛ نیازمند جدایی']; ?>
        <div class="fl-card-head"><div><span class="fl-eyebrow">REL · روابط غیرمادی</span><h2>ثبت روابط فعالیت‌ها (REL)</h2></div><span class="fl-readiness-count"><?= count($activityRelationships) ?> رابطه</span></div>
        <p class="fl-section-intro">برای هر زوج، کد نزدیکی و دلیل قابل‌بررسی ثبت کنید. کدها امتیاز عددی نیستند و زوج‌های ثبت‌نشده هنوز ارزیابی نشده‌اند (معادل U نیستند). رابطهٔ X را با دلیل روشن و ملاحظهٔ ایمنی مستند کنید.</p>
        <?php if (count($activityAreas) >= 2): ?>
            <div class="fl-rel-coverage <?= $slpReadiness['relationshipsComplete'] ? 'is-complete' : 'is-pending' ?>" role="status">
                <strong>پوشش ماتریس: <?= (int) $slpReadiness['ratedRelationshipPairCount'] ?> از <?= (int) $slpReadiness['possibleRelationshipPairCount'] ?> زوج ارزیابی شده</strong>
                <span>برای تکمیل بازبینی، هر زوج فعالیت را ارزیابی کنید. U یعنی پس از بررسی، نزدیکی ناچیز است؛ خانهٔ خالی هنوز ارزیابی نشده است.</span>
                <?php if ($slpReadiness['staleRelationshipCount'] > 0): ?><span class="fl-rel-stale"><?= (int) $slpReadiness['staleRelationshipCount'] ?> رابطه به‌دلیل تغییر یا حذف نام فعالیت، نیازمند بازبینی یا حذف است.</span><?php endif; ?>
            </div>
            <form class="fl-relationship-form" method="post" action="<?= fl_e(fl_url('relationship', 'store', ['project_id' => (int) $project['id']])) ?>">
                <?= $csrfField ?>
                <label>فعالیت اول<select name="area_a" required><option value="">انتخاب کنید</option><?php foreach ($activityAreas as $activityArea): ?><option value="<?= fl_e($activityArea) ?>"><?= fl_e($activityArea) ?></option><?php endforeach; ?></select></label>
                <label>فعالیت دوم<select name="area_b" required><option value="">انتخاب کنید</option><?php foreach ($activityAreas as $activityArea): ?><option value="<?= fl_e($activityArea) ?>"><?= fl_e($activityArea) ?></option><?php endforeach; ?></select></label>
                <label>کد نزدیکی<select name="closeness_code" required><?php foreach ($relationshipLabels as $code => $label): ?><option value="<?= fl_e($code) ?>"><?= fl_e($code . ' · ' . $label) ?></option><?php endforeach; ?></select></label>
                <label class="fl-relationship-reason">دلیل رابطه *<input name="reason" maxlength="500" required placeholder="مثلاً تکرار انتقال مواد یا محدودیت ایمنی"></label>
                <button class="fl-button fl-button-primary" type="submit"><i class="fa-solid fa-plus"></i> ثبت رابطه</button>
            </form>
        <?php else: ?>
            <div class="fl-empty"><strong>برای ساخت نمودار، دست‌کم دو فعالیت لازم است</strong><span>فعالیت‌ها از مسیر محصولات و فهرست خدمات پشتیبان این پروژه گردآوری می‌شوند.</span></div>
        <?php endif; ?>
        <?php if ($activityRelationships): ?>
            <div class="fl-table-wrap"><table class="fl-table fl-relationship-table">
                <thead><tr><th>فعالیت اول</th><th>کد</th><th>فعالیت دوم</th><th>دلیل ثبت‌شده</th><th>عملیات</th></tr></thead>
                <tbody><?php foreach ($activityRelationships as $relationship): ?>
                    <?php $relationshipDialogId = 'fl-rel-edit-' . (int) $relationship['id']; ?>
                    <tr><td><?= fl_e($relationship['area_a']) ?></td><td><span class="fl-rel-code rel-<?= fl_e($relationship['closeness_code']) ?>"><?= fl_e($relationship['closeness_code']) ?> · <?= fl_e($relationshipLabels[$relationship['closeness_code']] ?? 'نامشخص') ?></span></td><td><?= fl_e($relationship['area_b']) ?></td><td><?= fl_e($relationship['reason']) ?></td>
                        <td><div class="fl-row-actions"><button class="fl-button fl-button-ghost" type="button" aria-haspopup="dialog" aria-controls="<?= fl_e($relationshipDialogId) ?>" onclick="document.getElementById('<?= fl_e($relationshipDialogId) ?>').showModal()">ویرایش</button><form method="post" action="<?= fl_e(fl_url('relationship', 'delete', ['id' => (int) $relationship['id']])) ?>" onsubmit="return confirm('این رابطه حذف شود؟');"><?= $csrfField ?><button class="fl-button fl-button-danger" type="submit">حذف</button></form></div></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
            <?php foreach ($activityRelationships as $relationship): ?>
                <?php $relationshipDialogId = 'fl-rel-edit-' . (int) $relationship['id']; ?>
                <dialog class="fl-rel-dialog" id="<?= fl_e($relationshipDialogId) ?>" aria-labelledby="<?= fl_e($relationshipDialogId) ?>-title">
                    <div class="fl-rel-dialog-card">
                        <div class="fl-rel-dialog-head"><div><span class="fl-eyebrow">ویرایش رابطهٔ فعالیت</span><h3 id="<?= fl_e($relationshipDialogId) ?>-title"><?= fl_e($relationship['area_a']) ?> · <?= fl_e($relationship['area_b']) ?></h3></div><button class="fl-button fl-button-ghost" type="button" aria-label="بستن پنجره" onclick="this.closest('dialog').close()">×</button></div>
                        <form method="post" action="<?= fl_e(fl_url('relationship', 'update', ['id' => (int) $relationship['id']])) ?>">
                            <?= $csrfField ?>
                            <label>کد نزدیکی<select name="closeness_code" required><?php foreach ($relationshipLabels as $code => $label): ?><option value="<?= fl_e($code) ?>" <?= $relationship['closeness_code'] === $code ? 'selected' : '' ?>><?= fl_e($code . ' · ' . $label) ?></option><?php endforeach; ?></select></label>
                            <label>دلیل رابطه<input name="reason" maxlength="500" required value="<?= fl_e($relationship['reason']) ?>"></label>
                            <div class="fl-rel-dialog-actions"><button class="fl-button fl-button-primary" type="submit">ذخیرهٔ تغییرات</button><button class="fl-button fl-button-ghost" type="button" onclick="this.closest('dialog').close()">انصراف</button></div>
                        </form>
                    </div>
                </dialog>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="fl-relationship-empty">هنوز رابطه‌ای ثبت نشده است. هر زوج فعالیت فقط یک‌بار وارد نمودار می‌شود.</p>
        <?php endif; ?>
        <?php if (count($activityAreas) >= 2): ?>
            <?php
            $relationshipByPair = [];
            foreach ($activityRelationships as $relationship) {
                $relationshipByPair[$relationship['area_a']][$relationship['area_b']] = $relationship;
                $relationshipByPair[$relationship['area_b']][$relationship['area_a']] = $relationship;
            }
            ?>
            <div class="fl-rel-matrix-block">
                <h3>ماتریس روابط فعالیت‌ها</h3>
                <p class="fl-relationship-empty">ماتریس متقارن است؛ خانهٔ «—» روی قطر، رابطهٔ یک فعالیت با خودش را نشان می‌دهد. نقطهٔ خاکستری یعنی این زوج هنوز ارزیابی نشده است.</p>
                <div class="fl-table-wrap"><table class="fl-table fl-rel-matrix"><thead><tr><th scope="col">فعالیت</th><?php foreach ($activityAreas as $activityArea): ?><th scope="col" title="<?= fl_e($activityArea) ?>"><?= fl_e($activityArea) ?></th><?php endforeach; ?></tr></thead>
                    <tbody><?php foreach ($activityAreas as $rowIndex => $rowArea): ?><tr><th scope="row"><?= fl_e($rowArea) ?></th><?php foreach ($activityAreas as $columnIndex => $columnArea): ?>
                        <?php if ($rowIndex === $columnIndex): ?><td class="fl-rel-diagonal" aria-label="قطر اصلی">—</td>
                        <?php elseif (isset($relationshipByPair[$rowArea][$columnArea])): $matrixRelationship = $relationshipByPair[$rowArea][$columnArea]; ?><td><span class="fl-rel-code rel-<?= fl_e($matrixRelationship['closeness_code']) ?>" title="<?= fl_e($matrixRelationship['reason']) ?>"><?= fl_e($matrixRelationship['closeness_code']) ?></span></td>
                        <?php else: ?><td class="fl-rel-unrated" title="ارزیابی‌نشده" aria-label="ارزیابی‌نشده">·</td><?php endif; ?>
                    <?php endforeach; ?></tr><?php endforeach; ?></tbody>
                </table></div>
                <div class="fl-rel-legend" aria-label="راهنمای کدهای رابطه"><?php foreach ($relationshipLabels as $code => $label): ?><span><b class="fl-rel-code rel-<?= fl_e($code) ?>"><?= fl_e($code) ?></b><?= fl_e($label) ?></span><?php endforeach; ?></div>
            </div>
        <?php endif; ?>
        <p class="fl-area-caveat">فعالیت‌ها در این نسخه از نام ایستگاه‌های مسیر و نام خدمات پشتیبان ساخته می‌شوند. رابطه‌ها نام فعالیت را هنگام ثبت نگه می‌دارند؛ اگر نام ایستگاهی را تغییر دادید، رابطه‌های مرتبط را بازبینی کنید.</p>
    </section>
    <?php endif; ?>
    <?php if ($activeStep === 'space'): ?>
    <section class="fl-card fl-space-section">
        <div class="fl-card-head"><div><span class="fl-eyebrow">SLP · نیاز فضا</span><h2>برآورد فضای بخش‌های تولیدی</h2></div><span class="fl-readiness-count"><?= (int) $productionSpaceSummary['documentedCount'] ?> از <?= count($productionAreas) ?> بخش برآورد شده</span></div>
        <p class="fl-section-intro">برای هر ناحیهٔ تولیدی که در مسیر محصول تعریف شده، مساحت موردنیاز و مبنای برآورد را ثبت کنید. اگر چند محصول از یک بخش مشترک استفاده می‌کنند، نام ایستگاه را در همهٔ مسیرها یکسان بنویسید تا بخش یک‌بار شمرده شود. در مبنا مشخص کنید چه مواردی مثل تجهیزات، فضای کار اپراتور، ذخیرهٔ بین‌فرایندی یا دسترسی تعمیرات را لحاظ کرده‌اید.</p>
        <div class="fl-area-summary" aria-label="خلاصهٔ نیاز فضای تولید">
            <article><span>جمع مساحت‌های ثبت‌شدهٔ تولید</span><strong><?= fl_e($productionSpaceSummary['totalM2']) ?> <small>مترمربع</small></strong><small><?= (int) $productionSpaceSummary['documentedCount'] ?> بخش برآوردشده</small></article>
            <article class="<?= $productionSpaceSummary['missingCount'] > 0 ? 'has-unknown' : '' ?>"><span>بخش‌های نیازمند برآورد</span><strong><?= (int) $productionSpaceSummary['missingCount'] ?></strong><small>از <?= count($productionAreas) ?> بخش تولیدی</small></article>
        </div>
        <p class="fl-area-caveat">این جمع، برآورد اولیهٔ مساحت تولیدی است؛ مساحت خدمات پشتیبان در گام جداگانهٔ خودش می‌ماند. راهروهای اصلی، ستون‌ها، هم‌پوشانی‌ها و الزامات ایمنی را جداگانه بررسی کنید و این جمع را مساحت نهایی ساختمان تلقی نکنید.</p>
        <?php if ($productionAreas): ?>
            <div class="fl-table-wrap"><table class="fl-table fl-production-space-table">
                <thead><tr><th>بخش تولیدی</th><th>مساحت موردنیاز</th><th>مبنای ثبت‌شده</th><th>ثبت یا ویرایش</th><th>عملیات</th></tr></thead>
                <tbody><?php foreach ($productionAreas as $spaceIndex => $areaName): $spaceRequirement = $productionSpacesByArea[$areaName] ?? null; $spaceDialogId = 'fl-space-edit-' . (int) $project['id'] . '-' . (int) $spaceIndex; $spaceFormData = ($oldSpaceForm['area_name'] ?? null) === $areaName ? $oldSpaceForm : []; ?>
                    <tr>
                        <td><strong><?= fl_e($areaName) ?></strong></td>
                        <td><?= $spaceRequirement ? fl_e($spaceRequirement['area_m2']) . ' مترمربع' : '<span class="fl-space-missing">برآورد نشده</span>' ?></td>
                        <td><?= $spaceRequirement ? fl_e($spaceRequirement['area_basis']) : '—' ?><?php if ($spaceRequirement && !empty($spaceRequirement['notes'])): ?><small><?= fl_e($spaceRequirement['notes']) ?></small><?php endif; ?></td>
                        <td><button class="fl-button fl-button-ghost" type="button" aria-haspopup="dialog" aria-controls="<?= fl_e($spaceDialogId) ?>" onclick="document.getElementById('<?= fl_e($spaceDialogId) ?>').showModal()"><?= $spaceRequirement ? 'ویرایش برآورد' : 'ثبت برآورد' ?></button>
                            <dialog class="fl-space-dialog" id="<?= fl_e($spaceDialogId) ?>" aria-labelledby="<?= fl_e($spaceDialogId) ?>-title"><div class="fl-space-dialog-card">
                                <div class="fl-space-dialog-head"><div><span class="fl-eyebrow">SLP · نیاز فضا</span><h3 id="<?= fl_e($spaceDialogId) ?>-title"><?= $spaceRequirement ? 'ویرایش برآورد' : 'ثبت برآورد' ?> · <?= fl_e($areaName) ?></h3></div><button class="fl-button fl-button-ghost" type="button" aria-label="بستن پنجره" onclick="this.closest('dialog').close()">×</button></div>
                                <form method="post" action="<?= fl_e(fl_url('space', 'store', ['project_id' => (int) $project['id']])) ?>">
                                    <?= $csrfField ?><input type="hidden" name="area_name" value="<?= fl_e($areaName) ?>">
                                    <label>مساحت موردنیاز (مترمربع) *<input name="area_m2" type="text" inputmode="decimal" pattern="[0-9۰-۹٠-٩]+([٫.][0-9۰-۹٠-٩]{1,3})?" maxlength="14" required value="<?= fl_e($spaceFormData['area_m2'] ?? $spaceRequirement['area_m2'] ?? '') ?>" placeholder="مثلاً ۴۸٫۵"></label>
                                    <label>مبنای برآورد *<input name="area_basis" maxlength="500" required value="<?= fl_e($spaceFormData['area_basis'] ?? $spaceRequirement['area_basis'] ?? '') ?>" placeholder="مثلاً جانمایی ماشین‌آلات به‌همراه دسترسی اپراتور"></label>
                                    <label>یادداشت تکمیلی<input name="notes" maxlength="1000" value="<?= fl_e($spaceFormData['notes'] ?? $spaceRequirement['notes'] ?? '') ?>" placeholder="فرض‌ها یا محدودیت‌های برآورد"></label>
                                    <div class="fl-space-dialog-actions"><button class="fl-button fl-button-primary" type="submit">ذخیرهٔ برآورد</button><button class="fl-button fl-button-ghost" type="button" onclick="this.closest('dialog').close()">انصراف</button></div>
                                </form>
                            </div></dialog>
                            <?php if ($spaceFormData): ?><script>document.getElementById('<?= fl_e($spaceDialogId) ?>').showModal();</script><?php endif; ?>
                        </td>
                        <td><?php if ($spaceRequirement): ?><form method="post" action="<?= fl_e(fl_url('space', 'delete', ['id' => (int) $spaceRequirement['id']])) ?>" onsubmit="return confirm('برآورد فضای این بخش حذف شود؟');"><?= $csrfField ?><button class="fl-button fl-button-danger" type="submit">حذف برآورد</button></form><?php else: ?>—<?php endif; ?></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php else: ?>
            <div class="fl-empty"><i class="fa-solid fa-ruler-combined"></i><strong>ابتدا مسیر یک محصول را ثبت کنید</strong><span>فهرست بخش‌های تولیدی از نام ایستگاه‌های ثبت‌شده در مسیر محصولات ساخته می‌شود.</span><a class="fl-button fl-button-primary" href="<?= fl_e(fl_url('project', 'show', ['id' => (int) $project['id'], 'step' => 'routes'])) ?>">رفتن به مسیر عملیات</a></div>
        <?php endif; ?>
        <?php if ($orphanedProductionSpaces): ?>
            <aside class="fl-inline-note"><i class="fa-solid fa-triangle-exclamation"></i><span>برای <?= count($orphanedProductionSpaces) ?> برآورد، دیگر مسیر فعالی با همان نام وجود ندارد. این برآوردها در جمع بالا منظور نشده‌اند؛ اگر نام بخش تغییر کرده، پس از بازبینی آن‌ها را حذف کنید و برای نام جدید برآورد تازه‌ای ثبت کنید.</span></aside>
            <div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>نام قبلی بخش</th><th>مساحت</th><th>مبنا</th><th>عملیات</th></tr></thead><tbody>
                <?php foreach ($orphanedProductionSpaces as $orphanedSpace): ?><tr><td><?= fl_e($orphanedSpace['area_name']) ?></td><td><?= fl_e($orphanedSpace['area_m2']) ?> مترمربع</td><td><?= fl_e($orphanedSpace['area_basis']) ?></td><td><form method="post" action="<?= fl_e(fl_url('space', 'delete', ['id' => (int) $orphanedSpace['id']])) ?>" onsubmit="return confirm('برآورد قدیمی حذف شود؟');"><?= $csrfField ?><button class="fl-button fl-button-danger" type="submit">حذف</button></form></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php if ($activeStep === 'layouts'): ?>
    <section class="fl-card fl-layout-options">
        <div class="fl-card-head"><div><span class="fl-eyebrow">SLP · گزینه‌سازی مقدماتی</span><h2>تولید و مقایسهٔ گزینه‌های بلوکی</h2></div><a class="fl-button fl-button-ghost" href="<?= fl_e(fl_url('project', 'show', ['id' => (int) $project['id'], 'step' => 'layouts', 'report' => '1'])) ?>"><i class="fa-solid fa-print"></i> گزارش چاپی</a><span class="fl-readiness-count"><?= count($layoutOptions['options']) ?> گزینه</span></div>
        <p class="fl-section-intro">سامانه سه ترتیب سازندهٔ متفاوت را امتحان و تا سه گزینهٔ هندسیِ متمایز تولید می‌کند. رتبه‌بندی، فاصلهٔ بار و مساحت قاب را کمینه و همجواری‌های A/E/I را بیشینه می‌کند؛ معیارها جدا می‌مانند و کدهای REL به امتیاز ساختگی تبدیل نمی‌شوند.</p>
        <?php if ($layoutOptions['issues']): ?>
            <div class="fl-alert danger" role="alert"><strong>برای تولید گزینه‌ها این موارد را تکمیل کنید:</strong><ul><?php foreach ($layoutOptions['issues'] as $issue): ?><li><?= fl_e($issue) ?></li><?php endforeach; ?></ul></div>
        <?php elseif ($layoutOptions['options']): ?>
            <div class="fl-area-summary" aria-label="خلاصهٔ ورودی گزینه‌سازی">
                <article><span>فعالیت‌های دارای مساحت</span><strong><?= (int) $layoutOptions['area_count'] ?></strong><small>مجموع خالص <?= fl_e(number_format((float) $layoutOptions['total_area'], 2)) ?> مترمربع</small></article>
                <article><span>پوشش روابط ثبت‌شده</span><strong><?= (int) $layoutOptions['rated_pair_count'] ?> از <?= (int) $layoutOptions['possible_pair_count'] ?></strong><small>زوج بدون رابطه، ارزیابی‌نشده است؛ U فرض نمی‌شود.</small></article>
                <?php $accessZoneCounts = ['aisle' => 0, 'entrance' => 0, 'exit' => 0]; foreach ($siteObstacles as $fixedZone) { $zoneType = (string) ($fixedZone['zone_type'] ?? 'obstacle'); if (isset($accessZoneCounts[$zoneType])) $accessZoneCounts[$zoneType]++; } ?>
                <article><span>شبکهٔ راهرو و دسترسی ثبت‌شده</span><strong><?= $accessZoneCounts['aisle'] ?> راهرو · <?= $accessZoneCounts['entrance'] ?> ورودی · <?= $accessZoneCounts['exit'] ?> خروجی</strong><small>برای گزینهٔ قابل‌قبول، همه باید پیوسته باشند و هر بلوک به شبکه برسد.</small></article>
            </div>
            <?php if (!$layoutBoundaryVerified || $verifiedFeasibleLayoutCount === 0): ?>
                <div class="fl-alert danger" role="alert"><?= !$layoutBoundaryVerified ? 'محدودهٔ سایت ثبت نشده است؛ این گزینه‌ها فقط برای آموزش نمایش داده می‌شوند و امکان‌پذیری مکانی آن‌ها تأیید نشده است.' : 'گزینه‌ای که مرز سایت، تعارض X و اتصال کامل راهروها و دسترسی همهٔ بخش‌ها را هم‌زمان بگذراند پیدا نشد. مختصات راهروها، ورودی/خروجی، ابعاد فضا و روابط را بازبینی کنید.' ?></div>
            <?php endif; ?>
            <div class="fl-layout-option-grid">
                <?php foreach ($layoutOptions['options'] as $optionIndex => $option): ?>
                    <?php
                    $colors = ['#dbeafe', '#dcfce7', '#fef3c7', '#f3e8ff', '#ffe4e6', '#cffafe', '#e2e8f0', '#ffedd5', '#ede9fe', '#ecfccb', '#fae8ff', '#d1fae5'];
                    $blockNumber = 0;
                    $optionIsFeasible = $layoutBoundaryVerified && !empty($option['boundary_fit']) && !empty($option['feasible']);
                    $optionXViolations = (int) ($option['x_violations'] ?? 0);
                    $paretoBadge = empty($option['boundary_fit']) ? 'مرز سایت بررسی نشده' : ($option['x_violations'] > 0 ? 'ناسازگار با X' : ($option['pareto_rank'] === 1 ? 'جبههٔ ۱ · غیرمغلوب' : 'جبههٔ ' . (int) $option['pareto_rank']));
                    $viewWidth = $layoutOptions['site_boundary']['usable_length_m'] ?? $option['width'];
                    $viewHeight = $layoutOptions['site_boundary']['usable_width_m'] ?? $option['height'];
                    ?>
                    <article class="fl-layout-option <?= $optionIsFeasible ? '' : 'is-infeasible' ?>">
                        <header><div><span class="fl-eyebrow">گزینهٔ <?= $optionIndex + 1 ?></span><h3><?= fl_e($option['label']) ?></h3></div><span class="fl-layout-rank"><?= fl_e($paretoBadge) ?></span></header>
                        <div class="fl-layout-evaluation">
                            <section class="fl-layout-evaluation-group is-hard"><h4>کنترل قیود قطعی</h4><ul>
                                <li class="<?= $layoutBoundaryVerified && !empty($option['boundary_fit']) ? 'is-pass' : 'is-unknown' ?>"><strong>مرز مستطیلی سایت:</strong> <?= $layoutBoundaryVerified && !empty($option['boundary_fit']) ? 'بلوک‌ها در مرز ثبت‌شده جا می‌شوند' : 'ثبت یا تأیید نشده؛ امکان‌پذیری مکانی تأیید نیست' ?></li>
                                <li class="is-pass"><strong>هم‌پوشانی بلوک‌ها:</strong> در این چیدمان هم‌پوشانی ندارند</li>
                                <li class="<?= $registeredObstacleCount > 0 ? 'is-pass' : 'is-unknown' ?>"><strong>موانع ثبت‌شده:</strong> <?= $registeredObstacleCount > 0 ? 'تداخل با ' . $registeredObstacleCount . ' مانع ثبت‌شده ندارد' : 'مانعی ثبت نشده؛ نبود مانع فرض نمی‌شود' ?></li>
                                <li class="<?= $optionXViolations === 0 ? 'is-pass' : 'is-fail' ?>"><strong>رابطهٔ X:</strong> <?= $optionXViolations === 0 ? 'تعارض مجاورت ثبت‌شده ندارد' : $optionXViolations . ' تعارض مجاورت' ?></li>
                                <?php $access = is_array($option['access'] ?? null) ? $option['access'] : []; $inaccessibleAreas = is_array($access['inaccessible_areas'] ?? null) ? $access['inaccessible_areas'] : []; ?>
                                <li class="<?= !empty($access['all_areas_accessible']) ? 'is-pass' : (!empty($access['configured']) ? 'is-fail' : 'is-unknown') ?>"><strong>شبکهٔ دسترسی:</strong> <?= !empty($access['all_areas_accessible']) ? 'ورودی تا خروجی متصل است و همهٔ بخش‌ها به راهروی شبکه دسترسی دارند' : (!empty($access['configured']) ? 'شبکه قطع است یا بخش‌های بدون دسترسی: ' . implode('، ', $inaccessibleAreas) : 'راهرو، ورودی و خروجی کامل ثبت نشده‌اند') ?></li>
                            </ul></section>
                        </div>
                        <svg class="fl-layout-svg" viewBox="0 0 <?= fl_e(number_format((float) $viewWidth, 4, '.', '')) ?> <?= fl_e(number_format((float) $viewHeight, 4, '.', '')) ?>" role="img" aria-label="نمای بلوکی گزینهٔ <?= $optionIndex + 1 ?>؛ مرز مستطیلی سایت و بلوک‌های فعالیت">
                            <?php if (!empty($layoutOptions['site_boundary'])): ?><rect x="0" y="0" width="<?= fl_e(number_format((float) $viewWidth, 4, '.', '')) ?>" height="<?= fl_e(number_format((float) $viewHeight, 4, '.', '')) ?>" fill="none" stroke="#1d4ed8" stroke-width="0.35" stroke-dasharray="1 0.6" vector-effect="non-scaling-stroke" /><?php endif; ?>
                            <?php foreach (($layoutOptions['site_obstacles'] ?? []) as $obstacle): $zoneType = (string) ($obstacle['zone_type'] ?? 'obstacle'); $zoneStyles = ['obstacle' => ['#64748b', '#334155', 'مانع ثابت'], 'aisle' => ['#38bdf8', '#0369a1', 'راهرو'], 'entrance' => ['#4ade80', '#15803d', 'ورودی'], 'exit' => ['#fb923c', '#c2410c', 'خروجی']]; $zoneStyle = $zoneStyles[$zoneType] ?? $zoneStyles['obstacle']; ?><rect x="<?= fl_e(number_format((float) $obstacle['x_m'], 4, '.', '')) ?>" y="<?= fl_e(number_format((float) $obstacle['y_m'], 4, '.', '')) ?>" width="<?= fl_e(number_format((float) $obstacle['length_m'], 4, '.', '')) ?>" height="<?= fl_e(number_format((float) $obstacle['width_m'], 4, '.', '')) ?>" fill="<?= fl_e($zoneStyle[0]) ?>" fill-opacity=".72" stroke="<?= fl_e($zoneStyle[1]) ?>" stroke-width=".2" stroke-dasharray=".4 .2" vector-effect="non-scaling-stroke"><title><?= fl_e($obstacle['name']) ?> · <?= fl_e($zoneStyle[2]) ?><?= !empty($obstacle['required_clear_width_m']) ? ' · عرض آزاد هدف ' . fl_e($obstacle['required_clear_width_m']) . ' متر' : '' ?></title></rect><?php endforeach; ?>
                            <?php foreach ($option['rectangles'] as $areaName => $rectangle): $blockNumber++; $fontSize = max(0.45, min($rectangle['width'], $rectangle['height']) * 0.22); ?>
                                <rect x="<?= fl_e(number_format((float) $rectangle['x'], 4, '.', '')) ?>" y="<?= fl_e(number_format((float) $rectangle['y'], 4, '.', '')) ?>" width="<?= fl_e(number_format((float) $rectangle['width'], 4, '.', '')) ?>" height="<?= fl_e(number_format((float) $rectangle['height'], 4, '.', '')) ?>" fill="<?= $colors[($blockNumber - 1) % count($colors)] ?>" stroke="#334155" stroke-width="0.12" vector-effect="non-scaling-stroke" />
                                <text x="<?= fl_e(number_format((float) ($rectangle['x'] + $rectangle['width'] / 2), 4, '.', '')) ?>" y="<?= fl_e(number_format((float) ($rectangle['y'] + $rectangle['height'] / 2), 4, '.', '')) ?>" text-anchor="middle" dominant-baseline="middle" font-size="<?= fl_e(number_format($fontSize, 3, '.', '')) ?>" fill="#0f172a"><?= $blockNumber ?></text>
                            <?php endforeach; ?>
                        </svg>
                        <ol class="fl-layout-legend">
                            <?php $legendNumber = 0; foreach ($option['rectangles'] as $areaName => $rectangle): $legendNumber++; ?>
                                <li><span><?= $legendNumber ?></span><strong><?= fl_e($areaName) ?></strong><small><?= fl_e(number_format((float) $rectangle['area_m2'], 2)) ?> مترمربع · مبنا: <?= fl_e($rectangle['basis']) ?></small></li>
                            <?php endforeach; ?>
                        </ol>
                        <div class="fl-layout-preference-label"><h4>معیارهای ترجیحی</h4><p>این سنجه‌ها برای مقایسهٔ گزینه‌های مجاز هستند و جای کنترل قیود قطعی را نمی‌گیرند.</p></div>
                        <dl class="fl-layout-metrics" aria-label="معیارهای ترجیحی گزینه">
                            <div><dt>فاصلهٔ بار هفتگی</dt><dd><?= fl_e(number_format((float) $option['flow_distance'], 2)) ?> بار‌ـ‌متر/هفته</dd></div>
                            <div><dt>مساحت قاب مستطیلی گزینه</dt><dd><?= fl_e(number_format((float) $option['envelope_area'], 2)) ?> مترمربع</dd></div>
                            <div><dt>همجواری A / E / I</dt><dd><?= (int) $option['adjacent']['A'] ?> / <?= (int) $option['adjacent']['E'] ?> / <?= (int) $option['adjacent']['I'] ?></dd></div>
                            <div><dt>تعارض همجواری X</dt><dd><?= (int) $option['x_violations'] ?></dd></div>
                            <div><dt>ابعاد قاب هندسی</dt><dd><?= fl_e(number_format((float) $option['width'], 2)) ?> × <?= fl_e(number_format((float) $option['height'], 2)) ?> متر</dd></div>
                        </dl>
                        <?php if ($optionIsFeasible): ?><form class="fl-form fl-layout-save-form" method="post" action="<?= fl_e(fl_url('project', 'saveLayoutOption', ['id' => (int) $project['id']])) ?>">
                            <?= $csrfField ?><input type="hidden" name="option_index" value="<?= (int) $optionIndex ?>">
                            <div class="fl-form-grid fl-layout-save-fields">
                                <label class="fl-span-2">نام نسخهٔ مبنا *<input name="name" maxlength="180" required value="<?= fl_e($project['title'] . ' · ' . $option['label']) ?>"></label>
                                <label class="fl-span-2">یادداشت تصمیم<textarea name="notes" rows="3" maxlength="2000" placeholder="چرا این گزینه برای بازبینی نگه داشته می‌شود؟"></textarea></label>
                            </div>
                            <div class="fl-form-actions"><button class="fl-button fl-button-ghost" type="submit"><i class="fa-solid fa-bookmark"></i> ذخیرهٔ نسخهٔ این گزینه</button></div>
                        </form><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <aside class="fl-note fl-layout-method"><i class="fa-solid fa-graduation-cap"></i><div><strong>روش ساخت و رتبه‌بندی</strong><p>ترتیب‌های جریان‌محور، رابطه‌محور و مساحت‌محور با جانمایی سازنده تولید می‌شوند. فاصلهٔ بار برابر مجموع جریان هفتگی هر زوج ضرب‌در فاصلهٔ منهتن مراکز بلوک‌هاست. <?= $layoutBoundaryVerified ? 'گزینهٔ قابل‌قبول باید هم در مستطیل قابل‌استفاده جا شود و هم تعارض X نداشته باشد؛ رتبه‌ها فقط بین گزینه‌های قابل‌قبول محاسبه می‌شوند.' : 'تا وقتی مرز سایت ثبت نشده، امکان‌پذیری مکانی گزینه‌ها و رتبهٔ نهایی آن‌ها تأیید نشده است.' ?> رتبه‌های برابر، سازش‌های غیرمغلوب را نشان می‌دهند.</p></div></aside>
            <?php if ($layoutOptions['warnings']): ?><div class="fl-layout-warnings"><h3>فرض‌ها و داده‌های ناقص برای تفسیر نتیجه</h3><ul><?php foreach ($layoutOptions['warnings'] as $warning): ?><li><?= fl_e($warning) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <?php else: ?>
            <div class="fl-empty"><i class="fa-solid fa-draw-polygon"></i><strong>هنوز فعالیتی برای چیدمان وجود ندارد</strong><span>ابتدا مسیر عملیات یا خدمات پشتیبان را تعریف کنید تا فعالیت‌ها در این گام شناسایی شوند.</span><a class="fl-button fl-button-primary" href="<?= fl_e(fl_url('project', 'show', ['id' => (int) $project['id'], 'step' => 'routes'])) ?>">رفتن به مسیر عملیات</a></div>
        <?php endif; ?>
        <section class="fl-card fl-saved-layouts" aria-labelledby="fl-saved-layouts-title">
            <div class="fl-card-head"><div><span class="fl-eyebrow">نسخه‌های ثبت‌شده</span><h2 id="fl-saved-layouts-title">سابقهٔ گزینه‌های قابل‌مقایسه</h2></div><span class="fl-readiness-count"><?= count($savedLayoutOptions) ?> نسخه</span></div>
            <p class="fl-section-intro">هر نسخه، هندسه، معیارهای محاسبه‌شده، مرز و موانع زمان ذخیره را نگه می‌دارد. تغییر داده‌های ورودی، نسخهٔ قبلی را بازنویسی نمی‌کند.</p>
            <?php if ($savedLayoutOptions): ?><div class="fl-layout-compare-tools"><p>برای مقایسه، دو نسخه با مبنای ورودی یکسان انتخاب کنید.</p><button class="fl-button fl-button-primary" id="fl-layout-compare-button-<?= (int) $project['id'] ?>" type="button" disabled>مقایسهٔ دو نسخه</button><span id="fl-layout-compare-status-<?= (int) $project['id'] ?>" role="status" aria-live="polite">۰ از ۲ نسخه انتخاب شده</span></div><div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>مقایسه</th><th>نام نسخه</th><th>روش / وضعیت مبنا</th><th>فاصلهٔ بار</th><th>همجواری A/E/I</th><th>تاریخ ذخیره</th><th>عملیات</th></tr></thead><tbody>
                <?php foreach ($savedLayoutOptions as $savedOption): $snapshot = is_array($savedOption['snapshot'] ?? null) ? $savedOption['snapshot'] : []; $savedMetrics = is_array($snapshot['option'] ?? null) ? $snapshot['option'] : []; $snapshotCurrent = isset($snapshot['input_fingerprint']) && hash_equals($currentLayoutFingerprint, (string) $snapshot['input_fingerprint']); $editingThisSnapshot = (int) ($oldLayoutRevision['source_id'] ?? 0) === (int) $savedOption['id']; $revisionDialogId = 'fl-layout-revision-' . (int) $savedOption['id']; ?>
                    <tr><td><label class="fl-layout-compare-choice"><input class="fl-layout-compare-input" type="checkbox" value="<?= (int) $savedOption['id'] ?>" data-name="<?= fl_e((string) $savedOption['name']) ?>" data-parent="<?= isset($snapshot['parent_option_id']) ? (int) $snapshot['parent_option_id'] : '' ?>" data-fingerprint="<?= fl_e((string) ($snapshot['input_fingerprint'] ?? '')) ?>" data-flow="<?= isset($savedMetrics['flow_distance']) ? fl_e(sprintf('%.8F', (float) $savedMetrics['flow_distance'])) : '' ?>" data-envelope="<?= isset($savedMetrics['envelope_area']) ? fl_e(sprintf('%.8F', (float) $savedMetrics['envelope_area'])) : '' ?>" data-a="<?= isset($savedMetrics['adjacent']['A']) ? (int) $savedMetrics['adjacent']['A'] : '' ?>" data-e="<?= isset($savedMetrics['adjacent']['E']) ? (int) $savedMetrics['adjacent']['E'] : '' ?>" data-i="<?= isset($savedMetrics['adjacent']['I']) ? (int) $savedMetrics['adjacent']['I'] : '' ?>" data-x="<?= isset($savedMetrics['x_violations']) ? (int) $savedMetrics['x_violations'] : '' ?>" <?= empty($snapshot['input_fingerprint']) ? 'disabled title="این نسخه اثر انگشت ورودی ندارد و قابل مقایسه نیست"' : '' ?>><span>انتخاب</span></label></td><td><strong><?= fl_e($savedOption['name']) ?></strong><?php if (!empty($savedOption['notes'])): ?><small><?= fl_e($savedOption['notes']) ?></small><?php endif; ?></td><td><?= fl_e($savedOption['option_label']) ?><small><?= $snapshotCurrent ? 'منطبق با ورودی‌های فعلی' : 'مبنای ورودی تغییر کرده؛ نسخهٔ تاریخی' ?></small></td><td><?= isset($savedMetrics['flow_distance']) ? fl_e(number_format((float) $savedMetrics['flow_distance'], 2)) . ' بار‌ـ‌متر/هفته' : '—' ?></td><td><?php if (isset($savedMetrics['adjacent']) && is_array($savedMetrics['adjacent'])): ?><?= (int) ($savedMetrics['adjacent']['A'] ?? 0) ?> / <?= (int) ($savedMetrics['adjacent']['E'] ?? 0) ?> / <?= (int) ($savedMetrics['adjacent']['I'] ?? 0) ?><?php else: ?>—<?php endif; ?></td><td><?= fl_e($savedOption['created_at']) ?></td><td><form method="post" action="<?= fl_e(fl_url('project', 'deleteLayoutOption', ['id' => (int) $savedOption['id']])) ?>" onsubmit="return confirm('این نسخهٔ ذخیره‌شده حذف شود؟');"><?= $csrfField ?><button class="fl-button fl-button-danger" type="submit">حذف</button></form></td></tr>
                    <?php if (!empty($savedMetrics['rectangles']) && is_array($savedMetrics['rectangles'])): ?><tr><td colspan="7"><details <?= $editingThisSnapshot ? 'open' : '' ?>><summary>مشاهدهٔ مختصات و ساخت بازنگری</summary><ul><?php foreach ($savedMetrics['rectangles'] as $savedArea => $savedRect): ?><li><?= fl_e($savedArea) ?>: x=<?= fl_e(number_format((float) ($savedRect['x'] ?? 0), 4)) ?>، y=<?= fl_e(number_format((float) ($savedRect['y'] ?? 0), 4)) ?>، <?= fl_e(number_format((float) ($savedRect['width'] ?? 0), 2)) ?> × <?= fl_e(number_format((float) ($savedRect['height'] ?? 0), 2)) ?> متر</li><?php endforeach; ?></ul>
                        <?php if (isset($snapshot['parent_option_id'])): ?><p class="fl-inline-note">بازنگری از نسخهٔ #<?= (int) $snapshot['parent_option_id'] ?> · <?= fl_e((string) ($snapshot['revision_note'] ?? '')) ?></p><?php endif; ?>
                        <?php if ($snapshotCurrent): ?><button class="fl-button fl-button-ghost fl-layout-revision-open" type="button" aria-haspopup="dialog" aria-controls="<?= fl_e($revisionDialogId) ?>" onclick="document.getElementById('<?= fl_e($revisionDialogId) ?>').showModal()">بازنگری این چیدمان</button><dialog class="fl-layout-revision-dialog" id="<?= fl_e($revisionDialogId) ?>" aria-labelledby="<?= fl_e($revisionDialogId) ?>-title"><div class="fl-layout-revision-card"><div class="fl-layout-revision-head"><div><span class="fl-eyebrow">نسخهٔ تازه</span><h3 id="<?= fl_e($revisionDialogId) ?>-title">بازنگری مختصات چیدمان</h3></div><button class="fl-button fl-button-ghost" type="button" onclick="document.getElementById('<?= fl_e($revisionDialogId) ?>').close()" aria-label="بستن پنجره">بستن</button></div><form class="fl-form fl-layout-revision-form" method="post" action="<?= fl_e(fl_url('project', 'createLayoutRevision', ['id' => (int) $project['id']])) ?>">
                            <?= $csrfField ?><input type="hidden" name="source_id" value="<?= (int) $savedOption['id'] ?>">
                            <div class="fl-form-grid"><label class="fl-span-2">نام نسخهٔ تازه *<input name="name" maxlength="180" required value="<?= fl_e($editingThisSnapshot ? ($oldLayoutRevision['name'] ?? $savedOption['name'] . ' · بازنگری') : $savedOption['name'] . ' · بازنگری') ?>"></label></div>
                            <div class="fl-layout-edit-list">
                                <?php $revisionIndex = 0; foreach ($savedMetrics['rectangles'] as $savedArea => $savedRect): ?>
                                    <div class="fl-layout-edit-row"><strong><?= fl_e($savedArea) ?><small><?= fl_e(number_format((float) ($savedRect['area_m2'] ?? 0), 2)) ?> مترمربع · ابعاد بلوک ثابت</small></strong><input type="hidden" name="area_names[]" value="<?= fl_e($savedArea) ?>"><label>X (متر)<input type="number" name="x_m[]" min="0" max="100000" step="0.00000001" required value="<?= fl_e($editingThisSnapshot && is_scalar($oldLayoutRevision['x_m'][$revisionIndex] ?? null) ? $oldLayoutRevision['x_m'][$revisionIndex] : number_format((float) ($savedRect['x'] ?? 0), 8, '.', '')) ?>"></label><label>Y (متر)<input type="number" name="y_m[]" min="0" max="100000" step="0.00000001" required value="<?= fl_e($editingThisSnapshot && is_scalar($oldLayoutRevision['y_m'][$revisionIndex] ?? null) ? $oldLayoutRevision['y_m'][$revisionIndex] : number_format((float) ($savedRect['y'] ?? 0), 8, '.', '')) ?>"></label></div>
                                    <?php $revisionIndex++; endforeach; ?>
                            </div>
                            <label class="fl-layout-revision-note">دلیل بازنگری *<textarea name="revision_note" rows="2" maxlength="2000" required placeholder="تغییر مختصات چه بهبودی ایجاد می‌کند؟"><?= fl_e($editingThisSnapshot ? ($oldLayoutRevision['revision_note'] ?? '') : '') ?></textarea></label>
                            <p class="fl-section-intro">ذخیره، نسخهٔ تازه می‌سازد. ابعاد مربع هر فعالیت ثابت می‌ماند و سرور تداخل بلوک‌ها، مرز سایت، موانع و روابط X را دوباره کنترل می‌کند.</p>
                            <div class="fl-form-actions"><button class="fl-button fl-button-primary" type="submit"><i class="fa-solid fa-code-branch"></i> ذخیره به‌عنوان نسخهٔ تازه</button></div>
                        </form></div></dialog><?php if ($editingThisSnapshot): ?><script>document.getElementById('<?= fl_e($revisionDialogId) ?>').showModal();</script><?php endif; ?><?php else: ?><p class="fl-inline-note">ورودی‌های پروژه تغییر کرده‌اند؛ این نسخه فقط سابقه است. از گزینه‌های تولیدشدهٔ فعلی یک نسخهٔ تازه بسازید.</p><?php endif; ?>
                    </details></td></tr><?php endif; ?>
                <?php endforeach; ?>
            </tbody></table></div><section class="fl-layout-compare-result" id="fl-layout-compare-result-<?= (int) $project['id'] ?>" aria-live="polite" hidden></section><script>
                (() => {
                    const projectId = <?= (int) $project['id'] ?>;
                    const root = document.querySelector('.fl-saved-layouts');
                    const choices = [...root.querySelectorAll('.fl-layout-compare-input')];
                    const button = document.getElementById(`fl-layout-compare-button-${projectId}`);
                    const status = document.getElementById(`fl-layout-compare-status-${projectId}`);
                    const result = document.getElementById(`fl-layout-compare-result-${projectId}`);
                    const selected = () => choices.filter((choice) => choice.checked);
                    const sync = () => {
                        const picked = selected();
                        const sameBaseline = picked.length === 2 && picked[0].dataset.fingerprint === picked[1].dataset.fingerprint;
                        button.disabled = picked.length !== 2 || !sameBaseline;
                        status.textContent = picked.length === 2 && !sameBaseline
                            ? 'این دو نسخه مبنای ورودی متفاوت دارند؛ دو نسخه با مبنای یکسان انتخاب کنید.'
                            : `${picked.length} از ۲ نسخه انتخاب شده`;
                        if (!sameBaseline) result.hidden = true;
                    };
                    choices.forEach((choice) => choice.addEventListener('change', () => {
                        if (choice.checked && selected().length > 2) {
                            choice.checked = false;
                            sync();
                            status.textContent = 'برای هر مقایسه فقط دو نسخه انتخاب کنید.';
                            return;
                        }
                        sync();
                    }));
                    button.addEventListener('click', () => {
                        const [first, second] = selected();
                        if (!first || !second || first.dataset.fingerprint !== second.dataset.fingerprint) return;
                        const metrics = [
                            ['flow', 'فاصلهٔ بار هفتگی', 'بار‌ـ‌متر/هفته', true],
                            ['envelope', 'مساحت قاب مستطیلی', 'مترمربع', true],
                            ['a', 'همجواری A', 'رابطه', false],
                            ['e', 'همجواری E', 'رابطه', false],
                            ['i', 'همجواری I', 'رابطه', false],
                            ['x', 'تعارض X', 'رابطه', true],
                        ];
                        const number = new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 2 });
                        const table = document.createElement('table');
                        table.className = 'fl-table';
                        const head = document.createElement('thead');
                        const headRow = document.createElement('tr');
                        ['معیار', first.dataset.name, second.dataset.name, 'اختلاف نسخهٔ دوم منهای اول', 'برداشت برای این معیار'].forEach((label) => {
                            const cell = document.createElement('th'); cell.textContent = label; headRow.append(cell);
                        });
                        head.append(headRow); table.append(head);
                        const body = document.createElement('tbody');
                        metrics.forEach(([key, label, unit, lowerIsBetter]) => {
                            const a = Number(first.dataset[key]); const b = Number(second.dataset[key]);
                            if (first.dataset[key] === '' || second.dataset[key] === '' || !Number.isFinite(a) || !Number.isFinite(b)) return;
                            const delta = b - a;
                            const favored = Math.abs(delta) < 1e-8 ? 'برابر' : ((lowerIsBetter ? delta < 0 : delta > 0) ? 'نسخهٔ دوم' : 'نسخهٔ اول');
                            const row = document.createElement('tr');
                            [label, `${number.format(a)} ${unit}`, `${number.format(b)} ${unit}`, `${delta > 0 ? '+' : ''}${number.format(delta)} ${unit}`, favored].forEach((value) => {
                                const cell = document.createElement('td'); cell.textContent = value; row.append(cell);
                            });
                            body.append(row);
                        });
                        table.append(body);
                        const heading = document.createElement('h3'); heading.textContent = `مقایسه: ${first.dataset.name}${first.dataset.parent ? ` (بازنگری از #${first.dataset.parent})` : ''} ↔ ${second.dataset.name}${second.dataset.parent ? ` (بازنگری از #${second.dataset.parent})` : ''}`;
                        const note = document.createElement('p'); note.className = 'fl-inline-note';
                        note.textContent = 'برداشت هر ردیف فقط همان معیار را می‌سنجد؛ شاخص‌ها با هم جمع یا وزن‌دهی نشده‌اند و یک برندهٔ کلی تعیین نمی‌شود.';
                        const wrap = document.createElement('div'); wrap.className = 'fl-table-wrap'; wrap.append(table);
                        result.replaceChildren(heading, note, wrap); result.hidden = false;
                    });
                    sync();
                })();
            </script><?php else: ?><div class="fl-empty"><strong>هنوز نسخه‌ای ذخیره نشده است</strong><span>از میان گزینه‌های دارای مرز و بدون تعارض X، موردی را برای مقایسه و بازبینی ثبت کنید.</span></div><?php endif; ?>
        </section>
    </section>
    <?php if ($reportMode): ?>
        <?php $reportStatus = ['draft' => 'پیش‌نویس', 'active' => 'در حال انجام', 'completed' => 'تکمیل‌شده', 'archived' => 'بایگانی‌شده'][$project['status'] ?? ''] ?? 'نامشخص'; ?>
        <section class="fl-analysis-report" aria-labelledby="fl-analysis-report-title">
            <header class="fl-analysis-report-head"><div><span class="fl-eyebrow">Factory Layout Analyzer · گزارش بازبینی</span><h1 id="fl-analysis-report-title"><?= fl_e($project['title']) ?></h1><p><?= fl_e($project['project_code'] ?: 'بدون کد') ?> · <?= fl_e($project['facility_name'] ?: 'نام کارخانه ثبت نشده') ?> · وضعیت: <?= fl_e($reportStatus) ?></p><small>تهیه‌شده در <?= fl_e((new \DateTimeImmutable('now', new \DateTimeZone('Asia/Tehran')))->format('Y-m-d H:i')) ?> به وقت تهران · اثر انگشت ورودی: <code><?= fl_e($currentLayoutFingerprint) ?></code></small></div><div class="fl-analysis-report-actions"><button class="fl-button fl-button-primary" type="button" onclick="window.print()"><i class="fa-solid fa-print"></i> چاپ / ذخیره PDF</button><a class="fl-button fl-button-ghost" href="<?= fl_e(fl_url('project', 'show', ['id' => (int) $project['id'], 'step' => 'layouts'])) ?>">بازگشت به گزینه‌ها</a></div></header>
            <p class="fl-analysis-report-caveat">این گزارش برای آموزش و بازبینی مقدماتی چیدمان بلوکی است. خروجی، نقشهٔ اجرایی یا تأیید ایمنی و انطباق قانونی نیست.</p>
            <section class="fl-report-section"><h2>۱. مبنای تصمیم و دامنه</h2><dl class="fl-report-facts">
                <div><dt>محل / صنعت</dt><dd><?= fl_e(trim((string) ($project['site_location'] ?? '') . ' · ' . (string) ($project['industry'] ?? ''), ' ·')) ?: 'ثبت نشده' ?></dd></div>
                <div><dt>نوع سناریو</dt><dd><?= fl_e($slpReadiness['planningCaseLabel'] ?? 'تعیین نشده') ?></dd></div>
                <div><dt>افق برنامه‌ریزی</dt><dd><?= (int) ($project['planning_horizon_years'] ?? 0) ?> سال</dd></div>
                <div><dt>هدف تصمیم</dt><dd><?= fl_e($project['decision_objective'] ?? 'ثبت نشده') ?></dd></div>
                <div><dt>دامنهٔ مطالعه</dt><dd><?= nl2br(fl_e($project['scope_description'] ?? 'ثبت نشده')) ?></dd></div>
                <div><dt>منابع مبنا</dt><dd><?= nl2br(fl_e($project['baseline_sources'] ?? 'ثبت نشده')) ?></dd></div>
                <div><dt>تقویم کاری</dt><dd><?= fl_e($periodLabel ?? 'نامشخص') ?> · <?= (int) ($project['shifts_per_day'] ?? 0) ?> شیفت در روز · <?= fl_e((string) ($project['hours_per_shift'] ?? '—')) ?> ساعت در شیفت · <?= (int) ($project['working_days_per_week'] ?? 0) ?> روز در هفته</dd></div>
            </dl></section>
            <section class="fl-report-section"><h2>۲. محصولات و مقدار تولید (P–Q)</h2><div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>کد</th><th>محصول / خانواده</th><th>مقدار تولید</th><th>یادداشت</th></tr></thead><tbody>
                <?php if (!$products): ?><tr><td colspan="4">داده‌ای ثبت نشده است.</td></tr><?php else: foreach ($products as $product): ?><tr><td><?= fl_e($product['product_code'] ?: '—') ?></td><td><?= fl_e($product['name']) ?></td><td><?= fl_e((string) $product['production_quantity']) ?> <?= fl_e($product['production_unit']) ?></td><td><?= fl_e($product['notes'] ?: '—') ?></td></tr><?php endforeach; endif; ?>
            </tbody></table></div></section>
            <section class="fl-report-section"><h2>۳. مسیر عملیات (R)</h2><div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>محصول</th><th>ترتیب</th><th>بخش / فعالیت</th><th>نوع</th><th>شرح و یادداشت</th></tr></thead><tbody>
                <?php if (!$routeStepsByProduct): ?><tr><td colspan="5">مسیر عملیاتی ثبت نشده است.</td></tr><?php else: foreach ($routeStepsByProduct as $productSteps): foreach ($productSteps as $routeStep): ?><tr><td><?= fl_e($routeStep['product_name']) ?></td><td><?= (int) $routeStep['step_no'] ?></td><td><?= fl_e($routeStep['area_name']) ?></td><td><?= fl_e($routeStep['activity_type']) ?></td><td><?= fl_e(trim((string) ($routeStep['description'] ?? '') . ' · ' . (string) ($routeStep['notes'] ?? ''), ' ·') ?: '—') ?></td></tr><?php endforeach; endforeach; endif; ?>
            </tbody></table></div></section>
            <section class="fl-report-section"><h2>۴. خدمات پشتیبان و نیاز فضا (S)</h2><h3>فضای بخش‌های تولیدی</h3><div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>بخش</th><th>مساحت خالص</th><th>مبنای برآورد</th><th>یادداشت</th></tr></thead><tbody>
                <?php if (!$productionAreas): ?><tr><td colspan="4">بخش تولیدی ثبت نشده است.</td></tr><?php else: foreach ($productionAreas as $areaName): $spaceRequirement = $productionSpacesByArea[$areaName] ?? null; ?><tr><td><?= fl_e($areaName) ?></td><td><?= $spaceRequirement ? fl_e((string) $spaceRequirement['area_m2']) . ' مترمربع' : 'برآورد نشده' ?></td><td><?= fl_e($spaceRequirement['area_basis'] ?? '—') ?></td><td><?= fl_e($spaceRequirement['notes'] ?? '—') ?></td></tr><?php endforeach; endif; ?>
            </tbody></table></div><h3>خدمات پشتیبان</h3><div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>خدمت</th><th>دسته</th><th>سطح نیاز</th><th>مساحت / مبنا</th><th>یادداشت</th></tr></thead><tbody>
                <?php if (!$supportServices): ?><tr><td colspan="5">خدمت پشتیبانی ثبت نشده است.</td></tr><?php else: foreach ($supportServices as $service): ?><tr><td><?= fl_e($service['name']) ?></td><td><?= fl_e($service['category']) ?></td><td><?= fl_e($service['requirement_level']) ?></td><td><?= $service['area_m2'] !== null ? fl_e((string) $service['area_m2']) . ' مترمربع · ' . fl_e((string) ($service['area_basis'] ?? '')) : 'برآورد نشده' ?></td><td><?= fl_e($service['notes'] ?: '—') ?></td></tr><?php endforeach; endif; ?>
            </tbody></table></div></section>
            <section class="fl-report-section"><h2>۵. جریان مواد (From–To)</h2><p>مقدار جریان به‌عنوان «تعداد جابه‌جایی بار» ثبت می‌شود؛ وزن یا حجم مواد نیست.</p><div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>مبدأ</th><th>مقصد</th><th>تعداد بار</th><th>دوره</th><th>منبع / شاهد</th></tr></thead><tbody>
                <?php if (!$materialFlows): ?><tr><td colspan="5">جریان مواد ثبت نشده است.</td></tr><?php else: foreach ($materialFlows as $flow): ?><tr><td><?= fl_e($flow['from_area']) ?></td><td><?= fl_e($flow['to_area']) ?></td><td><?= fl_e((string) $flow['load_moves']) ?></td><td><?= fl_e($flowPeriods[$flow['flow_period']] ?? $flow['flow_period']) ?></td><td><?= fl_e($flow['evidence'] ?: 'ثبت نشده') ?></td></tr><?php endforeach; endif; ?>
            </tbody></table></div></section>
            <section class="fl-report-section"><h2>۶. روابط فعالیت‌ها (REL)</h2><div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>بخش اول</th><th>کد</th><th>بخش دوم</th><th>دلیل ثبت‌شده</th></tr></thead><tbody>
                <?php if (!$activityRelationships): ?><tr><td colspan="4">رابطه‌ای ثبت نشده است.</td></tr><?php else: foreach ($activityRelationships as $relationship): ?><tr><td><?= fl_e($relationship['area_a']) ?></td><td><?= fl_e($relationship['closeness_code']) ?></td><td><?= fl_e($relationship['area_b']) ?></td><td><?= fl_e($relationship['reason']) ?></td></tr><?php endforeach; endif; ?>
            </tbody></table></div><p>کدهای A/E/I/O/U/X روابط کیفی‌اند؛ در رتبه‌بندی به وزن عددی دلخواه تبدیل نشده‌اند. X در این نسخه به‌صورت شرط عدم مجاورت مستقیم سنجیده می‌شود.</p></section>
            <section class="fl-report-section"><h2>۷. محدودهٔ سایت، موانع و دسترسی</h2><?php if ($siteBoundary): ?><p>مستطیل قابل‌استفاده: <?= fl_e((string) $siteBoundary['usable_length_m']) ?> × <?= fl_e((string) $siteBoundary['usable_width_m']) ?> متر · منبع برداشت: <?= fl_e($siteBoundary['evidence'] ?: 'ثبت نشده') ?> · <?= fl_e($siteBoundary['notes'] ?: 'بدون یادداشت') ?></p><?php else: ?><p>مرز قابل‌استفادهٔ سایت ثبت نشده است؛ امکان‌پذیری مکانی گزینه‌ها تأیید نمی‌شود.</p><?php endif; ?><div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>ناحیه</th><th>نوع</th><th>مختصات X,Y</th><th>طول × عرض</th><th>عرض آزاد هدف</th><th>منبع / شاهد</th><th>یادداشت</th></tr></thead><tbody>
                <?php if (!$siteObstacles): ?><tr><td colspan="7">ناحیه‌ای ثبت نشده است؛ نبود مانع یا دسترسی از این گزارش نتیجه‌گیری نمی‌شود.</td></tr><?php else: foreach ($siteObstacles as $obstacle): $zoneLabels = ['obstacle' => 'مانع ثابت', 'aisle' => 'راهرو', 'entrance' => 'ورودی', 'exit' => 'خروجی']; ?><tr><td><?= fl_e($obstacle['name']) ?></td><td><?= fl_e($zoneLabels[$obstacle['zone_type'] ?? 'obstacle'] ?? 'مانع ثابت') ?></td><td><?= fl_e((string) $obstacle['x_m']) ?>، <?= fl_e((string) $obstacle['y_m']) ?> متر</td><td><?= fl_e((string) $obstacle['length_m']) ?> × <?= fl_e((string) $obstacle['width_m']) ?> متر</td><td><?= !empty($obstacle['required_clear_width_m']) ? fl_e((string) $obstacle['required_clear_width_m']) . ' متر' : '—' ?></td><td><?= fl_e($obstacle['evidence'] ?: 'ثبت نشده') ?></td><td><?= fl_e($obstacle['notes'] ?: '—') ?></td></tr><?php endforeach; endif; ?>
            </tbody></table></div></section>
            <section class="fl-report-section"><h2>۸. روش محاسبه و نتایج گزینه‌سازی</h2><ul class="fl-report-formulas"><li><strong>تبدیل جریان به هفته:</strong> روزانه × روز کاری هفته؛ هفتگی بدون تبدیل؛ ماهانه × ۱۲ ÷ ۵۲؛ سالانه ÷ ۵۲.</li><li><strong>بار–فاصله:</strong> مجموع جریان هفتگی هر جفت × فاصلهٔ منهتن بین مراکز بلوک‌ها؛ فاصلهٔ مسیر واقعی راهرو محاسبه نمی‌شود.</li><li><strong>قاب هندسی:</strong> پهنای پوش مستطیلی × ارتفاع آن؛ هر بخش به شکل مربع با مساحت خالص ثبت‌شده نمایش داده می‌شود.</li><li><strong>همجواری:</strong> تعداد جفت‌های A/E/I که لبهٔ بلوک‌هایشان مشترک است؛ تعارض X تعداد جفت‌های X مجاور را می‌شمارد.</li></ul>
                <div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>گزینه</th><th>کنترل مرز، هم‌پوشانی و مانع</th><th>اتصال دسترسی</th><th>جبههٔ پارتو</th><th>بار–فاصله</th><th>مساحت قاب</th><th>همجواری A/E/I</th><th>تعارض X</th></tr></thead><tbody>
                    <?php if (empty($layoutOptions['options'])): ?><tr><td colspan="8">گزینهٔ قابل‌گزارش تولید نشده است. ورودی‌های ناقص یا نامعتبر را بررسی کنید.</td></tr><?php else: foreach ($layoutOptions['options'] as $option): $reportAccess = is_array($option['access'] ?? null) ? $option['access'] : []; ?><tr><td><?= fl_e($option['label']) ?></td><td><?= $layoutBoundaryVerified && !empty($option['boundary_fit']) ? 'مرز: جا می‌شود' : 'مرز: تأیید نشده' ?> · بدون هم‌پوشانی · <?= $registeredObstacleCount > 0 ? 'نواحی ثبت‌شده: بدون تداخل' : 'ناحیه ثبت نشده' ?></td><td><?= !empty($reportAccess['all_areas_accessible']) ? 'متصل و دسترس‌پذیر' : (!empty($reportAccess['configured']) ? 'ناقص: ' . implode('، ', (array) ($reportAccess['inaccessible_areas'] ?? [])) : 'شبکه ثبت نشده') ?></td><td><?= $option['pareto_rank'] !== null ? (int) $option['pareto_rank'] : '—' ?></td><td><?= fl_e(number_format((float) $option['flow_distance'], 2)) ?> بار‌ـ‌متر/هفته</td><td><?= fl_e(number_format((float) $option['envelope_area'], 2)) ?> مترمربع</td><td><?= (int) $option['adjacent']['A'] ?> / <?= (int) $option['adjacent']['E'] ?> / <?= (int) $option['adjacent']['I'] ?></td><td><?= (int) $option['x_violations'] ?></td></tr><?php endforeach; endif; ?>
                </tbody></table></div></section>
            <section class="fl-report-section"><h2>۹. هشدارها و محدودیت‌های تفسیر</h2><?php if (!empty($layoutOptions['warnings'])): ?><ul><?php foreach ($layoutOptions['warnings'] as $warning): ?><li><?= fl_e($warning) ?></li><?php endforeach; ?></ul><?php else: ?><p>هشدار داده‌ای اضافه‌ای از گزینه‌ساز گزارش نشده است.</p><?php endif; ?><p>راهروها و دسترسی‌ها فقط به شکل مستطیل‌های هم‌راستا با اضلاع سایت سنجیده می‌شوند؛ اتصال شبکه و تماس لبه‌ای بلوک‌ها کنترل می‌شود. گردش وسیله، ظرفیت جریان راهرو، هندسهٔ نامنظم، ستون و محدودیت سازه‌ای، خروج اضطراری مطابق کد و تأیید ایمنی یا ضوابط قانونی در این نسخه محاسبه نمی‌شود. عرض آزاد موردنیاز را طراح پروژه تعیین کند و نقشه را پیش از تصمیم اجرایی با طراح و مسئول ایمنی محل بازبینی کنید.</p></section>
            <section class="fl-report-section"><h2>نسخه‌های ذخیره‌شده و ردگیری بازنگری</h2><?php if ($savedLayoutOptions): ?><div class="fl-table-wrap"><table class="fl-table"><thead><tr><th>نسخه / روش و وضعیت مبنا</th><th>بار–فاصله</th><th>مساحت قاب</th><th>همجواری A/E/I</th><th>تعارض X</th><th>تاریخ ذخیره</th><th>والد / یادداشت بازنگری</th></tr></thead><tbody>
                <?php foreach ($savedLayoutOptions as $savedReportOption): $savedReportSnapshot = is_array($savedReportOption['snapshot'] ?? null) ? $savedReportOption['snapshot'] : []; $savedReportMetrics = is_array($savedReportSnapshot['option'] ?? null) ? $savedReportSnapshot['option'] : []; $savedReportFingerprint = (string) ($savedReportSnapshot['input_fingerprint'] ?? ''); $savedReportUsesCurrentInputs = $savedReportFingerprint !== '' && $currentLayoutFingerprint !== '' && hash_equals($currentLayoutFingerprint, $savedReportFingerprint); $savedReportBaselineLabel = $savedReportFingerprint === '' ? 'اثر انگشت مبنا موجود نیست' : ($currentLayoutFingerprint === '' ? 'انطباق با مبنای فعلی قابل‌سنجش نیست' : ($savedReportUsesCurrentInputs ? 'منطبق با ورودی‌های فعلی' : 'نسخهٔ تاریخی؛ ورودی‌ها تغییر کرده‌اند')); ?>
                    <tr><td><strong><?= fl_e($savedReportOption['name']) ?></strong><small><?= fl_e($savedReportOption['option_label']) ?> · <?= fl_e($savedReportBaselineLabel) ?></small></td><td><?= isset($savedReportMetrics['flow_distance']) ? fl_e(number_format((float) $savedReportMetrics['flow_distance'], 2)) . ' بار‌ـ‌متر/هفته' : '—' ?></td><td><?= isset($savedReportMetrics['envelope_area']) ? fl_e(number_format((float) $savedReportMetrics['envelope_area'], 2)) . ' مترمربع' : '—' ?></td><td><?php if (isset($savedReportMetrics['adjacent']) && is_array($savedReportMetrics['adjacent'])): ?><?= (int) ($savedReportMetrics['adjacent']['A'] ?? 0) ?> / <?= (int) ($savedReportMetrics['adjacent']['E'] ?? 0) ?> / <?= (int) ($savedReportMetrics['adjacent']['I'] ?? 0) ?><?php else: ?>—<?php endif; ?></td><td><?= isset($savedReportMetrics['x_violations']) ? (int) $savedReportMetrics['x_violations'] : '—' ?></td><td><?= fl_e($savedReportOption['created_at']) ?></td><td><?= isset($savedReportSnapshot['parent_option_id']) ? 'بازنگری از #' . (int) $savedReportSnapshot['parent_option_id'] : 'نسخهٔ مبنا' ?> · <?= fl_e($savedReportSnapshot['revision_note'] ?? $savedReportOption['notes'] ?? '—') ?></td></tr>
                <?php endforeach; ?>
                </tbody></table></div><p>نسخه‌ها با اثر انگشت ورودی یکسان قابل مقایسه‌اند. شاخص‌ها جداگانه نمایش داده می‌شوند و با هم ادغام یا وزن‌دهی نشده‌اند.</p>
                <div class="fl-report-compare-controls"><label>نسخهٔ اول<select class="fl-report-compare-select" id="fl-report-compare-a-<?= (int) $project['id'] ?>"><option value="">انتخاب نسخه</option><?php foreach ($savedLayoutOptions as $savedCompareOption): $savedCompareSnapshot = is_array($savedCompareOption['snapshot'] ?? null) ? $savedCompareOption['snapshot'] : []; $savedCompareMetrics = is_array($savedCompareSnapshot['option'] ?? null) ? $savedCompareSnapshot['option'] : []; $savedCompareAdjacent = is_array($savedCompareMetrics['adjacent'] ?? null) ? $savedCompareMetrics['adjacent'] : []; ?><option value="<?= (int) $savedCompareOption['id'] ?>" data-name="<?= fl_e($savedCompareOption['name']) ?>" data-fingerprint="<?= fl_e((string) ($savedCompareSnapshot['input_fingerprint'] ?? '')) ?>" data-flow="<?= isset($savedCompareMetrics['flow_distance']) ? fl_e(sprintf('%.8F', (float) $savedCompareMetrics['flow_distance'])) : '' ?>" data-envelope="<?= isset($savedCompareMetrics['envelope_area']) ? fl_e(sprintf('%.8F', (float) $savedCompareMetrics['envelope_area'])) : '' ?>" data-a="<?= isset($savedCompareAdjacent['A']) ? (int) $savedCompareAdjacent['A'] : '' ?>" data-e="<?= isset($savedCompareAdjacent['E']) ? (int) $savedCompareAdjacent['E'] : '' ?>" data-i="<?= isset($savedCompareAdjacent['I']) ? (int) $savedCompareAdjacent['I'] : '' ?>" data-x="<?= isset($savedCompareMetrics['x_violations']) ? (int) $savedCompareMetrics['x_violations'] : '' ?>"><?= fl_e($savedCompareOption['name']) ?></option><?php endforeach; ?></select></label>
                    <label>نسخهٔ دوم<select class="fl-report-compare-select" id="fl-report-compare-b-<?= (int) $project['id'] ?>"><option value="">انتخاب نسخه</option><?php foreach ($savedLayoutOptions as $savedCompareOption): $savedCompareSnapshot = is_array($savedCompareOption['snapshot'] ?? null) ? $savedCompareOption['snapshot'] : []; $savedCompareMetrics = is_array($savedCompareSnapshot['option'] ?? null) ? $savedCompareSnapshot['option'] : []; $savedCompareAdjacent = is_array($savedCompareMetrics['adjacent'] ?? null) ? $savedCompareMetrics['adjacent'] : []; ?><option value="<?= (int) $savedCompareOption['id'] ?>" data-name="<?= fl_e($savedCompareOption['name']) ?>" data-fingerprint="<?= fl_e((string) ($savedCompareSnapshot['input_fingerprint'] ?? '')) ?>" data-flow="<?= isset($savedCompareMetrics['flow_distance']) ? fl_e(sprintf('%.8F', (float) $savedCompareMetrics['flow_distance'])) : '' ?>" data-envelope="<?= isset($savedCompareMetrics['envelope_area']) ? fl_e(sprintf('%.8F', (float) $savedCompareMetrics['envelope_area'])) : '' ?>" data-a="<?= isset($savedCompareAdjacent['A']) ? (int) $savedCompareAdjacent['A'] : '' ?>" data-e="<?= isset($savedCompareAdjacent['E']) ? (int) $savedCompareAdjacent['E'] : '' ?>" data-i="<?= isset($savedCompareAdjacent['I']) ? (int) $savedCompareAdjacent['I'] : '' ?>" data-x="<?= isset($savedCompareMetrics['x_violations']) ? (int) $savedCompareMetrics['x_violations'] : '' ?>"><?= fl_e($savedCompareOption['name']) ?></option><?php endforeach; ?></select></label>
                    <button class="fl-button fl-button-primary" id="fl-report-compare-button-<?= (int) $project['id'] ?>" type="button" disabled>نمایش اختلاف معیارها</button><span id="fl-report-compare-status-<?= (int) $project['id'] ?>" role="status" aria-live="polite">دو نسخه با مبنای ورودی یکسان انتخاب کنید.</span></div>
                <section class="fl-report-section fl-report-compare-result" id="fl-report-compare-result-<?= (int) $project['id'] ?>" aria-live="polite" hidden></section>
                <script>(() => { const first = document.getElementById('fl-report-compare-a-<?= (int) $project['id'] ?>'); const second = document.getElementById('fl-report-compare-b-<?= (int) $project['id'] ?>'); const button = document.getElementById('fl-report-compare-button-<?= (int) $project['id'] ?>'); const status = document.getElementById('fl-report-compare-status-<?= (int) $project['id'] ?>'); const result = document.getElementById('fl-report-compare-result-<?= (int) $project['id'] ?>'); const sync = () => { const a = first.selectedOptions[0]; const b = second.selectedOptions[0]; const valid = a && b && a.value && b.value && a.value !== b.value && a.dataset.fingerprint && a.dataset.fingerprint === b.dataset.fingerprint; button.disabled = !valid; result.hidden = true; status.textContent = !a?.value || !b?.value ? 'دو نسخه با مبنای ورودی یکسان انتخاب کنید.' : (a.value === b.value ? 'برای مقایسه، دو نسخهٔ متفاوت انتخاب کنید.' : (a.dataset.fingerprint && a.dataset.fingerprint === b.dataset.fingerprint ? 'مبنای دو نسخه یکسان است؛ آمادهٔ مقایسه.' : 'مبنای ورودی این دو نسخه متفاوت یا نامشخص است.')); }; first.addEventListener('change', sync); second.addEventListener('change', sync); button.addEventListener('click', () => { const a = first.selectedOptions[0]; const b = second.selectedOptions[0]; if (!a || !b || !a.dataset.fingerprint || a.dataset.fingerprint !== b.dataset.fingerprint) return; const rows = [['flow', 'بار–فاصلهٔ هفتگی', 'بار‌ـ‌متر/هفته', true], ['envelope', 'مساحت قاب', 'مترمربع', true], ['a', 'همجواری A', 'رابطه', false], ['e', 'همجواری E', 'رابطه', false], ['i', 'همجواری I', 'رابطه', false], ['x', 'تعارض X', 'رابطه', true]]; const table = document.createElement('table'); table.className = 'fl-table'; const head = document.createElement('thead'); const headRow = document.createElement('tr'); ['معیار', a.dataset.name, b.dataset.name, 'اختلاف نسخهٔ دوم منهای اول', 'مقایسهٔ همان معیار'].forEach((label) => { const cell = document.createElement('th'); cell.textContent = label; headRow.append(cell); }); head.append(headRow); table.append(head); const body = document.createElement('tbody'); const number = new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 2 }); rows.forEach(([key, label, unit, lowerIsBetter]) => { if (a.dataset[key] === '' || b.dataset[key] === '') return; const av = Number(a.dataset[key]); const bv = Number(b.dataset[key]); if (!Number.isFinite(av) || !Number.isFinite(bv)) return; const delta = bv - av; const favored = Math.abs(delta) < 1e-8 ? 'برابر' : ((lowerIsBetter ? delta < 0 : delta > 0) ? 'نسخهٔ دوم' : 'نسخهٔ اول'); const tr = document.createElement('tr'); [label, `${number.format(av)} ${unit}`, `${number.format(bv)} ${unit}`, `${delta > 0 ? '+' : ''}${number.format(delta)} ${unit}`, favored].forEach((value) => { const cell = document.createElement('td'); cell.textContent = value; tr.append(cell); }); body.append(tr); }); table.append(body); const heading = document.createElement('h3'); heading.textContent = `مقایسهٔ معیارها: ${a.dataset.name} ↔ ${b.dataset.name}`; const note = document.createElement('p'); note.textContent = 'هر معیار جداگانه سنجیده می‌شود؛ اختلاف‌ها با هم جمع یا وزن‌دهی نشده‌اند و برندهٔ کلی تعیین نمی‌شود.'; const wrap = document.createElement('div'); wrap.className = 'fl-table-wrap'; wrap.append(table); result.replaceChildren(heading, note, wrap); result.hidden = false; }); sync(); })();</script>
                <?php else: ?><p>هنوز نسخهٔ چیدمانی برای این پروژه ذخیره نشده است.</p><?php endif; ?></section>
        </section><script>document.body.classList.add('fl-layout-report-mode');</script>
    <?php endif; ?>
    <?php endif; ?>
    <?php if ($activeStep === 'overview'): ?>
    <aside class="fl-note"><i class="fa-solid fa-graduation-cap"></i><div><strong>نکتهٔ آموزشی SLP</strong><p>P محصول یا خانوادهٔ محصول و Q مقدار تولید است. واحد هر مقدار باید روشن باشد؛ برای تبدیل واحد یا مقایسهٔ محصولات ناهمگون، ضرایب و قواعد تبدیل را در مرحلهٔ جریان مواد تعریف می‌کنیم.</p><a class="fl-button fl-button-ghost" href="<?= fl_e(fl_url('learn', 'show', ['lesson' => 'slp-overview'])) ?>">مرور درس مبانی SLP</a></div></aside>
    <?php endif; ?>
    <?php if ($activeStep !== 'overview'): ?>
    <nav class="fl-workflow-controls" aria-label="ادامهٔ مراحل طراحی چیدمان">
        <?php if ($previousStep !== null): ?><a class="fl-button fl-button-ghost" href="<?= fl_e(fl_url('project', 'show', ['id' => (int) $project['id'], 'step' => $previousStep])) ?>"><i class="fa-solid fa-arrow-right"></i> گام قبل: <?= fl_e($workflowLabels[$previousStep]['title']) ?></a><?php else: ?><span></span><?php endif; ?>
        <?php if ($nextStep !== null): ?><a class="fl-button fl-button-primary" href="<?= fl_e(fl_url('project', 'show', ['id' => (int) $project['id'], 'step' => $nextStep])) ?>">گام بعد: <?= fl_e($workflowLabels[$nextStep]['title']) ?> <i class="fa-solid fa-arrow-left"></i></a><?php else: ?><a class="fl-button fl-button-primary" href="<?= fl_e(fl_url('project', 'show', ['id' => (int) $project['id'], 'step' => 'overview'])) ?>">بازگشت به خلاصهٔ پروژه <i class="fa-solid fa-arrow-left"></i></a><?php endif; ?>
    </nav>
    <?php endif; ?>
</main>
