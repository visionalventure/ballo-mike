<?php

namespace App\Domain\Compliance\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Locations\Models\Country;
use Illuminate\Support\Facades\DB;

class UpdateJurisdictionRule
{
    public function __construct(private RecordAudit $audit) {}

    /** @param array<string, mixed> $data Already validated by UpdateJurisdictionRequest. */
    public function __invoke(Country $country, array $data): void
    {
        DB::transaction(function () use ($country, $data) {
            $rule = $country->rule()->lockForUpdate()->firstOrFail();
            $rule->fill($data);
            $changed = array_keys($rule->getDirty());

            if ($changed === []) {
                return;
            }

            $wasEnabled = (bool) $rule->getOriginal('enabled');
            $rule->save();

            $action = match (true) {
                ! $wasEnabled && $rule->enabled => 'jurisdiction.enabled',
                $wasEnabled && ! $rule->enabled => 'jurisdiction.disabled',
                default => 'jurisdiction.updated',
            };

            ($this->audit)($action, $country, [
                'iso_code' => $country->iso_code,
                'changed' => $changed,
                'legal_status' => $rule->legal_status,
                'approval_reference' => $rule->approval_reference,
            ]);
        });
    }
}
