<?php

namespace Wave\Traits;

use Illuminate\Support\Str;

trait HasDynamicFields
{
    private function dynamicFields($fields)
    {
        $dynamicFields = [];
        foreach ($fields as $field) {
            $key = Str::slug($field['label']);

            if (! class_exists($field['type'])) {
                $fieldType = '\Filament\Forms\Components\\'.$field['type'];
            } else {
                $fieldType = $field['type'];
            }

            $newField = $fieldType::make($key);

            if (isset($field['label'])) {
                $newField->label($field['label']);
            }

            if (isset($field['options'])) {
                $newField->options($field['options']);
            }

            if (isset($field['suggestions'])) {
                $newField->suggestions($field['suggestions']);
            }

            if (isset($field['rules'])) {
                $rules = explode('|', $field['rules']);
                $newField->rules($rules);

                if (in_array('required', $rules)) {
                    $newField->required();
                }
            }

            $keyValue = auth()->user()->profileKeyValues->where('key', $key)->first();

            $value = $keyValue->value ?? '';
            // only arrays are stored as JSON; anything else is the text the user typed
            if (! empty($value) && is_array($decoded = json_decode($value, true))) {
                $value = $decoded;
            }

            $newField->default($value);
            // add validation

            $dynamicFields[] = $newField;
        }

        return $dynamicFields;
    }

    /**
     * Save the custom profile fields and return the keys of the ones that changed.
     */
    private function saveDynamicFields($fields): array
    {
        $state = $this->form->getState();
        $user = auth()->user();
        $changes = [];

        foreach ($fields as $field) {
            $key = Str::slug($field['label']);

            if (array_key_exists($key, $state)) {
                $value = $state[$key];
                if (is_array($state[$key])) {
                    $value = json_encode($state[$key]);
                }

                $before = $user->profile($key);
                $user->setProfileKeyValue($key, $value, $field['type']);

                // leaving a field empty that had no value yet is not a change
                $leftEmpty = $before === '' && ($state[$key] === false || blank($state[$key]));

                if (! $leftEmpty && $user->profile($key) !== $before) {
                    $changes[] = $key;
                }
            }
        }

        return $changes;
    }
}
