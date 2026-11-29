<?php

declare(strict_types=1);

namespace App\Software\FactoryLayoutAnalyzer\Controllers;

use App\Core\Controller;
use App\Software\FactoryLayoutAnalyzer\Models\ActivityRelationshipRepository;
use App\Software\FactoryLayoutAnalyzer\Models\MaterialFlowRepository;
use App\Software\FactoryLayoutAnalyzer\Models\ProductRepository;
use App\Software\FactoryLayoutAnalyzer\Models\ProductionAreaSpaceRepository;
use App\Software\FactoryLayoutAnalyzer\Models\ProjectRepository;
use App\Software\FactoryLayoutAnalyzer\Models\RouteStepRepository;
use App\Software\FactoryLayoutAnalyzer\Models\SiteBoundaryRepository;
use App\Software\FactoryLayoutAnalyzer\Models\SiteObstacleRepository;
use App\Software\FactoryLayoutAnalyzer\Models\SavedLayoutOptionRepository;
use App\Software\FactoryLayoutAnalyzer\Models\SupportServiceRepository;
use App\Software\FactoryLayoutAnalyzer\Services\LayoutOptionGenerator;

final class ProjectController extends Controller
{
    private const PERIODS = ['day' => 'روز', 'week' => 'هفته', 'month' => 'ماه', 'year' => 'سال'];
    private const STATUSES = ['draft' => 'پیش‌نویس', 'active' => 'در حال انجام', 'completed' => 'تکمیل‌شده', 'archived' => 'بایگانی‌شده'];
    private const PLANNING_CASES = [
        'unspecified' => 'تعیین نشده',
        'greenfield' => 'احداث کارخانهٔ جدید',
        'expansion' => 'توسعهٔ ظرفیت یا سایت',
        'reconfiguration' => 'بازآرایی خطوط یا چیدمان',
        'relocation' => 'انتقال کارخانه یا خط',
        'decommissioning' => 'تعطیلی یا جمع‌آوری',
    ];

    public function index(): void
    {
        $userId = $this->userId();
        $repository = new ProjectRepository();
        $this->renderSoftware('project/index', [
            'pageTitle' => 'پروژه‌های چیدمان',
            'title' => 'پروژه‌های چیدمان کارخانه - IT4IE',
            'softwareName' => 'Factory Layout Analyzer',
            'projects' => $repository->listForUser($userId),
            'statuses' => self::STATUSES,
            'planningCases' => self::PLANNING_CASES,
            'stats' => $repository->stats($userId),
            'flash' => fl_flash_get(),
            'csrfField' => $this->csrfField(),
        ], 'factory-layout-analyzer');
    }

    public function create(): void
    {
        $this->userId();
        $this->renderForm(null);
    }

    public function store(): void
    {
        $userId = $this->userId();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect(fl_url('project', 'create'));
        }

        try {
            $id = (new ProjectRepository())->create($userId, $this->payload());
            fl_flash_set('success', 'پروژه ذخیره شد. حالا می‌توانید مشخصات آن را بازبینی کنید.');
            $this->redirect(fl_url('project', 'show', ['id' => $id]));
        } catch (\InvalidArgumentException $e) {
            fl_flash_set('danger', $e->getMessage());
            $_SESSION['fl_old_project'] = ['data' => $_POST, 'at' => time()];
        } catch (\Throwable $e) {
            error_log('Factory Layout project create failed: ' . $e->getMessage());
            fl_flash_set('danger', 'ثبت پروژه انجام نشد؛ ورودی‌ها را بازبینی کنید.');
            $_SESSION['fl_old_project'] = ['data' => $_POST, 'at' => time()];
        }
        $this->redirect(fl_url('project', 'create'));
    }

    public function show(int $id): void
    {
        $userId = $this->userId();
        $project = (new ProjectRepository())->findForUser($userId, $id);
        if (!$project) {
            http_response_code(404);
            fl_flash_set('danger', 'پروژه پیدا نشد یا دسترسی به آن ندارید.');
            $this->redirect(fl_url('project', 'index'));
        }
        $siteBoundaryRepository = new SiteBoundaryRepository();
        $siteBoundary = $siteBoundaryRepository->findForUser($userId, $id);
        $siteObstacles = (new SiteObstacleRepository())->listForUser($userId, $id);
        $oldSiteObstacleState = $_SESSION['fl_old_site_obstacle'] ?? null;
        unset($_SESSION['fl_old_site_obstacle']);
        $oldSiteObstacle = is_array($oldSiteObstacleState)
            && (int) ($oldSiteObstacleState['at'] ?? 0) >= time() - 900
            && is_array($oldSiteObstacleState['data'] ?? null) ? $oldSiteObstacleState['data'] : [];
        $oldSiteBoundaryState = $_SESSION['fl_old_site_boundary'] ?? null;
        unset($_SESSION['fl_old_site_boundary']);
        $oldSiteBoundary = is_array($oldSiteBoundaryState)
            && (int) ($oldSiteBoundaryState['at'] ?? 0) >= time() - 900
            && is_array($oldSiteBoundaryState['data'] ?? null)
                ? $oldSiteBoundaryState['data']
                : [];
        $oldSpaceForm = [];
        $savedSpaceForm = $_SESSION['fl_old_space'] ?? null;
        unset($_SESSION['fl_old_space']);
        if (
            is_array($savedSpaceForm)
            && (int) ($savedSpaceForm['at'] ?? 0) >= time() - 900
            && is_array($savedSpaceForm['data'] ?? null)
        ) {
            foreach (['area_name', 'area_m2', 'area_basis', 'notes'] as $field) {
                $oldSpaceForm[$field] = is_string($savedSpaceForm['data'][$field] ?? null)
                    ? trim($savedSpaceForm['data'][$field])
                    : '';
            }
        }
        $products = (new ProductRepository())->listForProject($userId, $id);
        $routeStepsByProduct = [];
        foreach ((new RouteStepRepository())->listForProject($userId, $id) as $routeStep) {
            $routeStepsByProduct[(int) $routeStep['product_id']][] = $routeStep;
        }
        $supportServices = (new SupportServiceRepository())->listForProject($userId, $id);
        $relationshipRepository = new ActivityRelationshipRepository();
        $activityAreas = $relationshipRepository->activityAreas($userId, $id);
        $activityRelationships = $relationshipRepository->listForProject($userId, $id);
        $activityAreaSet = array_fill_keys($activityAreas, true);
        $ratedRelationshipPairs = [];
        $staleRelationshipCount = 0;
        foreach ($activityRelationships as $relationship) {
            $areaA = (string) $relationship['area_a'];
            $areaB = (string) $relationship['area_b'];
            if ($areaA === $areaB || !isset($activityAreaSet[$areaA], $activityAreaSet[$areaB])) {
                $staleRelationshipCount++;
                continue;
            }
            if (!isset($ratedRelationshipPairs[$areaA][$areaB])) {
                $ratedRelationshipPairs[$areaA][$areaB] = true;
                $ratedRelationshipPairs[$areaB][$areaA] = true;
            }
        }
        $ratedRelationshipPairCount = 0;
        foreach ($ratedRelationshipPairs as $relatedAreas) {
            $ratedRelationshipPairCount += count($relatedAreas);
        }
        $ratedRelationshipPairCount = intdiv($ratedRelationshipPairCount, 2);
        $possibleRelationshipPairCount = intdiv(count($activityAreas) * (count($activityAreas) - 1), 2);
        $relationshipsComplete = $possibleRelationshipPairCount > 0
            && $ratedRelationshipPairCount === $possibleRelationshipPairCount
            && $staleRelationshipCount === 0;
        $materialFlows = (new MaterialFlowRepository())->listForProject($userId, $id);
        $spaceRepository = new ProductionAreaSpaceRepository();
        $productionAreas = $spaceRepository->productionAreasForProject($userId, $id);
        $productionSpaceRequirements = $spaceRepository->listForProject($userId, $id);
        $productionSpacesByArea = [];
        foreach ($productionSpaceRequirements as $spaceRequirement) {
            $productionSpacesByArea[(string) $spaceRequirement['area_name']] = $spaceRequirement;
        }
        $layoutAreas = [];
        foreach ($activityAreas as $areaName) {
            $productionSpace = $productionSpacesByArea[$areaName] ?? null;
            $matchingServices = array_values(array_filter(
                $supportServices,
                static fn(array $service): bool => (string) $service['name'] === $areaName
            ));
            if ($productionSpace !== null) {
                $layoutAreas[] = ['name' => $areaName, 'area_m2' => $productionSpace['area_m2'], 'basis' => $productionSpace['area_basis']];
            }
            foreach ($matchingServices as $service) {
                $layoutAreas[] = ['name' => $areaName, 'area_m2' => $service['area_m2'], 'basis' => $service['area_basis'] ?? ''];
            }
            if ($productionSpace === null && !$matchingServices) {
                $layoutAreas[] = ['name' => $areaName, 'area_m2' => null, 'basis' => ''];
            }
        }
        $layoutOptions = (new LayoutOptionGenerator())->generate(
            $layoutAreas,
            $materialFlows,
            $activityRelationships,
            (int) ($project['working_days_per_week'] ?? 5),
            $siteBoundary,
            $siteObstacles
        );
        $savedLayoutOptions = (new SavedLayoutOptionRepository())->listForUser($userId, $id);
        $oldRevisionState = $_SESSION['fl_old_layout_revision'] ?? null;
        unset($_SESSION['fl_old_layout_revision']);
        $oldLayoutRevision = is_array($oldRevisionState)
            && (int) ($oldRevisionState['project_id'] ?? 0) === $id
            && (int) ($oldRevisionState['at'] ?? 0) >= time() - 900
            && is_array($oldRevisionState['data'] ?? null) ? $oldRevisionState['data'] : [];
        $currentLayoutFingerprint = $this->layoutInputFingerprint([
            'areas' => $layoutAreas,
            'flows' => $materialFlows,
            'relationships' => $activityRelationships,
            'working_days_per_week' => (int) ($project['working_days_per_week'] ?? 5),
            'site_boundary' => $siteBoundary,
            'site_obstacles' => $siteObstacles,
        ]);
        $documentedProductionAreas = count(array_intersect($productionAreas, array_keys($productionSpacesByArea)));
        $orphanedProductionSpaces = array_values(array_filter(
            $productionSpaceRequirements,
            static fn(array $requirement): bool => !in_array((string) $requirement['area_name'], $productionAreas, true)
        ));
        $productionSpaceMilliTotal = 0;
        foreach ($productionSpaceRequirements as $spaceRequirement) {
            if (!in_array((string) $spaceRequirement['area_name'], $productionAreas, true)) continue;
            if (preg_match('/^(\d+)(?:\.(\d{1,3}))?$/', (string) $spaceRequirement['area_m2'], $areaParts)) {
                $productionSpaceMilliTotal += ((int) $areaParts[1] * 1000)
                    + (int) str_pad($areaParts[2] ?? '', 3, '0');
            }
        }
        $productionSpaceTotal = (string) intdiv($productionSpaceMilliTotal, 1000);
        $productionSpaceFraction = $productionSpaceMilliTotal % 1000;
        if ($productionSpaceFraction > 0) {
            $productionSpaceTotal .= '.' . rtrim(str_pad((string) $productionSpaceFraction, 3, '0', STR_PAD_LEFT), '0');
        }
        $knownServiceAreaCount = 0;
        $unknownServiceAreaCount = 0;
        $serviceAreaMilliTotal = 0;
        foreach ($supportServices as $service) {
            if ($service['area_m2'] === null || $service['area_m2'] === '') {
                $unknownServiceAreaCount++;
                continue;
            }
            if (preg_match('/^(\d+)(?:\.(\d{1,3}))?$/', (string) $service['area_m2'], $areaParts)) {
                $knownServiceAreaCount++;
                $serviceAreaMilliTotal += ((int) $areaParts[1] * 1000)
                    + (int) str_pad($areaParts[2] ?? '', 3, '0');
            }
        }
        $serviceAreaWhole = intdiv($serviceAreaMilliTotal, 1000);
        $serviceAreaFraction = $serviceAreaMilliTotal % 1000;
        $serviceAreaTotal = (string) $serviceAreaWhole;
        if ($serviceAreaFraction > 0) {
            $serviceAreaTotal .= '.' . rtrim(str_pad((string) $serviceAreaFraction, 3, '0', STR_PAD_LEFT), '0');
        }
        $routedProductCount = 0;
        foreach ($products as $product) {
            if (!empty($routeStepsByProduct[(int) $product['id']])) $routedProductCount++;
        }
        $workflowSteps = ['overview', 'products', 'routes', 'services', 'flows', 'relationships', 'space', 'site', 'layouts'];
        $activeStep = (string) ($_GET['step'] ?? 'overview');
        if (!in_array($activeStep, $workflowSteps, true)) {
            $activeStep = 'overview';
        }
        $this->renderSoftware('project/show', [
            'pageTitle' => $project['title'],
            'title' => $project['title'] . ' - چیدمان کارخانه',
            'softwareName' => 'Factory Layout Analyzer',
            'project' => $project,
            'activeStep' => $activeStep,
            'workflowSteps' => $workflowSteps,
            'statuses' => self::STATUSES,
            'products' => $products,
            'routeStepsByProduct' => $routeStepsByProduct,
            'supportServices' => $supportServices,
            'activityAreas' => $activityAreas,
            'activityRelationships' => $activityRelationships,
            'materialFlows' => $materialFlows,
            'productionAreas' => $productionAreas,
            'oldSpaceForm' => $oldSpaceForm,
            'productionSpacesByArea' => $productionSpacesByArea,
            'siteBoundary' => $siteBoundary,
            'siteObstacles' => $siteObstacles,
            'oldSiteObstacle' => $oldSiteObstacle,
            'oldSiteBoundary' => $oldSiteBoundary,
            'orphanedProductionSpaces' => $orphanedProductionSpaces,
            'productionSpaceSummary' => [
                'documentedCount' => $documentedProductionAreas,
                'missingCount' => max(0, count($productionAreas) - $documentedProductionAreas),
                'totalM2' => $productionSpaceTotal,
            ],
            'layoutOptions' => $layoutOptions,
            'savedLayoutOptions' => $savedLayoutOptions,
            'oldLayoutRevision' => $oldLayoutRevision,
            'currentLayoutFingerprint' => $currentLayoutFingerprint,
            'flowPeriods' => ['day' => 'روزانه', 'week' => 'هفتگی', 'month' => 'ماهانه', 'year' => 'سالانه'],
            'supportAreaSummary' => [
                'knownCount' => $knownServiceAreaCount,
                'unknownCount' => $unknownServiceAreaCount,
                'documentedTotalM2' => $serviceAreaTotal,
            ],
            'slpReadiness' => [
                'baselineConfigured' => ($project['planning_case'] ?? 'unspecified') !== 'unspecified'
                    && (int) ($project['planning_horizon_years'] ?? 0) >= 1
                    && trim((string) ($project['decision_objective'] ?? '')) !== ''
                    && trim((string) ($project['scope_description'] ?? '')) !== '',
                'planningCaseLabel' => self::PLANNING_CASES[$project['planning_case'] ?? 'unspecified'] ?? 'نامشخص',
                'products' => count($products),
                'routedProducts' => $routedProductCount,
                'flows' => count($materialFlows),
                'ratedRelationshipPairCount' => $ratedRelationshipPairCount,
                'possibleRelationshipPairCount' => $possibleRelationshipPairCount,
                'staleRelationshipCount' => $staleRelationshipCount,
                'relationshipsComplete' => $relationshipsComplete,
                'supportServices' => count($supportServices),
                'productionAreas' => count($productionAreas),
                'documentedProductionAreas' => $documentedProductionAreas,
                'calendarConfigured' => !empty($project['planning_period'])
                    && (int) $project['shifts_per_day'] > 0
                    && (float) $project['hours_per_shift'] > 0
                    && (int) $project['working_days_per_week'] > 0,
                'siteBoundaryConfigured' => $siteBoundary !== null,
            ],
            'periodLabel' => self::PERIODS[$project['planning_period']] ?? 'نامشخص',
            'flash' => fl_flash_get(),
            'csrfField' => $this->csrfField(),
        ], 'factory-layout-analyzer');
    }

    public function edit(int $id): void
    {
        $project = (new ProjectRepository())->findForUser($this->userId(), $id);
        if (!$project) {
            http_response_code(404);
            fl_flash_set('danger', 'پروژه پیدا نشد یا دسترسی به آن ندارید.');
            $this->redirect(fl_url('project', 'index'));
        }
        $this->renderForm($project);
    }

    public function saveSiteBoundary(int $id): void
    {
        $userId = $this->userId();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect(fl_url('project', 'show', ['id' => $id, 'step' => 'site']));
        }
        if (function_exists('it4ie_require_csrf')) it4ie_require_csrf();
        foreach (['usable_length_m', 'usable_width_m', 'evidence', 'notes'] as $field) {
            if (isset($_POST[$field]) && !is_scalar($_POST[$field])) {
                fl_flash_set('danger', 'ساختار یکی از ورودی‌های محدوده معتبر نیست.');
                $_SESSION['fl_old_site_boundary'] = ['at' => time(), 'data' => $this->siteBoundaryOldInput()];
                $this->redirect(fl_url('project', 'show', ['id' => $id, 'step' => 'site']));
            }
        }

        try {
            $project = (new ProjectRepository())->findForUser($userId, $id);
            if (!$project) throw new \InvalidArgumentException('پروژه پیدا نشد یا دسترسی به آن ندارید.');
            $length = $this->decimal('usable_length_m', 0.1, 100000, 'طول محدودهٔ قابل‌استفاده');
            $width = $this->decimal('usable_width_m', 0.1, 100000, 'عرض محدودهٔ قابل‌استفاده');
            $evidence = $this->text('evidence', 500);
            $notes = $this->text('notes', 5000, false);
            foreach ((new SiteObstacleRepository())->listForUser($userId, $id) as $obstacle) {
                if ((float) $obstacle['x_m'] + (float) $obstacle['length_m'] > $length + 0.000001
                    || (float) $obstacle['y_m'] + (float) $obstacle['width_m'] > $width + 0.000001) {
                    throw new \InvalidArgumentException('ابعاد جدید محدوده بعضی نواحی ممنوع ثبت‌شده را بیرون می‌گذارد؛ ابتدا مختصات آن نواحی را اصلاح یا حذف کنید.');
                }
            }
            (new SiteBoundaryRepository())->save($id, [
                'usable_length_m' => $length,
                'usable_width_m' => $width,
                'evidence' => $evidence,
                'notes' => $notes,
            ]);
            fl_flash_set('success', 'محدودهٔ قابل‌استفادهٔ سایت ذخیره شد. گزینه‌های چیدمان اکنون با این مرز کنترل می‌شوند.');
        } catch (\InvalidArgumentException $e) {
            fl_flash_set('danger', $e->getMessage());
            $_SESSION['fl_old_site_boundary'] = ['at' => time(), 'data' => $this->siteBoundaryOldInput()];
        } catch (\Throwable $e) {
            error_log('Factory Layout site boundary save failed: ' . $e->getMessage());
            fl_flash_set('danger', 'ذخیرهٔ محدوده انجام نشد؛ ورودی‌ها را بازبینی و دوباره تلاش کنید.');
            $_SESSION['fl_old_site_boundary'] = ['at' => time(), 'data' => $this->siteBoundaryOldInput()];
        }
        $this->redirect(fl_url('project', 'show', ['id' => $id, 'step' => 'site']));
    }

    public function saveSiteObstacle(int $id): void
    {
        $userId = $this->userId();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect(fl_url('project', 'show', ['id' => $id, 'step' => 'site']));
        }
        if (function_exists('it4ie_require_csrf')) it4ie_require_csrf();
        $old = [];
        foreach (['name', 'zone_type', 'x_m', 'y_m', 'length_m', 'width_m', 'required_clear_width_m', 'evidence', 'notes'] as $field) {
            $old[$field] = is_scalar($_POST[$field] ?? null) ? trim((string) $_POST[$field]) : '';
            if (isset($_POST[$field]) && !is_scalar($_POST[$field])) {
                fl_flash_set('danger', 'ساختار یکی از ورودی‌های ناحیهٔ ممنوع معتبر نیست.');
                $_SESSION['fl_old_site_obstacle'] = ['at' => time(), 'data' => $old];
                $this->redirect(fl_url('project', 'show', ['id' => $id, 'step' => 'site']));
            }
        }
        try {
            $project = (new ProjectRepository())->findForUser($userId, $id);
            if (!$project) throw new \InvalidArgumentException('پروژه پیدا نشد یا دسترسی به آن ندارید.');
            $boundary = (new SiteBoundaryRepository())->findForUser($userId, $id);
            if (!$boundary) throw new \InvalidArgumentException('ابتدا محدودهٔ قابل‌استفادهٔ سایت را ثبت کنید.');
            $zoneType = (string) ($_POST['zone_type'] ?? '');
            if (!in_array($zoneType, ['obstacle', 'aisle', 'entrance', 'exit'], true)) {
                throw new \InvalidArgumentException('نوع ناحیهٔ ثابت معتبر نیست.');
            }
            $requiresClearWidth = in_array($zoneType, ['aisle', 'entrance', 'exit'], true);
            if ($requiresClearWidth && trim((string) ($_POST['required_clear_width_m'] ?? '')) === '') {
                throw new \InvalidArgumentException('برای راهرو، ورودی یا خروجی، حداقل عرض آزاد را هم وارد کنید؛ مثلاً اگر عرض ناحیه ۱٫۲ متر است، عدد 1.20 را بنویسید.');
            }
            $requiredClearWidth = $requiresClearWidth
                ? $this->decimal('required_clear_width_m', 0.01, 100000, 'حداقل عرض آزاد (متر؛ مثلاً 1.20)')
                : null;
            $data = [
                'name' => $this->text('name', 180),
                'zone_type' => $zoneType,
                'x_m' => $this->decimal('x_m', 0, 100000, 'مختصات طولی'),
                'y_m' => $this->decimal('y_m', 0, 100000, 'مختصات عرضی'),
                'length_m' => $this->decimal('length_m', 0.01, 100000, 'طول ناحیهٔ ممنوع'),
                'width_m' => $this->decimal('width_m', 0.01, 100000, 'عرض ناحیهٔ ممنوع'),
                'required_clear_width_m' => $requiredClearWidth,
                'evidence' => $this->text('evidence', 500),
                'notes' => $this->text('notes', 1000, false),
            ];
            if ($requiredClearWidth !== null && min($data['length_m'], $data['width_m']) + 0.000001 < $requiredClearWidth) {
                throw new \InvalidArgumentException('عرض باریک‌تر ناحیه از حداقل عرض آزاد واردشده کمتر است.');
            }
            if (in_array($zoneType, ['entrance', 'exit'], true)) {
                $touchesSiteBoundary = $data['x_m'] <= 0.000001 || $data['y_m'] <= 0.000001
                    || abs($data['x_m'] + $data['length_m'] - (float) $boundary['usable_length_m']) <= 0.000001
                    || abs($data['y_m'] + $data['width_m'] - (float) $boundary['usable_width_m']) <= 0.000001;
                if (!$touchesSiteBoundary) throw new \InvalidArgumentException('ناحیهٔ ورودی یا خروجی باید به یکی از لبه‌های محدودهٔ سایت برسد.');
            }
            if ($data['x_m'] + $data['length_m'] > (float) $boundary['usable_length_m'] + 0.000001
                || $data['y_m'] + $data['width_m'] > (float) $boundary['usable_width_m'] + 0.000001) {
                throw new \InvalidArgumentException('مستطیل ناحیهٔ ممنوع باید کاملاً داخل محدودهٔ قابل‌استفاده قرار گیرد.');
            }
            $zoneRepository = new SiteObstacleRepository();
            foreach ($zoneRepository->listForUser($userId, $id) as $existingZone) {
                $existingType = (string) ($existingZone['zone_type'] ?? 'obstacle');
                if ($zoneType === 'obstacle' || $existingType === 'obstacle') {
                    $overlapX = min($data['x_m'] + $data['length_m'], (float) $existingZone['x_m'] + (float) $existingZone['length_m'])
                        - max($data['x_m'], (float) $existingZone['x_m']);
                    $overlapY = min($data['y_m'] + $data['width_m'], (float) $existingZone['y_m'] + (float) $existingZone['width_m'])
                        - max($data['y_m'], (float) $existingZone['y_m']);
                    if ($overlapX > 0.000001 && $overlapY > 0.000001) {
                        throw new \InvalidArgumentException('مانع ثابت نمی‌تواند با راهرو، ورودی، خروجی یا مانع دیگری هم‌پوشانی داشته باشد.');
                    }
                }
            }
            $zoneRepository->create($id, $data);
            fl_flash_set('success', 'ناحیهٔ ممنوع ثبت شد و در گزینه‌سازی چیدمان لحاظ می‌شود.');
        } catch (\InvalidArgumentException $e) {
            fl_flash_set('danger', $e->getMessage());
            $_SESSION['fl_old_site_obstacle'] = ['at' => time(), 'data' => $old];
        } catch (\Throwable $e) {
            error_log('Factory Layout site obstacle save failed: ' . $e->getMessage());
            fl_flash_set('danger', 'ثبت ناحیهٔ ممنوع انجام نشد؛ ورودی‌ها را بازبینی کنید.');
            $_SESSION['fl_old_site_obstacle'] = ['at' => time(), 'data' => $old];
        }
        $this->redirect(fl_url('project', 'show', ['id' => $id, 'step' => 'site']));
    }

    public function deleteSiteObstacle(int $id): void
    {
        $userId = $this->userId();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') $this->redirect(fl_url('project', 'index'));
        if (function_exists('it4ie_require_csrf')) it4ie_require_csrf();
        $obstacle = null;
        try {
            $repository = new SiteObstacleRepository();
            $obstacle = $repository->findForUser($userId, $id);
            if (!$obstacle) throw new \InvalidArgumentException('ناحیهٔ ممنوع پیدا نشد یا دسترسی به آن ندارید.');
            $repository->delete($id, (int) $obstacle['project_id']);
            fl_flash_set('success', 'ناحیهٔ ممنوع حذف شد.');
            $projectId = (int) $obstacle['project_id'];
        } catch (\InvalidArgumentException $e) {
            fl_flash_set('danger', $e->getMessage());
            $projectId = isset($obstacle['project_id']) ? (int) $obstacle['project_id'] : 0;
        } catch (\Throwable $e) {
            error_log('Factory Layout site obstacle delete failed: ' . $e->getMessage());
            fl_flash_set('danger', 'حذف ناحیهٔ ممنوع انجام نشد.');
            $projectId = isset($obstacle['project_id']) ? (int) $obstacle['project_id'] : 0;
        }
        $this->redirect($projectId > 0 ? fl_url('project', 'show', ['id' => $projectId, 'step' => 'site']) : fl_url('project', 'index'));
    }

    public function saveLayoutOption(int $id): void
    {
        $userId = $this->userId();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') $this->redirect(fl_url('project', 'show', ['id' => $id, 'step' => 'layouts']));
        if (function_exists('it4ie_require_csrf')) it4ie_require_csrf();
        try {
            foreach (['option_index', 'name', 'notes'] as $field) {
                if (isset($_POST[$field]) && !is_scalar($_POST[$field])) throw new \InvalidArgumentException('ساختار یکی از ورودی‌های ذخیرهٔ گزینه معتبر نیست.');
            }
            if (!(new ProjectRepository())->findForUser($userId, $id)) throw new \InvalidArgumentException('پروژه پیدا نشد یا دسترسی به آن ندارید.');
            if (!is_scalar($_POST['option_index'] ?? null)) throw new \InvalidArgumentException('گزینهٔ چیدمان معتبر نیست.');
            if (trim((string) ($_POST['name'] ?? '')) === '') throw new \InvalidArgumentException('برای نسخهٔ ذخیره‌شده یک نام وارد کنید.');
            $optionIndex = filter_var((string) $_POST['option_index'], FILTER_VALIDATE_INT);
            if (!is_int($optionIndex) || $optionIndex < 0) throw new \InvalidArgumentException('گزینهٔ چیدمان معتبر نیست.');
            $options = $this->generateCurrentLayoutOptions($userId, $id);
            $option = $options['options'][$optionIndex] ?? null;
            if (!is_array($option) || empty($options['boundary_configured']) || empty($option['feasible'])) {
                throw new \InvalidArgumentException('فقط گزینهٔ جاگرفته در مرز سایت و بدون تعارض X قابل ذخیره است.');
            }
            $repository = new SavedLayoutOptionRepository();
            if ($repository->countForProject($id) >= 20) throw new \InvalidArgumentException('برای هر پروژه حداکثر ۲۰ نسخهٔ چیدمان نگهداری می‌شود؛ نسخه‌های قدیمی را پاک کنید.');
            $snapshot = [
                'generated_at' => gmdate(DATE_ATOM),
                'input_fingerprint' => (string) ($options['input_fingerprint'] ?? ''),
                'option' => $option,
                'site_boundary' => $options['site_boundary'] ?? null,
                'site_obstacles' => $options['site_obstacles'] ?? [],
            ];
            $repository->create($id, $this->text('name', 180), (string) $option['label'], $snapshot, $this->text('notes', 2000, false));
            fl_flash_set('success', 'نسخهٔ چیدمان همراه با معیارها و مبنای ورودی ذخیره شد.');
        } catch (\InvalidArgumentException $e) {
            fl_flash_set('danger', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Factory Layout option snapshot save failed: ' . $e->getMessage());
            fl_flash_set('danger', 'ذخیرهٔ نسخهٔ چیدمان انجام نشد.');
        }
        $this->redirect(fl_url('project', 'show', ['id' => $id, 'step' => 'layouts']));
    }

    public function deleteLayoutOption(int $id): void
    {
        $userId = $this->userId();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') $this->redirect(fl_url('project', 'index'));
        if (function_exists('it4ie_require_csrf')) it4ie_require_csrf();
        $saved = null;
        try {
            $repository = new SavedLayoutOptionRepository();
            $saved = $repository->findForUser($userId, $id);
            if (!$saved) throw new \InvalidArgumentException('نسخهٔ چیدمان پیدا نشد یا دسترسی به آن ندارید.');
            $repository->delete($id, (int) $saved['project_id']);
            fl_flash_set('success', 'نسخهٔ ذخیره‌شدهٔ چیدمان حذف شد.');
            $projectId = (int) $saved['project_id'];
        } catch (\InvalidArgumentException $e) {
            fl_flash_set('danger', $e->getMessage());
            $projectId = isset($saved['project_id']) ? (int) $saved['project_id'] : 0;
        } catch (\Throwable $e) {
            error_log('Factory Layout option snapshot delete failed: ' . $e->getMessage());
            fl_flash_set('danger', 'حذف نسخهٔ چیدمان انجام نشد.');
            $projectId = isset($saved['project_id']) ? (int) $saved['project_id'] : 0;
        }
        $this->redirect($projectId > 0 ? fl_url('project', 'show', ['id' => $projectId, 'step' => 'layouts']) : fl_url('project', 'index'));
    }

    public function createLayoutRevision(int $id): void
    {
        $userId = $this->userId();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') $this->redirect(fl_url('project', 'show', ['id' => $id, 'step' => 'layouts']));
        if (function_exists('it4ie_require_csrf')) it4ie_require_csrf();
        try {
            foreach (['source_id', 'name', 'revision_note'] as $field) {
                if (isset($_POST[$field]) && !is_scalar($_POST[$field])) throw new \InvalidArgumentException('ساختار یکی از ورودی‌های بازنگری معتبر نیست.');
            }
            $repository = new SavedLayoutOptionRepository();
            $sourceId = filter_var((string) ($_POST['source_id'] ?? ''), FILTER_VALIDATE_INT);
            if (!is_int($sourceId) || $sourceId < 1) throw new \InvalidArgumentException('نسخهٔ مبنای بازنگری معتبر نیست.');
            $parent = $repository->findForUser($userId, $sourceId);
            if (!$parent || (int) $parent['project_id'] !== $id) throw new \InvalidArgumentException('نسخهٔ مبنا پیدا نشد یا متعلق به این پروژه نیست.');
            $parentSnapshot = json_decode((string) ($parent['snapshot_json'] ?? ''), true);
            $parentSnapshot = is_array($parentSnapshot) ? $parentSnapshot : [];
            $parentOption = is_array($parentSnapshot['option'] ?? null) ? $parentSnapshot['option'] : [];
            $parentRectangles = is_array($parentOption['rectangles'] ?? null) ? $parentOption['rectangles'] : [];
            if (!$parentRectangles) throw new \InvalidArgumentException('هندسهٔ نسخهٔ مبنا قابل بازنگری نیست.');

            $source = $this->currentLayoutSourceData($userId, $id);
            if (!isset($parentSnapshot['input_fingerprint'])
                || !hash_equals($source['input_fingerprint'], (string) $parentSnapshot['input_fingerprint'])) {
                throw new \InvalidArgumentException('ورودی‌های پروژه پس از ذخیره تغییر کرده‌اند؛ این نسخهٔ تاریخی را نمی‌توان با ورودی‌های جدید بازنگری کرد.');
            }
            if ($repository->countForProject($id) >= 20) throw new \InvalidArgumentException('برای هر پروژه حداکثر ۲۰ نسخه نگهداری می‌شود؛ ابتدا نسخه‌های قدیمی را حذف کنید.');

            $areaNames = $_POST['area_names'] ?? null;
            $xValues = $_POST['x_m'] ?? null;
            $yValues = $_POST['y_m'] ?? null;
            $expectedNames = array_keys($parentRectangles);
            if (!is_array($areaNames) || !is_array($xValues) || !is_array($yValues)
                || count($areaNames) !== count($expectedNames) || count($xValues) !== count($expectedNames) || count($yValues) !== count($expectedNames)) {
                throw new \InvalidArgumentException('فهرست مختصات بلوک‌ها کامل نیست.');
            }
            $positions = [];
            foreach ($expectedNames as $index => $expectedName) {
                if (!is_scalar($areaNames[$index] ?? null) || (string) $areaNames[$index] !== (string) $expectedName) {
                    throw new \InvalidArgumentException('نام یا ترتیب فعالیت‌های نسخه تغییر کرده است؛ صفحه را تازه کنید.');
                }
                $positions[$expectedName] = [
                    'x' => $this->decimalValue($xValues[$index] ?? null, 'مختصات X'),
                    'y' => $this->decimalValue($yValues[$index] ?? null, 'مختصات Y'),
                ];
            }
            $option = (new LayoutOptionGenerator())->evaluateCustomLayout(
                $source['areas'],
                $positions,
                $source['flows'],
                $source['relationships'],
                $source['working_days_per_week'],
                $source['site_boundary'],
                $source['site_obstacles']
            );
            if (!$option['feasible']) throw new \InvalidArgumentException('این چیدمان همهٔ قیود را نمی‌گذراند: تعارض X، شبکهٔ متصل ورودی تا خروجی و دسترسی لبه‌ای همهٔ بخش‌ها به راهرو را بررسی کنید.');
            $name = trim((string) ($_POST['name'] ?? ''));
            if ($name === '') throw new \InvalidArgumentException('برای نسخهٔ تازه یک نام وارد کنید.');
            $revisionNote = $this->text('revision_note', 2000);
            $snapshot = [
                'generated_at' => gmdate(DATE_ATOM),
                'input_fingerprint' => $source['input_fingerprint'],
                'option' => $option,
                'site_boundary' => $source['site_boundary'],
                'site_obstacles' => $source['site_obstacles'],
                'parent_option_id' => $sourceId,
                'revision_note' => $revisionNote,
            ];
            $repository->create($id, $this->text('name', 180), 'بازنگری دستی', $snapshot, $revisionNote);
            unset($_SESSION['fl_old_layout_revision']);
            fl_flash_set('success', 'بازنگری معتبر به‌عنوان نسخهٔ تازه ذخیره شد؛ نسخهٔ مبنا بدون تغییر باقی ماند.');
        } catch (\InvalidArgumentException $e) {
            $this->rememberLayoutRevisionInput($id);
            fl_flash_set('danger', $e->getMessage());
        } catch (\Throwable $e) {
            $this->rememberLayoutRevisionInput($id);
            error_log('Factory Layout revision save failed: ' . $e->getMessage());
            fl_flash_set('danger', 'ذخیرهٔ بازنگری انجام نشد.');
        }
        $this->redirect(fl_url('project', 'show', ['id' => $id, 'step' => 'layouts']));
    }

    private function rememberLayoutRevisionInput(int $projectId): void
    {
        $data = [];
        foreach (['source_id', 'name', 'revision_note'] as $field) {
            if (is_scalar($_POST[$field] ?? null)) $data[$field] = substr(trim((string) $_POST[$field]), 0, $field === 'revision_note' ? 2000 : 180);
        }
        foreach (['x_m', 'y_m'] as $field) {
            $data[$field] = [];
            if (is_array($_POST[$field] ?? null)) {
                foreach (array_slice($_POST[$field], 0, 12) as $value) {
                    $data[$field][] = is_scalar($value) ? substr(trim((string) $value), 0, 32) : '';
                }
            }
        }
        $_SESSION['fl_old_layout_revision'] = ['project_id' => $projectId, 'at' => time(), 'data' => $data];
    }

    private function decimalValue(mixed $value, string $label): float
    {
        if (!is_scalar($value)) throw new \InvalidArgumentException($label . ' باید عددی معتبر باشد.');
        $normalized = fl_latin_digits(trim((string) $value));
        if (!preg_match('/^\d+(?:\.\d{1,8})?$/', $normalized)) {
            throw new \InvalidArgumentException($label . ' باید عدد نامنفی با حداکثر هشت رقم اعشار باشد.');
        }
        $number = (float) $normalized;
        if (!is_finite($number) || $number > 100000) throw new \InvalidArgumentException($label . ' از بازهٔ مجاز خارج است.');
        return $number;
    }

    private function generateCurrentLayoutOptions(int $userId, int $projectId): array
    {
        $source = $this->currentLayoutSourceData($userId, $projectId);
        $result = (new LayoutOptionGenerator())->generate(
            $source['areas'],
            $source['flows'],
            $source['relationships'],
            $source['working_days_per_week'],
            $source['site_boundary'],
            $source['site_obstacles']
        );
        $result['input_fingerprint'] = $source['input_fingerprint'];
        return $result;
    }

    /** @return array<string,mixed> */
    private function currentLayoutSourceData(int $userId, int $projectId): array
    {
        $project = (new ProjectRepository())->findForUser($userId, $projectId);
        if (!$project) throw new \InvalidArgumentException('پروژه پیدا نشد یا دسترسی به آن ندارید.');
        $relationshipRepository = new ActivityRelationshipRepository();
        $areas = $relationshipRepository->activityAreas($userId, $projectId);
        $relationships = $relationshipRepository->listForProject($userId, $projectId);
        $services = (new SupportServiceRepository())->listForProject($userId, $projectId);
        $spaceRepository = new ProductionAreaSpaceRepository();
        $spaceByArea = [];
        foreach ($spaceRepository->listForProject($userId, $projectId) as $space) $spaceByArea[(string) $space['area_name']] = $space;
        $layoutAreas = [];
        foreach ($areas as $areaName) {
            $matchingServices = array_values(array_filter($services, static fn(array $service): bool => (string) $service['name'] === $areaName));
            $space = $spaceByArea[$areaName] ?? null;
            if ($space !== null) $layoutAreas[] = ['name' => $areaName, 'area_m2' => $space['area_m2'], 'basis' => $space['area_basis']];
            foreach ($matchingServices as $service) $layoutAreas[] = ['name' => $areaName, 'area_m2' => $service['area_m2'], 'basis' => $service['area_basis'] ?? ''];
            if ($space === null && !$matchingServices) $layoutAreas[] = ['name' => $areaName, 'area_m2' => null, 'basis' => ''];
        }
        $flows = (new MaterialFlowRepository())->listForProject($userId, $projectId);
        $boundary = (new SiteBoundaryRepository())->findForUser($userId, $projectId);
        $obstacles = (new SiteObstacleRepository())->listForUser($userId, $projectId);
        $workingDays = (int) ($project['working_days_per_week'] ?? 5);
        $fingerprint = $this->layoutInputFingerprint([
            'areas' => $layoutAreas,
            'flows' => $flows,
            'relationships' => $relationships,
            'working_days_per_week' => $workingDays,
            'site_boundary' => $boundary,
            'site_obstacles' => $obstacles,
        ]);
        return [
            'areas' => $layoutAreas,
            'flows' => $flows,
            'relationships' => $relationships,
            'working_days_per_week' => $workingDays,
            'site_boundary' => $boundary,
            'site_obstacles' => $obstacles,
            'input_fingerprint' => $fingerprint,
        ];
    }

    private function layoutInputFingerprint(array $inputs): string
    {
        $json = json_encode($inputs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        return hash('sha256', $json === false ? '' : $json);
    }

    /** @return array{usable_length_m:string,usable_width_m:string,evidence:string,notes:string} */
    private function siteBoundaryOldInput(): array
    {
        $values = [];
        foreach (['usable_length_m', 'usable_width_m', 'evidence', 'notes'] as $field) {
            $values[$field] = is_scalar($_POST[$field] ?? null) ? trim((string) $_POST[$field]) : '';
        }
        return $values;
    }

    public function update(int $id): void
    {
        $userId = $this->userId();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect(fl_url('project', 'edit', ['id' => $id]));
        }

        try {
            (new ProjectRepository())->update($userId, $id, $this->payload());
            fl_flash_set('success', 'مشخصات و تقویم پروژه به‌روزرسانی شد.');
            $this->redirect(fl_url('project', 'show', ['id' => $id]));
        } catch (\InvalidArgumentException $e) {
            fl_flash_set('danger', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Factory Layout project update failed: ' . $e->getMessage());
            fl_flash_set('danger', 'به‌روزرسانی پروژه انجام نشد؛ ورودی‌ها را بازبینی کنید.');
        }
        $_SESSION['fl_old_project'] = ['data' => $_POST, 'at' => time()];
        $this->redirect(fl_url('project', 'edit', ['id' => $id]));
    }

    public function delete(int $id): void
    {
        $userId = $this->userId();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect(fl_url('project', 'index'));
        }
        try {
            (new ProjectRepository())->delete($userId, $id);
            fl_flash_set('success', 'پروژه حذف شد.');
        } catch (\InvalidArgumentException $e) {
            fl_flash_set('danger', $e->getMessage());
        } catch (\Throwable $e) {
            error_log('Factory Layout project delete failed: ' . $e->getMessage());
            fl_flash_set('danger', 'حذف پروژه انجام نشد.');
        }
        $this->redirect(fl_url('project', 'index'));
    }

    private function renderForm(?array $project): void
    {
        $oldState = $_SESSION['fl_old_project'] ?? null;
        unset($_SESSION['fl_old_project']);
        $old = is_array($oldState) && (time() - (int) ($oldState['at'] ?? 0)) < 900 && is_array($oldState['data'] ?? null)
            ? $oldState['data']
            : [];

        $this->renderSoftware('project/form', [
            'pageTitle' => $project ? 'ویرایش پروژه' : 'پروژهٔ جدید',
            'title' => ($project ? 'ویرایش پروژه' : 'پروژهٔ جدید') . ' - چیدمان کارخانه',
            'softwareName' => 'Factory Layout Analyzer',
            'project' => $project,
            'old' => $old,
            'periods' => self::PERIODS,
            'statuses' => self::STATUSES,
            'planningCases' => self::PLANNING_CASES,
            'flash' => fl_flash_get(),
            'csrfField' => $this->csrfField(),
        ], 'factory-layout-analyzer');
    }

    /** @return array<string,mixed> */
    private function payload(): array
    {
        $title = $this->text('title', 180);
        if ($title === '') throw new \InvalidArgumentException('عنوان پروژه الزامی است.');

        $period = (string) ($_POST['planning_period'] ?? '');
        if (!isset(self::PERIODS[$period])) throw new \InvalidArgumentException('دورهٔ برنامه‌ریزی معتبر نیست.');
        $status = $_POST['status'] ?? 'draft';
        if (!is_string($status) || !isset(self::STATUSES[$status])) {
            throw new \InvalidArgumentException('وضعیت انتخاب‌شده معتبر نیست.');
        }

        $shifts = $this->integer('shifts_per_day', 1, 4, 'تعداد شیفت روزانه');
        $hours = $this->decimal('hours_per_shift', 0.25, 24, 'ساعت هر شیفت');
        $days = $this->integer('working_days_per_week', 1, 7, 'روز کاری در هفته');
        $planningCase = (string) ($_POST['planning_case'] ?? '');
        if (!isset(self::PLANNING_CASES[$planningCase]) || $planningCase === 'unspecified') {
            throw new \InvalidArgumentException('نوع سناریوی طرح‌ریزی کارخانه را مشخص کنید.');
        }
        $planningHorizon = $this->integer('planning_horizon_years', 1, 50, 'افق طرح‌ریزی');
        $decisionObjective = $this->text('decision_objective', 1000, false);
        if ($decisionObjective === '') {
            throw new \InvalidArgumentException('هدف تصمیم‌گیری پروژه را مشخص کنید.');
        }
        $scopeDescription = $this->text('scope_description', 5000, false);
        if ($scopeDescription === '') {
            throw new \InvalidArgumentException('دامنهٔ مطالعه و واحدهای داخل آن را مشخص کنید.');
        }

        return [
            'title' => $title,
            'facility_name' => $this->text('facility_name', 180, false),
            'industry' => $this->text('industry', 120, false),
            'site_location' => $this->text('site_location', 180, false),
            'scope_description' => $scopeDescription,
            'planning_case' => $planningCase,
            'planning_horizon_years' => $planningHorizon,
            'decision_objective' => $decisionObjective,
            'planning_assumptions' => $this->text('planning_assumptions', 5000, false),
            'hard_constraints' => $this->text('hard_constraints', 5000, false),
            'baseline_sources' => $this->text('baseline_sources', 5000, false),
            'planning_period' => $period,
            'status' => $status,
            'shifts_per_day' => $shifts,
            'hours_per_shift' => $hours,
            'working_days_per_week' => $days,
        ];
    }

    private function text(string $field, int $maxLength, bool $required = true): string
    {
        $value = trim((string) ($_POST[$field] ?? ''));
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        if ($length > $maxLength) throw new \InvalidArgumentException('طول یکی از ورودی‌های متنی بیش از حد مجاز است.');
        if ($required && $value === '') throw new \InvalidArgumentException('عنوان پروژه الزامی است.');
        return $value;
    }

    private function integer(string $field, int $min, int $max, string $label): int
    {
        $value = fl_latin_digits(trim((string) ($_POST[$field] ?? '')));
        if ($value === '' || !preg_match('/^\d+$/', $value)) throw new \InvalidArgumentException($label . ' باید عدد صحیح باشد.');
        $number = (int) $value;
        if ($number < $min || $number > $max) throw new \InvalidArgumentException($label . " باید بین {$min} و {$max} باشد.");
        return $number;
    }

    private function decimal(string $field, float $min, float $max, string $label): float
    {
        $value = fl_latin_digits(trim((string) ($_POST[$field] ?? '')));
        if ($value === '' || !preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            throw new \InvalidArgumentException($label . ' باید عددی معتبر با حداکثر دو رقم اعشار باشد.');
        }
        $number = (float) $value;
        if (!is_finite($number) || $number < $min || $number > $max) {
            throw new \InvalidArgumentException($label . " باید بین {$min} و {$max} باشد.");
        }
        return round($number, 2);
    }

    private function userId(): int
    {
        $this->requireAuth();
        return (int) ($_SESSION['user_id'] ?? 0);
    }
}
