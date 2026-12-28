<?php

namespace Modules\Core\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CrmRecordUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $entity,
        public int|string $recordId,
        public string $action,
        public string $label,
        public ?int $companyId = null,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('obicrm.realtime'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'record.updated';
    }
}