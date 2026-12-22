<?php

namespace App\DependencyInjection\EnvVarProcessor;

use Symfony\Component\DependencyInjection\EnvVarProcessorInterface;

final class MailerDsnProcessor implements EnvVarProcessorInterface
{
    public function getEnv(string $prefix, string $name, \Closure $getEnv): string
    {
        $dsn = $getEnv($name);
        if (!is_string($dsn) || trim($dsn) === '') {
            throw new \InvalidArgumentException('MAILER_DSN must be a non-empty string.');
        }

        $scheme = strtolower((string) parse_url($dsn, PHP_URL_SCHEME));
        if (!in_array($scheme, ['smtp', 'smtps', 'gmail', 'gmail+smtp', 'gmail+smtps'], true)) {
            return $dsn;
        }

        $query = parse_url($dsn, PHP_URL_QUERY) ?? '';
        parse_str($query, $parameters);
        if (array_key_exists('timeout', $parameters)) {
            $timeout = filter_var($parameters['timeout'], FILTER_VALIDATE_INT);
            if ($timeout === false || $timeout < 1 || $timeout > 60) {
                throw new \InvalidArgumentException('SMTP timeout in MAILER_DSN must be between 1 and 60 seconds.');
            }

            return $dsn;
        }

        $fragmentPosition = strpos($dsn, '#');
        $fragment = $fragmentPosition === false ? '' : substr($dsn, $fragmentPosition);
        $dsn = $fragmentPosition === false ? $dsn : substr($dsn, 0, $fragmentPosition);

        return $dsn . (str_contains($dsn, '?') ? '&' : '?') . 'timeout=10' . $fragment;
    }

    public static function getProvidedTypes(): array
    {
        return ['mailer_dsn' => 'string'];
    }
}
