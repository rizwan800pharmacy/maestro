<?php

namespace App\Services;

use App\Models\BackupRun;
use App\Models\PlatformSetting;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class BackupService
{
    public function run(?int $requestedBy = null): BackupRun
    {
        $settings = PlatformSetting::query()->where('group', 'backups')->where('key', 'configuration')->first()?->value;
        if (! is_array($settings)) {
            throw new RuntimeException('Backup settings are unavailable.');
        }

        $run = BackupRun::create(['status' => 'processing', 'destination' => $settings['driver'], 'started_at' => now(), 'requested_by' => $requestedBy]);
        $temporary = storage_path('app/private/backup-work/'.$run->public_id.'.dump');

        try {
            if (! is_dir(dirname($temporary))) {
                mkdir(dirname($temporary), 0750, true);
            }
            $process = new Process(['pg_dump', '--format=custom', '--no-owner', '--no-privileges', '--file='.$temporary, '--host='.config('database.connections.pgsql.host'), '--port='.(string) config('database.connections.pgsql.port'), '--username='.config('database.connections.pgsql.username'), config('database.connections.pgsql.database')]);
            $process->setEnv(['PGPASSWORD' => (string) config('database.connections.pgsql.password')]);
            $process->setTimeout(900);
            $process->mustRun();

            $filename = 'logisti-'.now()->utc()->format('Ymd-His').'-'.$run->public_id.'.dump';
            $path = $this->store($settings, $filename, $temporary);
            $run->update(['status' => 'completed', 'path' => $path, 'size_bytes' => filesize($temporary), 'checksum' => hash_file('sha256', $temporary), 'completed_at' => now()]);
            $this->prune($settings);
        } catch (Throwable $exception) {
            $run->update(['status' => 'failed', 'error' => mb_substr($exception->getMessage(), 0, 4000), 'completed_at' => now()]);
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }

        return $run->fresh();
    }

    private function store(array $settings, string $filename, string $temporary): string
    {
        $disk = $this->disk($settings);
        $prefix = $settings['driver'] === 's3'
            ? trim((string) $settings['s3']['path_prefix'], '/')
            : preg_replace('#^storage/app/(?:private/)?#', '', trim((string) $settings['local_path'], '/'));
        $path = ($prefix === '' ? '' : $prefix.'/').$filename;
        $stream = fopen($temporary, 'rb');
        if ($stream === false || ! $disk->put($path, $stream)) {
            throw new RuntimeException('The backup could not be written to its configured destination.');
        }
        if (is_resource($stream)) {
            fclose($stream);
        }

        return $path;
    }

    private function disk(array $settings): FilesystemAdapter
    {
        if ($settings['driver'] === 'local') {
            return Storage::build(['driver' => 'local', 'root' => storage_path('app')]);
        }

        return Storage::build([...config('filesystems.disks.s3'), 'bucket' => $settings['s3']['bucket'], 'region' => $settings['s3']['region'], 'endpoint' => $settings['s3']['endpoint'] ?: config('filesystems.disks.s3.endpoint')]);
    }

    private function prune(array $settings): void
    {
        $cutoff = now()->subDays((int) $settings['retention_days']);
        BackupRun::query()->where('status', 'completed')->where('completed_at', '<', $cutoff)->get()->each(function (BackupRun $run) use ($settings): void {
            if ($run->destination === $settings['driver'] && $run->path) {
                $this->disk($settings)->delete($run->path);
            }
            $run->delete();
        });
    }
}
