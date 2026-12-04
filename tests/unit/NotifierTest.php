<?php

use PHPUnit\Framework\TestCase;

/**
 * When the end of a run is told, by the import's setting.
 */
class NotifierTest extends TestCase
{
    public function testWhen(): void
    {
        $cases = array(
            array( 'errors', 'failed', true ), array( 'errors', 'completed_with_errors', true ), array( 'errors', 'completed', false ),
            array( 'failed', 'failed', true ), array( 'failed', 'completed_with_errors', false ),
            array( 'always', 'completed', true ), array( 'always', 'cancelled', true ), array( 'always', 'running', false ),
            array( 'never', 'failed', false ), array( 'unknown', 'failed', true ),
        );
        foreach ( $cases as $c )
            $this->assertSame( $c[2], expImportNotifier::shouldNotify( $c[0], $c[1] ), $c[0] . ' / ' . $c[1] );
        $this->assertSame( 'errors', expImportNotifier::kindOf( 'completed_with_errors' ) );
        $this->assertSame( 'failed', expImportNotifier::kindOf( 'failed' ) );
    }

    /**
     * The bell of the header: one header item of the kernel's slot (design.ini [AdminHeaderSettings] HeaderItems[]),
     * drawn with the kernel's parts/a4_header_item.tpl, its count and entries from the GET feed sqliimport::notices.
     */
    public function testTheHeaderBell(): void
    {
        $root = dirname( __DIR__, 2 );
        $ini = (string)file_get_contents( $root . '/settings/design.ini.append.php' );
        $this->assertMatchesRegularExpression( '/^\[AdminHeaderSettings\]\nHeaderItems\[\]=sqliimport\/header_bell\.tpl$/m', $ini );
        $tpl = (string)file_get_contents( $root . '/design/admin4/templates/sqliimport/header_bell.tpl' );
        $this->assertStringContainsString( "{include uri='design:parts/a4_header_item.tpl'", $tpl );
        $this->assertStringContainsString( "'ezjscore/call/sqliimport::notices::8'|ezurl( 'no' ), '?ContentType=json'", $tpl );
        $this->assertStringContainsString( "item_icon='bell'", $tpl );
        $source = (string)file_get_contents( $root . '/classes/exp/expimportserverfunctions.php' );
        $body = substr( $source, strpos( $source, 'public static function notices(' ) );
        $this->assertStringNotContainsString( 'self::guard()', $body, 'a GET from every page: no form token' );
        $this->assertStringContainsString( "expImportAdmin::can( 'view' )", $body );
    }

    protected function tearDown(): void
    {
        expImportNotifier::$kernel = null;
        expImportNotifier::$service = 'expUserNotificationService';
        NotifierTestKernelRecorder::$calls = array();
    }

    /** A run that ended, without a database. */
    private function endedRun( $id, $importID, $status )
    {
        $run = new class extends expImportRun
        {
            public $values = array();
            public function __construct() {}
            public function attribute( $attr, $noFunction = false ) { return isset( $this->values[$attr] ) ? $this->values[$attr] : null; }
        };
        $run->values = array( 'id' => $id, 'import_id' => $importID, 'status' => $status, 'user_id' => 14 );
        return $run;
    }

    /**
     * On a kernel with user notifications a run's notice is the kernel's: type sqliimport.run_ended, source
     * sqliimport, reference and event key run:<id> (once per run and user), the starter told even in their own request.
     */
    public function testTheNoticeGoesToTheKernel(): void
    {
        expImportNotifier::$kernel = true;
        expImportNotifier::$service = 'NotifierTestKernelRecorder';
        expImportNotifier::addNotice( $this->endedRun( 12, 3, 'completed_with_errors' ), 14 );
        $this->assertCount( 1, NotifierTestKernelRecorder::$calls );
        list( $method, $args ) = NotifierTestKernelRecorder::$calls[0];
        $this->assertSame( 'notify', $method );
        $this->assertSame( 'sqliimport.run_ended', $args[0] );
        $this->assertSame( array( 14 ), $args[1] );
        $this->assertSame( array( 'run_id' => 12, 'import_id' => 3, 'kind' => 'errors' ), $args[2] );
        $this->assertSame( array( 'source' => 'sqliimport', 'reference' => 'run:12', 'eventKey' => 'run:12', 'notifyActor' => true ), $args[3] );
        // no user, no notice
        expImportNotifier::addNotice( $this->endedRun( 13, 3, 'failed' ), 0 );
        $this->assertCount( 1, NotifierTestKernelRecorder::$calls );
    }

    /** Reading, counting and marking go to the kernel, limited to the notices of runs. */
    public function testReadingAndMarkingGoToTheKernel(): void
    {
        expImportNotifier::$kernel = true;
        expImportNotifier::$service = 'NotifierTestKernelRecorder';
        NotifierTestKernelRecorder::$rows = array(
            array( 'id' => 7, 'data' => '{"run_id":12,"import_id":0,"kind":"failed"}', 'created' => 1764590000, 'is_pending' => 1 ),
            array( 'id' => 8, 'data' => '{"other":1}', 'created' => 1764590001, 'is_pending' => 1 ),
        );
        $this->assertSame( 5, expImportNotifier::unseenCount( 14 ) );
        $notices = expImportNotifier::notices( 14, true, 10 );
        $this->assertSame( array( array( 'id' => 7, 'run_id' => 12, 'import_id' => 0, 'import' => '', 'kind' => 'failed',
                                         'created' => 1764590000, 'seen' => false, 'url' => '/sqliimport/run/12' ) ), $notices,
                           'the same rows as from the own table; a notification without a run is left out' );
        expImportNotifier::markSeen( 14, 12 );
        expImportNotifier::markSeen( 14 );
        $calls = NotifierTestKernelRecorder::$calls;
        $this->assertSame( array( 'count', array( 14, array( 'source' => 'sqliimport', 'state' => 'unread' ) ) ), $calls[0] );
        $this->assertSame( array( 'find', array( 14, array( 'source' => 'sqliimport', 'type' => 'sqliimport.run_ended', 'state' => 'unread' ), 0, 10 ) ), $calls[1] );
        $this->assertSame( array( 'markReadForReference', array( 14, 'sqliimport', 'run:12' ) ), $calls[2] );
        $this->assertSame( array( 'markAllRead', array( 14, array( 'source' => 'sqliimport' ) ) ), $calls[3] );
    }

    /** Without the kernel's service (an older kernel) nothing goes there. */
    public function testWithoutTheKernelNothingGoesThere(): void
    {
        expImportNotifier::$kernel = false;
        expImportNotifier::$service = 'NotifierTestKernelRecorder';
        $this->assertFalse( expImportNotifier::usesKernel() );
        $this->assertSame( array(), expImportNotifier::notices( 0 ) );
        $this->assertSame( array(), NotifierTestKernelRecorder::$calls );
    }

    /**
     * One bell, never two: on a kernel whose header has the user notifications' bell, the package's bell prints
     * nothing. The type and its default channel are registered for the kernel, and the outward text carries no name.
     */
    public function testOneBellAndTheType(): void
    {
        $root = dirname( __DIR__, 2 );
        $tpl = (string)file_get_contents( $root . '/design/admin4/templates/sqliimport/header_bell.tpl' );
        $this->assertStringContainsString( "|contains( 'usernotification/header_bell.tpl' )|not,", $tpl );
        $this->assertStringContainsString( "hash( 'module', 'usernotification', 'function', 'use' ) )|not )}", $tpl, 'a user without the kernel bell keeps this one' );
        $ini = (string)file_get_contents( $root . '/settings/usernotification.ini.append.php' );
        $this->assertMatchesRegularExpression( '/^List\[\]=sqliimport\.run_ended$/m', $ini );
        $this->assertMatchesRegularExpression( '/^\[Type_sqliimport\.run_ended\]\nClass=expImportRunEndedType$/m', $ini );
        $this->assertMatchesRegularExpression( '/^Channels\[sqliimport\.run_ended\]=system$/m', $ini );
        $type = (string)file_get_contents( $root . '/classes/exp/notifications/expimportrunendedtype.php' );
        $this->assertStringContainsString( 'class expImportRunEndedType extends expUserNotificationBaseType', $type );
        $body = substr( $type, strpos( $type, 'public function outwardText(' ) );
        $body = substr( $body, 0, strpos( $body, 'public static function kindText(' ) );
        $this->assertStringNotContainsString( "attribute( 'name' )", $body, 'no import name leaves the site' );
    }
}

/** Records the calls the notifier makes to the kernel's user notifications. */
class NotifierTestKernelRecorder
{
    public static $calls = array();
    public static $rows = array();

    public static function __callStatic( $method, $args )
    {
        self::$calls[] = array( $method, $args );
        switch ( $method )
        {
            case 'count':
                return 5;
            case 'find':
                return self::$rows;
        }
        return 0;
    }
}
