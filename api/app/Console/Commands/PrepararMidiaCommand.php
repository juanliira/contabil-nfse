<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Aws\S3\S3Client;
use Illuminate\Console\Command;

/** Cria o bucket de mídia no MinIO/S3 se ainda não existir (rodar no `make install`). */
class PrepararMidiaCommand extends Command
{
    protected $signature = 'midia:preparar';

    protected $description = 'Garante que o bucket de mídia exista';

    public function handle(): int
    {
        $config = config('filesystems.disks.s3');
        $cliente = new S3Client([
            'version' => 'latest',
            'region' => $config['region'] ?: 'us-east-1',
            'endpoint' => $config['endpoint'] ?: null,
            'use_path_style_endpoint' => (bool) $config['use_path_style_endpoint'],
            'credentials' => ['key' => $config['key'], 'secret' => $config['secret']],
        ]);

        if ($cliente->doesBucketExistV2($config['bucket'])) {
            $this->info("Bucket {$config['bucket']} já existe.");

            return self::SUCCESS;
        }

        $cliente->createBucket(['Bucket' => $config['bucket']]);
        $this->info("Bucket {$config['bucket']} criado.");

        return self::SUCCESS;
    }
}
