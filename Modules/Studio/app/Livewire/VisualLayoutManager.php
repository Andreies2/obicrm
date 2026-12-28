<?php

namespace Modules\Studio\Livewire;

use Filament\Notifications\Notification;
use Livewire\Component;
use Modules\Studio\Models\CustomField;
use Modules\Studio\Services\EntityFieldSyncService;

class VisualLayoutManager extends Component
{
    public string $entityCode;
    public string $activeLayout = 'detail';
    public string $newSectionName = '';
    public array $customSections = array();

    public function mount(string $entityCode): void
    {
        $this->entityCode = $entityCode;
        EntityFieldSyncService::syncEntity($entityCode);
    }

    public function setLayout(string $layout): void
    {
        $this->activeLayout = $layout;
    }

    public function addSection(): void
    {
        $name = trim($this->newSectionName);
        if ($name === '') {
            $name = 'Новая панель ' . (count($this->customSections) + 1);
        }
        if (! in_array($name, $this->customSections, true)) {
            $this->customSections[] = $name;
        }
        $this->newSectionName = '';
    }

    private function visibilityColumn(): string
    {
        return match ($this->activeLayout) {
            'list', 'listSmall' => 'show_in_list',
            'filters' => 'show_in_filter',
            'massUpdate' => 'show_in_mass_update',
            default => 'show_in_detail',
        };
    }

    public function moveField(int $fieldId, string $targetZone, int $newOrder = 999): void
    {
        $field = CustomField::where('entity_code', $this->entityCode)->find($fieldId);
        if (! $field) {
            return;
        }

        $col = $this->visibilityColumn();

        if ($targetZone === '__available__') {
            $field->update(array($col => false));
            return;
        }

        $upd = array(
            $col => true,
            'sort_order' => $newOrder,
        );

        if (! in_array($this->activeLayout, array('list', 'listSmall', 'filters', 'massUpdate'), true)) {
            $upd['section_name'] = $targetZone;
        }

        $field->update($upd);
        $this->resequence($targetZone);
    }

    public function toggleSpan(int $fieldId): void
    {
        $field = CustomField::where('entity_code', $this->entityCode)->find($fieldId);
        if ($field) {
            $field->update(array('column_span' => $field->column_span === 2 ? 1 : 2));
        }
    }

    public function resetDefaults(): void
    {
        EntityFieldSyncService::syncEntity($this->entityCode);
        Notification::make()
            ->title('Настройки макета восстановлены по умолчанию')
            ->success()
            ->send();
    }

    public function notifySaved(): void
    {
        Notification::make()
            ->title('Макет успешно сохранён')
            ->success()
            ->send();
    }

    private function resequence(string $sectionName): void
    {
        $col = $this->visibilityColumn();
        $q = CustomField::where('entity_code', $this->entityCode)
            ->where($col, true)
            ->orderBy('sort_order')
            ->orderBy('id');

        if (! in_array($this->activeLayout, array('list', 'listSmall', 'filters', 'massUpdate'), true)) {
            $q->where('section_name', $sectionName);
        }

        foreach ($q->get() as $idx => $f) {
            $f->updateQuietly(array('sort_order' => ($idx + 1) * 10));
        }
    }

    public function getLayoutMenuProperty(): array
    {
        return array(
            'list' => 'Список',
            'detail' => 'Детализация',
            'listSmall' => 'Список (сжатый)',
            'detailSmall' => 'Детализация (сжатая)',
            'sidePanels' => 'Поля боковой панели',
            'bottomPanels' => 'Нижняя панель',
            'filters' => 'Фильтры поиска',
            'massUpdate' => 'Массовое обновление',
        );
    }

    public function getLayoutStateProperty(): array
    {
        $col = $this->visibilityColumn();
        $all = CustomField::where('entity_code', $this->entityCode)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $available = $all->where($col, false)->values();
        $active = $all->where($col, true)->values();

        $isFlatList = in_array($this->activeLayout, array('list', 'listSmall', 'filters', 'massUpdate'), true);

        if ($isFlatList) {
            $title = $this->layoutMenu[$this->activeLayout] ?? 'Список';
            return array(
                'is_flat' => true,
                'sections' => array($title => $active),
                'available' => $available,
            );
        }

        $sections = array();
        foreach ($active as $f) {
            $sec = $f->section_name ?: 'Основная информация';
            $sections[$sec][] = $f;
        }

        foreach ($this->customSections as $cs) {
            if (! isset($sections[$cs])) {
                $sections[$cs] = array();
            }
        }

        if (empty($sections)) {
            $sections['Основная информация'] = array();
        }

        return array(
            'is_flat' => false,
            'sections' => $sections,
            'available' => $available,
        );
    }

    public function render()
    {
        return view('studio::livewire.visual-layout-manager');
    }
}