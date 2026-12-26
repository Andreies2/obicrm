<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;

class UpdateController extends Controller
{
    /**
     * Check for any new updates from the git repository.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function check()
    {
        try {
            // Fetch the latest repository data
            $fetchProcess = new Process(['git', 'fetch']);
            $fetchProcess->run();

            // Get the local HEAD hash
            $localProcess = new Process(['git', 'rev-parse', 'HEAD']);
            $localProcess->run();
            $localHash = trim($localProcess->getOutput());

            // Get the remote HEAD hash
            $remoteProcess = new Process(['git', 'rev-parse', 'origin/main']);
            $remoteProcess->run();
            $remoteHash = trim($remoteProcess->getOutput());

            return response()->json([
                'update_available' => $localHash !== $remoteHash,
                'local_hash' => $localHash,
                'remote_hash' => $remoteHash,
            ]);
        } catch (\Exception $e) {
            // Log the error and return a safe response
            report($e);
            return response()->json(['update_available' => false, 'error' => 'Could not check for updates.'], 500);
        }
    }

    /**
     * Trigger the update process.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function update()
    {
        try {
            // Dispatch the update job to the queue to run in the background
            // This prevents the request from timing out.
            Artisan::queue('app:update');

            return response()->json(['message' => 'Update process has been started.']);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['error' => 'Failed to start update process.'], 500);
        }
    }
}
