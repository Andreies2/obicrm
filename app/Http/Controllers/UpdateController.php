<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\File;

class UpdateController extends Controller
{
    /**
     * Check for any new releases (tags) from the git repository.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function check()
    {
        try {
            // Fetch the latest repository data including tags
            $this->runProcess(['git', 'fetch', '--tags']);

            // Get the latest tag from the repository
            $latestTag = $this->runProcess(['git', 'describe', '--tags', '--abbrev=0']);

            // Get the current version from the version file
            $currentVersion = $this->getCurrentVersion();

            $updateAvailable = version_compare($latestTag, $currentVersion, '>');

            return response()->json([
                'update_available' => $updateAvailable,
                'current_version' => $currentVersion,
                'latest_version' => $latestTag,
            ]);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['update_available' => false, 'error' => 'Could not check for updates.'], 500);
        }
    }

    /**
     * Trigger the update process to the latest tag.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function update()
    {
        try {
            Artisan::queue('app:update');
            return response()->json(['message' => 'Update process has been started.']);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['error' => 'Failed to start update process.'], 500);
        }
    }

    /**
     * Get the current version from the version file.
     *
     * @return string
     */
    private function getCurrentVersion()
    {
        $versionFilePath = base_path('version.txt');

        if (File::exists($versionFilePath)) {
            return trim(File::get($versionFilePath));
        }

        // If the file doesn't exist, create it with the current tag
        $currentTag = $this->runProcess(['git', 'describe', '--tags', '--abbrev=0']);
        File::put($versionFilePath, $currentTag);

        return $currentTag;
    }

    /**
     * Helper to run a shell command and return the output or throw an exception.
     */
    protected function runProcess(array $command)
    {
        $process = new Process($command);
        $process->mustRun();
        return trim($process->getOutput());
    }
}
