<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Core\Services\SystemUpdateService;

class UpdateObicrmCommand extends Command
{
    protected $signature = 'obicrm:update {--check : Только проверить наличие обновлений без установки}';
    protected $description = 'Проверка и установка обновлений ObiCRM из GitHub';

    public function handle(): int
    {
        $check = SystemUpdateService::checkUpdates();
        $this->info($check['message']);

        if ($this->option('check') || ! ($check['has_update'] ?? false)) {
            return self::SUCCESS;
        }

        $this->warn('Запускаю скачивание и установку обновления...');
        $res = SystemUpdateService::installUpdate();
        $this->line($res['log'] ?? '');

        if ($res['ok']) {
            $this->info($res['message']);
            return self::SUCCESS;
        }

        $this->error($res['message']);
        return self::FAILURE;
    }
}