<?php

namespace App\Support\SuiteCrm;

use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Field;
use App\Http\Integrations\SuiteCrm\Data\Module;
use App\Http\Integrations\SuiteCrm\Requests\ListFieldsRequest;
use App\Http\Integrations\SuiteCrm\Requests\ListModulesRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmClient;
use App\Models\User;
use App\Support\Json;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Saloon\Http\Request;

/**
 * The modules a person may use here: those SuiteCRM shows them, less those
 * refused to everyone. Every module name goes through module().
 */
final readonly class ModuleCatalog
{
    public function __construct(private SuiteCrmClient $client, private Settings $settings) {}

    /**
     * @return array<string, Module>
     */
    public function all(User $user): array
    {
        return array_filter(
            Module::listFromResponse($this->remember($user, 'modules', new ListModulesRequest)),
            fn (Module $module): bool => ! self::isDenied($module->name),
        );
    }

    public function module(User $user, string $name): Module
    {
        if (self::isDenied($name)) {
            throw new ToolException('module_refused', ['module' => $name]);
        }

        return $this->all($user)[$name] ?? throw new ToolException('unknown_module', ['module' => $name]);
    }

    public function fields(User $user, Module $module): ModuleFields
    {
        return new ModuleFields(Field::listFromResponse(
            $this->remember($user, "fields:{$module->name}", new ListFieldsRequest($module->name)),
        ));
    }

    /**
     * The module of a record, from the object name SuiteCRM gives it (Account),
     * or null when the person may not use it here.
     */
    public function moduleOfType(User $user, string $type): ?Module
    {
        $known = Config::array('suitecrm.object_modules');
        $modules = $this->all($user);

        foreach ([Json::string($known, $type), $type, "{$type}s"] as $name) {
            if (isset($modules[$name])) {
                return $modules[$name];
            }
        }

        return null;
    }

    public static function isDenied(string $name): bool
    {
        $denied = array_filter(
            [...Config::array('suitecrm.denied_modules'), ...Config::array('suitecrm.extra_denied_modules')],
            is_string(...),
        );

        return in_array(strtolower($name), array_map(strtolower(...), $denied), true);
    }

    /**
     * Kept for each person: the answer depends on their rights.
     *
     * @return array<array-key, mixed>
     */
    private function remember(User $user, string $key, Request $request): array
    {
        return Json::array(Cache::remember(
            "suitecrm:{$user->id}:{$key}",
            $this->settings->metadataTtl,
            fn (): array => $this->client->send($user, $request),
        ));
    }
}
