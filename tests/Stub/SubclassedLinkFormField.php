<?php

namespace Restruct\NamedLink\Tests\Stub;

use Restruct\SilverStripe\Forms\NamedLinkFormField;
use SilverStripe\Dev\TestOnly;

/**
 * A project's subclass of the field, as another module builds one (a canonical-URL field, say).
 */
class SubclassedLinkFormField extends NamedLinkFormField implements TestOnly
{
}
