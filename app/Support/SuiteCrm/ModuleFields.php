<?php

namespace App\Support\SuiteCrm;

use App\Exceptions\ToolException;
use App\Http\Integrations\SuiteCrm\Data\Field;
use Illuminate\Support\Facades\Config;

/**
 * The fields and links of a module, less those that never go out: what looks
 * like a secret, and the links to people, rights and settings.
 */
final readonly class ModuleFields
{
    private const string SECRET = '/passw|passwd|pwd|mot_?de_?passe|mdp|token|jeton|secret|api_?key|credential|user_hash|private_?key/i';

    /** Links to people, groups and technical modules, by name or relationship. */
    private const string DENIED_LINK = '/user|created_by|securitygroup|acl_?role|acl_?action|oauth|email_?address|inbound|outbound|currenc|(^|_)eapm|aow_/i';

    /** @var array<string, Field> */
    private array $fields;

    /** @var array<string, Field> */
    private array $links;

    /**
     * @param  array<string, Field>  $all
     */
    public function __construct(array $all)
    {
        $this->fields = array_filter($all, fn (Field $field): bool => ! $field->isLink()
            && $field->name !== 'deleted'
            && preg_match(self::SECRET, $field->name) !== 1);
        $this->links = array_filter($all, fn (Field $field): bool => $field->isLink()
            && preg_match(self::DENIED_LINK, "{$field->name} {$field->relationship}") !== 1);
    }

    /**
     * @return array<string, Field>
     */
    public function fields(): array
    {
        return $this->fields;
    }

    /**
     * @return array<string, Field>
     */
    public function links(): array
    {
        return $this->links;
    }

    public function has(string $name): bool
    {
        return isset($this->fields[$name]);
    }

    public function field(string $name): Field
    {
        return $this->fields[$name] ?? throw new ToolException('unknown_field', ['field' => $name]);
    }

    public function link(string $name): Field
    {
        if (preg_match(self::DENIED_LINK, $name) === 1) {
            throw new ToolException('link_refused', ['link' => $name]);
        }

        return $this->links[$name] ?? throw new ToolException('unknown_link', ['link' => $name]);
    }

    /**
     * A field SuiteCRM can filter and sort with: one kept in its database.
     */
    public function searchable(string $name): Field
    {
        if (in_array($name, ['email1', 'email2'], true)) {
            throw new ToolException('email_filter');
        }

        $field = $this->field($name);

        return $field->stored ? $field : throw new ToolException('field_not_searchable', ['field' => $name]);
    }

    /**
     * The names asked for, checked, or those that sum up a record.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function selection(array $names): array
    {
        if ($names === []) {
            $names = array_filter(Config::array('suitecrm.summary_fields'), fn (mixed $name): bool => is_string($name) && $this->has($name));
        }

        return array_values(array_map(fn (string $name): string => $this->field($name)->name, array_unique($names)));
    }
}
