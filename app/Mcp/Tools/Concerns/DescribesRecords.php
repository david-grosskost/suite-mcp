<?php

namespace App\Mcp\Tools\Concerns;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\ArrayType;
use Illuminate\JsonSchema\Types\StringType;
use Illuminate\JsonSchema\Types\Type;

/**
 * Arguments and answers several tools share.
 */
trait DescribesRecords
{
    protected const string MODULE_RULE = 'regex:/^\w{1,64}$/';

    protected const string ID_RULE = 'regex:/^[\w-]{1,36}$/';

    protected const string NAME_RULE = 'regex:/^\w{1,100}$/';

    protected function moduleArgument(JsonSchema $schema): StringType
    {
        return $schema->string()->description('Module name, as given by suitecrm-list-modules (e.g. Accounts).')->required();
    }

    protected function idArgument(JsonSchema $schema): StringType
    {
        return $schema->string()->description('Identifier of the record.')->required();
    }

    protected function fieldsArgument(JsonSchema $schema, string $default): ArrayType
    {
        return $schema->array()->items($schema->string())
            ->description("Names of the fields to return, as given by suitecrm-describe-module. Default: {$default}.");
    }

    /**
     * @return array<string, Type>
     */
    protected function recordSchema(JsonSchema $schema): array
    {
        return [
            'module' => $schema->string()->required(),
            'id' => $schema->string()->required(),
            'url' => $schema->string()->description('Page of the record in SuiteCRM.')->required(),
            'fields' => $schema->object()->description('Values by field name. Times in UTC.')->required(),
            'truncated_fields' => $schema->array()->items($schema->string())->description('Fields whose text was cut.'),
        ];
    }

    /**
     * @return array<string, Type>
     */
    protected function pageSchema(JsonSchema $schema): array
    {
        return [
            'records' => $schema->array()->items($schema->object($this->recordSchema($schema)))->required(),
            'page' => $schema->integer()->required(),
            'has_more' => $schema->boolean()->description('Whether there may be a next page. The total is never known.')->required(),
        ];
    }
}
