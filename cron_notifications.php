<?php
/**
 * Cron Job for Email Notifications
 * Run this script daily via cron job
 * Example: 0 9 * * * /usr/bin/php /path/to/isp_management/cron_notifications.php
 */

require_once 'includes/email.php';
require_once 'includes/billing.php';
require_once 'includes/package.php';

$email = new EmailNotification();
$billing = new Billing();
$subscription = new Subscription();

// Update overdue invoices
$billing->updateOverdueInvoices();

// Update expired subscriptions
$subscription->updateExpiredSubscriptions();

// Send bulk notifications
$invoiceRemindersSent = $email->sendBulkInvoiceReminders();
$subscriptionExpirySent = $email->sendBulkSubscriptionExpiry();

// Log results
$logMessage = date('Y-m-d H:i:s') . " - Notifications sent: $invoiceRemindersSent invoice reminders, $subscriptionExpirySent subscription expiry notices\n";
file_put_contents('logs/notifications.log', $logMessage, FILE_APPEND | LOCK_EX);

echo "Notifications sent: $invoiceRemindersSent invoice reminders, $subscriptionExpirySent subscription expiry notices\n";
?>
