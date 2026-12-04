<?php /* #?ini charset="utf-8"?

# The notices of runs that ended, as a type of the kernel's user notifications (Exponential 6.0.15 and later; an older
# kernel does not read this file). expImportNotifier decides when a run is worth telling (the import's notify_when);
# the kernel decides the channels. The default is the bell only; a site adds email per siteaccess with
# Channels[sqliimport.run_ended]=system;email in its own usernotification.ini.append.php.
[Types]
List[]=sqliimport.run_ended

[Type_sqliimport.run_ended]
Class=expImportRunEndedType
MailCategory=system

[Subscriptions]
Channels[sqliimport.run_ended]=system

*/ ?>
