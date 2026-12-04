#!/usr/bin/env php
<?php
/**
 * ./console ext:sqliimport:move-notices: Copies the notices of sqliimport_notice into the kernel's user notifications.
 * The code is in classes/exp/expimportcommand.php; run with --help for the options.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0
 * @package sqliimport
 * @description Copies the notices of sqliimport_notice into the kernel's user notifications
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expImportCommand::main( 'move-notices' );
