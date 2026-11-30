<?php

namespace Restruct\NamedLink\Tests;

use InvalidArgumentException;
use Restruct\NamedLink\Tests\Stub\SubclassedLinkFormField;
use Restruct\NamedLink\Tests\Stub\TestObject;
use Restruct\SilverStripe\Forms\NamedLinkFormField;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;

/**
 * Limiting the link types a NamedLinkFormField offers (#70).
 *
 * Covers the dropdown options (per field and from config), the single-type case, server-side
 * rejection of a type that is not allowed, and a stored value of a type that is no longer allowed,
 * which must survive a save untouched.
 *
 * Compatibility: PHPUnit 11 (Silverstripe 6). No doc-comment metadata.
 */
class NamedLinkFormFieldAllowedTypesTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $extra_dataobjects = [
        TestObject::class,
    ];

    private const ALL_TYPES = ['Page', 'URL', 'File', 'Email', 'Shortcode'];

    private function linkmodeOptions(NamedLinkFormField $field): array
    {
        return array_keys($field->getLinkmodeField()->getSource());
    }

    /** A form holding just the link field, the way the CMS builds one around a record. */
    private function formWith(NamedLinkFormField $field): Form
    {
        return Form::create(null, 'Form', FieldList::create($field), FieldList::create());
    }

    /**
     * Load the form the way FormRequestHandler does on a submission: only saveable fields, with
     * missing values cleared.
     */
    private function submit(Form $form, array $vars): void
    {
        $allowed = array_keys($form->Fields()->saveableFields());
        $form->loadDataFrom($vars, Form::MERGE_CLEAR_MISSING, $allowed);
    }

    // ------------------------------------------------------------------ options

    public function testAllTypesAreOfferedByDefault()
    {
        $field = NamedLinkFormField::create('Link');
        $this->assertSame(self::ALL_TYPES, $this->linkmodeOptions($field));
        $this->assertSame(self::ALL_TYPES, $field->getAllowedLinkTypes());
    }

    public function testDropdownOnlyListsTheAllowedTypes()
    {
        $field = NamedLinkFormField::create('Link')->setAllowedLinkTypes(['URL', 'Page']);
        # Offered in the module's own order, not in the order they were passed
        $this->assertSame(['Page', 'URL'], $this->linkmodeOptions($field));
        $this->assertSame(['Page', 'URL'], $field->getAllowedLinkTypes());
    }

    public function testConfigSetsTheDefaultAllowedTypes()
    {
        NamedLinkFormField::config()->set('allowed_link_types', ['Page', 'Email']);
        $field = NamedLinkFormField::create('Link');
        $this->assertSame(['Page', 'Email'], $this->linkmodeOptions($field));
    }

    public function testAnUnknownTypeIsRefused()
    {
        $this->expectException(InvalidArgumentException::class);
        NamedLinkFormField::create('Link')->setAllowedLinkTypes(['Page', 'Telephone']);
    }

    public function testAnEmptyListIsRefused()
    {
        $this->expectException(InvalidArgumentException::class);
        NamedLinkFormField::create('Link')->setAllowedLinkTypes([]);
    }

    public function testSchemaDataCarriesTheAllowedTypes()
    {
        # The React component (elemental inline editing and other React forms) reads these
        $field = NamedLinkFormField::create('Link')->setAllowedLinkTypes(['Page', 'URL']);
        # The tree pickers need a form to build their schema, as in the CMS
        $this->formWith($field);
        $data = $field->getSchemaDataDefaults()['data'];
        $this->assertSame(['Page', 'URL'], $data['allowedLinkTypes']);
        $this->assertFalse($data['hideLinkmode']);
    }

    // -------------------------------------------------------------- single type

    public function testWithASingleTypeTheDropdownIsHidden()
    {
        $field = NamedLinkFormField::create('Link')->setAllowedLinkTypes(['URL']);
        # The tree pickers need a form to render, as in the CMS
        $this->formWith($field);
        $this->assertTrue($field->getHideLinkmode());
        $this->assertTrue($field->getSchemaDataDefaults()['data']['hideLinkmode']);
        $this->assertMatchesRegularExpression(
            '/class="fieldgroupField LinkFormFieldLinkmode d-none"/',
            (string) $field->Field()
        );
    }

    public function testWithSeveralTypesTheDropdownIsShown()
    {
        $field = NamedLinkFormField::create('Link')->setAllowedLinkTypes(['Page', 'URL']);
        $this->formWith($field);
        $this->assertFalse($field->getHideLinkmode());
        $this->assertStringContainsString(
            'class="fieldgroupField LinkFormFieldLinkmode"',
            (string) $field->Field()
        );
    }

    public function testWithASingleTypeAnEmptyStoredTypeBecomesThatType()
    {
        # The hidden dropdown cannot be changed, so an empty link must already be of that type,
        # or the React component shows no input at all.
        $field = NamedLinkFormField::create('Link')->setAllowedLinkTypes(['URL']);
        $this->formWith($field)->loadDataFrom(TestObject::create());
        $this->assertSame('URL', $field->getLinkmodeField()->getValue());
    }

    public function testTheTypeDropdownStillRendersAsADropdown()
    {
        # The admin turns ".field.dropdown select" into its chosen widget, and the browser tests and
        # editors drive the type through that widget: the subclass must keep the dropdown's type class
        $field = NamedLinkFormField::create('Link');
        $this->formWith($field);
        $this->assertSame('dropdown', $field->getLinkmodeField()->Type());
        $html = (string) $field->getLinkmodeField()->Field();
        $this->assertMatchesRegularExpression('/<select[^>]+class="dropdown\b/', $html);
    }

    public function testASubclassKeepsTheLayoutClass()
    {
        # The stylesheet lays the inputs out under ".namedlinkform", the type class FormField::Type() derives
        # from the class name. A subclass would get its own ("subclassedlinkform") and lose every width, so
        # the page tree shrank to its content
        $this->assertSame('namedlinkform', NamedLinkFormField::create('Link')->Type());
        $field = SubclassedLinkFormField::create('Link');
        $this->assertSame('namedlinkform', $field->Type());
        $this->assertContains('namedlinkform', explode(' ', $field->extraClass()));
    }

    // --------------------------------------------------------------- validation

    public function testASubmittedTypeThatIsNotAllowedIsRejected()
    {
        $field = NamedLinkFormField::create('Link')->setAllowedLinkTypes(['Page', 'URL']);
        $form = $this->formWith($field);
        $this->submit($form, ['LinkLinkmode' => 'Email', 'LinkCustomURL' => 'someone@example.org']);

        $result = $form->validate();
        $this->assertFalse($result->isValid());
        $fieldNames = array_column($result->getMessages(), 'fieldName');
        $this->assertContains('LinkLinkmode', $fieldNames);
    }

    public function testASubmittedAllowedTypeIsAccepted()
    {
        $field = NamedLinkFormField::create('Link')->setAllowedLinkTypes(['Page', 'URL']);
        $form = $this->formWith($field);
        $this->submit($form, ['LinkLinkmode' => 'URL', 'LinkCustomURL' => 'https://example.org/']);

        $this->assertTrue($form->validate()->isValid());
    }

    // ------------------------------------------- stored type no longer allowed

    private function recordWithAFileLink(): TestObject
    {
        $object = TestObject::create(['Title' => 'Holder']);
        $object->Link->setField('Linkmode', 'File');
        $object->Link->setField('FileID', 7);
        $object->Link->setField('Title', 'Kept file link');
        $object->write();

        return TestObject::get()->byID($object->ID);
    }

    public function testAStoredTypeThatIsNoLongerAllowedIsShownReadOnlyWithANotice()
    {
        $record = $this->recordWithAFileLink();
        $field = NamedLinkFormField::create('Link')->setAllowedLinkTypes(['Page', 'URL']);
        $this->formWith($field)->loadDataFrom($record);

        $this->assertSame('File', $field->getKeptLinkType());
        $this->assertTrue($field->getLinkmodeField()->isReadonly());
        $this->assertTrue($field->getTitleField()->isReadonly());
        $this->assertStringContainsString('no longer', (string) $field->getKeptLinkNotice());
        $this->assertStringContainsString((string) $field->getKeptLinkNotice(), (string) $field->Field());
        $this->assertSame('File', $field->getSchemaDataDefaults()['data']['keptLinkType']);
    }

    public function testAStoredTypeThatIsNoLongerAllowedSurvivesASave()
    {
        $record = $this->recordWithAFileLink();
        $field = NamedLinkFormField::create('Link')->setAllowedLinkTypes(['Page', 'URL']);
        $form = $this->formWith($field);
        $form->loadDataFrom($record);

        # A submission cannot change it: the read-only inputs are not loaded or saved
        $this->submit($form, ['LinkLinkmode' => 'URL', 'LinkCustomURL' => 'https://example.org/']);
        $this->assertTrue($form->validate()->isValid(), 'the kept value does not block saving');
        $form->saveInto($record);
        $record->write();

        $reloaded = TestObject::get()->byID($record->ID);
        $this->assertSame('File', $reloaded->Link->getField('Linkmode'));
        $this->assertSame(7, (int) $reloaded->Link->getField('FileID'));
        $this->assertSame('Kept file link', $reloaded->Link->getField('Title'));
    }

    public function testAnAllowedStoredTypeIsNotKeptReadOnly()
    {
        $record = $this->recordWithAFileLink();
        $field = NamedLinkFormField::create('Link')->setAllowedLinkTypes(['Page', 'File']);
        $this->formWith($field)->loadDataFrom($record);

        $this->assertNull($field->getKeptLinkType());
        $this->assertFalse($field->getLinkmodeField()->isReadonly());
    }
}
