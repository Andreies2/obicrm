<?php

namespace Modules\AiAgents\Livewire;

use Livewire\Component;
use Modules\AiAgents\Models\AiAgent;
use Modules\AiAgents\Models\AiKnowledgeEntry;
use Modules\AiAgents\Services\AiAgentEngineService;
use Modules\Core\Services\SpellcheckService;

class AiAssistantWidget extends Component
{
    public bool $isOpen = false;
    public string $activeTab = 'chat';
    public string $message = '';
    public array $history = [];

    public string $trainTopic = '';
    public string $trainQuestion = '';
    public string $trainAnswer = '';
    public ?string $trainNotice = null;

    public string $spellSource = '';
    public string $spellResult = '';
    public ?string $spellNotice = null;

    public function mount(): void
    {
        $agent = $this->getActiveAgent();
        $agentName = $agent?->name ?? 'ИИ-ассистент ObiCRM';
        $this->history = [
            [
                'role' => 'assistant',
                'text' => "Привет! Я {$agentName}. Помогу по заявкам, контрагентам, автопарку, складам, СКЗИ и проверю орфографию текста.",
            ],
        ];
    }

    public function toggle(): void
    {
        $this->isOpen = ! $this->isOpen;
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->trainNotice = null;
        $this->spellNotice = null;
    }

    public function sendMessage(): void
    {
        $text = trim($this->message);
        if ($text === '') {
            return;
        }

        $this->history[] = ['role' => 'user', 'text' => $text];
        $this->message = '';

        $agent = $this->getActiveAgent();
        if (! $agent) {
            $this->history[] = [
                'role' => 'assistant',
                'text' => 'Активный AI-агент не настроен. Создайте агента в разделе «AI Agent RU → AI-агенты».',
            ];
            return;
        }

        $result = AiAgentEngineService::ask($agent, $text, 'widget');
        $this->history[] = ['role' => 'assistant', 'text' => $result['reply']];
    }

    public function saveTraining(): void
    {
        if (trim($this->trainQuestion) === '' || trim($this->trainAnswer) === '') {
            $this->trainNotice = 'Заполните вопрос/ситуацию и эталонный ответ.';
            return;
        }

        $agent = $this->getActiveAgent();
        AiKnowledgeEntry::create([
            'ai_agent_id' => $agent?->id,
            'topic' => trim($this->trainTopic) ?: 'Общее',
            'question_pattern' => trim($this->trainQuestion),
            'answer_solution' => trim($this->trainAnswer),
            'source' => 'manual',
            'is_approved' => true,
        ]);

        $this->trainTopic = '';
        $this->trainQuestion = '';
        $this->trainAnswer = '';
        $this->trainNotice = 'Знание сохранено в базу ИИ и сразу учитывается в ответах.';
    }

    public function runSpellcheck(): void
    {
        $res = SpellcheckService::proofread($this->spellSource);
        if (! $res['ok']) {
            $this->spellNotice = $res['notes'];
            return;
        }

        $this->spellResult = $res['corrected'];
        $this->spellNotice = $res['notes'];
    }

    public function getActiveAgent(): ?AiAgent
    {
        return AiAgent::where('is_active', true)->first();
    }

    public function render()
    {
        return view('aiagents::livewire.ai-assistant-widget', [
            'agent' => $this->getActiveAgent(),
        ]);
    }
}