<?php

namespace App\Services;

use App\Models\MailSectorMap;

class MailSectorResolver
{
    public function resolve(?string $fromEmail): ?string
    {
        if (!$fromEmail) return null;

        $fromEmail = strtolower(trim($fromEmail));
        $domain = str_contains($fromEmail, '@') ? explode('@', $fromEmail)[1] : null;

        $exact = MailSectorMap::query()
            ->where('active', true)
            ->whereNotNull('email')
            ->whereRaw('LOWER(email) = ?', [$fromEmail])
            ->orderBy('priority')
            ->with('sector')
            ->first();

        if ($exact?->sector?->name) return $exact->sector->name;

        if ($domain) {
            $byDomain = MailSectorMap::query()
                ->where('active', true)
                ->whereNotNull('domain')
                ->whereRaw('LOWER(domain) = ?', [strtolower($domain)])
                ->orderBy('priority')
                ->with('sector')
                ->first();

            if ($byDomain?->sector?->name) return $byDomain->sector->name;
        }

        return null;
    }
}
