<?php

namespace App\Services;

class OutputSanitizer
{
    private const TRUNCATION_MARKER = "\n...[output truncated]";

    public function sanitize(string $output): string
    {
        return $this->truncate($this->redact($output));
    }

    public function redact(string $output): string
    {
        $output = preg_replace(
            '/-----BEGIN [^-\r\n]*PRIVATE KEY-----.*?-----END [^-\r\n]*PRIVATE KEY-----/s',
            '[REDACTED PRIVATE KEY]',
            $output,
        ) ?? $output;

        $output = preg_replace(
            '#(https?://)[^/@\s:]+:[^/@\s]+@#i',
            '$1[REDACTED]@',
            $output,
        ) ?? $output;

        return preg_replace_callback(
            '/(?im)\b(password|passwd|secret|token|api[_-]?key|db_password|private_key)\b\s*[:=]\s*(?:"[^"]*"|\'[^\']*\'|[^\s]+)/',
            fn (array $match): string => $match[1].'=[REDACTED]',
            $output,
        ) ?? $output;
    }

    public function truncate(string $output): string
    {
        $limit = max(256, (int) config('site-checker.output_limit_bytes', 65536));

        if (strlen($output) <= $limit) {
            return $output;
        }

        $availableBytes = $limit - strlen(self::TRUNCATION_MARKER);
        $truncated = function_exists('mb_strcut')
            ? mb_strcut($output, 0, $availableBytes, 'UTF-8')
            : substr($output, 0, $availableBytes);

        return $truncated.self::TRUNCATION_MARKER;
    }
}
