<?php

namespace App\Console\Commands;

use App\Actions\Diagnostics\CheckSuiteCrm;
use App\Support\SuiteCrm\Settings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * make crm@check. Never shows a secret.
 */
#[Signature('crm:check')]
#[Description('Check the connection to SuiteCRM and tell what to fix')]
class CheckCrm extends Command
{
    public function handle(CheckSuiteCrm $check, Settings $settings): int
    {
        $replace = [
            'url' => $settings->url,
            'api' => $settings->apiUrl(),
            'callback' => route('suitecrm.callback'),
        ];

        $this->line(__('diagnostics.checking', $replace));

        $problems = $check->handle();

        foreach ($problems as $problem) {
            $this->error(__("diagnostics.problems.{$problem}.title", $replace));
            $this->line('  → '.__("diagnostics.problems.{$problem}.fix", $replace));
        }

        if ($problems !== []) {
            return self::FAILURE;
        }

        $this->info(__('diagnostics.ok', $replace));

        return self::SUCCESS;
    }
}
