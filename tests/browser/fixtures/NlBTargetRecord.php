<?php

namespace Restruct\NlBrowser;

use SilverStripe\ORM\DataObject;

/**
 * BROWSER-TEST FIXTURE ONLY - a record whose one link field is a NlBTargetLinkFormField (no title,
 * two types), for the layout spec. A model of its own, so the specs of the full field (NlBRecord)
 * still find exactly one link field in their form.
 *
 * Never loaded by a real install (see NlBRecord). Every dev/build wipes and re-seeds its record.
 *
 * @property string $Title
 */
class NlBTargetRecord extends DataObject
{
    private static $table_name = 'NlBTargetRecord';

    private static $singular_name = 'Browser Target Record';

    private static $db = [
        'Title' => 'Varchar(255)',
        'Target' => 'Restruct\\SilverStripe\\ORM\\FieldType\\NamedLinkField',
    ];

    private static $summary_fields = [
        'Title' => 'Title',
    ];

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();
        # Replaces the scaffolded field of the same name (#53)
        $fields->addFieldToTab(
            'Root.Main',
            NlBTargetLinkFormField::create('Target', 'Target')
                ->setDescription('Only when this record duplicates another: the original, a page of this site or the full URL of a page on another site.')
        );
        return $fields;
    }

    public function requireDefaultRecords()
    {
        parent::requireDefaultRecords();

        foreach (static::get() as $old) {
            $old->delete();
        }
        static::create(['Title' => 'Target record', 'TargetLinkmode' => 'Page'])->write();
    }
}
