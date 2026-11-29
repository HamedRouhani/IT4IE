<?php

declare(strict_types=1);

namespace App\Software\FactoryLayoutAnalyzer\Services;

/** Deterministic constructive block-layout alternatives with Pareto-front ranking. */
final class LayoutOptionGenerator
{
    private const MAX_AREAS = 12;
    private const EPSILON = 0.000001;

    /**
     * @param list<array{name:string,area_m2:mixed,basis?:mixed}> $areas
     * @param list<array<string,mixed>> $flows
     * @param list<array<string,mixed>> $relationships
     * @return array<string,mixed>
     */
    public function generate(array $areas, array $flows, array $relationships, int $workingDaysPerWeek, ?array $siteBoundary = null, array $siteObstacles = []): array
    {
        $issues = [];
        $warnings = [];
        $siteLength = is_numeric($siteBoundary['usable_length_m'] ?? null) ? (float) $siteBoundary['usable_length_m'] : 0.0;
        $siteWidth = is_numeric($siteBoundary['usable_width_m'] ?? null) ? (float) $siteBoundary['usable_width_m'] : 0.0;
        if ($siteLength <= 0 || $siteWidth <= 0) $siteBoundary = null;
        else $siteBoundary = ['usable_length_m' => $siteLength, 'usable_width_m' => $siteWidth];
        $byName = [];
        foreach ($areas as $area) {
            $name = trim((string) ($area['name'] ?? ''));
            $size = $area['area_m2'] ?? null;
            if ($name === '') {
                $issues[] = 'یک نام فعالیت خالی است و در چیدمان قابل استفاده نیست.';
                continue;
            }
            if (isset($byName[$name])) {
                $issues[] = 'نام «' . $name . '» هم‌زمان در چند منبع فضا ثبت شده است؛ پیش از چیدمان، این فضاها را یکپارچه یا نام‌گذاری متمایز کنید.';
                continue;
            }
            if (!is_numeric($size) || !is_finite((float) $size) || (float) $size <= 0) {
                $issues[] = 'مساحت معتبر برای «' . $name . '» ثبت نشده است.';
                continue;
            }
            if (!is_string($area['basis'] ?? null) || trim($area['basis']) === '') {
                $issues[] = 'مبنای قابل‌ردیابی برآورد مساحت «' . $name . '» ثبت نشده است.';
                continue;
            }
            $size = (float) $size;
            $byName[$name] = [
                'name' => $name,
                'area_m2' => $size,
                'basis' => trim($area['basis']),
                'width' => sqrt($size),
                'height' => sqrt($size),
            ];
        }

        if (count($byName) < 2) {
            $issues[] = 'برای ساخت گزینهٔ چیدمان دست‌کم دو فعالیت با مساحت معتبر لازم است.';
        }
        if (count($byName) > self::MAX_AREAS) {
            $issues[] = 'نسخهٔ مقدماتی حداکثر برای ۱۲ فعالیت گزینه تولید می‌کند؛ فعالیت‌های هم‌کارکرد را با مبنای مستند گروه‌بندی کنید.';
        }
        if ($siteBoundary !== null && array_sum(array_column($byName, 'area_m2')) > $siteLength * $siteWidth + self::EPSILON) {
            $issues[] = 'جمع مساحت خالص فعالیت‌ها از مساحت محدودهٔ قابل‌استفادهٔ سایت بیشتر است؛ برآورد فضا یا ابعاد محدوده را بازبینی کنید.';
        }
        if ($siteBoundary === null) {
            $warnings[] = 'محدودهٔ مستطیلی قابل‌استفادهٔ سایت ثبت نشده است؛ گزینه‌ها صرفاً مفهومی‌اند و امکان‌پذیری مکانی آن‌ها تأیید نمی‌شود.';
        }
        foreach ($siteObstacles as $zoneIndex => $obstacle) {
            $x = is_numeric($obstacle['x_m'] ?? null) ? (float) $obstacle['x_m'] : -1;
            $y = is_numeric($obstacle['y_m'] ?? null) ? (float) $obstacle['y_m'] : -1;
            $length = is_numeric($obstacle['length_m'] ?? null) ? (float) $obstacle['length_m'] : 0;
            $width = is_numeric($obstacle['width_m'] ?? null) ? (float) $obstacle['width_m'] : 0;
            if ($siteBoundary === null || $x < 0 || $y < 0 || $length <= 0 || $width <= 0
                || $x + $length > $siteLength + self::EPSILON || $y + $width > $siteWidth + self::EPSILON) {
                $issues[] = 'یکی از نواحی ممنوع خارج از محدوده یا دارای ابعاد نامعتبر است؛ اطلاعات مرز و موانع را بازبینی کنید.';
                break;
            }
            $zoneType = (string) ($obstacle['zone_type'] ?? 'obstacle');
            $requiredWidth = $obstacle['required_clear_width_m'] ?? null;
            if (!in_array($zoneType, ['obstacle', 'aisle', 'entrance', 'exit'], true)
                || ($zoneType !== 'obstacle' && (!is_numeric($requiredWidth) || (float) $requiredWidth <= 0 || min($length, $width) + self::EPSILON < (float) $requiredWidth))) {
                $issues[] = 'نوع یا عرض آزاد یکی از نواحی ثابت معتبر نیست؛ داده‌های دسترسی را بازبینی کنید.';
                break;
            }
            if (in_array($zoneType, ['entrance', 'exit'], true)
                && $x > self::EPSILON && $y > self::EPSILON
                && abs($x + $length - $siteLength) > self::EPSILON
                && abs($y + $width - $siteWidth) > self::EPSILON) {
                $issues[] = 'هر ورودی و خروجی باید به لبهٔ محدودهٔ سایت متصل باشد.';
                break;
            }
            if ($zoneType === 'obstacle') {
                foreach ($siteObstacles as $otherIndex => $otherZone) {
                    if ($otherIndex === $zoneIndex || !in_array((string) ($otherZone['zone_type'] ?? 'obstacle'), ['obstacle', 'aisle', 'entrance', 'exit'], true)) continue;
                    $overlapX = min($x + $length, (float) ($otherZone['x_m'] ?? 0) + (float) ($otherZone['length_m'] ?? 0))
                        - max($x, (float) ($otherZone['x_m'] ?? 0));
                    $overlapY = min($y + $width, (float) ($otherZone['y_m'] ?? 0) + (float) ($otherZone['width_m'] ?? 0))
                        - max($y, (float) ($otherZone['y_m'] ?? 0));
                    if ($overlapX > self::EPSILON && $overlapY > self::EPSILON) {
                        $issues[] = 'مانع ثابت با ناحیهٔ دیگری هم‌پوشانی دارد؛ مختصات موانع و راهروها را اصلاح کنید.';
                        break 2;
                    }
                }
            }
        }
        if ($issues) {
            return ['ready' => false, 'issues' => array_values(array_unique($issues)), 'warnings' => [], 'options' => []];
        }

        ksort($byName, SORT_STRING);
        $names = array_map('strval', array_keys($byName));
        $known = array_fill_keys($names, true);
        $flowByPair = [];
        $flowDegree = array_fill_keys($names, 0.0);
        $hasFlowData = false;
        foreach ($flows as $flow) {
            $from = (string) ($flow['from_area'] ?? '');
            $to = (string) ($flow['to_area'] ?? '');
            $quantity = $flow['load_moves'] ?? null;
            $period = (string) ($flow['flow_period'] ?? '');
            if (!isset($known[$from], $known[$to]) || $from === $to || !is_numeric($quantity) || (float) $quantity < 0) {
                $warnings[] = 'یک جریان ناقص یا ناسازگار از محاسبهٔ فاصلهٔ بار کنار گذاشته شد.';
                continue;
            }
            $weekly = $this->weeklyFlow((float) $quantity, $period, $workingDaysPerWeek);
            if ($weekly === null) {
                $warnings[] = 'جریان «' . $from . ' → ' . $to . '» دورهٔ قابل‌تبدیل ندارد و در رتبه‌بندی لحاظ نشد.';
                continue;
            }
            $key = $this->pairKey($from, $to);
            $flowByPair[$key] = ($flowByPair[$key] ?? 0.0) + $weekly;
            $flowDegree[$from] += $weekly;
            $flowDegree[$to] += $weekly;
            $hasFlowData = true;
        }

        $relationByPair = [];
        $relationDegree = array_fill_keys($names, ['A' => 0, 'E' => 0, 'I' => 0]);
        $relationshipCounts = ['A' => 0, 'E' => 0, 'I' => 0, 'O' => 0, 'U' => 0, 'X' => 0];
        foreach ($relationships as $relationship) {
            $a = (string) ($relationship['area_a'] ?? '');
            $b = (string) ($relationship['area_b'] ?? '');
            $code = strtoupper((string) ($relationship['closeness_code'] ?? ''));
            if (!isset($known[$a], $known[$b]) || $a === $b || !isset($relationshipCounts[$code])) {
                $warnings[] = 'یک رابطهٔ قدیمی یا ناسازگار از گزینه‌سازی کنار گذاشته شد.';
                continue;
            }
            $relationByPair[$this->pairKey($a, $b)] = $code;
            $relationshipCounts[$code]++;
            if (isset($relationDegree[$a][$code]) && in_array($code, ['A', 'E', 'I'], true)) {
                $relationDegree[$a][$code]++;
                $relationDegree[$b][$code]++;
            }
        }

        $orders = [
            'flow' => $names,
            'relationship' => $names,
            'compact' => $names,
        ];
        usort($orders['flow'], static fn(string $a, string $b): int =>
            ($flowDegree[$b] <=> $flowDegree[$a]) ?: ($byName[$b]['area_m2'] <=> $byName[$a]['area_m2']) ?: strcmp($a, $b)
        );
        usort($orders['relationship'], static function (string $a, string $b) use ($relationDegree, $flowDegree, $byName): int {
            foreach (['A', 'E', 'I'] as $code) {
                $difference = $relationDegree[$b][$code] <=> $relationDegree[$a][$code];
                if ($difference !== 0) return $difference;
            }
            return ($flowDegree[$b] <=> $flowDegree[$a])
                ?: ($byName[$b]['area_m2'] <=> $byName[$a]['area_m2'])
                ?: strcmp($a, $b);
        });
        usort($orders['compact'], static fn(string $a, string $b): int =>
            ($byName[$b]['area_m2'] <=> $byName[$a]['area_m2']) ?: ($flowDegree[$b] <=> $flowDegree[$a]) ?: strcmp($a, $b)
        );

        $specs = [
            ['key' => 'flow', 'label' => 'جریان‌محور', 'priority' => 'flow'],
            ['key' => 'relationship', 'label' => 'رابطه‌محور', 'priority' => 'relationship'],
            ['key' => 'compact', 'label' => 'فشرده‌سازی هندسی', 'priority' => 'compact'],
        ];
        $options = [];
        $signatures = [];
        foreach ($specs as $spec) {
            $layout = $this->construct($orders[$spec['key']], $byName, $flowByPair, $relationByPair, $spec['priority'], $siteBoundary, $siteObstacles);
            if ($layout === null) continue;
            $signatureParts = [];
            foreach ($layout as $name => $rect) {
                $signatureParts[] = $name . ':' . round($rect['x'], 4) . ':' . round($rect['y'], 4);
            }
            sort($signatureParts, SORT_STRING);
            $signature = implode('|', $signatureParts);
            if (isset($signatures[$signature])) continue;
            $signatures[$signature] = true;

            $metrics = $this->measure($layout, $flowByPair, $relationByPair);
            $access = $this->evaluateSiteAccess($layout, $siteObstacles);
            $options[] = [
                'label' => $spec['label'],
                'rectangles' => $layout,
                'width' => $metrics['width'],
                'height' => $metrics['height'],
                'flow_distance' => $metrics['flow_distance'],
                'envelope_area' => $metrics['envelope_area'],
                'adjacent' => $metrics['adjacent'],
                'x_violations' => $metrics['x_violations'],
                'boundary_fit' => $siteBoundary !== null,
                'access' => $access,
                'feasible' => $metrics['x_violations'] === 0 && $siteBoundary !== null && $access['feasible'],
                'pareto_rank' => null,
            ];
        }

        if (!$options) {
            return [
                'ready' => false,
                'issues' => ['هیچ‌یک از ترتیب‌های مقدماتی در محدودهٔ مستطیلی ثبت‌شده جا نگرفت؛ ابعاد فضاها یا محدوده را بازبینی کنید.'],
                'warnings' => array_values(array_unique($warnings)),
                'options' => [],
                'boundary_configured' => $siteBoundary !== null,
            ];
        }

        $this->assignParetoRanks($options);
        usort($options, static function (array $a, array $b): int {
            if ($a['feasible'] !== $b['feasible']) return $a['feasible'] ? -1 : 1;
            if ($a['pareto_rank'] !== $b['pareto_rank']) {
                if ($a['pareto_rank'] === null) return 1;
                if ($b['pareto_rank'] === null) return -1;
                return $a['pareto_rank'] <=> $b['pareto_rank'];
            }
            return ($a['flow_distance'] <=> $b['flow_distance']) ?: strcmp($a['label'], $b['label']);
        });

        $ratedPairCount = count($relationByPair);
        $possiblePairCount = intdiv(count($names) * (count($names) - 1), 2);
        if ($ratedPairCount < $possiblePairCount) {
            $warnings[] = 'رابطهٔ ثبت‌نشده به‌معنای U نیست؛ پوشش فعلی ' . $ratedPairCount . ' از ' . $possiblePairCount . ' زوج است.';
        }
        if (!$hasFlowData || array_sum($flowByPair) <= 0) {
            $warnings[] = 'جریان مثبت قابل‌استفاده ثبت نشده؛ گزینه‌ها با روابط و هندسه ساخته می‌شوند و معیار فاصلهٔ بار قدرت تفکیک ندارد.';
        }
        $warnings[] = 'برای تبدیل جریان به مبنای هفتگی، روز = روز کاری ثبت‌شده، ماه = ۱۲/۵۲ هفته و سال = ۵۲ هفته فرض شده است.';
        $warnings[] = 'دسترسی با شبکهٔ مستطیلی هم‌محور سنجیده می‌شود؛ عرض آزاد ثبت‌شده مبنای کاربر است و تأیید ضوابط قانونی، آتش‌نشانی، گردش وسیله و مسیر واقعی انجام نمی‌شود.';
        $warnings[] = 'گزینه‌ها هنگام مشاهده از داده‌های جاری ساخته می‌شوند و نسخهٔ ذخیره‌شده یا قابل‌ویرایش ندارند.';

        return [
            'ready' => count($options) > 0,
            'issues' => [],
            'warnings' => array_values(array_unique($warnings)),
            'options' => $options,
            'area_count' => count($names),
            'total_area' => array_sum(array_column($byName, 'area_m2')),
            'rated_pair_count' => $ratedPairCount,
            'possible_pair_count' => $possiblePairCount,
            'relationship_counts' => $relationshipCounts,
            'boundary_configured' => $siteBoundary !== null,
            'site_boundary' => $siteBoundary,
            'site_obstacles' => $siteObstacles,
        ];
    }

    /** Validate and score a user-positioned alternative while preserving the area-derived square footprints. */
    public function evaluateCustomLayout(
        array $areas,
        array $positions,
        array $flows,
        array $relationships,
        int $workingDaysPerWeek,
        ?array $siteBoundary,
        array $siteObstacles = []
    ): array {
        $length = is_numeric($siteBoundary['usable_length_m'] ?? null) ? (float) $siteBoundary['usable_length_m'] : 0.0;
        $width = is_numeric($siteBoundary['usable_width_m'] ?? null) ? (float) $siteBoundary['usable_width_m'] : 0.0;
        if ($length <= 0 || $width <= 0) throw new \InvalidArgumentException('برای بازنگری گزینه، ابتدا مرز مستطیلی سایت را ثبت کنید.');
        $boundary = ['usable_length_m' => $length, 'usable_width_m' => $width];

        $layout = [];
        foreach ($areas as $area) {
            $name = trim((string) ($area['name'] ?? ''));
            $size = $area['area_m2'] ?? null;
            $basis = trim((string) ($area['basis'] ?? ''));
            if ($name === '' || isset($layout[$name]) || !is_numeric($size) || (float) $size <= 0 || $basis === '') {
                throw new \InvalidArgumentException('دادهٔ فعالیت‌ها یا مبنای مساحت تغییر کرده است؛ نسخه را از گزینه‌های فعلی بسازید.');
            }
            if (!isset($positions[$name]) || !is_array($positions[$name])) {
                throw new \InvalidArgumentException('مختصات یکی از فعالیت‌ها ارسال نشده است.');
            }
            $x = $positions[$name]['x'] ?? null;
            $y = $positions[$name]['y'] ?? null;
            if (!is_numeric($x) || !is_numeric($y) || !is_finite((float) $x) || !is_finite((float) $y)) {
                throw new \InvalidArgumentException('مختصات فعالیت‌ها باید عددی معتبر باشند.');
            }
            $side = sqrt((float) $size);
            $rectangle = [
                'name' => $name,
                'area_m2' => (float) $size,
                'basis' => $basis,
                'width' => $side,
                'height' => $side,
                'x' => (float) $x,
                'y' => (float) $y,
            ];
            if (!$this->withinBoundary($rectangle, $boundary)) {
                throw new \InvalidArgumentException('یکی از بلوک‌ها با مختصات جدید از مرز سایت بیرون می‌رود.');
            }
            if ($this->overlapsAny($rectangle, $layout)) {
                throw new \InvalidArgumentException('بلوک‌های فعالیت نباید با یکدیگر هم‌پوشانی داشته باشند.');
            }
            if ($this->overlapsObstacles($rectangle, $siteObstacles)) {
                throw new \InvalidArgumentException('یکی از بلوک‌ها با مانع یا ناحیهٔ ممنوع تداخل دارد.');
            }
            $layout[$name] = $rectangle;
        }
        if (count($layout) < 2 || count($layout) !== count($positions)) {
            throw new \InvalidArgumentException('فهرست فعالیت‌های نسخه با فعالیت‌های فعلی پروژه یکسان نیست.');
        }

        $known = array_fill_keys(array_keys($layout), true);
        $flowByPair = [];
        foreach ($flows as $flow) {
            $from = (string) ($flow['from_area'] ?? '');
            $to = (string) ($flow['to_area'] ?? '');
            $quantity = $flow['load_moves'] ?? null;
            if (!isset($known[$from], $known[$to]) || $from === $to || !is_numeric($quantity) || (float) $quantity < 0) continue;
            $weekly = $this->weeklyFlow((float) $quantity, (string) ($flow['flow_period'] ?? ''), $workingDaysPerWeek);
            if ($weekly === null) continue;
            $key = $this->pairKey($from, $to);
            $flowByPair[$key] = ($flowByPair[$key] ?? 0.0) + $weekly;
        }
        $relationByPair = [];
        foreach ($relationships as $relationship) {
            $a = (string) ($relationship['area_a'] ?? '');
            $b = (string) ($relationship['area_b'] ?? '');
            $code = strtoupper((string) ($relationship['closeness_code'] ?? ''));
            if (isset($known[$a], $known[$b]) && $a !== $b && in_array($code, ['A', 'E', 'I', 'O', 'U', 'X'], true)) {
                $relationByPair[$this->pairKey($a, $b)] = $code;
            }
        }
        $metrics = $this->measure($layout, $flowByPair, $relationByPair);
        $access = $this->evaluateSiteAccess($layout, $siteObstacles);
        ksort($layout, SORT_STRING);
        return [
            'label' => 'بازنگری دستی',
            'rectangles' => $layout,
            'width' => $metrics['width'],
            'height' => $metrics['height'],
            'flow_distance' => $metrics['flow_distance'],
            'envelope_area' => $metrics['envelope_area'],
            'adjacent' => $metrics['adjacent'],
            'x_violations' => $metrics['x_violations'],
            'boundary_fit' => true,
            'access' => $access,
            'feasible' => $metrics['x_violations'] === 0 && $access['feasible'],
            'pareto_rank' => null,
        ];
    }

    /** Check that aisle rectangles form a connected entry-to-exit network touching every activity block. */
    private function evaluateSiteAccess(array $layout, array $zones): array
    {
        $aisles = [];
        $entries = [];
        $exits = [];
        foreach ($zones as $zone) {
            $type = (string) ($zone['zone_type'] ?? 'obstacle');
            if (!in_array($type, ['aisle', 'entrance', 'exit'], true)) continue;
            $rect = [
                'x' => (float) ($zone['x_m'] ?? 0), 'y' => (float) ($zone['y_m'] ?? 0),
                'width' => (float) ($zone['length_m'] ?? 0), 'height' => (float) ($zone['width_m'] ?? 0),
            ];
            if ($type === 'aisle') $aisles[] = $rect;
            elseif ($type === 'entrance') $entries[] = $rect;
            else $exits[] = $rect;
        }
        $configured = $aisles !== [] && $entries !== [] && $exits !== [];
        $networkConnected = false;
        $accessibleAisles = [];
        if ($configured) {
            $nodes = array_merge($entries, $aisles, $exits);
            $seen = [0 => true];
            $queue = [0];
            while ($queue) {
                $current = array_pop($queue);
                foreach ($nodes as $index => $candidate) {
                    if (!isset($seen[$index]) && $this->rectanglesConnect($nodes[$current], $candidate)) {
                        $seen[$index] = true;
                        $queue[] = $index;
                    }
                }
            }
            $networkConnected = count($seen) === count($nodes);
            foreach ($aisles as $index => $_) if (isset($seen[count($entries) + $index])) $accessibleAisles[] = $aisles[$index];
        }
        $inaccessible = [];
        if ($configured && $networkConnected) {
            foreach ($layout as $name => $block) {
                $touches = false;
                foreach ($accessibleAisles as $aisle) if ($this->rectanglesShareEdge($block, $aisle)) { $touches = true; break; }
                if (!$touches) $inaccessible[] = (string) $name;
            }
        } else {
            $inaccessible = array_map('strval', array_keys($layout));
        }
        $allAreasAccessible = $configured && $networkConnected && $inaccessible === [];
        return [
            'configured' => $configured, 'network_connected' => $networkConnected,
            'all_areas_accessible' => $allAreasAccessible, 'feasible' => $allAreasAccessible,
            'aisle_count' => count($aisles), 'entrance_count' => count($entries), 'exit_count' => count($exits),
            'inaccessible_areas' => $inaccessible,
        ];
    }

    private function rectanglesConnect(array $a, array $b): bool
    {
        $overlapX = min($a['x'] + $a['width'], $b['x'] + $b['width']) - max($a['x'], $b['x']);
        $overlapY = min($a['y'] + $a['height'], $b['y'] + $b['height']) - max($a['y'], $b['y']);
        return ($overlapX > self::EPSILON && $overlapY >= -self::EPSILON)
            || ($overlapY > self::EPSILON && $overlapX >= -self::EPSILON);
    }

    private function rectanglesShareEdge(array $a, array $b): bool
    {
        $overlapX = min($a['x'] + $a['width'], $b['x'] + $b['width']) - max($a['x'], $b['x']);
        $overlapY = min($a['y'] + $a['height'], $b['y'] + $b['height']) - max($a['y'], $b['y']);
        return ($overlapX > self::EPSILON && (abs($a['y'] + $a['height'] - $b['y']) <= self::EPSILON || abs($b['y'] + $b['height'] - $a['y']) <= self::EPSILON))
            || ($overlapY > self::EPSILON && (abs($a['x'] + $a['width'] - $b['x']) <= self::EPSILON || abs($b['x'] + $b['width'] - $a['x']) <= self::EPSILON));
    }

    /** @return array<string,array{name:string,area_m2:float,width:float,height:float,x:float,y:float}>|null */
    private function construct(array $order, array $areas, array $flows, array $relationships, string $priority, ?array $siteBoundary, array $siteObstacles): ?array
    {
        $layout = [];
        foreach ($order as $name) {
            $block = $areas[$name];
            if (!$layout) {
                $starts = [[0.0, 0.0]];
                foreach ($siteObstacles as $obstacle) {
                    $ox = (float) $obstacle['x_m']; $oy = (float) $obstacle['y_m'];
                    $ow = (float) $obstacle['length_m']; $oh = (float) $obstacle['width_m'];
                    $starts[] = [$ox + $ow, $oy];
                    $starts[] = [$ox, $oy + $oh];
                    $starts[] = [$ox - $block['width'], $oy];
                    $starts[] = [$ox, $oy - $block['height']];
                }
                $placed = false;
                foreach ($starts as [$startX, $startY]) {
                    $candidate = $block;
                    $candidate['x'] = $startX; $candidate['y'] = $startY;
                    if (!$this->withinBoundary($candidate, $siteBoundary) || $this->overlapsObstacles($candidate, $siteObstacles)) continue;
                    $layout[$name] = $candidate;
                    $placed = true;
                    break;
                }
                if (!$placed) return null;
                continue;
            }

            $candidates = [];
            foreach ($layout as $placed) {
                $x = $placed['x'];
                $y = $placed['y'];
                $w = $placed['width'];
                $h = $placed['height'];
                $newW = $block['width'];
                $newH = $block['height'];
                foreach ([
                    [$x + $w, $y], [$x + $w, $y + $h - $newH],
                    [$x, $y + $h], [$x + $w - $newW, $y + $h],
                    [$x - $newW, $y], [$x - $newW, $y + $h - $newH],
                    [$x, $y - $newH], [$x + $w - $newW, $y - $newH],
                ] as [$candidateX, $candidateY]) {
                    $candidate = $block;
                    $candidate['x'] = $candidateX;
                    $candidate['y'] = $candidateY;
                    if (!$this->withinBoundary($candidate, $siteBoundary)) continue;
                    if ($this->overlapsAny($candidate, $layout)) continue;
                    if ($this->overlapsObstacles($candidate, $siteObstacles)) continue;
                    $key = round($candidateX, 6) . ':' . round($candidateY, 6);
                    $candidates[$key] = $candidate;
                }
            }
            foreach ($siteObstacles as $obstacle) {
                $ox = (float) $obstacle['x_m']; $oy = (float) $obstacle['y_m'];
                $ow = (float) $obstacle['length_m']; $oh = (float) $obstacle['width_m'];
                foreach ([[$ox - $block['width'], $oy], [$ox + $ow, $oy], [$ox, $oy - $block['height']], [$ox, $oy + $oh]] as [$candidateX, $candidateY]) {
                    $candidate = $block; $candidate['x'] = $candidateX; $candidate['y'] = $candidateY;
                    if (!$this->withinBoundary($candidate, $siteBoundary) || $this->overlapsAny($candidate, $layout) || $this->overlapsObstacles($candidate, $siteObstacles)) continue;
                    $candidates[round($candidateX, 6) . ':' . round($candidateY, 6)] = $candidate;
                }
            }
            if (!$candidates) return null;

            $best = null;
            $bestTuple = null;
            foreach ($candidates as $candidate) {
                $candidateLayout = $layout;
                $candidateLayout[$name] = $candidate;
                $stats = $this->measure($candidateLayout, $flows, $relationships);
                $tuple = match ($priority) {
                    'relationship' => [$stats['x_violations'], -$stats['adjacent']['A'], -$stats['adjacent']['E'], -$stats['adjacent']['I'], $stats['flow_distance'], $stats['width'] * $stats['height']],
                    'compact' => [$stats['x_violations'], $stats['width'] * $stats['height'], $stats['flow_distance'], -$stats['adjacent']['A'], -$stats['adjacent']['E'], -$stats['adjacent']['I']],
                    default => [$stats['x_violations'], $stats['flow_distance'], -$stats['adjacent']['A'], -$stats['adjacent']['E'], -$stats['adjacent']['I'], $stats['width'] * $stats['height']],
                };
                if ($bestTuple === null || $this->compareTuples($tuple, $bestTuple) < 0) {
                    $best = $candidate;
                    $bestTuple = $tuple;
                }
            }
            if ($best === null) return null;
            $layout[$name] = $best;
        }

        if ($siteBoundary === null) {
            $minX = min(array_column($layout, 'x'));
            $minY = min(array_column($layout, 'y'));
            foreach ($layout as &$rect) {
                $rect['x'] -= $minX;
                $rect['y'] -= $minY;
            }
            unset($rect);
        }
        ksort($layout, SORT_STRING);
        return $layout;
    }

    private function withinBoundary(array $rectangle, ?array $siteBoundary): bool
    {
        if ($siteBoundary === null) return true;
        return $rectangle['x'] >= -self::EPSILON
            && $rectangle['y'] >= -self::EPSILON
            && $rectangle['x'] + $rectangle['width'] <= (float) $siteBoundary['usable_length_m'] + self::EPSILON
            && $rectangle['y'] + $rectangle['height'] <= (float) $siteBoundary['usable_width_m'] + self::EPSILON;
    }

    private function compareTuples(array $a, array $b): int
    {
        foreach ($a as $index => $value) {
            if (abs($value - $b[$index]) > self::EPSILON) return $value <=> $b[$index];
        }
        return 0;
    }

    private function overlapsAny(array $candidate, array $layout): bool
    {
        foreach ($layout as $other) {
            $overlapX = $candidate['x'] < $other['x'] + $other['width'] - self::EPSILON
                && $candidate['x'] + $candidate['width'] > $other['x'] + self::EPSILON;
            $overlapY = $candidate['y'] < $other['y'] + $other['height'] - self::EPSILON
                && $candidate['y'] + $candidate['height'] > $other['y'] + self::EPSILON;
            if ($overlapX && $overlapY) return true;
        }
        return false;
    }

    private function overlapsObstacles(array $candidate, array $obstacles): bool
    {
        foreach ($obstacles as $obstacle) {
            $overlapX = $candidate['x'] < (float) $obstacle['x_m'] + (float) $obstacle['length_m'] - self::EPSILON
                && $candidate['x'] + $candidate['width'] > (float) $obstacle['x_m'] + self::EPSILON;
            $overlapY = $candidate['y'] < (float) $obstacle['y_m'] + (float) $obstacle['width_m'] - self::EPSILON
                && $candidate['y'] + $candidate['height'] > (float) $obstacle['y_m'] + self::EPSILON;
            if ($overlapX && $overlapY) return true;
        }
        return false;
    }

    /** @return array{width:float,height:float,envelope_area:float,flow_distance:float,adjacent:array{A:int,E:int,I:int},x_violations:int} */
    private function measure(array $layout, array $flows, array $relationships): array
    {
        $minX = min(array_column($layout, 'x'));
        $minY = min(array_column($layout, 'y'));
        $maxX = max(array_map(static fn(array $rect): float => $rect['x'] + $rect['width'], $layout));
        $maxY = max(array_map(static fn(array $rect): float => $rect['y'] + $rect['height'], $layout));
        $flowDistance = 0.0;
        foreach ($flows as $key => $weeklyFlow) {
            [$a, $b] = explode("\0", $key, 2);
            if (!isset($layout[$a], $layout[$b])) continue;
            $centerAX = $layout[$a]['x'] + $layout[$a]['width'] / 2;
            $centerAY = $layout[$a]['y'] + $layout[$a]['height'] / 2;
            $centerBX = $layout[$b]['x'] + $layout[$b]['width'] / 2;
            $centerBY = $layout[$b]['y'] + $layout[$b]['height'] / 2;
            $flowDistance += $weeklyFlow * (abs($centerAX - $centerBX) + abs($centerAY - $centerBY));
        }

        $adjacent = ['A' => 0, 'E' => 0, 'I' => 0];
        $xViolations = 0;
        foreach ($relationships as $key => $code) {
            if (!in_array($code, ['A', 'E', 'I', 'X'], true)) continue;
            [$a, $b] = explode("\0", $key, 2);
            if (!isset($layout[$a], $layout[$b]) || !$this->shareEdge($layout[$a], $layout[$b])) continue;
            if ($code === 'X') $xViolations++;
            else $adjacent[$code]++;
        }

        return [
            'width' => $maxX - $minX,
            'height' => $maxY - $minY,
            'envelope_area' => ($maxX - $minX) * ($maxY - $minY),
            'flow_distance' => $flowDistance,
            'adjacent' => $adjacent,
            'x_violations' => $xViolations,
        ];
    }

    private function shareEdge(array $a, array $b): bool
    {
        $verticalOverlap = min($a['y'] + $a['height'], $b['y'] + $b['height']) - max($a['y'], $b['y']);
        $horizontalOverlap = min($a['x'] + $a['width'], $b['x'] + $b['width']) - max($a['x'], $b['x']);
        $touchesVertically = abs(($a['x'] + $a['width']) - $b['x']) <= self::EPSILON
            || abs(($b['x'] + $b['width']) - $a['x']) <= self::EPSILON;
        $touchesHorizontally = abs(($a['y'] + $a['height']) - $b['y']) <= self::EPSILON
            || abs(($b['y'] + $b['height']) - $a['y']) <= self::EPSILON;
        return ($touchesVertically && $verticalOverlap > self::EPSILON)
            || ($touchesHorizontally && $horizontalOverlap > self::EPSILON);
    }

    private function weeklyFlow(float $quantity, string $period, int $workingDaysPerWeek): ?float
    {
        return match ($period) {
            'day' => $quantity * max(1, min(7, $workingDaysPerWeek)),
            'week' => $quantity,
            'month' => $quantity * 12 / 52,
            'year' => $quantity / 52,
            default => null,
        };
    }

    private function pairKey(string $a, string $b): string
    {
        if (strcmp($a, $b) > 0) [$a, $b] = [$b, $a];
        return $a . "\0" . $b;
    }

    private function assignParetoRanks(array &$options): void
    {
        $remaining = [];
        foreach ($options as $index => $option) {
            if ($option['feasible']) $remaining[] = $index;
        }
        $rank = 1;
        while ($remaining) {
            $front = [];
            foreach ($remaining as $candidateIndex) {
                $dominated = false;
                foreach ($remaining as $otherIndex) {
                    if ($otherIndex !== $candidateIndex && $this->dominates($options[$otherIndex], $options[$candidateIndex])) {
                        $dominated = true;
                        break;
                    }
                }
                if (!$dominated) $front[] = $candidateIndex;
            }
            if (!$front) break;
            foreach ($front as $index) $options[$index]['pareto_rank'] = $rank;
            $remaining = array_values(array_diff($remaining, $front));
            $rank++;
        }
    }

    private function dominates(array $a, array $b): bool
    {
        $noWorse = $a['flow_distance'] <= $b['flow_distance'] + self::EPSILON
            && $a['envelope_area'] <= $b['envelope_area'] + self::EPSILON
            && $a['adjacent']['A'] >= $b['adjacent']['A']
            && $a['adjacent']['E'] >= $b['adjacent']['E']
            && $a['adjacent']['I'] >= $b['adjacent']['I'];
        $strictlyBetter = $a['flow_distance'] < $b['flow_distance'] - self::EPSILON
            || $a['envelope_area'] < $b['envelope_area'] - self::EPSILON
            || $a['adjacent']['A'] > $b['adjacent']['A']
            || $a['adjacent']['E'] > $b['adjacent']['E']
            || $a['adjacent']['I'] > $b['adjacent']['I'];
        return $noWorse && $strictlyBetter;
    }
}
