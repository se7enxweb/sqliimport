<?php
/**
 * File containing the expImportNotifier and expImportNotice classes.
 *
 * @copyright Copyright (C) 2010 SQLi Agency, Jérôme Vieilledent; Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0
 * @package sqliimport
 */

/**
 * Who hears of a run that ended, by the import's settings (Processing step, behaviour):
 *
 *   notify_when     never, failed (the run failed), errors (failed or completed with errors; the default) or always
 *   notify_starter  the user who started the run gets a notice in the administration (the default: yes)
 *   notify_emails   addresses that get a mail
 *
 * and, as in 2.0.0-alpha.1, the addresses of a schedule when its run fails. A notice is a row of sqliimport_notice:
 * the dashboard of Imports shows a user's new ones, the run's page marks its notices as read, and the template fetch
 * function fetch( 'sqliimport', 'notices' ) gives them to any page (a bell in the header).
 * Dry runs and undo runs notify only their starter, never by mail.
 *
 * On a kernel with user notifications (expUserNotificationService, Exponential 6.0.15 and later) the notices are the
 * kernel's: a run that ended becomes a notification of the type sqliimport.run_ended (source "sqliimport",
 * reference "run:<id>"), shown in the kernel's bell and list, and this class reads, marks and removes them there. The
 * table sqliimport_notice is then no longer written; bin/php/move-notices.php copies its rows once. On an older kernel
 * everything stays as it was. When to notify (notify_when) is still decided here: the kernel only decides the channels.
 */
class expImportNotifier
{
    const WHEN = array( 'never', 'failed', 'errors', 'always' );

    /** The type and source of the notices in the kernel's user notifications. */
    const KERNEL_TYPE = 'sqliimport.run_ended';
    const KERNEL_SOURCE = 'sqliimport';

    /** @var bool|null tests set it to force (true) or forbid (false) the kernel's user notifications */
    public static $kernel = null;

    /** @var string the class of the kernel's service; tests put a recorder in its place */
    public static $service = 'expUserNotificationService';

    /**
     * Whether the notices go through the kernel's user notifications: the kernel has the service and its table is in
     * this database. A kernel whose code is new but whose database is not upgraded yet (exp:upgrade) keeps the
     * package's own table, so no notice is lost in between. Asked once per request.
     *
     * @return bool
     */
    public static function usesKernel()
    {
        if ( self::$kernel !== null )
            return (bool)self::$kernel;
        static $uses = null;
        if ( $uses === null )
        {
            $uses = false;
            if ( class_exists( 'expUserNotificationService' ) )
            {
                try
                {
                    $uses = array_key_exists( 'expusernotif', (array)eZDB::instance()->eZTableList() );
                }
                catch ( Exception $e )
                {
                    eZDebug::writeWarning( 'the tables of the kernel\'s user notifications could not be listed: ' . $e->getMessage(), __METHOD__ );
                }
            }
        }
        return $uses;
    }

    /** @return string the kernel reference of a run */
    public static function reference( $runID )
    {
        return 'run:' . (int)$runID;
    }

    /**
     * Whether a run's end is worth telling, for a setting.
     *
     * @param string $when
     * @param string $status the run's final status
     * @return bool
     */
    public static function shouldNotify( $when, $status )
    {
        switch ( (string)$when )
        {
            case 'always':
                return in_array( $status, array( 'completed', 'completed_with_errors', 'failed', 'cancelled' ), true );
            case 'failed':
                return $status === 'failed';
            case 'never':
                return false;
        }
        return in_array( $status, array( 'failed', 'completed_with_errors' ), true );
    }

    /** @return string the kind of a notice for a status: failed, errors, completed or cancelled */
    public static function kindOf( $status )
    {
        $map = array( 'failed' => 'failed', 'completed_with_errors' => 'errors', 'completed' => 'completed', 'cancelled' => 'cancelled' );
        return isset( $map[$status] ) ? $map[$status] : (string)$status;
    }

    /**
     * Tells of a run that ended: a notice for its starter, a mail to the import's addresses, and the schedule's mail
     * when a scheduled run failed. Never throws: a run's end must not fail because a mail could not be sent.
     *
     * @param expImportRun $run
     */
    public static function runEnded( expImportRun $run )
    {
        try
        {
            $import = $run->import();
            $status = (string)$run->attribute( 'status' );
            $behaviour = $import ? $import->behaviour() : array();
            $when = isset( $behaviour['notify_when'] ) && in_array( $behaviour['notify_when'], self::WHEN, true ) ? $behaviour['notify_when'] : 'errors';
            $primary = !in_array( $run->attribute( 'run_kind' ), array( 'dry_run', 'undo' ), true );
            if ( self::shouldNotify( $when, $status ) )
            {
                if ( !isset( $behaviour['notify_starter'] ) || $behaviour['notify_starter'] )
                    self::addNotice( $run, (int)$run->attribute( 'user_id' ) );
                if ( $primary && !empty( $behaviour['notify_emails'] ) )
                    self::mail( $run, (array)$behaviour['notify_emails'] );
            }
            if ( $primary && in_array( $status, array( 'failed', 'completed_with_errors' ), true ) )
                expImportScheduler::notifyFailure( $run );
        }
        catch ( Exception $e )
        {
            eZDebug::writeWarning( 'run #' . $run->attribute( 'id' ) . ': the notification failed: ' . $e->getMessage(), __METHOD__ );
        }
    }

    /** Adds a notice of a run for a user (once per run and user). */
    public static function addNotice( expImportRun $run, $userID )
    {
        if ( $userID < 1 )
            return;
        if ( self::usesKernel() )
        {
            // once per run and user, as before: the event key makes a second call a no-op
            $ref = self::reference( $run->attribute( 'id' ) );
            $service = self::$service;
            $service::notify( self::KERNEL_TYPE, array( (int)$userID ),
                                                array( 'run_id' => (int)$run->attribute( 'id' ), 'import_id' => (int)$run->attribute( 'import_id' ),
                                                       'kind' => self::kindOf( (string)$run->attribute( 'status' ) ) ),
                                                array( 'source' => self::KERNEL_SOURCE, 'reference' => $ref, 'eventKey' => $ref, 'notifyActor' => true ) );
            return;
        }
        if ( !expImportSchema::installed() )
            return;
        $existing = eZPersistentObject::fetchObject( expImportNotice::definition(), null, array( 'run_id' => (int)$run->attribute( 'id' ), 'user_id' => (int)$userID ) );
        if ( $existing )
            return;
        $notice = new expImportNotice( array( 'user_id' => (int)$userID, 'run_id' => (int)$run->attribute( 'id' ), 'import_id' => (int)$run->attribute( 'import_id' ),
                                              'kind' => self::kindOf( (string)$run->attribute( 'status' ) ), 'created' => expImport::now(), 'seen' => 0 ) );
        $notice->store();
    }

    /**
     * The mail of a run's end.
     *
     * @param expImportRun $run
     * @param string[] $addresses
     * @return bool whether a mail was handed to the transport
     */
    public static function mail( expImportRun $run, array $addresses )
    {
        if ( !class_exists( 'eZMail' ) )
            return false;
        $import = $run->import();
        $site = eZINI::instance( 'site.ini' );
        $mail = new eZMail();
        $mail->setSender( $site->variable( 'MailSettings', 'EmailSender' ) ?: $site->variable( 'MailSettings', 'AdminEmail' ) );
        foreach ( $addresses as $address )
            if ( eZMail::validate( trim( (string)$address ) ) )
                $mail->addReceiver( trim( (string)$address ) );
        if ( !$mail->receiverElements() )
            return false;
        list( $subject, $body ) = self::message( $run, $import, $site->variable( 'SiteSettings', 'SiteName' ), self::runUrl( $run ) );
        $mail->setSubject( $subject );
        $mail->setBody( $body );
        return (bool)eZMailTransport::send( $mail );
    }

    /**
     * The subject and text of a run's mail.
     *
     * @param expImportRun $run
     * @param expImportDefinition|null $import
     * @param string $siteName
     * @param string $url the run's page
     * @return array ( subject, body )
     */
    public static function message( expImportRun $run, $import, $siteName, $url )
    {
        $name = $import ? (string)$import->attribute( 'name' ) : '?';
        $status = expImportAdmin::label( 'status', (string)$run->attribute( 'status' ) );
        $subject = '[' . $siteName . '] ' . $name . ': run #' . (int)$run->attribute( 'id' ) . ' ' . $status;
        $body = sprintf( "Run #%d of the import \"%s\" ended: %s.\n\nCreated %d, updated %d, unchanged %d, skipped %d, failed %d.\n",
                         $run->attribute( 'id' ), $name, $status, $run->attribute( 'created_count' ), $run->attribute( 'updated_count' ),
                         $run->attribute( 'unchanged_count' ), $run->attribute( 'skipped_count' ), $run->attribute( 'failed_count' ) );
        $errors = expImportRunLog::fetchByRun( $run->attribute( 'id' ), 0, array( 'error' ), 0, 5 );
        if ( $errors )
        {
            $body .= "\nThe first errors:\n";
            foreach ( $errors as $line )
                $body .= ' - ' . ( $line->attribute( 'row_ref' ) !== '' ? $line->attribute( 'row_ref' ) . ': ' : '' ) . $line->attribute( 'message' ) . "\n";
        }
        $body .= "\nThe run, its records and log: " . $url . "\n";
        return array( $subject, $body );
    }

    /** @return string the address of a run's page in the administration */
    public static function runUrl( expImportRun $run )
    {
        $ini = eZINI::instance( 'sqliimport.ini' );
        $base = $ini->hasVariable( 'AdminSettings', 'AdminURL' ) ? rtrim( (string)$ini->variable( 'AdminSettings', 'AdminURL' ), '/' ) : '';
        $path = '/sqliimport/run/' . (int)$run->attribute( 'id' );
        return $base !== '' ? $base . $path : $path;
    }

    /**
     * A user's notices, newest first, with what the page shows.
     *
     * @param int $userID
     * @param bool $unseenOnly
     * @param int $limit
     * @return array list of array( id, run_id, import_id, import, kind, created, seen, url )
     */
    public static function notices( $userID, $unseenOnly = true, $limit = 10 )
    {
        if ( $userID < 1 )
            return array();
        if ( self::usesKernel() )
            return self::kernelNotices( $userID, $unseenOnly, $limit );
        if ( !expImportSchema::installed() )
            return array();
        $conds = array( 'user_id' => (int)$userID );
        if ( $unseenOnly )
            $conds['seen'] = 0;
        $out = array();
        foreach ( eZPersistentObject::fetchObjectList( expImportNotice::definition(), null, $conds, array( 'id' => 'desc' ), array( 'offset' => 0, 'length' => (int)$limit ) ) as $n )
        {
            $import = expImportDefinition::fetch( (int)$n->attribute( 'import_id' ) );
            $out[] = array( 'id' => (int)$n->attribute( 'id' ), 'run_id' => (int)$n->attribute( 'run_id' ), 'import_id' => (int)$n->attribute( 'import_id' ),
                            'import' => $import ? (string)$import->attribute( 'name' ) : '', 'kind' => (string)$n->attribute( 'kind' ),
                            'created' => (int)$n->attribute( 'created' ), 'seen' => (bool)$n->attribute( 'seen' ),
                            'url' => '/sqliimport/run/' . (int)$n->attribute( 'run_id' ) );
        }
        return $out;
    }

    /** @return int the number of a user's unseen notices */
    public static function unseenCount( $userID )
    {
        if ( $userID < 1 )
            return 0;
        if ( self::usesKernel() )
        {
            $service = self::$service;
            return (int)$service::count( (int)$userID, array( 'source' => self::KERNEL_SOURCE, 'state' => 'unread' ) );
        }
        if ( !expImportSchema::installed() )
            return 0;
        return (int)eZPersistentObject::count( expImportNotice::definition(), array( 'user_id' => (int)$userID, 'seen' => 0 ) );
    }

    /**
     * Marks notices of a user as read: those of one run, or all.
     *
     * @param int $userID
     * @param int $runID 0: all
     */
    public static function markSeen( $userID, $runID = 0 )
    {
        if ( $userID < 1 )
            return;
        if ( self::usesKernel() )
        {
            $service = self::$service;
            if ( $runID )
                $service::markReadForReference( (int)$userID, self::KERNEL_SOURCE, self::reference( $runID ) );
            else
                $service::markAllRead( (int)$userID, array( 'source' => self::KERNEL_SOURCE ) );
            return;
        }
        if ( !expImportSchema::installed() )
            return;
        expImport::db()->query( 'UPDATE sqliimport_notice SET seen = 1 WHERE user_id = ' . (int)$userID . ' AND seen = 0'
                                . ( $runID ? ' AND run_id = ' . (int)$runID : '' ) );
    }

    /** Removes the notices of a run (when the run is purged), in the kernel and in the package's own table. */
    public static function removeForRun( $runID )
    {
        $service = self::$service;
        if ( self::usesKernel() )
            $service::removeForReference( self::KERNEL_SOURCE, self::reference( $runID ) );
        // rows written before the move to the kernel, or on an older kernel
        expImport::db()->query( 'DELETE FROM sqliimport_notice WHERE run_id = ' . (int)$runID );
    }

    /**
     * Copies the rows of sqliimport_notice into the kernel's user notifications, once: a row whose user already has the
     * run's notification (same type and event key) is left. Written directly, not through notify(), so an old notice
     * neither mails nor shows a browser notice again and keeps its date and read state. sqliimport_notice stays as it
     * is (a way back); a later release drops it.
     *
     * @param bool $apply false: only count
     * @return array( 'total' => int, 'copied' => int, 'present' => int )
     */
    public static function moveToKernel( $apply )
    {
        $stats = array( 'total' => 0, 'copied' => 0, 'present' => 0 );
        if ( !class_exists( 'expUserNotification' ) || !expImportSchema::installed() )
            return $stats;
        foreach ( eZPersistentObject::fetchObjectList( expImportNotice::definition(), null, null, array( 'id' => 'asc' ) ) as $n )
        {
            $stats['total']++;
            $ref = self::reference( $n->attribute( 'run_id' ) );
            $conds = array( 'owner_id' => (int)$n->attribute( 'user_id' ), 'type' => self::KERNEL_TYPE, 'event_key' => $ref );
            if ( eZPersistentObject::fetchObject( expUserNotification::definition(), null, $conds ) )
            {
                $stats['present']++;
                continue;
            }
            $stats['copied']++;
            if ( !$apply )
                continue;
            $seen = (bool)$n->attribute( 'seen' );
            $row = new expUserNotification( array_merge( $conds, array(
                'source' => self::KERNEL_SOURCE, 'reference' => $ref, 'contentobject_id' => 0,
                'data' => json_encode( array( 'run_id' => (int)$n->attribute( 'run_id' ), 'import_id' => (int)$n->attribute( 'import_id' ),
                                              'kind' => (string)$n->attribute( 'kind' ) ) ),
                'created' => (int)$n->attribute( 'created' ), 'is_pending' => $seen ? 0 : 1,
                'read_at' => $seen ? (int)$n->attribute( 'created' ) : 0, 'listed' => 1, 'browser_pending' => 0 ) ) );
            $row->store();
        }
        return $stats;
    }

    /**
     * A user's notices from the kernel's user notifications, in the shape of notices().
     *
     * @param int $userID
     * @param bool $unseenOnly
     * @param int $limit
     * @return array
     */
    protected static function kernelNotices( $userID, $unseenOnly, $limit )
    {
        $filter = array( 'source' => self::KERNEL_SOURCE, 'type' => self::KERNEL_TYPE, 'state' => $unseenOnly ? 'unread' : 'all' );
        $out = array();
        $service = self::$service;
        foreach ( (array)$service::find( (int)$userID, $filter, 0, (int)$limit ) as $n )
        {
            $row = self::kernelRow( $n );
            if ( $row === null )
                continue;
            $import = $row['import_id'] ? expImportDefinition::fetch( $row['import_id'] ) : null;
            $row['import'] = $import ? (string)$import->attribute( 'name' ) : '';
            $out[] = $row;
        }
        return $out;
    }

    /**
     * One kernel notification as a notice row (without the import's name), or null when it is not a run's.
     *
     * @param eZPersistentObject|array $n
     * @return array|null
     */
    public static function kernelRow( $n )
    {
        $get = function ( $key ) use ( $n )
        {
            if ( is_array( $n ) )
                return isset( $n[$key] ) ? $n[$key] : null;
            return $n->hasAttribute( $key ) ? $n->attribute( $key ) : null;
        };
        $data = $get( 'data' );
        if ( is_string( $data ) )
            $data = json_decode( $data, true );
        if ( !is_array( $data ) || empty( $data['run_id'] ) )
            return null;
        return array( 'id' => (int)$get( 'id' ), 'run_id' => (int)$data['run_id'],
                      'import_id' => isset( $data['import_id'] ) ? (int)$data['import_id'] : 0, 'import' => '',
                      'kind' => isset( $data['kind'] ) ? (string)$data['kind'] : '', 'created' => (int)$get( 'created' ),
                      'seen' => !(bool)$get( 'is_pending' ), 'url' => '/sqliimport/run/' . (int)$data['run_id'] );
    }
}

/** A notice of a run for a user (sqliimport_notice). */
class expImportNotice extends eZPersistentObject
{
    public static function definition()
    {
        return array(
            'fields' => expImport::persistentFields( 'sqliimport_notice' ),
            'keys' => array( 'id' ),
            'increment_key' => 'id',
            'class_name' => 'expImportNotice',
            'name' => 'sqliimport_notice',
        );
    }
}
