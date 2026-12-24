<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Cms\Domain\Model\Section;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Turns the JSON of the builder into sections. A node is
 * {uid, type, name, anchor, active, column, data: {field: value}, children: [node]}.
 */
final readonly class SectionInput
{
    private const int LIMIT = 300;

    public function __construct(private SectionTypes $types, private Factory $validator) {}

    /**
     * @param  array<mixed>  $nodes
     * @return list<Section>
     *
     * @throws ValidationException errors are keyed "uid.field"
     */
    public function validate(array $nodes): array
    {
        $errors = [];
        $sections = $this->read($nodes, null, $errors);
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $sections;
    }

    /**
     * Unfinished input for the preview: unknown elements are left out, nothing is validated.
     *
     * @param  array<mixed>  $nodes
     * @return list<Section>
     */
    public function draft(array $nodes): array
    {
        $ignored = [];

        return $this->read($nodes, null, $ignored, true);
    }

    /**
     * @param  array<mixed>  $nodes
     * @param  array<string, list<string>>  $errors
     * @return list<Section>
     */
    private function read(array $nodes, ?SectionType $parent, array &$errors, bool $draft = false): array
    {
        $sections = [];
        if (count($nodes) > self::LIMIT) {
            $errors['page'] = [__('A page may have up to :count elements.', ['count' => self::LIMIT])];

            return [];
        }
        foreach ($nodes as $node) {
            $node = is_array($node) ? $node : [];
            $uid = $this->string($node, 'uid');
            $type = $this->types->find($this->string($node, 'type'));
            if ($type === null || ($parent !== null && ($type->isContainer() || $type->isStandalone()))) {
                if (! $draft) {
                    $errors["{$uid}.type"] = [__('This element cannot be placed here.')];
                }

                continue;
            }

            $input = is_array($node['data'] ?? null) ? $node['data'] : [];
            $data = [];
            foreach ($type->fields() as $field) {
                $value = $input[$field->name] ?? '';
                $value = is_bool($value) ? (string) (int) $value : (is_scalar($value) ? (string) $value : '');
                $data[$field->name] = str_replace("\r\n", "\n", $value);
            }
            if (! $draft) {
                $this->check($type, $data, $uid, $errors);
            }

            $children = $type->isContainer() && is_array($node['children'] ?? null) ? $node['children'] : [];
            $sections[] = new Section(
                $type->code(), trim($this->string($node, 'name')), trim($this->string($node, 'anchor')), $data,
                (bool) ($node['active'] ?? true), $parent === null ? 0 : (int) ($node['column'] ?? 0),
                $this->read($children, $type, $errors, $draft),
            );
        }

        return $sections;
    }

    /**
     * @param  array<string, string>  $data
     * @param  array<string, list<string>>  $errors
     */
    private function check(SectionType $type, array $data, string $uid, array &$errors): void
    {
        $rules = [];
        $labels = [];
        foreach ($type->fields() as $field) {
            $labels[$field->name] = $field->label;
            $rules[$field->name] = $this->rules($field);
        }
        $input = array_map(fn (string $value) => $value === '' ? null : $value, $data);
        foreach ($this->validator->make($input, $rules, [], $labels)->errors()->messages() as $name => $messages) {
            $errors["{$uid}.{$name}"] = $messages;
        }
    }

    /** @return list<mixed> */
    private function rules(FormField $field): array
    {
        return match ($field->type) {
            'toggle' => ['nullable', 'boolean'],
            'number' => [...$field->rules, 'numeric'],
            'color' => [...$field->rules, 'regex:/^#[0-9a-f]{6}$/i'],
            'image' => [...$field->rules, 'integer', Rule::exists('media', 'id')],
            'select' => [...$field->rules, Rule::in(array_map('strval', array_keys($field->options)))],
            default => $field->rules,
        };
    }

    /** @param array<mixed> $node */
    private function string(array $node, string $key): string
    {
        return is_scalar($node[$key] ?? null) ? (string) $node[$key] : '';
    }
}
