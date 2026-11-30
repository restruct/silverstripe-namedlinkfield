<?php

namespace Restruct\SilverStripe\Forms;

use InvalidArgumentException;
use Override;
use Restruct\SilverStripe\NamedLinkField\NamedLinkCtrl;
use Sheadawson\DependentDropdown\Forms\DependentDropdownField;
use SilverStripe\Forms\CompositeField;
use SilverStripe\Forms\FieldGroup;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextField;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Forms\TreeDropdownField;
use SilverStripe\Assets\File;
use SilverStripe\Forms\DropdownField;
use Restruct\SilverStripe\ORM\FieldType\NamedLinkField;
use SilverStripe\Forms\FormField;
use SilverStripe\Core\Validation\ValidationResult;

/**
 * Description of LinkFormField
 *
 * @TODO: make extend from CompositeField instead of FormField (as thats what this field actually is...)
 */
class NamedLinkFormField extends FieldGroup
{
//    private static $url_handlers = [
//        '$Action!/$ID' => '$Action',
//    ];

//    private static $allowed_actions = [
////        'tree', // treedropdown (Page)
////        'treefile', // treedropdown (File)
//        'load' // dependentdropdown
//    ];


    ////// REACT attempt (based on https://blog.jar.nz/posts/new-field-in-silverstripe)

    // custom since we don't have one specific data type
    protected $schemaDataType = FormField::SCHEMA_DATA_TYPE_CUSTOM;

//    protected $schemaDataType = FormField::SCHEMA_DATA_TYPE_HTML;

    // name of the react component
    protected $schemaComponent = 'NamedLinkFormField';

//    /**
//     * Gets the defaults for $schemaState.
//     * The keys defined here are immutable, meaning undefined keys passed to {@link setSchemaState()} are ignored.
//     * Instead the `data` array should be used to pass around ad hoc data.
//     * Includes validation data if the field is associated to a {@link Form},
//     * and {@link Form->validate()} has been called.
//     *
//     * @return array $state = [
//    'name' => $this->getName(),
//    'id' => $this->ID(),
//    'value' => $this->Value(),
//    'message' => $this->getSchemaMessage(),
//    'data' => [],
//    ];
//     */
//    public function getSchemaStateDefaults()
//    {
//        $state = parent::getSchemaStateDefaults();
//
////        $state['fieldTitle'] = $this->fieldTitle->getSchemaState();
////        $state['fieldLinkmode'] = $this->fieldLinkmode->getSchemaState();
////        $state['fieldCustomURL'] = $this->fieldCustomURL->getSchemaState();
////        $state['fieldShortcode'] = $this->fieldShortcode->getSchemaState();
////        $state['fieldPageID'] = $this->fieldPageID->getSchemaState();
////        $state['fieldPageAnchor'] = $this->fieldPageAnchor->getSchemaState();
////        $state['fieldFileID'] = $this->fieldFileID->getSchemaState();
//
////        $state['fieldHTML'] = $this->Field()->Value;
//
//        return $state;
//    }

    //////

    /**
     * Every link type the field knows, in the order the dropdown offers them (key => label).
     * The keys are the values stored in the composite field's Linkmode column.
     */
    public const LINK_TYPES = [
        'Page'      => 'Page',
        'URL'       => 'URL',
        'File'      => 'File',
        'Email'     => 'Email',
        'Shortcode' => 'Shortcode',
    ];

    /**
     * Legacy Linkmode values still found in old records, and the type each one stands for
     * (the same mapping as NamedLinkField::getLinkmode()).
     */
    private const LEGACY_LINK_TYPES = [
        'external' => 'URL',
        'internal' => 'Page',
    ];

    /**
     * The link types every NamedLinkFormField offers unless setAllowedLinkTypes() is called,
     * as keys of LINK_TYPES. Empty (the default) means all of them (#70).
     *
     * Config merges lists, so set it once (a project's YAML), not in several layers.
     *
     * @config
     * @var array<string>
     */
    private static array $allowed_link_types = [];

    /**
     * Allowed link types set on this instance; null = the configured default.
     *
     * @var array<string>|null
     */
    protected ?array $allowedLinkTypes = null;

    /**
     * The stored link type that this field no longer allows, when the record holds one. The link
     * is then shown read-only and is neither loaded from a submission nor saved (#70).
     */
    protected ?string $keptLinkType = null;

    // $value is accepted and ignored, as it always was: dropping it from the signature is a
    // breaking change for any caller that passes three arguments.
    public function __construct($name, $title = null, $value = null)
    {
        // create a reference to NamedLinkField
        $this->namedLinkCompositeField = NamedLinkField::create($name);

        // naming with underscores to prevent values from actually being saved somewhere
        $this->fieldCustomURL = new TextField($name . 'CustomURL', '', '', 300);
        $this->fieldShortcode = new TextField($name . 'Shortcode', '', '', 300);

        $this->fieldPageID = new TreeDropdownField($name . 'PageID', '', SiteTree::class, 'ID', 'MenuTitle');
        $this->fieldPageID->setHasEmptyDefault(true);

        // The DependentDropdownField, setting the source as the callable function
        // and setting the field it depends on to the appropriate field
        $this->fieldPageAnchor = DependentDropdownField::create(
            $name . 'PageAnchor',
            'Text-anchor:',
//            $getanchors
            fn($page_id) => NamedLinkCtrl::get_page_anchors($page_id)
        )
            ->setEmptyString('Page anchor: (none)')
            ->setDepends($this->fieldPageID)
        ;

        $this->fieldFileID = new TreeDropdownField($name . 'FileID', '', File::class, 'ID', 'Title');
        $this->fieldFileID->setTitleField('Filename'); // Name = file.jpg / Filename = path/to/file.jpg
        $this->fieldFileID->addExtraClass('filetree');

        $this->fieldTitle = new TextField($name . 'Title', 'Title: ', '', 300);
        # NamedLinkModeField is a DropdownField that reports the type loaded from the record (#70)
        // $this->fieldLinkmode = DropdownField::create($name . 'Linkmode', 'Type: ',
        //     [
        //         'Page'      => 'Page',
        //         'URL'       => 'URL',
        //         'File'      => 'File',
        //         'Email'     => 'Email',
        //         'Shortcode' => 'Shortcode',
        //     ]);
        $this->fieldLinkmode = NamedLinkModeField::create($name . 'Linkmode', 'Type: ', self::LINK_TYPES)
            ->setLinkFormField($this);
        $this->fieldLinkmode->addExtraClass('LinkmodePicker');
        # Offer only the types allowed by config until setAllowedLinkTypes() says otherwise
        $this->applyAllowedLinkTypes();

        $fields = [
            $this->fieldTitle,
            $this->fieldLinkmode,
            $this->fieldCustomURL,
            $this->fieldFileID,
            $this->fieldPageID,
            $this->fieldPageAnchor,
            $this->fieldShortcode,
        ];
        parent::__construct($fields);

        $this
            ->setName($name)
            ->setValue('')
            ->setTitle($title ?: FormField::name_to_label($name));
    }

    /**
     * Adding this field to a FieldList replaces an existing NamedLinkFormField of the same name
     * anywhere in that form, as FieldList does for a core data field (#53).
     *
     * FieldList::onBeforeInsert() only removes a same-named field when it reports hasData(), and
     * a FieldGroup does not (making it report data would change how the form loads and saves it).
     * Without this, re-adding the field under the scaffolded field's name kept both, and the form
     * threw "a field called '...Title' appears twice". Every FieldList insert (push, unshift,
     * insertBefore/After, addFieldToTab, replaceField) calls this either before the item is in
     * the list or right before it returns, so removing an item here never disturbs its loop.
     *
     * @param FieldList|null $containerFieldList
     * @return $this
     */
    #[Override]
    public function setContainerFieldList($containerFieldList)
    {
        if ($containerFieldList instanceof FieldList && $this->getName()) {
            $this->removeSameNamedLinkFields($containerFieldList->rootFieldList());
        }

        return parent::setContainerFieldList($containerFieldList);
    }

    /**
     * Remove every other NamedLinkFormField called like this one from $list and its composites.
     * Only this class is matched: any other same-named field is left to FieldList itself.
     */
    private function removeSameNamedLinkFields(FieldList $list): void
    {
        $removed = false;
        foreach ($list->toArray() as $field) {
            if ($field !== $this && $field instanceof self && $field->getName() === $this->getName()) {
                $list->remove($field);
                $field->setContainerFieldList(null);
                $removed = true;
            } elseif ($field instanceof CompositeField) {
                $this->removeSameNamedLinkFields($field->getChildren());
            }
        }

        if ($removed) {
            # ArrayList::remove() leaves FieldList's data-field caches alone. removeByName()
            # flushes every list it walks; with $dataFieldOnly it removes only a data field of
            # this name, which FieldList::onBeforeInsert() has removed already.
            $list->rootFieldList()->removeByName($this->getName(), true);
        }
    }

    /**
     * Limit the link types the editor can pick (#70). Takes keys of LINK_TYPES; they are offered
     * in the module's own order. With a single type the type dropdown is hidden.
     *
     * A submitted type that is not allowed fails validation. A stored link of a type that is not
     * allowed (any more) is shown read-only with a notice and left as it is on save.
     *
     * @param array<string> $types
     * @return $this
     * @throws InvalidArgumentException for an empty list or an unknown type
     */
    public function setAllowedLinkTypes(array $types): static
    {
        $this->allowedLinkTypes = $this->normaliseLinkTypes($types);
        $this->applyAllowedLinkTypes();

        # The value may have been loaded before the types were limited
        $current = $this->fieldLinkmode->getValue();
        if (is_string($current) && $current !== '') {
            $this->checkStoredLinkType($current);
        }

        return $this;
    }

    /**
     * The link types this field offers, in the module's order.
     *
     * @return array<string>
     */
    public function getAllowedLinkTypes(): array
    {
        if ($this->allowedLinkTypes !== null) {
            return $this->allowedLinkTypes;
        }

        $configured = (array) static::config()->get('allowed_link_types');

        return $configured ? $this->normaliseLinkTypes($configured) : array_keys(self::LINK_TYPES);
    }

    /**
     * Whether the type dropdown is hidden: only one type is allowed, and no other is kept.
     */
    public function getHideLinkmode(): bool
    {
        return count($this->getAllowedLinkTypes()) === 1 && $this->keptLinkType === null;
    }

    /**
     * The stored link type that is no longer allowed and is kept read-only, or null.
     */
    public function getKeptLinkType(): ?string
    {
        return $this->keptLinkType;
    }

    /**
     * The notice shown above a kept link, or null when there is none.
     */
    public function getKeptLinkNotice(): ?string
    {
        if ($this->keptLinkType === null) {
            return null;
        }

        return _t(
            __CLASS__ . '.KEPT_LINK_NOTICE',
            'This link is of type {type}, which this field no longer offers. It is kept unchanged and cannot be edited here.',
            ['type' => self::LINK_TYPES[$this->keptLinkType]]
        );
    }

    /**
     * Read-only copies of the inputs that show a kept link: its title, its type and its target.
     * Rendered instead of the editable inputs when a kept link type is set.
     */
    public function getKeptLinkFields(): FieldList
    {
        $targets = match ($this->keptLinkType) {
            'Page' => [$this->fieldPageID, $this->fieldPageAnchor],
            'File' => [$this->fieldFileID],
            'URL', 'Email' => [$this->fieldCustomURL],
            'Shortcode' => [$this->fieldShortcode],
            default => [],
        };

        $fields = FieldList::create();
        foreach (array_merge([$this->fieldTitle, $this->fieldLinkmode], $targets) as $field) {
            $fields->push($field->performReadonlyTransformation());
        }

        return $fields;
    }

    /** The link type dropdown. */
    public function getLinkmodeField(): NamedLinkModeField
    {
        return $this->fieldLinkmode;
    }

    /** The link title input. */
    public function getTitleField(): TextField
    {
        return $this->fieldTitle;
    }

    /**
     * Called by the link type dropdown with the type loaded from the record. A known type that
     * is not allowed is kept: shown read-only and left out of loading and saving, so a
     * submission can neither change nor clear it.
     *
     * @internal
     */
    public function checkStoredLinkType(string $type): void
    {
        $type = self::LEGACY_LINK_TYPES[$type] ?? $type;
        if ($this->keptLinkType !== null
            || !isset(self::LINK_TYPES[$type])
            || in_array($type, $this->getAllowedLinkTypes(), true)
        ) {
            return;
        }

        $this->keptLinkType = $type;
        # Its own option, so the read-only dropdown shows it and still validates
        $this->applyAllowedLinkTypes();
        # In place (not replaced): Form::loadDataFrom() may be iterating these very fields.
        # Read-only fields are not saveable, so FormRequestHandler neither loads nor saves them.
        foreach ($this->getChildren() as $child) {
            $child->setReadonly(true);
        }
    }

    /**
     * A submitted link type must be one this field allows. The dropdown's own option check
     * already rejects it; this names the problem when that check is absent or bypassed.
     */
    #[Override]
    public function validate(): ValidationResult
    {
        $result = parent::validate();

        $type = $this->fieldLinkmode->getValue();
        if ($this->keptLinkType === null && is_string($type) && $type !== ''
            && !in_array($type, $this->getAllowedLinkTypes(), true)
        ) {
            $name = $this->fieldLinkmode->getName();
            $alreadyFlagged = in_array($name, array_column($result->getMessages(), 'fieldName'), true);
            if (!$alreadyFlagged) {
                $result->addFieldError($name, _t(
                    __CLASS__ . '.TYPE_NOT_ALLOWED',
                    'The link type {type} is not allowed here.',
                    ['type' => $type]
                ));
            }
        }

        return $result;
    }

    /**
     * The React component (React forms such as inline-edited blocks) reads these.
     */
    #[Override]
    public function getSchemaDataDefaults()
    {
        $defaults = parent::getSchemaDataDefaults();
        $defaults['data']['allowedLinkTypes'] = $this->getAllowedLinkTypes();
        $defaults['data']['hideLinkmode'] = $this->getHideLinkmode();
        $defaults['data']['keptLinkType'] = $this->keptLinkType;
        $defaults['data']['keptLinkNotice'] = $this->getKeptLinkNotice();

        return $defaults;
    }

    /**
     * Set the dropdown's options from the allowed types, plus a kept type when there is one.
     */
    protected function applyAllowedLinkTypes(): void
    {
        $source = [];
        foreach (self::LINK_TYPES as $key => $label) {
            if (in_array($key, $this->getAllowedLinkTypes(), true) || $key === $this->keptLinkType) {
                $source[$key] = $label;
            }
        }
        $this->fieldLinkmode->setSource($source);

        # An empty link with a single allowed type is of that type (see NamedLinkModeField)
        $current = $this->fieldLinkmode->getValue();
        if ($current === null || $current === '') {
            $this->fieldLinkmode->setValue($current);
        }
    }

    /**
     * Validate a list of link types and return it in the module's order.
     *
     * @param array<string> $types
     * @return array<string>
     */
    protected function normaliseLinkTypes(array $types): array
    {
        if (!$types) {
            throw new InvalidArgumentException('A NamedLinkFormField needs at least one allowed link type.');
        }
        $unknown = array_diff($types, array_keys(self::LINK_TYPES));
        if ($unknown) {
            throw new InvalidArgumentException(sprintf(
                'Unknown link type(s) %s; use any of %s.',
                implode(', ', $unknown),
                implode(', ', array_keys(self::LINK_TYPES))
            ));
        }

        return array_values(array_intersect(array_keys(self::LINK_TYPES), $types));
    }

    /**
     * Always "namedlinkform", also for a subclass: the holder (and the React schema's extraClass) carries this
     * type class, and the stylesheet lays the inputs out under it. FormField::Type() derives it from the class
     * name, so a subclass lost every width and the page tree shrank to its content.
     */
    #[Override]
    public function Type()
    {
        return 'namedlinkform';
    }

    /**
     * @return string
     */
    #[Override]
    public function Field($properties = [])
    {
        return $this->renderWith('NamedLinkFormField');
    }

    #[Override]
    public function FieldHolder($properties = [])
    {
        // Admin (CMS-theme) formfield templates are here:
        // vendor/silverstripe/admin/themes/cms-forms/templates/SilverStripe/Forms/FormField_holder.ss
        $context = $this;
        $this->extend('onBeforeRenderHolder', $context, $properties);
        if (count($properties) > 0) {
            $context = $this->customise($properties);
        }

        return $context->renderWith(FormField::class.'_holder');
    }

//    /**
//     * SaveInto checks if set-methods are available and use them instead of setting the values directly. saveInto
//     * initiates a new LinkField class object to pass through the values to the setter method.
//     */
//    public function saveInto(DataObjectInterface $record)
//    {
//        return $this->namedLinkCompositeField->saveInto($record);
//    }

//    /**
//     * Returns a readonly version of this field.
//     */
//    public function performReadonlyTransformation()
//    {
//        return new ReadonlyField($this->Name, $this->Title, $this->Value);
//    }

//    /**
//     * @todo Implement removal of readonly state with $bool=false
//     * @todo Set readonly state whenever field is recreated, e.g. in setAllowedCurrencies()
//     */
//    public function setReadonly($bool)
//    {
//        parent::setReadonly($bool);
//
//        if ( $bool ) {
//            $this->fieldPageID = $this->fieldPageID->performReadonlyTransformation();
//            $this->fieldPageAnchor = $this->fieldPageAnchor->performReadonlyTransformation();
//            $this->fieldCustomURL = $this->fieldCustomURL->performReadonlyTransformation();
//            $this->fieldShortcode = $this->fieldShortcode->performReadonlyTransformation();
//            $this->fieldFileID = $this->fieldFileID->performReadonlyTransformation();
//            $this->fieldTitle = $this->fieldTitle->performReadonlyTransformation();
//            $this->fieldLinkmode = $this->fieldLinkmode->performReadonlyTransformation();
//        }
//    }

}

