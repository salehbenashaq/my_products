<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * نسخة احتياطية مضغوطة من قاعدة البيانات مع حذف النسخ الأقدم من مدة الاحتفاظ.
 *
 * كلمة المرور تُمرَّر عبر MYSQL_PWD في بيئة العملية لا في سطر الأوامر.
 */
class BackupDatabase extends Command
{
    protected $signature = 'db:backup
                            {--keep-days=7 : عدد أيام الاحتفاظ بالنسخ}
                            {--path= : مجلد الحفظ (افتراضيًا storage/backups)}';

    protected $description = 'إنشاء نسخة احتياطية مضغوطة (gzip) من قاعدة البيانات وحذف القديم';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config('database.connections.'.$connection);

        if (($config['driver'] ?? null) !== 'mysql') {
            $this->error('هذا الأمر يدعم MySQL فقط حاليًا.');

            return self::FAILURE;
        }

        $directory = $this->option('path') ?: storage_path('backups');
        File::ensureDirectoryExists($directory);

        $database = (string) $config['database'];
        $target = $directory.'/'.$database.'-'.now()->format('Ymd-His').'.sql.gz';

        $process = new Process([
            'mysqldump',
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            '--single-transaction',
            '--quick',
            '--no-tablespaces',
            $database,
        ], base_path(), ['MYSQL_PWD' => (string) $config['password']]);

        $process->setTimeout(600);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error('فشل تنفيذ mysqldump: '.trim($process->getErrorOutput()));

            return self::FAILURE;
        }

        $compressed = gzencode($process->getOutput(), 9);

        if ($compressed === false || File::put($target, $compressed) === false) {
            $this->error('تعذّر كتابة ملف النسخة الاحتياطية.');

            return self::FAILURE;
        }

        $this->info('نُسخت قاعدة البيانات إلى: '.$target.' ('.$this->humanSize(filesize($target)).')');

        $this->prune($directory, max(1, (int) $this->option('keep-days')));

        return self::SUCCESS;
    }

    private function prune(string $directory, int $keepDays): void
    {
        $expired = collect(File::glob($directory.'/*.sql.gz'))
            ->filter(fn (string $file) => File::lastModified($file) < now()->subDays($keepDays)->getTimestamp());

        foreach ($expired as $file) {
            File::delete($file);
        }

        if ($expired->isNotEmpty()) {
            $this->line('حُذفت '.$expired->count().' نسخة أقدم من '.$keepDays.' أيام.');
        }
    }

    private function humanSize(int|false $bytes): string
    {
        $bytes = (int) $bytes;

        return $bytes > 1048576
            ? round($bytes / 1048576, 2).' MB'
            : round($bytes / 1024, 1).' KB';
    }
}
