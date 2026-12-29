<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Modules\Core\Models\SystemSetting;
use Throwable;

class SystemUpdateService
{
    public const REPO = 'Andreies2/obicrm';
    public const BRANCH = 'main';

    public static function getLocalVersion(): array
    {
        $base = base_path();
        $tag = trim((string) @shell_exec("git -C \"{}\" describe --tags --abbrev=0 2>&1"));
        $hash = trim((string) @shell_exec("git -C \"{}\" rev-parse --short HEAD 2>&1"));
        $fullHash = trim((string) @shell_exec("git -C \"{}\" rev-parse HEAD 2>&1"));
        $date = trim((string) @shell_exec("git -C \"{}\" log -1 --format=%ci 2>&1"));
        $msg = trim((string) @shell_exec("git -C \"{}\" log -1 --format=%s 2>&1"));

        if (! preg_match('/^[0-9a-f]{7,40}$/i', $fullHash)) {
            $hash = 'local';
            $fullHash = '';
            $date = '';
            $msg = 'Локальная сборка';
        }
        if (str_contains(strtolower($tag), 'fatal:') || $tag === '') {
            $tag = '';
        }

        return array(
            'tag' => $tag,
            'short_hash' => $tag !== '' ? "{} ({})" : $hash,
            'full_hash' => $fullHash,
            'date' => $date,
            'message' => $msg,
        );
    }

    public static function checkUpdates(): array
    {
        $local = self::getLocalVersion();

        try {
            $baseApi = implode('', ['https:', '//', 'api.', 'github.', 'com', '/repos/']) . self::REPO;

            $client = Http::withoutVerifying()
                ->timeout(12)
                ->withHeaders(array(
                    'Accept' => 'application/vnd.github.v3+json',
                    'User-Agent' => 'ObiCRM-Updater',
                ));

            $relResp = $client->get($baseApi . '/releases/latest');

            if ($relResp->successful()) {
                $rel = $relResp->json();
                $tagName = trim((string) ($rel['tag_name'] ?? ''));
                $relTitle = trim((string) ($rel['name'] ?? $tagName));
                $relNotes = trim((string) ($rel['body'] ?? ''));
                $relDate = (string) ($rel['published_at'] ?? '');

                $hasUpdate = $tagName !== '' && $tagName !== $local['tag'];

                $result = array(
                    'ok' => true,
                    'has_update' => $hasUpdate,
                    'local' => $local,
                    'remote' => array(
                        'short_hash' => $tagName,
                        'full_hash' => $tagName,
                        'date' => $relDate,
                        'message' => $relTitle . ($relNotes !== '' ? " — {$relNotes}" : ''),
                    ),
                    'checked_at' => now()->format('d.m.Y H:i:s'),
                    'message' => $hasUpdate
                        ? "Доступен новый релиз {$tagName}: {$relTitle}"
                        : "Установлен актуальный релиз ({$tagName}).",
                );

                Cache::put('obicrm_update_check_status', $result, 1800);
                return $result;
            }

            $resp = $client->get($baseApi . '/commits/' . self::BRANCH);

            if (! $resp->successful()) {
                return array(
                    'ok' => false,
                    'has_update' => false,
                    'local' => $local,
                    'message' => 'Не удалось связаться с GitHub (HTTP ' . $resp->status() . ').',
                );
            }

            $data = $resp->json();
            $remoteFull = (string) ($data['sha'] ?? '');
            $remoteShort = substr($remoteFull, 0, 7);
            $remoteMsg = (string) ($data['commit']['message'] ?? '');
            $remoteDate = (string) ($data['commit']['author']['date'] ?? '');

            $hasUpdate = $remoteFull !== '' && $local['full_hash'] !== '' && $remoteFull !== $local['full_hash'];

            $result = array(
                'ok' => true,
                'has_update' => $hasUpdate,
                'local' => $local,
                'remote' => array(
                    'short_hash' => $remoteShort,
                    'full_hash' => $remoteFull,
                    'date' => $remoteDate,
                    'message' => $remoteMsg,
                ),
                'checked_at' => now()->format('d.m.Y H:i:s'),
                'message' => $hasUpdate
                    ? "Доступно новое обновление ({$remoteShort}): {$remoteMsg}"
                    : "Установлена актуальная версия системы ({$local['short_hash']}).",
            );

            Cache::put('obicrm_update_check_status', $result, 1800);
            return $result;
        } catch (Throwable $e) {
            return array(
                'ok' => false,
                'has_update' => false,
                'local' => $local,
                'message' => 'Ошибка проверки обновлений: ' . $e->getMessage(),
            );
        }
    }

    public static function installUpdate(): array
    {
        $base = base_path();
        $log = array();

        try {
            $sqlitePath = database_path('database.sqlite');
            if (File::exists($sqlitePath)) {
                $backupDir = storage_path('app/backups');
                File::ensureDirectoryExists($backupDir);
                $backupFile = $backupDir . DIRECTORY_SEPARATOR . 'pre_update_' . now()->format('Ymd_His') . '.sqlite';
                File::copy($sqlitePath, $backupFile);
                $log[] = '1/4 Создана резервная копия БД: ' . basename($backupFile);
            }

            @shell_exec("git -C \"{}\" fetch --tags origin 2>&1");
            $pullOut = trim((string) @shell_exec("git -C \"{}\" pull --ff-only origin " . self::BRANCH . " 2>&1"));
            $log[] = '2/4 Загрузка из GitHub: ' . ($pullOut !== '' ? $pullOut : 'OK');

            if (str_contains(strtolower($pullOut), 'fatal:') || str_contains(strtolower($pullOut), 'error:')) {
                return array(
                    'ok' => false,
                    'message' => 'Не удалось автоматически применить git pull: ' . $pullOut,
                    'log' => implode("\n", $log),
                );
            }

            Artisan::call('migrate', array('--force' => true));
            $log[] = '3/4 Миграции базы данных выполнены.';

            Artisan::call('optimize:clear');
            Artisan::call('obicrm:warm-cache');
            Cache::forget('obicrm_update_check_status');
            $log[] = '4/4 Кэш системы пересобран и прогрет.';

            $newVer = self::getLocalVersion();
            SystemSetting::updateOrCreate(
                array('key' => 'last_system_update'),
                array('value' => json_encode(array(
                    'version' => $newVer['short_hash'],
                    'updated_at' => now()->format('d.m.Y H:i:s'),
                    'log' => implode("\n", $log),
                ), JSON_UNESCAPED_UNICODE))
            );

            return array(
                'ok' => true,
                'message' => "Система успешно обновлена до релиза {['short_hash']}!",
                'log' => implode("\n", $log),
            );
        } catch (Throwable $e) {
            return array(
                'ok' => false,
                'message' => 'Сбой при установке обновления: ' . $e->getMessage(),
                'log' => implode("\n", $log),
            );
        }
    }
}