<?php

namespace Restruct\SilverStripe\Forms;

use Override;
use SilverStripe\Forms\DropdownField;

/**
 * The link type dropdown inside a NamedLinkFormField (#70).
 *
 * A plain DropdownField that tells its NamedLinkFormField which link type was LOADED from the
 * record. The form loads values into the child fields only (the FieldGroup itself holds no data),
 * so this is the one place where a stored type that the field no longer allows becomes known, and
 * it is known before the submitted values are merged in and saved. Submitted values are not
 * reported: a submitted type that is not allowed is a validation error, not a value to keep.
 *
 * @internal Created by NamedLinkFormField; not meant to be used on its own.
 */
class NamedLinkModeField extends DropdownField
{
    protected ?NamedLinkFormField $linkFormField = null;

    /**
     * True while a submitted value is being set, so setValue() can tell the two apart.
     */
    protected bool $settingSubmittedValue = false;

    /**
     * @return $this
     */
    public function setLinkFormField(?NamedLinkFormField $linkFormField): static
    {
        $this->linkFormField = $linkFormField;

        return $this;
    }

    /**
     * Still a "dropdown" in the markup: the admin applies its chosen widget to ".field.dropdown select", and
     * FormField::Type() would otherwise derive "namedlinkmode" from this class name.
     */
    #[Override]
    public function Type()
    {
        return 'dropdown';
    }

    #[Override]
    public function setSubmittedValue($value, $data = null)
    {
        $this->settingSubmittedValue = true;
        try {
            return parent::setSubmittedValue($value, $data);
        } finally {
            $this->settingSubmittedValue = false;
        }
    }

    #[Override]
    public function setValue($value, $data = null)
    {
        $allowed = $this->linkFormField ? $this->linkFormField->getAllowedLinkTypes() : [];

        # With a single allowed type the dropdown is hidden and cannot be changed, so an empty
        # link already is of that type (else the React component shows no target input at all).
        if (($value === null || $value === '') && count($allowed) === 1) {
            $value = reset($allowed);
        }

        parent::setValue($value, $data);

        if (!$this->settingSubmittedValue && $this->linkFormField && is_string($value) && $value !== '') {
            $this->linkFormField->checkStoredLinkType($value);
        }

        return $this;
    }
}
