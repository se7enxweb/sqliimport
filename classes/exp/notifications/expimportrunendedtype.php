<?php
/**
 * File containing the expImportRunEndedType class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0
 * @package sqliimport
 */

/**
 * The notification type sqliimport.run_ended of the kernel's user notifications (Exponential 6.0.15 and later,
 * settings/usernotification.ini.append.php): a run that ended, for the user who is told about it
 * (expImportNotifier::addNotice()). Its data holds ids and the kind only (run_id, import_id, kind); the import's name
 * is read when the notification is shown, so a renamed import shows its new name and a removed one none.
 * On an older kernel this class is never loaded (its base class does not exist there).
 */
class expImportRunEndedType extends expUserNotificationBaseType
{
    /** @return string the type's name in the filter of the notification list */
    public function label()
    {
        return ezpI18n::tr( 'extension/sqliimport', 'Import run ended' );
    }

    /**
     * @param expUserNotification $n
     * @param expUserNotificationView $view
     * @return string "Run #12 · News feed"
     */
    public function title( $n, $view )
    {
        $data = self::data( $n );
        $import = !empty( $data['import_id'] ) ? expImportDefinition::fetch( (int)$data['import_id'] ) : null;
        return ezpI18n::tr( 'extension/sqliimport', 'Run #%run', null, array( '%run' => (int)$data['run_id'] ) )
               . ( $import ? ' · ' . (string)$import->attribute( 'name' ) : '' );
    }

    /**
     * @param expUserNotification $n
     * @param expUserNotificationView $view
     * @return string how the run ended
     */
    public function text( $n, $view )
    {
        $data = self::data( $n );
        return self::kindText( isset( $data['kind'] ) ? (string)$data['kind'] : '' );
    }

    /**
     * @param expUserNotification $n
     * @param expUserNotificationView $view
     * @return string|null the run's page, or null when the run was purged
     */
    public function url( $n, $view )
    {
        $data = self::data( $n );
        if ( empty( $data['run_id'] ) || !expImportRun::fetch( (int)$data['run_id'] ) )
            return null;
        return '/sqliimport/run/' . (int)$data['run_id'];
    }

    /**
     * The text of a channel outside the site: ids, the kind and the link only, never an import's name.
     *
     * @param array $event type, source, reference, recipientCount, data, adminUrl
     * @return string
     */
    public function outwardText( array $event )
    {
        $data = isset( $event['data'] ) && is_array( $event['data'] ) ? $event['data'] : array();
        return sprintf( 'Import run #%d (import %d) %s%s', isset( $data['run_id'] ) ? (int)$data['run_id'] : 0,
                        isset( $data['import_id'] ) ? (int)$data['import_id'] : 0,
                        isset( $data['kind'] ) ? (string)$data['kind'] : 'ended',
                        !empty( $event['adminUrl'] ) ? ': ' . $event['adminUrl'] : '' );
    }

    /** @return string the translated words of a kind (failed, errors, cancelled, completed) */
    public static function kindText( $kind )
    {
        switch ( $kind )
        {
            case 'failed':
                return ezpI18n::tr( 'extension/sqliimport', 'failed' );
            case 'errors':
                return ezpI18n::tr( 'extension/sqliimport', 'completed with errors' );
            case 'cancelled':
                return ezpI18n::tr( 'extension/sqliimport', 'cancelled' );
        }
        return ezpI18n::tr( 'extension/sqliimport', 'completed' );
    }

    /** @return array the notification's data (run_id, import_id, kind) */
    protected static function data( $n )
    {
        $row = expImportNotifier::kernelRow( $n );
        return $row === null ? array( 'run_id' => 0 ) : $row;
    }
}
