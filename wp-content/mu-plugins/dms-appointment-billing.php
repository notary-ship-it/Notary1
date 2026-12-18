<?php
/**
 * Plugin Name: DMS Appointment Billing
 * Description: Connects Easy Appointments to FluentCart. When an appointment is confirmed, a FluentCart invoice is created and the client is emailed a payment link. When an appointment is canceled, an unpaid invoice is canceled; a paid one is flagged to the office for a manual refund decision. When an invoice is paid, the office is told.
 * Version: 1.0.0
 * Author: Delaware Mobile Signings
 */

defined('ABSPATH') || exit;

/*
 * Data kept by this plugin (all in wp_options, not autoloaded):
 *   dms_ab_links  array  appointment_id => FluentCart order_id
 *   dms_ab_log    array  last 100 events, newest last, for troubleshooting
 */

const DMS_AB_LINKS = 'dms_ab_links';
const DMS_AB_LOG   = 'dms_ab_log';

/*
 * Easy Appointments service id => FluentCart variation id used as the invoice line.
 * The invoice always charges the appointment's own price; the variation only
 * gives the line its product. Services not listed use DMS_AB_DEFAULT_VARIATION.
 */
function dms_ab_service_map()
{
    return apply_filters('dms_ab_service_map', array(
        1 => 272, // Mobile Notary -> Mobile Notary Fee
        2 => 19,  // Fingerprinting -> Ink Fingerprinting (appointment, includes one card)
    ));
}
const DMS_AB_DEFAULT_VARIATION = 272; // Mobile Notary Fee

/* ------------------------------------------------------------------ hooks */

// Status changes from the admin screen, the admin calendar and the client's cancel link.
add_action('easy_ea_status_changed', 'dms_ab_on_status_changed', 20, 4);
function dms_ab_on_status_changed($app_id, $new_status, $old_status = null, $appointment = null)
{
    if ($new_status === $old_status) {
        return;
    }
    if ($new_status === 'confirmed') {
        dms_ab_invoice_appointment((int) $app_id);
    } elseif ($new_status === 'canceled') {
        dms_ab_cancel_appointment_invoice((int) $app_id);
    }
}

// An appointment the office creates already confirmed never "changes" status.
add_action('easy_ea_new_app', 'dms_ab_on_new_app', 20, 3);
function dms_ab_on_new_app($app_id, $data = array(), $flag = null)
{
    $status = is_array($data) ? ($data['status'] ?? '') : (is_object($data) ? ($data->status ?? '') : '');
    if ($status === '') {
        $app    = dms_ab_get_appointment((int) $app_id);
        $status = $app ? $app['status'] : '';
    }
    if ($status === 'confirmed') {
        dms_ab_invoice_appointment((int) $app_id);
    }
}

// Invoice paid (card, PayPal, or the office marking it paid).
add_action('fluent_cart/order_paid_done', function ($data) {
    $order = $data['order'] ?? null;
    if ($order) {
        dms_ab_on_order_paid((int) $order->id);
    }
}, 20, 1);
add_action('fluent_cart/payment_status_changed_to_paid', function ($data) {
    $order = $data['order'] ?? null;
    if ($order) {
        dms_ab_on_order_paid((int) $order->id);
    }
}, 20, 1);

/* ------------------------------------------------------------- core logic */

function dms_ab_invoice_appointment($app_id)
{
    $app = dms_ab_get_appointment($app_id);
    if (!$app) {
        return dms_ab_log($app_id, 'error', 'Appointment not found.');
    }

    // Do not invoice twice: reuse a live invoice from an earlier confirmation.
    $existing = dms_ab_linked_order($app_id);
    if ($existing && !in_array($existing->status, array('canceled', 'cancelled', 'failed'), true)) {
        return dms_ab_log($app_id, 'skip', 'Invoice already exists: order #' . $existing->id . ' (' . $existing->status . ').');
    }

    $cents = (int) round(((float) $app['price']) * 100);
    if ($cents <= 0) {
        dms_ab_log($app_id, 'skip', 'Appointment has no price; no invoice created.');
        dms_ab_mail_office(
            'No invoice for appointment #' . $app_id,
            'Appointment #' . $app_id . ' (' . $app['service_name'] . ' on ' . dms_ab_when($app) . ' for ' . $app['name'] . ") was confirmed, but its price is $0, so no invoice was sent.\n\nIf this appointment should be paid, create the order in FluentCart by hand, or set a price on the service in Easy Appointments."
        );
        return;
    }
    if (!is_email($app['email'])) {
        dms_ab_log($app_id, 'error', 'Appointment has no valid client email; no invoice created.');
        dms_ab_mail_office('No invoice for appointment #' . $app_id, 'Appointment #' . $app_id . ' was confirmed but has no valid client email address, so no invoice could be sent.');
        return;
    }

    $customer_id = dms_ab_customer_id($app['email'], $app['name']);
    if (!$customer_id) {
        return dms_ab_log($app_id, 'error', 'Could not find or create the FluentCart customer for ' . $app['email'] . '.');
    }

    $variation = dms_ab_variation((int) $app['service']);
    if (!$variation) {
        return dms_ab_log($app_id, 'error', 'Invoice product variation not found.');
    }

    $line_title = $app['service_name'] . ' - ' . dms_ab_when($app) . ' (booking #' . $app_id . ')';
    $params = array(
        'customer_id' => $customer_id,
        'note'        => 'Easy Appointments booking #' . $app_id . ': ' . $line_title,
        'order_items' => array(array(
            'object_id'        => (int) $variation->id,
            'post_id'          => (int) $variation->post_id,
            'quantity'         => 1,
            'unit_price'       => $cents,
            'has_custom_price' => 1,
            'payment_type'     => 'onetime',
            'fulfillment_type' => $variation->fulfillment_type ?: 'digital',
            'post_title'       => $variation->post_title,
            'title'            => $line_title,
        )),
    );

    $result = dms_ab_rest('POST', '/fluent-cart/v2/orders', $params);
    if (is_wp_error($result) || empty($result['order_id'])) {
        $msg = is_wp_error($result) ? $result->get_error_message() : wp_json_encode($result);
        dms_ab_log($app_id, 'error', 'FluentCart order creation failed: ' . $msg);
        dms_ab_mail_office('Invoice failed for appointment #' . $app_id, 'Appointment #' . $app_id . ' was confirmed, but the FluentCart invoice could not be created: ' . $msg . "\n\nPlease create the order in FluentCart by hand.");
        return;
    }

    $order_id = (int) $result['order_id'];
    $uuid     = $result['uuid'] ?? dms_ab_order_field($order_id, 'uuid');
    $links    = get_option(DMS_AB_LINKS, array());
    $links[$app_id] = $order_id;
    update_option(DMS_AB_LINKS, $links, false);

    $pay_url = dms_ab_pay_url($uuid);
    dms_ab_log($app_id, 'invoiced', 'Order #' . $order_id . ' for $' . number_format($cents / 100, 2) . '; link ' . $pay_url);
    dms_ab_mail_client($app, $cents, $pay_url, $order_id);
}

function dms_ab_cancel_appointment_invoice($app_id)
{
    $order = dms_ab_linked_order($app_id);
    if (!$order) {
        return dms_ab_log($app_id, 'skip', 'Canceled; no invoice was linked.');
    }
    if (in_array($order->status, array('canceled', 'cancelled'), true)) {
        return dms_ab_log($app_id, 'skip', 'Canceled; order #' . $order->id . ' already canceled.');
    }

    $app = dms_ab_get_appointment($app_id);
    $who = $app ? ($app['service_name'] . ' on ' . dms_ab_when($app) . ' for ' . $app['name']) : 'appointment #' . $app_id;

    if (in_array($order->payment_status, array('paid', 'partially_paid', 'partially_refunded'), true)) {
        dms_ab_log($app_id, 'refund_review', 'Canceled after payment; order #' . $order->id . ' left for a manual refund decision.');
        dms_ab_mail_office(
            'Refund decision needed: appointment #' . $app_id . ' was canceled',
            'Appointment #' . $app_id . ' (' . $who . ') was canceled, and its invoice (FluentCart order #' . $order->id . ', $' . number_format($order->total_amount / 100, 2) . ") had already been paid.\n\nNothing was refunded automatically. Decide on a refund under your cancellation policy, then refund it from the order page:\n" . admin_url('admin.php?page=fluent-cart#/orders/' . $order->id . '/view')
        );
        return;
    }

    $result = dms_ab_rest('PUT', '/fluent-cart/v2/orders/' . (int) $order->id . '/statuses', array(
        'action'   => 'change_order_status',
        'statuses' => array('order_status' => 'canceled'),
    ));
    if (is_wp_error($result)) {
        dms_ab_log($app_id, 'error', 'Could not cancel order #' . $order->id . ': ' . $result->get_error_message());
        dms_ab_mail_office('Please cancel invoice for appointment #' . $app_id, 'Appointment #' . $app_id . ' (' . $who . ') was canceled, but its unpaid invoice (FluentCart order #' . $order->id . ') could not be canceled automatically: ' . $result->get_error_message());
        return;
    }
    dms_ab_log($app_id, 'canceled', 'Unpaid order #' . $order->id . ' canceled.');
}

function dms_ab_on_order_paid($order_id)
{
    $links  = get_option(DMS_AB_LINKS, array());
    $app_id = array_search($order_id, $links, false);
    if ($app_id === false) {
        return; // Not an appointment invoice.
    }
    $done = get_option('dms_ab_paid_' . $order_id);
    if ($done) {
        return; // Both paid hooks can fire for one payment.
    }
    update_option('dms_ab_paid_' . $order_id, time(), false);

    $app = dms_ab_get_appointment((int) $app_id);
    dms_ab_log($app_id, 'paid', 'Order #' . $order_id . ' paid.');
    $msg = 'The invoice for appointment #' . $app_id . ($app ? ' (' . $app['service_name'] . ' on ' . dms_ab_when($app) . ' for ' . $app['name'] . ')' : '') . ' was paid (FluentCart order #' . $order_id . ').';
    if ($app && $app['status'] === 'canceled') {
        $msg .= "\n\nNote: this appointment is CANCELED in Easy Appointments. Check whether a refund is due.";
    }
    dms_ab_mail_office('Paid: appointment #' . $app_id, $msg);
}

/* --------------------------------------------------------------- helpers */

function dms_ab_get_appointment($app_id)
{
    global $wpdb;
    $p   = $wpdb->prefix;
    $app = $wpdb->get_row($wpdb->prepare(
        "SELECT a.*, s.name AS service_name FROM {$p}ea_appointments a LEFT JOIN {$p}ea_services s ON s.id = a.service WHERE a.id = %d",
        $app_id
    ), ARRAY_A);
    if (!$app) {
        return null;
    }

    // Easy Appointments keeps form answers in its fields table.
    $fields = $wpdb->get_results($wpdb->prepare(
        "SELECT m.slug, f.value FROM {$p}ea_fields f JOIN {$p}ea_meta_fields m ON m.id = f.field_id WHERE f.app_id = %d",
        $app_id
    ), ARRAY_A);
    foreach ((array) $fields as $f) {
        if (empty($app[$f['slug']]) && $f['value'] !== '') {
            $app[$f['slug']] = $f['value'];
        }
    }

    // Fall back to the saved customer record.
    if ((empty($app['email']) || empty($app['name'])) && !empty($app['customer_id'])) {
        $c = $wpdb->get_row($wpdb->prepare("SELECT name, email, mobile FROM {$p}ea_customers WHERE id = %d", $app['customer_id']), ARRAY_A);
        if ($c) {
            $app['email'] = $app['email'] ?: $c['email'];
            $app['name']  = $app['name'] ?: $c['name'];
            $app['phone'] = $app['phone'] ?: $c['mobile'];
        }
    }
    $app['email'] = trim((string) ($app['email'] ?? ''));
    $app['name']  = trim((string) ($app['name'] ?? '')) ?: 'Client';
    return $app;
}

function dms_ab_when($app)
{
    $ts = strtotime($app['date'] . ' ' . $app['start']);
    return $ts ? date('D, M j, Y \a\t g:i A', $ts) : ($app['date'] . ' ' . $app['start']);
}

function dms_ab_customer_id($email, $name)
{
    global $wpdb;
    $table = $wpdb->prefix . 'fct_customers';
    $id    = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE email = %s ORDER BY id LIMIT 1", $email));
    if ($id) {
        return $id;
    }
    $parts = preg_split('/\s+/', trim($name), 2);
    $result = dms_ab_rest('POST', '/fluent-cart/v2/customers', array(
        'email'      => $email,
        'first_name' => $parts[0] ?? '',
        'last_name'  => $parts[1] ?? '',
    ));
    if (is_wp_error($result)) {
        dms_ab_log(0, 'error', 'Customer create failed for ' . $email . ': ' . $result->get_error_message());
    }
    return (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE email = %s ORDER BY id LIMIT 1", $email));
}

function dms_ab_variation($service_id)
{
    global $wpdb;
    $map = dms_ab_service_map();
    $vid = isset($map[$service_id]) ? (int) $map[$service_id] : DMS_AB_DEFAULT_VARIATION;
    return $wpdb->get_row($wpdb->prepare(
        "SELECT v.id, v.post_id, v.fulfillment_type, p.post_title FROM {$wpdb->prefix}fct_product_variations v JOIN {$wpdb->posts} p ON p.ID = v.post_id WHERE v.id = %d",
        $vid
    ));
}

function dms_ab_linked_order($app_id)
{
    $links = get_option(DMS_AB_LINKS, array());
    if (empty($links[$app_id])) {
        return null;
    }
    global $wpdb;
    return $wpdb->get_row($wpdb->prepare(
        "SELECT id, uuid, status, payment_status, total_amount FROM {$wpdb->prefix}fct_orders WHERE id = %d",
        $links[$app_id]
    ));
}

function dms_ab_order_field($order_id, $field)
{
    global $wpdb;
    return $wpdb->get_var($wpdb->prepare("SELECT `" . esc_sql($field) . "` FROM {$wpdb->prefix}fct_orders WHERE id = %d", $order_id));
}

function dms_ab_pay_url($uuid)
{
    if (class_exists('\FluentCart\App\Services\Payments\PaymentHelper')) {
        return \FluentCart\App\Services\Payments\PaymentHelper::getCustomPaymentLink($uuid);
    }
    return add_query_arg(array('fluent-cart' => 'custom_checkout', 'order_hash' => $uuid), home_url('/'));
}

/**
 * Calls FluentCart's own admin REST API in-process, so orders go through the
 * same validation as the Create Order screen. Runs as a site administrator
 * because a client's cancel link has no logged-in user.
 */
function dms_ab_rest($method, $route, $params)
{
    $previous = get_current_user_id();
    if (!current_user_can('manage_options')) {
        $admins = get_users(array('role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID'));
        if ($admins) {
            wp_set_current_user((int) $admins[0]);
        }
    }

    $request = new WP_REST_Request($method, $route);
    foreach ($params as $k => $v) {
        $request->set_param($k, $v);
    }
    $response = rest_do_request($request);

    if ((int) $previous !== get_current_user_id()) {
        wp_set_current_user((int) $previous);
    }

    if ($response->is_error()) {
        return $response->as_error();
    }
    $data = $response->get_data();
    if ($response->get_status() >= 400) {
        return new WP_Error('dms_ab_rest', is_array($data) && isset($data['message']) ? $data['message'] : wp_json_encode($data));
    }
    return is_array($data) ? $data : (array) $data;
}

function dms_ab_office_email()
{
    global $wpdb;
    $email = $wpdb->get_var("SELECT ea_value FROM {$wpdb->prefix}ea_options WHERE ea_key = 'pending.email'");
    return is_email($email) ? $email : get_option('admin_email');
}

function dms_ab_mail_office($subject, $body)
{
    wp_mail(dms_ab_office_email(), '[DMS Billing] ' . $subject, $body);
}

function dms_ab_mail_client($app, $cents, $pay_url, $order_id)
{
    $amount = '$' . number_format($cents / 100, 2);
    $first  = esc_html(strtok($app['name'], ' '));
    $svc    = esc_html($app['service_name']);
    $when   = esc_html(dms_ab_when($app));
    $url    = esc_url($pay_url);

    $html = '<div style="font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:16px;line-height:1.6;color:#171B25;max-width:600px;margin:0 auto;padding:10px">'
        . '<p style="margin:0 0 6px;font-size:12px;letter-spacing:1.3px;text-transform:uppercase;color:#62646D;font-weight:700">Invoice #' . (int) $order_id . '</p>'
        . '<h2 style="margin:0 0 16px;font-size:22px">Your appointment is confirmed</h2>'
        . '<p>Hi ' . $first . ',</p>'
        . '<p>Your <strong>' . $svc . '</strong> appointment on <strong>' . $when . '</strong> is confirmed. The amount due is <strong>' . $amount . '</strong>.</p>'
        . '<p style="margin:24px 0"><a href="' . $url . '" style="background:#1F4E9C;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:6px;font-weight:700;display:inline-block">Pay ' . $amount . ' securely</a></p>'
        . '<p style="font-size:14px;color:#62646D">If the button does not work, copy this link into your browser:<br><a href="' . $url . '">' . $url . '</a></p>'
        . '<p style="font-size:14px;color:#62646D">Need to change or cancel? Call 302-316-3926 or reply to this email. Booking reference: ' . (int) $app['id'] . '.</p>'
        . '<p>Delaware Mobile Signings LLC</p></div>';

    $headers = array('Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . dms_ab_office_email());
    $sent    = wp_mail($app['email'], 'Invoice for your ' . $app['service_name'] . ' on ' . date('M j', strtotime($app['date'])) . ' - Delaware Mobile Signings', $html, $headers);
    dms_ab_log((int) $app['id'], $sent ? 'emailed' : 'error', ($sent ? 'Payment link emailed to ' : 'Payment email FAILED to ') . $app['email']);
}

function dms_ab_log($app_id, $type, $message)
{
    $log   = get_option(DMS_AB_LOG, array());
    $log[] = array('t' => current_time('mysql'), 'app' => (int) $app_id, 'type' => $type, 'msg' => $message);
    update_option(DMS_AB_LOG, array_slice($log, -100), false);
    if ($type === 'error') {
        error_log('[DMS Billing] appointment ' . $app_id . ': ' . $message);
    }
    return null;
}
