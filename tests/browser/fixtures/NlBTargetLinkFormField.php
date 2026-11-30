<?php

namespace Restruct\NlBrowser;

use Restruct\SilverStripe\Forms\NamedLinkFormField;
use SilverStripe\ORM\FieldType\DBHTMLText;

/**
 * BROWSER-TEST FIXTURE ONLY - a NamedLinkFormField subclass shaped like a "link target" field of
 * another module (a canonical page/URL picker): no title input, two link types (Page, URL) and a
 * longer type label, rendered with the named link field's own classes so its stylesheet and
 * entwine script lay it out. The layout spec checks this shape next to the full field.
 *
 * Builds its markup in PHP rather than from a template: the fixtures are copied into app/src,
 * where the template loader would not find one. Never loaded by a real install (see NlBRecord).
 */
class NlBTargetLinkFormField extends NamedLinkFormField
{
    public function __construct($name, $title = null, $value = null)
    {
        parent::__construct($name, $title, $value);

        # The Dutch label of the real case, the longest seen: it must stay on one line
        $this->getLinkmodeField()->setTitle('Verwijst naar');
        # No title, file, anchor or shortcode inputs in this shape
        $this->getChildren()->removeByName([
            $name . 'Title',
            $name . 'FileID',
            $name . 'PageAnchor',
            $name . 'Shortcode',
        ], true);
        $this->setAllowedLinkTypes(['Page', 'URL']);
    }

    public function Field($properties = [])
    {
        $children = $this->getChildren();
        $part = fn (string $class, string $field) => '<div class="fieldgroupField ' . $class . '">'
            . $children->dataFieldByName($this->getName() . $field)->SmallFieldHolder()
            . '</div>';

        return DBHTMLText::create()->setValue(
            '<div class="fieldgroup LinkFormField">'
            . '<div class="namedlink-row">'
            . '<div class="fieldgroupField LinkFormFieldLinkmode">' . $this->getLinkmodeField()->SmallFieldHolder() . '</div>'
            . '</div>'
            . '<div class="namedlink-row">'
            . $part('LinkFormFieldPageID', 'PageID')
            . $part('LinkFormFieldCustomURL', 'CustomURL')
            . '</div>'
            . '</div>'
        );
    }
}
