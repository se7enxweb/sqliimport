<?php
/**
 * The language of a version when an import adds a translation (SQLIContentFieldsetHolder::setVersionLanguage()): what
 * is written for a language with a bit in the language mask, for one without, and on a kernel that has no others.
 * The classes of the kernel are doubles that note what they are given.
 */

use PHPUnit\Framework\TestCase;

class VersionLanguageTestObject
{
    /** @var array */
    public $attributes;

    /** @var array the calls that write, in their order */
    public $calls = array();

    /** @var int[] */
    public $extraIDs = array();

    public function __construct( array $attributes )
    {
        $this->attributes = $attributes;
    }

    public function attribute( $name )
    {
        return $this->attributes[$name];
    }

    public function setAttribute( $name, $value )
    {
        $this->attributes[$name] = $value;
        $this->calls[] = "$name=$value";
    }

    public function updateLanguageMask()
    {
        $this->calls[] = 'updateLanguageMask';
    }

    public function store()
    {
        $this->calls[] = 'store';
    }

    public function languageSet()
    {
        return $this;
    }

    public function extraIDs()
    {
        return $this->extraIDs;
    }
}

class VersionLanguageTestLanguage extends VersionLanguageTestObject
{
    public function isExtra()
    {
        return $this->attributes['id'] > 1000000000;
    }
}

class VersionLanguageTest extends TestCase
{
    private const EXTRA = 1000000001;

    protected function setUp(): void
    {
        if ( !class_exists( 'expContentTranslation', false ) )
            eval( 'class expContentTranslation { public static $stored = array(); public static function store( ...$arguments ) { self::$stored[] = $arguments; } }' );
        expContentTranslation::$stored = array();
    }

    /** The two writes every version had before there were other languages, and nothing else. */
    public function testKernelWithoutExtraLanguages()
    {
        $version = $this->version();
        SQLIContentFieldsetHolder::setVersionLanguage( $version, $this->object(), new VersionLanguageTestObject( array( 'id' => 4 ) ) );

        $this->assertSame( array( 'initial_language_id=4', 'updateLanguageMask', 'store' ), $version->calls );
        $this->assertSame( array(), expContentTranslation::$stored );
    }

    public function testLanguageWithABit()
    {
        $version = $this->version();
        SQLIContentFieldsetHolder::setVersionLanguage( $version, $this->object(), new VersionLanguageTestLanguage( array( 'id' => 4 ) ) );

        $this->assertSame( array( 'initial_language_id=4', 'updateLanguageMask', 'store' ), $version->calls );
        $this->assertSame( array( array( 7, 3, array(), 0 ) ), expContentTranslation::$stored );
    }

    public function testExtraLanguageIsNotTheMainOne()
    {
        $version = $this->version( array( self::EXTRA ) );
        SQLIContentFieldsetHolder::setVersionLanguage( $version, $this->object(), new VersionLanguageTestLanguage( array( 'id' => self::EXTRA ) ) );

        $this->assertSame( array( 'initial_language_id=2', 'updateLanguageMask', 'store' ), $version->calls );
        $this->assertSame( array( array( 7, 3, array( self::EXTRA ), self::EXTRA ) ), expContentTranslation::$stored );
    }

    private function object()
    {
        return new VersionLanguageTestObject( array( 'id' => 7, 'initial_language_id' => 2 ) );
    }

    private function version( array $extraIDs = array() )
    {
        $version = new VersionLanguageTestObject( array( 'version' => 3, 'initial_language_id' => 2 ) );
        $version->extraIDs = $extraIDs;
        return $version;
    }
}
