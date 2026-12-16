<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Domain;

class TenantContext
{
    private ?Company $company = null;

    private ?Domain $domain = null;

    private string $status = 'not_found';

    public function setTenant(?Company $company, ?Domain $domain = null, string $status = 'active'): void
    {
        $this->company = $company;
        $this->domain = $domain;
        $this->status = $status;
    }

    public function clear(): void
    {
        $this->company = null;
        $this->domain = null;
        $this->status = 'not_found';
    }

    public function company(): ?Company
    {
        return $this->company;
    }

    public function domain(): ?Domain
    {
        return $this->domain;
    }

    public function id(): ?int
    {
        return $this->company?->id;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function hasActiveTenant(): bool
    {
        return $this->company !== null && $this->status === 'active' && $this->company->isApprovedAndActive();
    }
}
