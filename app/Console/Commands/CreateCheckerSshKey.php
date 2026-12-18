<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use phpseclib3\Crypt\EC;
use phpseclib3\Crypt\PublicKeyLoader;
use RuntimeException;
use Throwable;

class CreateCheckerSshKey extends Command
{
    protected $signature = 'checker:ssh-key';

    protected $description = 'Create a dedicated checker SSH key and show its public key and environment setting';

    public function handle(): int
    {
        $home = getenv('HOME');

        if (PHP_OS_FAMILY === 'Windows' || ! is_string($home) || ! str_starts_with($home, '/')
            || preg_match('/[\x00-\x1F\x7F"\\\\$]/', $home)) {
            $this->error('Run this command on the deployed Linux host as the checker site user with a valid HOME directory.');

            return self::FAILURE;
        }

        $directory = rtrim($home, '/').'/.ssh';
        $path = $directory.'/server-site-checker_ed25519';

        try {
            if (! is_dir($directory) && ! mkdir($directory, 0700) && ! is_dir($directory)) {
                throw new RuntimeException('Cannot create the SSH directory.');
            }

            if (! file_exists($path) && ! is_link($path)) {
                $this->createKey($path);
            }

            if (is_link($path) || ! is_file($path) || ! is_readable($path)
                || (fileperms($path) & 0777) !== 0600) {
                $this->error('The checker key must be a readable, regular file with permissions 600. Check its ownership and permissions.');

                return self::FAILURE;
            }

            $privateKey = PublicKeyLoader::loadPrivateKey(file_get_contents($path));
            $publicKey = $privateKey->getPublicKey()->toString('OpenSSH', ['comment' => 'server-site-checker']);
        } catch (Throwable) {
            $this->error('Could not create or read the checker key. Check the site user, SSH directory permissions, and whether an existing key is valid.');

            return self::FAILURE;
        }

        $this->info('Set this in the deployed checker environment');
        $this->line('CHECKER_SSH_PRIVATE_KEY_PATH="'.$path.'"');
        $this->newLine();
        $this->info('Authorize this public key for the checker SSH accounts on the monitored server');
        $this->line($publicKey);

        return self::SUCCESS;
    }

    private function createKey(string $path): void
    {
        $contents = EC::createKey('Ed25519')->toString('OpenSSH');
        $previousMask = umask(0077);

        try {
            $file = fopen($path, 'xb');
        } finally {
            umask($previousMask);
        }

        if ($file === false) {
            throw new RuntimeException('Cannot create the key file exclusively.');
        }

        $written = false;

        try {
            $written = fwrite($file, $contents) === strlen($contents) && fflush($file);
        } finally {
            fclose($file);

            if (! $written) {
                unlink($path);
            }
        }

        if (! $written) {
            throw new RuntimeException('Cannot write the complete key file.');
        }
    }
}
