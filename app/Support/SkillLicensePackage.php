<?php

namespace App\Support;

use App\Models\Skill;
use ZipArchive;

class SkillLicensePackage
{
    public static function licensePath(Skill $skill): ?string
    {
        $entry = config('skill_license_packages.'.$skill->slug);
        if (! is_array($entry) || ! $skill->is_published
            || $skill->source_url !== $entry['source_url']
            || $skill->license !== $entry['license_url']
            || ! hash_equals($entry['source_sha256'], hash('sha256', $skill->source_markdown ?? ''))) {
            return null;
        }

        $hash = $entry['license_sha256'];
        if (! preg_match('/\A[a-f0-9]{64}\z/', $hash)) {
            return null;
        }
        $path = resource_path('skill-licenses/'.$hash.'.txt');
        $actualHash = is_readable($path) ? hash_file('sha256', $path) : false;

        return is_string($actualHash) && hash_equals($hash, $actualHash) ? $path : null;
    }

    public static function available(Skill $skill): bool
    {
        return class_exists(ZipArchive::class) && self::licensePath($skill) !== null;
    }
}
