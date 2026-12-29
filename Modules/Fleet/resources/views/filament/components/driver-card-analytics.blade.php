@php
    $record = $getRecord();
    $chart = is_array($record?->activity_chart) ? $record->activity_chart : [];
    $violations = is_array($record?->violations) ? $record->violations : [];
    $vehicles = is_array($record?->vehicles_used) ? $record->vehicles_used : [];
@endphp

<div class="space-y-6">
    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                График активности водителя (Режим труда и отдыха, часы)
            </h4>
            <div class="flex items-center gap-3 text-[11px]">
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-rose-500"></span> Вождение</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span> Работа</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-sky-400"></span> Готовность</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span> Отдых</span>
            </div>
        </div>

        @if (! empty($chart))
            <div class="space-y-2.5">
                @foreach ($chart as $day)
                    @php
                        $dPct = min(100, round(((float) ($day['driving_hours'] ?? 0) / 24) * 100, 1));
                        $wPct = min(100, round(((float) ($day['work_hours'] ?? 0) / 24) * 100, 1));
                        $aPct = min(100, round(((float) ($day['availability_hours'] ?? 0) / 24) * 100, 1));
                        $rPct = max(0, 100 - $dPct - $wPct - $aPct);
                    @endphp
                    <div class="flex items-center gap-3 text-xs">
                        <div class="w-12 font-mono font-semibold text-gray-600 dark:text-gray-300">{{ $day['date'] ?? '' }}</div>
                        <div class="flex-1 h-5 rounded-lg overflow-hidden flex bg-gray-100 dark:bg-gray-800">
                            @if ($dPct > 0)
                                <div style="width: {{ $dPct }}%" class="bg-rose-500 text-white text-[10px] flex items-center justify-center font-bold">{{ $day['driving_hours'] }}ч</div>
                            @endif
                            @if ($wPct > 0)
                                <div style="width: {{ $wPct }}%" class="bg-amber-500"></div>
                            @endif
                            @if ($aPct > 0)
                                <div style="width: {{ $aPct }}%" class="bg-sky-400"></div>
                            @endif
                            @if ($rPct > 0)
                                <div style="width: {{ $rPct }}%" class="bg-emerald-500/85 text-white text-[10px] flex items-center justify-center">{{ $day['rest_hours'] }}ч</div>
                            @endif
                        </div>
                        <div class="w-24 text-right text-[11px] text-gray-500">Руль: <b>{{ $day['driving_hours'] ?? 0 }} ч</b></div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-gray-400">Данные графика появятся после считывания карты СКЗИ.</p>
        @endif
    </div>

    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
        <h4 class="text-sm font-bold text-gray-900 dark:text-white mb-3">Выявленные нарушения режима труда и отдыха ({{ count($violations) }})</h4>
        @if (! empty($violations))
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-800 text-gray-500">
                        <th class="py-2 pr-3">Дата</th>
                        <th class="py-2 pr-3">Код</th>
                        <th class="py-2 pr-3">Критичность</th>
                        <th class="py-2 pr-3">Нарушение</th>
                        <th class="py-2">Детали</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($violations as $v)
                        <tr>
                            <td class="py-2 pr-3 font-mono">{{ $v['date'] ?? '' }}</td>
                            <td class="py-2 pr-3 font-mono text-gray-500">{{ $v['code'] ?? '' }}</td>
                            <td class="py-2 pr-3"><span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-rose-100 text-rose-700">{{ $v['severity'] ?? 'Средняя' }}</span></td>
                            <td class="py-2 pr-3 font-semibold">{{ $v['title'] ?? '' }}</td>
                            <td class="py-2 text-gray-600 dark:text-gray-300">{{ $v['details'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="text-xs text-emerald-600 font-medium">Нарушений режима труда и отдыха не зафиксировано.</div>
        @endif
    </div>

    <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-4">
        <h4 class="text-sm font-bold text-gray-900 dark:text-white mb-3">На каких автомобилях ездил водитель</h4>
        @if (! empty($vehicles))
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-800 text-gray-500">
                        <th class="py-2 pr-3">Госномер ТС</th>
                        <th class="py-2 pr-3">Марка / Модель</th>
                        <th class="py-2 pr-3">Период работы</th>
                        <th class="py-2 text-right">Пробег по карте</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($vehicles as $veh)
                        <tr>
                            <td class="py-2 pr-3 font-bold text-primary-600">{{ $veh['plate_number'] ?? '—' }}</td>
                            <td class="py-2 pr-3">{{ $veh['vehicle_name'] ?? '—' }}</td>
                            <td class="py-2 pr-3 text-gray-500">{{ $veh['period'] ?? '—' }}</td>
                            <td class="py-2 text-right font-semibold">{{ number_format((int) ($veh['km'] ?? 0), 0, '.', ' ') }} км</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="text-xs text-gray-400">Записи об использовании ТС отсутствуют.</p>
        @endif
    </div>
</div>