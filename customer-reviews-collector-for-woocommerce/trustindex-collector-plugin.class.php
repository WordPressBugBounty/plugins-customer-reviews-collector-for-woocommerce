<?php
class TrustindexCollectorPlugin
{
private $plugin_file_path;
private $pluginFilePath;
private $version;
public static $allowedEmailHtmlTags = [
'html' => ['xmlns' => true, 'xmlns:v' => true, 'xmlns:o' => true],
'head' => [],
'title' => [],
'body' => ['style' => true],
'div' => [
'id' => true, 'class' => true, 'style' => true, 'aria-label' => true, 'role' => true,
],
'a' => [
'class' => true, 'style' => true, 'href' => true, 'role' => true, 'target' => true, 'rel' => true, 'aria-label' => true,
'data-subcontent' => true,
'data-subcontent-target' => true,
],
'img' => ['class' => true, 'style' => true, 'src' => true, 'alt' => true, 'width' => true, 'height' => true, 'loading' => true],
'span' => [
'class' => true, 'style' => true,
'data-id' => true,
'data-empty' => true,
'data-time' => true,
'data-container' => true,
'data-collapse-text' => true,
'data-open-text' => true,
],
'table' => ['class' => true, 'style' => true, 'cellpadding' => true, 'cellspacing' => true, 'border' => true, 'width' => true],
'tbody' => ['class' => true, 'style' => true],
'tr' => ['class' => true, 'style' => true],
'td' => ['id' => true, 'class' => true, 'style' => true, 'align' => true, 'bgcolor' => true],
'p' => ['class' => true, 'style' => true],
'font' => ['class' => true, 'style' => true],
'strong' => ['class' => true, 'style' => true],
'br' => [],
'i' => ['class' => true, 'style' => true],
'style' => ['type' => true],
];
public function __construct($pluginFilePath, $version)
{
$this->plugin_file_path = $pluginFilePath;
$this->pluginFilePath = $pluginFilePath;
$this->version = $version;
}


public function get_plugin_dir()
{
return plugin_dir_path($this->pluginFilePath);
}
public function get_plugin_file_url($file, $addVersioning = true)
{
$url = plugins_url($file, $this->pluginFilePath);
if ($addVersioning) {
$appendMark = strpos($url, '?') === FALSE ? '?' : '&';
$url .= $appendMark . 'ver=' . $this->version;
}
return $url;
}
public function get_plugin_slug()
{
return 'customer-reviews-collector-for-woocommerce';
}


public function activate()
{
include $this->get_plugin_dir() . 'include' . DIRECTORY_SEPARATOR . 'activate.php';
update_option($this->get_option_name('update-version-check'), $this->version);
update_option($this->get_option_name('activation-redirect'), 1, false);
}
public function load()
{
$this->loadI18N();
include $this->get_plugin_dir() . 'include' . DIRECTORY_SEPARATOR . 'update.php';
$this->record_unsubscribe_switch_time();
if (get_option($this->get_option_name('activation-redirect'))) {
delete_option($this->get_option_name('activation-redirect'));
wp_redirect(admin_url('admin.php?page=' . $this->get_plugin_slug() . '/admin.php'));
exit;
}
}
public function deactivate()
{
update_option($this->get_option_name('active'), '0');
}
public function uninstall()
{
include $this->get_plugin_dir() . 'include' . DIRECTORY_SEPARATOR . 'uninstall.php';
if ($timestamp = wp_next_scheduled($this->get_schedule_cronname())) {
wp_unschedule_event($timestamp, $this->get_schedule_cronname());
}
$file = wp_upload_dir()['basedir'] . DIRECTORY_SEPARATOR . $this->get_email_logo_filename();
if (file_exists($file)) {
wp_delete_file($file);
}
}
public function output_buffer()
{
ob_start();
}
public function get_plugin_current_version()
{
add_action('http_api_curl', function($handle) {
// phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt
curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false);
// phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt
curl_setopt($handle, CURLOPT_SSL_VERIFYHOST, false);
}, 10);
$response = wp_remote_get('https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]='. $this->get_plugin_slug());
$json = json_decode($response['body'], true);
if (!$json || !isset($json['version'])) {
return false;
}
return $json['version'];
}
public function loadI18N()
{
load_textdomain(
$this->get_plugin_slug(),
$this->get_plugin_dir() . 'languages/'.$this->get_plugin_slug().'-' . get_locale() . '.mo'
);
}


public function get_tablename($name = "")
{
global $wpdb;
return $wpdb->prefix .'trustindex_collector_' . $name;
}
public function is_table_exists($name = "")
{
global $wpdb;
$tableName = $this->get_tablename($name);
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
return ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $tableName)) == $tableName);
}
public static function getPluginTabs()
{
return [
__('Dashboard', 'customer-reviews-collector-for-woocommerce') => 'dashboard',
__('Requests', 'customer-reviews-collector-for-woocommerce') => 'requests',
__('Settings', 'customer-reviews-collector-for-woocommerce') => 'settings',
__('Display reviews', 'customer-reviews-collector-for-woocommerce') => 'display-reviews',
__('Unsubscribes', 'customer-reviews-collector-for-woocommerce') => 'unsubscribes',
__('Feature request', 'customer-reviews-collector-for-woocommerce') => 'feature-request',
__('Troubleshooting', 'customer-reviews-collector-for-woocommerce') => 'troubleshooting'
];
}


public function add_setting_menu()
{
$permission = 'edit_pages';
add_submenu_page(
'woocommerce',
'Trustindex.io',
__('Customer Reviews Collector', 'customer-reviews-collector-for-woocommerce') . ' <span class="awaiting-mod">'. __('New', 'customer-reviews-collector-for-woocommerce') .'</span>',
$permission,
$this->get_plugin_slug() . '/admin.php'
);
/*
$title = __('Customer Reviews Collector', 'customer-reviews-collector-for-woocommerce');
$menuSlug = 'trustindex-collector';//$this->get_plugin_slug() . '/admin.php';
add_menu_page(
$title,
$title,
$permission,
$menuSlug,
null,
$this->get_plugin_file_url('assets/img/trustindex-sign-logo.png')
);
foreach(self::getPluginTabs() as $name => $tab)
{
add_submenu_page(
$menuSlug,
$name,
$name,
$permission,
admin_url('admin.php?page='. $this->get_plugin_slug() .'/admin.php&tab='. $tab)
);
}
*/
}
public function add_plugin_action_links($links, $file)
{
if (basename($file) === $this->get_plugin_slug() . '.php') {
if (!class_exists('Woocommerce')) {
return [ '<span style="color: red; font-weight: bold">'. __('Activate WooCommerce first!', 'customer-reviews-collector-for-woocommerce') .'</span>' ];
}
$campaignLink = '<a style="background-color: #1a976a; color: white; font-weight: bold; padding: 3px 8px; border-radius: 4px; position: relative; top: 1px" ';
if ($this->is_campaign_active() || (int)get_option($this->get_option_name('settings-state'), 1) >= 4) {
$campaignLink .= 'href="' . admin_url('admin.php?page=' . $this->get_plugin_slug() . '/admin.php') . '">';
if ($this->is_campaign_active()) {
$campaignLink .= __('Dashboard', 'customer-reviews-collector-for-woocommerce');
}
else {
$campaignLink .= __('Start e-mail campaign', 'customer-reviews-collector-for-woocommerce');
}
$settingsLink = '<a href="' . admin_url('admin.php?page=' . $this->get_plugin_slug() . '/admin.php&tab=settings') . '">' . __('Settings', 'customer-reviews-collector-for-woocommerce') . '</a>';
array_unshift($links, $campaignLink . '</a>', $settingsLink);
}
else {
$campaignLink .= 'href="' . admin_url('admin.php?page=' . $this->get_plugin_slug() . '/admin.php&tab=settings') . '">' . __('Set up invitations', 'customer-reviews-collector-for-woocommerce');
array_unshift($links, $campaignLink . '</a>');
}
}
return $links;
}
public function add_plugin_meta_links($meta, $file)
{
if (basename($file) === $this->get_plugin_slug() . '.php') {
$meta[] = '<a href="'. admin_url('admin.php?page=' . $this->get_plugin_slug() . '/admin.php&tab=display-reviews') .'">'. __('Display reviews', 'customer-reviews-collector-for-woocommerce') . ' →</a>';
$meta[] = '<a href="http://wordpress.org/support/view/plugin-reviews/'. $this->get_plugin_slug() .'" target="_blank" rel="noopener noreferrer">'. __('Rate our plugin', 'customer-reviews-collector-for-woocommerce') . ' <span style="color: #F6BB07; font-size: 1.2em; line-height: 1; position: relative; top: 0.05em;">★★★★★</span></a>';
}
return $meta;
}
public function add_scripts($hook)
{
$tmp = explode('/', $hook);
$currentSlug = array_shift($tmp);
if ($this->get_plugin_slug() === $currentSlug) {
if (file_exists($this->get_plugin_dir() . 'assets' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'admin.css')) {
wp_enqueue_style('trustindex-collector-admin', $this->get_plugin_file_url('assets/css/admin.css'), [], $this->version);
}
if (file_exists($this->get_plugin_dir() . 'assets' . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'admin.js')) {
wp_enqueue_script('trustindex-collector-admin', $this->get_plugin_file_url('assets/js/admin.js'), [], $this->version, ['in_footer' => false]);
}
if (file_exists($this->get_plugin_dir() . 'assets' . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'bootstrap.bundle.min.js')) {
wp_enqueue_script('trustindex-collector-boostrap', $this->get_plugin_file_url('assets/js/bootstrap.bundle.min.js'), [], $this->version, ['in_footer' => false]);
}
if (file_exists($this->get_plugin_dir() . 'assets' . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'Chart.min.js')) {
wp_enqueue_script('trustindex-collector-chart', $this->get_plugin_file_url('assets/js/Chart.min.js'), [], $this->version, ['in_footer' => false]);
}
}
}


public function get_option_name($optName)
{
if (!in_array($optName, $this->get_option_names())) {
echo "Option not registered in plugin (TrustindexCollector class)";
}
return 'trustindex-collector-' . $optName;
}
public function get_option_names()
{
return [
'active',
'version',
'update-version-check',
'settings-state',
'campaign-active',
'platform-url',
'trigger-delay',
'trigger-event',
'frequency',
'email-sender',
'email-sender-email',
'email-subject',
'email-text',
'email-footer-text',
'rate-us-feedback',
'support-language',
'exclude-emails',
'activation-redirect',
'preview',
'unsubscribe-switched-at',
];
}
public function get_default_settings()
{
$mailer = WC()->mailer();;
$domain = get_bloginfo('name');
return [
'platform-url' => [],
'trigger-delay' => 7,
'trigger-event' => 'wc-completed',
'frequency' => 0,
'exclude-emails' => [],
'email-sender' => $mailer->get_from_name(),
'email-sender-email' => $mailer->get_from_address(),
'email-subject' => 'Your opinion matters to '. $domain,
'email-text' => '<p>Dear {{customer_full_name}},</p><p>Thank you for choosing '. $domain .'.</p><p>Our customers\' opinion is important to us, as this way we can increase their satisfaction!</p><p>Please share your experiences with us!</p><p><strong>Click the stars to review us</strong></p><p>{{stars}}</p><p>It\'s only a minute for you, but a huge help for us.</p><p>Thank you in advance,<br />'. $domain .' team</p>',
'email-footer-text' => "You received this email because you made a purchase from $domain website.\nIf you don't want to receive this mail in the future, you can <a>unsubscribe here</a>.",
'support-language' => 'en'
];
}
private function array_sanitize_text_field_wp_unslash($array)
{
$result = [];
foreach ($array as $key => $val) {
if (is_array($val)) {
$result[$key] = $this->array_sanitize_text_field_wp_unslash($val);
} else {
$result[$key] = trim(sanitize_text_field(wp_unslash($val)));
}
}
return $result;
}
public function save_option_from_request($name, $nonceName = null, $type = 'field')
{
if ($nonceName) {
check_admin_referer($nonceName);
}
$value = "";
if (isset($_REQUEST[$name])) {
if ($type === 'array') {
// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
$value = $this->array_sanitize_text_field_wp_unslash($_REQUEST[ $name ]);
}
else if ($type === 'text') {
$value = trim(wp_kses_post(wp_unslash($_REQUEST[$name])));
}
else if ($type === 'email-array') {
$value = strtolower(preg_replace('/\s/', '', sanitize_text_field(wp_unslash($_REQUEST[$name]))));
$value = preg_replace('/[,;|]+/', ',', $value);
$value = explode(',', $value);
}
else {
$value = trim(sanitize_text_field(wp_unslash($_REQUEST[$name])));
}
}
update_option($this->get_option_name($name), $value, false);
}


public function get_response_key()
{
return 'trustindex-collector-response';
}
public function get_response_url($hash = null, $mode = 'clicked')
{
$url = site_url() . '?' . $this->get_response_key();
if ($hash) {
$url .= '=' . $hash;
}
if ($mode) {
$url .= '&mode=' . $mode;
}
return $url;
}
public function get_feedback_key()
{
return 'trustindex-collector-support-feedback';
}
public function get_feedback_url($hash = null, $rating = null)
{
$url = site_url() . '?' . $this->get_feedback_key();
if ($hash) {
$url .= '=' . $hash;
}
if ($rating) {
$url .= '&rating=' . $rating;
}
return $url;
}
public function get_email_template_action()
{
return 'trustindex_collector_email_template';
}
public function get_email_template_url()
{
return admin_url('admin-ajax.php') . '?action='. $this->get_email_template_action();
}
public function get_email_logo_filename()
{
return 'ti-collector-email-logo.png';
}
public function uploadLogoImage($image, $fileName = null)
{
if (!$fileName) {
$fileName = $this->get_email_logo_filename();
}
$wpUploadDir = wp_upload_dir();
$decoded = base64_decode(str_replace(' ', '+', str_replace('data:image/png;base64,', '', $image)));
if (file_put_contents($wpUploadDir['basedir'] . DIRECTORY_SEPARATOR . $fileName, $decoded)) {
return $wpUploadDir['baseurl'] . '/' . $fileName;
}
return false;
}
public function getEmailHtml($tiEmailContent = null, $tiEmailFooterContent = null, $settings = [], $hash = null)
{
if (!isset($settings['customer_full_name'])) {
$settings['customer_full_name'] = '{{customer_full_name}}';
}
ob_start();
$linkBad = $this->get_feedback_url(null, '%star%');
$linkGood = isset($settings['platform-url']) ? $settings['platform-url'][0]['url'] : "";
if ($hash) {
$linkBad = $this->get_response_url($hash) . '&rating=%star%';
$linkGood = $linkBad;
$tiEmailContent .= '<img src="'. $this->get_response_url($hash, 'opened') .'" alt="" />';
}
$starsContent = "";
for ($i = 5; $i >= 1; $i--) {
$starsContent .= '<tr><td style="padding: 4px 0px;"><a href="'. str_replace('%star%', $i, $i >= 4 ? $linkGood : $linkBad) .'"><img width="220" src="https://cdn.trustindex.io/assets/img/email-'. $i .'-star-btn.png" alt=""></a></td></tr>';
}
$tiEmailContent = str_replace([
'{{stars}}',
'{{customer_full_name}}'
], [
'<table cellpadding="0" cellspacing="0" style="table-layout: fixed"><tbody>'. $starsContent .'</tbody></table>',
$settings['customer_full_name']
], $tiEmailContent);
if ($tiEmailFooterContent) {
$tiEmailFooterContent = nl2br($tiEmailFooterContent);
$tiEmailFooterContent = str_replace('<a>', '<a href="{{unsubscribe_url}}" target="_blank" style="font-size: inherit; font-family: inherit; color: inherit; text-decoration: underline">', $tiEmailFooterContent);
}
if (isset($settings['logo-image']) && $settings['logo-image']) {
$logoImage = $settings['logo-image'];
}
else {
$wpUploadDir = wp_upload_dir();
$file = $wpUploadDir['basedir'] . DIRECTORY_SEPARATOR . $this->get_email_logo_filename();
if (file_exists($file)) {
$logoImage = $wpUploadDir['baseurl'] . '/' . $this->get_email_logo_filename() . '?' . filemtime($file);
}
}
include $this->get_plugin_dir() . 'include' . DIRECTORY_SEPARATOR . 'email.php';
return ob_get_clean();
}
public function sendMail($email, $settings = [], $hash = null)
{
foreach ($this->get_default_settings() as $name => $default) {
if (!isset($settings[ $name ])) {
$settings[ $name ] = get_option($this->get_option_name($name), $default);
}
}
$oldSenderEmail = $this->get_default_settings()['email-sender-email'];
$oldSenderName = $this->get_default_settings()['email-sender'];
if ($settings['email-sender-email'] && $settings['email-sender-email'] !== $oldSenderEmail) {
update_option('woocommerce_email_from_address', $settings['email-sender-email'], false);
}
if ($settings['email-sender'] && $settings['email-sender'] !== $oldSenderName) {
update_option('woocommerce_email_from_name', $settings['email-sender'], false);
}
$wcMailer = WC()->mailer();
$html = $this->getEmailHtml($settings['email-text'], $settings['email-footer-text'], $settings, $hash);
$html = str_replace('{{unsubscribe_url}}', $this->get_unsubscribe_url($email), $html);
$result = $wcMailer->send($email, $settings['email-subject'], $html);
if ($settings['email-sender-email'] && $settings['email-sender-email'] !== $oldSenderEmail) {
update_option('woocommerce_email_from_address', $oldSenderEmail, false);
}
if ($settings['email-sender'] && $settings['email-sender'] !== $oldSenderName) {
update_option('woocommerce_email_from_name', $oldSenderName, false);
}
return $result;
}


public function is_campaign_active()
{
return get_option($this->get_option_name('active'), 0) && get_option($this->get_option_name('campaign-active'), 0);
}
public function get_random_platform_url()
{
$url = "";
$urls = get_option($this->get_option_name('platform-url'), []);
if ($urls) {
if (!is_array($urls)) {
$urls = [[
'url' => $urls,
'percent' => 100
]];
}
$url = $urls[0];
usort($urls, function($a, $b) {
$ap = (int)$a['percent'];
$bp = (int)$b['percent'];
return $ap < $bp ? -1 : ($ap > $bp ? 1 : 0);
});
/*
[
[ ..., 'percent' => 20 ], --> between 1 and 20
[ ..., 'percent' => 30 ], --> between 21 and 50
[ ..., 'percent' => 50 ], --> between 51 and 100
]
*/
$percentMin = 1;
$random = random_int(1, 100);
foreach ($urls as $u) {
$percentMax = $percentMin + (int)$u['percent'] - 1;
if ($random >= $percentMin && $random <= $percentMax) {
$url = $u['url'];
break;
}
$percentMin += (int)$u['percent'];
}
}
return $url;
}
public function get_schedule_cronname()
{
return 'ti_collector_cron';
}
public function register_schedule_sent($email, $orderId, $scheduleId = null, $name = "")
{
global $wpdb;
$tableName = $this->get_tablename('schedule_list');
$hash = null;
if ($scheduleId) {
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query($wpdb->prepare('UPDATE %i SET sent = 1 WHERE id = %d', $tableName, $scheduleId));
} else {
$hash = $this->generate_hash();
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->insert($tableName, [
'email' => $email,
'name' => $name,
'order_id' => $orderId,
'timestamp' => time(),
'sent' => 1,
'created_at' => gmdate('Y-m-d H:i:s'),
'hash' => $hash
]);
}
return $hash;
}
public function generate_hash()
{
return bin2hex(random_bytes(16));
}
public function get_pending_schedules()
{
global $wpdb;
require_once(ABSPATH . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'upgrade.php');
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
return $wpdb->get_results($wpdb->prepare('SELECT id, email, order_id, name, hash, created_at, timestamp FROM %i WHERE `timestamp` <= %d AND sent = 0 AND `timestamp` > 0 LIMIT 25', $this->get_tablename('schedule_list'), time()));
}
public function get_schedules($page = 1, $query = "")
{
global $wpdb;
require_once(ABSPATH . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'upgrade.php');
$tableName = $this->get_tablename('schedule_list');
$limit = 10;
$like = '%' . $wpdb->esc_like($query) . '%';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$total = $wpdb->get_results($wpdb->prepare('SELECT COUNT(id) as num FROM %i WHERE email LIKE %s OR name like %s', $tableName, $like, $like))[0]->num;
return (object) [
'total' => $total,
'maxNumPages' => ceil($total / $limit),
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
'schedules' => $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE email LIKE %s OR name like %s ORDER BY `timestamp` LIMIT %d,%d', $tableName, $like, $like, ($page - 1) * $limit, $limit))
];
}
public function get_schedule($id)
{
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$res = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE id = %d LIMIT 1', $this->get_tablename('schedule_list'), (int)$id));
if (isset($res[0])) {
return $res[0];
}
return null;
}
public function get_schedule_by_hash($hash)
{
global $wpdb;
if (preg_match('/^[a-f0-9]{32}$/', $hash) !== 1) {
return null;
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$res = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE hash = %s LIMIT 1', $this->get_tablename('schedule_list'), $hash), ARRAY_A);
return $res[0] ?? null;
}
public function isRequestExists($email, $orderId)
{
global $wpdb;
$email = sanitize_email($email);
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$res = $wpdb->get_results($wpdb->prepare('SELECT id FROM %i WHERE order_id = %s AND email = %s LIMIT 1', $this->get_tablename('schedule_list'), $orderId, $email));
return count($res) === 1;
}


public function is_email_unsubscribed($email)
{
global $wpdb;
$email = sanitize_email($email);
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$res = $wpdb->get_results($wpdb->prepare('SELECT id FROM %i WHERE email = %s LIMIT 1', $this->get_tablename('unsubscribes'), $email));
return count($res) === 1;
}
public function get_unsubscribe_url($email)
{
$email = strtolower(sanitize_email($email));
return get_site_url() . '?ti-collector-unsubscribe=' . urlencode($email) . '&q=' . $this->get_unsubscribe_token($email);
}
private function get_unsubscribe_token($email)
{
return hash_hmac('sha256', 'wp-collector-unsubscribe|' . $email, wp_salt('auth'));
}
private function record_unsubscribe_switch_time()
{
add_option($this->get_option_name('unsubscribe-switched-at'), time());
}
private function get_unsubscribe_switched_at()
{
return (int)get_option($this->get_option_name('unsubscribe-switched-at'), 0);
}
private function is_legacy_unsubscribe_token($email, $token)
{
$isLegacyPeriod = time() <= $this->get_unsubscribe_switched_at() + 30 * 86400;
return $isLegacyPeriod && hash_equals(md5($email), $token);
}
private function is_mailed_before_unsubscribe_switch($email)
{
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$res = $wpdb->get_results($wpdb->prepare('SELECT id FROM %i WHERE email = %s AND sent = 1 AND `timestamp` < %d LIMIT 1', $this->get_tablename('schedule_list'), $email, $this->get_unsubscribe_switched_at()));
return count($res) === 1;
}
public function unsubscribe()
{
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if (isset($_GET['ti-collector-unsubscribe'])) {
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$email = strtolower(sanitize_email(wp_unslash($_GET['ti-collector-unsubscribe'])));
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$token = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
$isSignedToken = $email !== '' && hash_equals($this->get_unsubscribe_token($email), $token);
$isLegacyToken = $email !== '' && $this->is_legacy_unsubscribe_token($email, $token);
if (!$isSignedToken && !$isLegacyToken) {
header('HTTP/1.0 404 Not Found');
exit;
}
if ($isSignedToken || $this->is_mailed_before_unsubscribe_switch($email)) {
$this->register_unsubscribe($email);
}
echo 'Email unsubscribed successfully!';
exit;
}
}
private function register_unsubscribe($email)
{
global $wpdb;
if ($this->is_email_unsubscribed($email)) {
return;
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->insert($this->get_tablename('unsubscribes'), [
'email' => $email,
'created_at' => gmdate('Y-m-d H:i:s')
]);
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->delete($this->get_tablename('schedule_list'), [ 'email' => $email, 'sent' => 0 ]);
}
public function get_unsubscribes($page = 1, $query = "")
{
require_once(ABSPATH . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'upgrade.php');
global $wpdb;
$tableName = $this->get_tablename('unsubscribes');
$limit = 10;
$like = '%' . $wpdb->esc_like($query) . '%';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$total = $wpdb->get_results($wpdb->prepare('SELECT COUNT(id) as num FROM %i WHERE email LIKE %s', $tableName, $like))[0]->num;
return (object) [
'total' => $total,
'maxNumPages' => ceil($total / $limit),
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
'unsubscribes' => $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE email LIKE %s ORDER BY `created_at` DESC LIMIT %d,%d', $tableName, $like, ($page - 1) * $limit, $limit))
];
}
}
?>
