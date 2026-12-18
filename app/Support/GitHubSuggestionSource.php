<?php

namespace App\Support;

class GitHubSuggestionSource
{
    public const PATTERN = '~\Ahttps://github\.com/(?!\.{1,2}(?:/|$))[A-Za-z0-9_.-]+/(?!\.{1,2}(?:/|$))[A-Za-z0-9_.-]+(?:/(?:tree/[A-Za-z0-9_.-]+(?:/(?!\.{1,2}(?:/|$))[A-Za-z0-9_.-]+)*|blob/[A-Za-z0-9_.-]+/(?:[A-Za-z0-9_-][A-Za-z0-9_.-]*/)*SKILL\.md))?/?\z~i';

    public static function matchesPinnedSource(string $requested, string $actual, string $commit): bool
    {
        if (! preg_match(self::PATTERN, $requested) ||
            ! preg_match('~\Ahttps://github\.com/([^/]+/[^/]+)/blob/([0-9a-f]{40})/(.+/)?SKILL\.md\z~i', $actual, $source)) {
            return false;
        }

        preg_match('~\Ahttps://github\.com/([^/]+/[^/]+)(?:/(tree|blob)/([^/]+)(?:/(.*?))?)?/?\z~i', $requested, $input);
        if (strcasecmp($input[1] ?? '', $source[1]) !== 0 || $source[2] !== $commit) {
            return false;
        }
        $ref = $input[3] ?? '';
        if (preg_match('/\A[0-9a-f]{40}\z/i', $ref) && strtolower($ref) !== $commit) {
            return false;
        }
        $actualPath = ($source[3] ?? '').'SKILL.md';
        $requestedPath = rtrim($input[4] ?? '', '/');

        return match (strtolower($input[2] ?? '')) {
            'blob' => $requestedPath === $actualPath,
            'tree' => $requestedPath === '' || str_starts_with($actualPath, $requestedPath.'/'),
            default => true,
        };
    }
}
