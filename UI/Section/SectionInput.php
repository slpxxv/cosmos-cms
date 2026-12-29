<?php

declare(strict_types=1);

namespace Cosmos\Cms\UI\Section;

use Closure;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Cms\Domain\Model\Section;
use Cosmos\Media\Infrastructure\Persistence\MediaRecord;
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
        $fields = [];
        $images = $this->existingImages($nodes, $fields);
        $sections = $this->read($nodes, [], $errors, $fields, $images);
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
        $fields = [];

        return $this->read($nodes, [], $ignored, $fields, [], true);
    }

    /**
     * @param  array<mixed>  $nodes
     * @param  list<SectionType>  $parents
     * @param  array<string, list<string>>  $errors
     * @param  array<string, list<FormField>>  $fields  by type code
     * @param  array<int, true>  $images  IDs of the files that exist
     * @return list<Section>
     */
    private function read(array $nodes, array $parents, array &$errors, array &$fields, array $images, bool $draft = false): array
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
            if ($type === null || ! $this->fits($type, $parents)) {
                if (! $draft) {
                    $errors["{$uid}.type"] = [__('This element cannot be placed here.')];
                }

                continue;
            }

            $input = is_array($node['data'] ?? null) ? $node['data'] : [];
            $data = [];
            foreach ($this->fields($type, $fields) as $field) {
                $value = $input[$field->name] ?? '';
                $value = is_bool($value) ? (string) (int) $value : (is_scalar($value) ? (string) $value : '');
                $data[$field->name] = str_replace("\r\n", "\n", $value);
            }
            if (! $draft) {
                $this->check($this->fields($type, $fields), $data, $uid, $errors, $images);
            }

            $children = $type->slots() !== null && is_array($node['children'] ?? null) ? $node['children'] : [];
            $sections[] = new Section(
                $type->code(), trim($this->string($node, 'name')), trim($this->string($node, 'anchor')), $data,
                (bool) ($node['active'] ?? true), $parents === [] ? 0 : (int) ($node['column'] ?? 0),
                $this->read($children, [...$parents, $type], $errors, $fields, $images, $draft),
            );
        }

        return $sections;
    }

    /**
     * The fields of a type, made once: their options may be read from the database.
     *
     * @param  array<string, list<FormField>>  $fields
     * @return list<FormField>
     */
    private function fields(SectionType $type, array &$fields): array
    {
        return $fields[$type->code()] ??= $type->fields();
    }

    /**
     * Looks up the images of all elements at once.
     *
     * @param  array<mixed>  $nodes
     * @param  array<string, list<FormField>>  $fields
     * @return array<int, true>
     */
    private function existingImages(array $nodes, array &$fields): array
    {
        $ids = [];
        $walk = function (array $nodes) use (&$walk, &$ids, &$fields): void {
            foreach (array_slice($nodes, 0, self::LIMIT) as $node) {
                if (! is_array($node) || ($type = $this->types->find($this->string($node, 'type'))) === null) {
                    continue;
                }
                $input = is_array($node['data'] ?? null) ? $node['data'] : [];
                foreach ($this->fields($type, $fields) as $field) {
                    $value = $input[$field->name] ?? null;
                    if ($field->type === 'image' && is_scalar($value) && ctype_digit(trim((string) $value))) {
                        $ids[(int) $value] = true;
                    }
                }
                if (is_array($node['children'] ?? null)) {
                    $walk($node['children']);
                }
            }
        };
        $walk($nodes);
        if ($ids === []) {
            return [];
        }

        return array_fill_keys(MediaRecord::query()->whereKey(array_keys($ids))->pluck('id')->all(), true);
    }

    /**
     * @param  list<FormField>  $fields
     * @param  array<string, string>  $data
     * @param  array<string, list<string>>  $errors
     * @param  array<int, true>  $images
     */
    private function check(array $fields, array $data, string $uid, array &$errors, array $images): void
    {
        $rules = [];
        $labels = [];
        foreach ($fields as $field) {
            $labels[$field->name] = $field->label;
            $rules[$field->name] = $this->rules($field, $images);
        }
        $input = array_map(fn (string $value) => $value === '' ? null : $value, $data);
        foreach ($this->validator->make($input, $rules, [], $labels)->errors()->messages() as $name => $messages) {
            $errors["{$uid}.{$name}"] = $messages;
        }
    }

    /**
     * @param  array<int, true>  $images
     * @return list<mixed>
     */
    private function rules(FormField $field, array $images): array
    {
        return match ($field->type) {
            'toggle' => ['nullable', 'boolean'],
            'number' => [...$field->rules, 'numeric'],
            'color' => [...$field->rules, 'regex:/^#[0-9a-f]{6}$/i'],
            'image' => [...$field->rules, 'integer', function (string $attribute, mixed $value, Closure $fail) use ($images): void {
                if (! isset($images[(int) $value])) {
                    $fail('validation.exists')->translate();
                }
            }],
            'select' => [...$field->rules, Rule::in(array_map('strval', array_keys($field->options)))],
            default => $field->rules,
        };
    }

    /**
     * The JSON of the builder for saved sections; read() takes it back.
     *
     * @param  list<Section>  $sections
     * @return list<array<string, mixed>>
     */
    public static function nodes(array $sections): array
    {
        return array_map(fn (Section $section) => [
            'type' => $section->type(), 'name' => $section->name(), 'anchor' => $section->anchor(), 'active' => $section->isActive(),
            'column' => $section->column(), 'data' => (object) $section->data(), 'children' => self::nodes($section->children()),
        ], $sections);
    }

    /**
     * Any element may stand inside another one, except that a kind is never nested in itself.
     *
     * @param  list<SectionType>  $parents  the outermost first
     */
    private function fits(SectionType $type, array $parents): bool
    {
        if ($parents === []) {
            return true;
        }
        $accepts = $parents[count($parents) - 1]->slots()?->accepts;

        return ! $type->isTopLevel() && ! in_array($type, $parents, true) && ($accepts === null || in_array($type->code(), $accepts, true));
    }

    /** @param array<mixed> $node */
    private function string(array $node, string $key): string
    {
        return is_scalar($node[$key] ?? null) ? (string) $node[$key] : '';
    }
}
