<?php
if(!defined('IN_MYBB'))
{
    die('Direct initialization of this file is not allowed.');
}

if(function_exists('vonseo_require_core'))
{
    vonseo_require_core();
}
else
{
    require_once MYBB_ROOT.'inc/plugins/vonseo/Utils.php';
    require_once MYBB_ROOT.'inc/plugins/vonseo/Url.php';
    require_once MYBB_ROOT.'inc/plugins/vonseo/Redirects.php';
    require_once MYBB_ROOT.'inc/plugins/vonseo/Errors.php';
}
// The Overview's crawler-file check needs this even when the core loader is absent.
require_once MYBB_ROOT.'inc/plugins/vonseo/Robots.php';
require_once MYBB_ROOT.'inc/plugins/vonseo/Sitemap.php';
// Schema 7 checks and dead-letter limits are shown on several ACP pages.
require_once MYBB_ROOT.'inc/plugins/vonseo/State.php';
require_once MYBB_ROOT.'inc/plugins/vonseo/IndexNow.php';

/** @var Page $page */
/** @var MyBB $mybb */
/** @var DB_Base $db */
/** @var MyLanguage $lang */

require_once MYBB_ROOT.'inc/plugins/vonseo/AdminList.php';
require_once MYBB_ROOT.'inc/plugins/vonseo/AdminImport.php';

$page->add_breadcrumb_item('VonSEO', 'index.php?module=config-vonseo');

$action = $mybb->get_input('action');
$siteDetailsDraft = array();
$siteDetailsErrors = array();
$redirects = new VonSEO_Redirects();
$pluginInfo = function_exists('vonseo_info') ? vonseo_info() : array();
$pluginVersion = !empty($pluginInfo['version']) ? $pluginInfo['version'] : 'Unknown';
$canManageSiteSettings = function_exists('check_admin_permissions') &&
    (check_admin_permissions(array('module' => 'config', 'action' => 'vonseo_settings'), false) ||
     check_admin_permissions(array('module' => 'config', 'action' => 'settings'), false));
// Board URL and Homepage URL steer every MyBB link and form. Changing them
// needs MyBB's own Settings permission, not only the narrower Site Details one.
$canChangeIdentityUrls = function_exists('check_admin_permissions') &&
    check_admin_permissions(array('module' => 'config', 'action' => 'settings'), false);
$canManageSEO =function_exists('check_admin_permissions') &&
    check_admin_permissions(array('module' => 'config', 'action' => 'vonseo_overrides'), false);
if(in_array($action, array('seo', 'seo_save', 'seo_reset', 'seo_preview'), true) && !$canManageSEO)
{
    if(function_exists('check_admin_permissions'))
    {
        check_admin_permissions(array('module' => 'config', 'action' => 'vonseo_overrides'));
    }
    die('Access denied.');
}
if(in_array($action, array('site_details_save', 'indexnow_rotate_key'), true) && !$canManageSiteSettings)
{
    if(function_exists('check_admin_permissions'))
    {
        check_admin_permissions(array('module' => 'config', 'action' => 'vonseo_settings'));
    }
    die('Access denied.');
}

$vonseoAdminCss = <<<'CSS'
<style>
.vs-page{color:#2f3640}
.vs-page-header{display:flex;align-items:flex-start;justify-content:space-between;gap:24px;margin:18px 0;padding:20px 22px;background:#fff;border:1px solid #d9dee7;border-left:4px solid #4f6fad;box-shadow:0 1px 2px rgba(22,34,51,.04)}
.vs-page-header h2{margin:0 0 5px;color:#202833;font-size:18px;line-height:1.3}
.vs-page-header p{max-width:720px;margin:0;color:#697386;line-height:1.55}
.vs-eyebrow{display:block;margin-bottom:5px;color:#4f6fad;font-size:10px;font-weight:700;letter-spacing:.09em;text-transform:uppercase}
.vs-version{color:#7a8493;font-size:11px;font-weight:400;white-space:nowrap}
.vs-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap}
.vs-inline-form{display:inline;margin:0}
.vs-inline-form button{margin:0!important}
.vs-page a.button,.vs-page button.button{display:inline-block;margin:0;padding:6px 10px;border:1px solid #b7bfca;border-radius:3px;background:#f6f7f9;color:#34445e;font-family:inherit;font-size:12px;font-weight:600;line-height:1.35;text-decoration:none;white-space:nowrap;cursor:pointer}
.vs-page a.button:hover,.vs-page a.button:focus,.vs-page button.button:hover,.vs-page button.button:focus{background:#e9eef5;border-color:#8b9bb0;color:#273d5b;text-decoration:none}
.vs-page .vs-primary.button,.vs-page input.submit_button{background:#415f96;border-color:#334f82;color:#fff;text-shadow:none}
.vs-page .vs-primary.button:hover,.vs-page .vs-primary.button:focus,.vs-page input.submit_button:hover{background:#334f82;border-color:#29436f;color:#fff}
.vs-page input.submit_button{padding:6px 11px;border-radius:3px;font-size:12px}
.vs-page .form_button_wrapper a.button{margin-left:6px}
.vs-page a.vs-danger.button{background:#fff5f5;border-color:#d8a1a1;color:#963b3b}
.vs-page a.vs-danger.button:hover,.vs-page a.vs-danger.button:focus{background:#fbe8e8;border-color:#c98282;color:#7d2d2d}
.vs-page a.button:focus-visible,.vs-button-link:focus-visible{outline:2px solid #2f5fa5;outline-offset:2px}
.vs-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:16px 0 20px}
.vs-summary.vs-three{grid-template-columns:repeat(3,minmax(0,1fr))}
.vs-summary.vs-five{grid-template-columns:repeat(5,minmax(0,1fr))}
.vs-summary-card{min-width:0;padding:15px 17px;background:#fff;border:1px solid #d9dee7;border-top:3px solid #8b9ab0}
.vs-summary-card strong{display:block;overflow:hidden;color:#202833;font-size:22px;line-height:1.15;text-overflow:ellipsis;white-space:nowrap}
.vs-summary-card span{display:block;margin-top:5px;color:#697386;font-size:11px;letter-spacing:.02em}
.vs-status{display:inline-flex;align-items:center;gap:7px;font-weight:600;white-space:nowrap}
.vs-status:before{width:8px;height:8px;border-radius:50%;background:#98a2b3;content:""}
.vs-status.is-on{color:#28734f}
.vs-status.is-on:before{background:#36a269}
.vs-status.is-off{color:#8a4b4b}
.vs-status.is-off:before{background:#c86c6c}
.vs-status.is-warn{color:#856019}
.vs-status.is-warn:before{background:#d4a638}
.vs-status.is-neutral{color:#5d6877}
.vs-status.is-neutral:before{background:#98a2b3}
.vs-setup{margin:16px 0 20px;padding:15px 17px;background:#f7f9fc;border:1px solid #d9e1ec;border-left:3px solid #6d87ad;line-height:1.5}
.vs-setup.is-warning{background:#fffaf0;border-color:#e8d6ab;border-left-color:#c79632}
.vs-setup-head{display:flex;align-items:center;justify-content:space-between;gap:12px}
.vs-setup-head h3{margin:0;color:#202833;font-size:15px}
.vs-setup p{margin:9px 0 0;color:#4c596b}
.vs-setup ol{margin:9px 0 0;padding-left:20px;color:#4c596b}
.vs-setup li+li{margin-top:4px}
.vs-setup-meta{display:flex;flex-wrap:wrap;gap:6px 18px;margin-top:9px;color:#4c596b}
.vs-setup-actions{display:flex;align-items:center;flex-wrap:wrap;gap:8px 16px;margin-top:12px}
.vs-setup-help{margin-top:10px;color:#4c596b}
.vs-setup-help summary{color:#405b88;cursor:pointer;font-weight:600}
.vs-setup-help summary:focus-visible,.vs-details summary:focus-visible{outline:2px solid #2f5fa5;outline-offset:2px}
.vs-setup code{overflow-wrap:anywhere}
.vs-details{margin:16px 0 20px}
.vs-details summary{padding:10px 12px;background:#f6f7f9;border:1px solid #d9dee7;color:#34445e;cursor:pointer;font-weight:600}
.vs-details[open] summary{margin-bottom:16px}
.vs-guide{margin:18px 0;background:#fff;border:1px solid #d9dee7}
.vs-guide-step{display:flex;gap:15px;padding:16px 18px;border-bottom:1px solid #e5e9ef;line-height:1.55}
.vs-guide-step:last-child{border-bottom:0}
.vs-guide-number{display:inline-flex;flex:none;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#e9eef5;color:#405b88;font-weight:700}
.vs-guide-step h3{margin:0 0 3px;color:#202833;font-size:14px}
.vs-guide-step p{margin:0 0 7px;color:#4c596b}
.vs-guide-step p:last-child{margin-bottom:0}
.vs-table-wrap{max-width:100%;margin-bottom:18px;overflow-x:auto;border:1px solid transparent}
.vs-table-wrap table{min-width:680px}
.vs-table-wrap td{vertical-align:middle}
.vs-table-site-details table{width:100%;min-width:0;table-layout:fixed}
.vs-table-site-details td{overflow-wrap:anywhere}
.vs-table-site-details input[type=text],.vs-table-site-details textarea{box-sizing:border-box;max-width:100%;min-height:36px}
.vs-table-site-details [aria-invalid=true]{border-color:#a13f3f;box-shadow:0 0 0 1px #a13f3f}
.vs-code{display:inline-block;max-width:520px;overflow-wrap:anywhere;color:#2b405e;font-family:Consolas,"Liberation Mono",monospace;font-size:11px;line-height:1.5}
.vs-subtle{color:#7a8493;font-size:11px;line-height:1.45}
.vs-row-actions{display:flex;justify-content:center;gap:10px;white-space:nowrap}
.vs-row-actions a{font-weight:600}
.vs-row-actions .vs-delete{color:#a13f3f}
.vs-notice{margin:14px 0;padding:12px 14px;background:#f5f8fc;border:1px solid #d5deeb;border-left:3px solid #6d87ad;color:#4c596b;line-height:1.55}
.vs-notice.is-warning{background:#fffaf0;border-color:#e8d6ab;border-left-color:#c79632;color:#67542c}
.vs-form-note{margin:0 0 16px;padding:12px 14px;background:#f6f8fa;border:1px solid #dfe3e8;color:#5d6877;line-height:1.55}
.vs-form-note code{white-space:normal}
.vs-preview-links{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:8px}
.vs-preview-links a{font-weight:600}
.vs-import-report h3{margin:0 0 8px;color:#202833;font-size:15px}
.vs-import-report table{width:100%;min-width:0;border-collapse:collapse;background:#fff}
.vs-import-report caption{text-align:left;font-weight:600;padding:8px 0}
.vs-import-report th,.vs-import-report td{padding:8px 10px;border:1px solid #d9dee7;text-align:left;vertical-align:top;overflow-wrap:anywhere}
.vs-import-report th:first-child{width:90px}
.vs-inspection h3{margin:0 0 8px;font-size:15px;color:#202833}
.vs-table-inspector table{width:100%;border-collapse:collapse;background:#fff}
.vs-table-inspector caption{text-align:left;font-weight:600;padding:8px 0}
.vs-table-inspector th,.vs-table-inspector td{padding:8px 10px;border:1px solid #d9dee7;overflow-wrap:anywhere}
.vs-empty{padding:18px!important;color:#697386;text-align:center}
.vs-limit-note{margin:-8px 0 18px;color:#7a8493;font-size:11px;text-align:right}
.vs-list-filters{display:flex;align-items:flex-end;flex-wrap:wrap;gap:10px;margin:16px 0;padding:12px;background:#f6f7f9;border:1px solid #d9dee7}
.vs-list-filters label{display:flex;flex-direction:column;gap:5px;font-weight:600}
.vs-list-filters label:first-of-type{flex:1 1 220px}
.vs-list-filters input,.vs-list-filters select{box-sizing:border-box;min-height:30px;max-width:100%;margin:0}
.vs-list-filters input{width:100%}
.vs-list-footer{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin:0 0 20px;color:#5d6877}
.vs-endpoint{font-family:Consolas,"Liberation Mono",monospace;font-size:11px;overflow-wrap:anywhere}
.vs-button-link{display:inline-block;padding:5px 9px;border:1px solid #cbd2dc;background:#fff;color:#405574;font-weight:600;text-decoration:none}
.vs-button-link:hover{border-color:#9facc0;background:#f5f7fa;color:#273b59;text-decoration:none}
@media(max-width:900px){.vs-summary,.vs-summary.vs-three,.vs-summary.vs-five{grid-template-columns:repeat(2,minmax(0,1fr))}.vs-summary.vs-five .vs-summary-card:last-child{grid-column:1/-1}}
@media(max-width:1100px){
.nav_tabs>ul{display:flex;flex-wrap:wrap;height:auto}
.nav_tabs>ul>li{float:none}
.nav_tabs .tab_description{clear:none}
.vs-page-header{align-items:stretch;flex-direction:column;gap:12px}
.vs-actions{justify-content:flex-start}
.vs-table-wrap{overflow-x:visible}
.vs-table-health table,.vs-table-endpoints table{min-width:0;width:100%;table-layout:fixed}
.vs-table-health th,.vs-table-health td,.vs-table-endpoints th,.vs-table-endpoints td{overflow-wrap:anywhere}
.vs-table-cards table,.vs-table-cards tbody,.vs-table-cards tr{display:block;width:100%;min-width:0;box-sizing:border-box}
.vs-table-inspector caption{display:block;box-sizing:border-box;width:100%}
.vs-table-cards thead{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap}
.vs-table-cards tbody tr{padding:5px 0;border-bottom:1px solid #dfe3e8}
.vs-table-cards tbody tr:last-child{border-bottom:0}
.vs-table-cards tbody td{display:grid;grid-template-columns:minmax(100px,30%) minmax(0,1fr);gap:10px;width:auto!important;min-width:0;box-sizing:border-box;text-align:left!important;overflow-wrap:anywhere}
.vs-table-cards tbody td:before{color:#5d6877;font-weight:700}
.vs-table-cards tbody td[colspan]{display:block}
.vs-table-cards tbody td[colspan]:before{display:none}
.vs-table-cards .vs-row-actions{justify-content:flex-start;white-space:normal}
.vs-table-redirects td:nth-child(1):before{content:"Source"}
.vs-table-redirects td:nth-child(2):before{content:"Destination / Result"}
.vs-table-redirects td:nth-child(3):before{content:"Response"}
.vs-table-redirects td:nth-child(4):before{content:"Hits"}
.vs-table-redirects td:nth-child(5):before{content:"Last Hit"}
.vs-table-redirects td:nth-child(6):before{content:"Controls"}
.vs-table-notfound td:nth-child(1):before{content:"Missing URL"}
.vs-table-notfound td:nth-child(2):before{content:"Hits"}
.vs-table-notfound td:nth-child(3):before{content:"First Seen"}
.vs-table-notfound td:nth-child(4):before{content:"Last Seen"}
.vs-table-notfound td:nth-child(5):before{content:"Controls"}
.vs-table-indexnow td:nth-child(1):before{content:"URL"}
.vs-table-indexnow td:nth-child(2):before{content:"State"}
.vs-table-indexnow td:nth-child(3):before{content:"Attempts"}
.vs-table-indexnow td:nth-child(4):before{content:"Last sent"}
.vs-table-indexnow td:nth-child(5):before{content:"Last error"}
.vs-table-indexnow td:nth-child(6):before{content:"Controls"}
.vs-table-inspector td:nth-child(1):before{content:"Step"}
.vs-table-inspector td:nth-child(2):before{content:"Source"}
.vs-table-inspector td:nth-child(3):before{content:"Response / State"}
.vs-table-inspector td:nth-child(4):before{content:"Destination"}
.vs-table-inspector td:nth-child(5):before{content:"Rule"}
}
@media(max-width:680px){.vs-page-header{align-items:stretch;flex-direction:column;padding:16px}.vs-actions{justify-content:flex-start}.vs-summary{grid-template-columns:1fr 1fr}.vs-summary-card strong{font-size:19px}}
/* Only VonSEO pages load these overrides. Keep the native menu accessible
   below the content instead of consuming 200px of a phone-sized viewport. */
@media(max-width:680px){#page{display:flex;flex-direction:column}#content{margin-left:0;padding:10px;min-width:0}#left_menu{float:none;width:100%;order:1}#left_menu ul.menu{display:flex;flex-wrap:wrap;gap:4px 12px}#left_menu ul.menu li{flex:1 1 140px}}
@media(max-width:680px){.vs-seo-pane input[type=text],.vs-seo-pane textarea,.vs-seo-pane select{min-height:44px}.vs-seo-pane button{max-width:100%}}
@media(max-width:680px){.vs-table-site-details table,.vs-table-site-details tbody,.vs-table-site-details tbody tr{display:block;width:100%;box-sizing:border-box}.vs-table-site-details thead{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap}.vs-table-site-details tbody td{display:block;width:auto!important;box-sizing:border-box;padding:8px 10px}.vs-table-site-details input[type=text],.vs-table-site-details textarea{min-height:44px}.vs-table-site-details .title{overflow-wrap:anywhere}}
/* The health table's fixed 190px/130px/100px columns leave no room for the
   description or URL on phone-width screens; share the width instead. */
@media(max-width:680px){.vs-table-health th:nth-child(1){width:32%!important}.vs-table-health th:nth-child(2){width:28%!important}.vs-table-endpoints th:nth-child(1){width:30%!important}.vs-table-endpoints th:nth-child(3){width:24%!important}.vs-table-health .vs-status{white-space:normal}}
@media(max-width:420px){.vs-summary,.vs-summary.vs-three,.vs-summary.vs-five{grid-template-columns:1fr}.vs-setup-head{align-items:flex-start;flex-direction:column}.vs-table-cards tbody td{grid-template-columns:minmax(85px,34%) minmax(0,1fr)}}
</style>
CSS;

/**
 * @param string $active
 * @return void
 */
function vonseo_admin_tabs($active)
{
    global $page, $canManageSEO;

    $tabs = array(
        'overview' => array(
            'title' => 'Overview',
            'link' => 'index.php?module=config-vonseo',
            'description' => 'VonSEO module health and crawler endpoints.'
        ),
        'guide' => array(
            'title' => 'How to use',
            'link' => 'index.php?module=config-vonseo&amp;action=guide',
            'description' => 'A short guide to VonSEO and its optional tools.'
        ),
        'redirects' => array(
            'title' => 'Redirects',
            'link' => 'index.php?module=config-vonseo&amp;action=redirects',
            'description' => 'Manage 301, 302, 307, 308 and 410 URL rules.'
        ),
        'notfound' => array(
            'title' => '404 Monitor',
            'link' => 'index.php?module=config-vonseo&amp;action=notfound',
            'description' => 'Review recurring missing public URLs and create fixes.'
        ),
        'indexnow' => array(
            'title' => 'IndexNow Queue',
            'link' => 'index.php?module=config-vonseo&amp;action=indexnow',
            'description' => 'Review queued IndexNow notifications, retry them now or remove them.'
        )
    );

    if($canManageSEO)
    {
        $tabs['seo'] = array('title' => 'SEO Controls', 'link' => 'index.php?module=config-vonseo&amp;action=seo',
            'description' => 'Forum/thread overrides, read-only Inspector and illustrative previews.');
    }
    $page->output_nav_tabs($tabs, $active);
}

/**
 * MyBB's output_confirm_action() puts "Yes" and "No" in ONE POST form that
 * also carries my_post_key, so "No" passes the token check. Core modules
 * test for it first; without this, clicking "No" would run the action.
 *
 * @param string $returnUrl
 * @return void
 */
function vonseo_admin_confirm_declined($returnUrl)
{
    global $mybb;
    if($mybb->request_method === 'post' && $mybb->get_input('no'))
    {
        admin_redirect($returnUrl);
    }
}

/** @return array */
function vonseo_admin_server_help()
{
    $software = isset($_SERVER['SERVER_SOFTWARE']) ? strtolower((string)$_SERVER['SERVER_SOFTWARE']) : '';
    if(strpos($software, 'nginx') !== false)
    {
        return array('name' => 'Nginx', 'apache' => false, 'help' => 'Use extras/nginx-vonseo.conf for a root board or extras/nginx-vonseo-subfolder.conf for a subfolder. Merge the snippet into the board server configuration, run nginx -t, then reload Nginx.');
    }
    if(strpos($software, 'litespeed') !== false)
    {
        return array('name' => 'LiteSpeed', 'apache' => true, 'help' => 'Use the Apache-style rules in extras/htaccess-vonseo.txt. LiteSpeed Enterprise can read .htaccess; OpenLiteSpeed requires rewrite loading to be enabled in the virtual host. Verify direct routes on your host.');
    }
    if(strpos($software, 'apache') !== false)
    {
        return array('name' => 'Apache', 'apache' => true, 'help' => 'Merge the six keyword rules from extras/htaccess-vonseo.txt into the MyBB-root .htaccess, before the optional fallback rule.');
    }
    return array('name' => 'Unknown or proxied server', 'apache' => false, 'help' => 'Choose extras/htaccess-vonseo.txt for Apache-style rewrites or the matching extras/nginx-vonseo*.conf snippet for Nginx. Ask your host which server handles public routes.');
}

$serverHelp = vonseo_admin_server_help();

if(in_array($action, array('seo', 'seo_save', 'seo_reset', 'seo_preview'), true))
{
    require_once MYBB_ROOT.'inc/plugins/vonseo/AdminSEO.php';
    VonSEO_AdminSEO::handle($action);
    exit;
}

if($action === 'site_details_save')
{
    if($mybb->request_method !== 'post')
    {
        admin_redirect('index.php?module=config-vonseo');
    }
    verify_post_check($mybb->get_input('my_post_key'));

    // Identity names are stored as typed. plainText() is for post snippets: it
    // would strip "[TAG]" and URLs and decode entities into live markup.
    $siteName = trim((string)$mybb->get_input('site_name'));
    $siteUrl = rtrim(trim((string)$mybb->get_input('site_url')), '/');
    $homepageName = trim((string)$mybb->get_input('homepage_name'));
    $homepageUrl = trim((string)$mybb->get_input('homepage_url'));
    // Stored as typed: every output already snippet-filters it once through
    // truncateDescription(). Filtering here too re-decoded the text on each save.
    $siteDescription = trim((string)$mybb->get_input('site_description'));

    // MyBB templates print these settings unescaped. This narrower permission
    // must not introduce markup characters; an unchanged existing value set
    // through MyBB's own settings is retained so other fields can still be saved.
    $currentIdentity = array(
        'site_name' => isset($mybb->settings['bbname']) ? trim((string)$mybb->settings['bbname']) : '',
        'site_url' => isset($mybb->settings['bburl']) ? rtrim(trim((string)$mybb->settings['bburl']), '/') : '',
        'homepage_name' => isset($mybb->settings['homename']) ? trim((string)$mybb->settings['homename']) : '',
        'homepage_url' => isset($mybb->settings['homeurl']) ? trim((string)$mybb->settings['homeurl']) : ''
    );
    // A stored value that is not valid UTF-8 cannot round-trip through an HTML
    // form: it would post back empty and be silently erased. Such a field is
    // shown as a notice instead of an input and is always kept as stored.
    if(preg_match('//u', $currentIdentity['site_name']) !== 1) { $siteName = $currentIdentity['site_name']; }
    if(preg_match('//u', $currentIdentity['site_url']) !== 1) { $siteUrl = $currentIdentity['site_url']; }
    if(preg_match('//u', $currentIdentity['homepage_name']) !== 1) { $homepageName = $currentIdentity['homepage_name']; }
    if(preg_match('//u', $currentIdentity['homepage_url']) !== 1) { $homepageUrl = $currentIdentity['homepage_url']; }
    $currentDescription = isset($mybb->settings['vonseo_site_description']) ? trim((string)$mybb->settings['vonseo_site_description']) : '';
    if(preg_match('//u', $currentDescription) !== 1) { $siteDescription = $currentDescription; }
    // A value equal to the current MyBB setting was set through MyBB itself;
    // keep it as-is so it never blocks saving the other fields. The form
    // prefill round-trips it exactly (VonSEO_Utils::h(), not MyBB's
    // htmlspecialchars_uni(), which leaves numeric entities unescaped).
    $unchanged = static function($value, $field) use ($currentIdentity) {
        return $value === $currentIdentity[$field];
    };
    $introducesMarkup = static function($value, $field) use ($unchanged) {
        return VonSEO_Utils::hasMarkupCharacters($value) && !$unchanged($value, $field);
    };
    $invalidName = static function($value) {
        return preg_match('//u', $value) !== 1 || preg_match('/[\x00-\x1F\x7F]/', $value) === 1;
    };

    $siteUrlParts = $siteUrl !== '' ? @parse_url($siteUrl) : false;
    $homepageUrlParts = $homepageUrl !== '' ? @parse_url($homepageUrl) : false;
    $siteUrlValid = is_array($siteUrlParts) && !empty($siteUrlParts['scheme']) && !empty($siteUrlParts['host']) &&
        in_array(strtolower((string)$siteUrlParts['scheme']), array('http', 'https'), true) &&
        empty($siteUrlParts['user']) && empty($siteUrlParts['pass']) && empty($siteUrlParts['query']) && empty($siteUrlParts['fragment']) &&
        !preg_match('/[\x00-\x20\x7F]/', $siteUrl) && strpos($siteUrl, '\\') === false;
    $homepageUrlValid = $homepageUrl === '' || (is_array($homepageUrlParts) && !empty($homepageUrlParts['scheme']) && !empty($homepageUrlParts['host']) &&
        in_array(strtolower((string)$homepageUrlParts['scheme']), array('http', 'https'), true) &&
        empty($homepageUrlParts['user']) && empty($homepageUrlParts['pass']) &&
        !preg_match('/[\x00-\x20\x7F]/', $homepageUrl) && strpos($homepageUrl, '\\') === false);

    if($siteName === '' || (!$unchanged($siteName, 'site_name') && ($invalidName($siteName) || VonSEO_Utils::strlen($siteName) > 75)))
    {
        $siteDetailsErrors['site_name'] = 'Board Name is required, must be valid text without control characters and must not exceed 75 characters.';
    }
    elseif($introducesMarkup($siteName, 'site_name'))
    {
        $siteDetailsErrors['site_name'] = 'Board Name cannot contain <, >, " or ` characters.';
    }
    if(!$siteUrlValid && !$unchanged($siteUrl, 'site_url'))
    {
        $siteDetailsErrors['site_url'] = 'Board URL must be an absolute HTTP or HTTPS URL without credentials, a query string or fragment.';
    }
    elseif($introducesMarkup($siteUrl, 'site_url'))
    {
        $siteDetailsErrors['site_url'] = 'Board URL cannot contain raw <, >, " or ` characters. Percent-encode them if they are really part of the address.';
    }
    elseif(!$canChangeIdentityUrls && $siteUrl !== $currentIdentity['site_url'])
    {
        $siteDetailsErrors['site_url'] = 'Changing the Board URL requires MyBB\'s Settings permission. Leave it unchanged to save the other fields.';
    }
    if(!$unchanged($homepageName, 'homepage_name') && ($invalidName($homepageName) || VonSEO_Utils::strlen($homepageName) > 120))
    {
        $siteDetailsErrors['homepage_name'] = 'Homepage Name must be valid text without control characters and must not exceed 120 characters.';
    }
    elseif($introducesMarkup($homepageName, 'homepage_name'))
    {
        $siteDetailsErrors['homepage_name'] = 'Homepage Name cannot contain <, >, " or ` characters.';
    }
    if(!$homepageUrlValid && !$unchanged($homepageUrl, 'homepage_url'))
    {
        $siteDetailsErrors['homepage_url'] = 'Homepage URL must be blank or an absolute HTTP or HTTPS URL without credentials.';
    }
    elseif($introducesMarkup($homepageUrl, 'homepage_url'))
    {
        $siteDetailsErrors['homepage_url'] = 'Homepage URL cannot contain raw <, >, " or ` characters. Percent-encode them if they are really part of the address.';
    }
    elseif(!$canChangeIdentityUrls && $homepageUrl !== $currentIdentity['homepage_url'])
    {
        $siteDetailsErrors['homepage_url'] = 'Changing the Homepage URL requires MyBB\'s Settings permission. Leave it unchanged to save the other fields.';
    }
    if($siteDescription !== $currentDescription && (preg_match('//u', $siteDescription) !== 1 ||
        preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $siteDescription) === 1 || VonSEO_Utils::strlen($siteDescription) > 320))
    {
        $siteDetailsErrors['site_description'] = 'SEO Description must be valid text without control characters and must not exceed 320 characters.';
    }

    if($siteDetailsErrors)
    {
        // Redisplay this request only. Invalid drafts never replace settings or
        // enter session/cache storage, and every rendered value is escaped below.
        $siteDetailsDraft = array('site_name' => $siteName, 'site_url' => $siteUrl,
            'homepage_name' => $homepageName, 'homepage_url' => $homepageUrl,
            'site_description' => $siteDescription);
    }
    else
    {
        $db->update_query('settings', array('value' => $db->escape_string($siteName)), "name='bbname'");
        $db->update_query('settings', array('value' => $db->escape_string($siteUrl)), "name='bburl'");
        $db->update_query('settings', array('value' => $db->escape_string($homepageName)), "name='homename'");
        $db->update_query('settings', array('value' => $db->escape_string($homepageUrl)), "name='homeurl'");
        // Keep the SEO description in MyBB's settings cache without duplicating it
        // on the Advanced Settings screen. Site Details is its only editor.
        $db->update_query('settings', array('value' => $db->escape_string($siteDescription), 'gid' => 0), "name='vonseo_site_description'");
        $db->delete_query('settings', "name='vonseo_home_title'");
        rebuild_settings();
        log_admin_action('vonseo_site_details_save');
        flash_message('Site Details were saved to the original MyBB settings and VonSEO SEO Description. No duplicate site-identity settings were created.', 'success');
        admin_redirect('index.php?module=config-vonseo');
    }
}

if($action === 'indexnow_rotate_key')
{
    if($mybb->request_method !== 'post')
    {
        admin_redirect('index.php?module=config-vonseo');
    }
    verify_post_check($mybb->get_input('my_post_key'));
    vonseo_require_core();
    $newKey = (new VonSEO_IndexNow())->generateKey();
    $db->update_query('settings', array('value' => $newKey), "name='vonseo_indexnow_key'");
    rebuild_settings();
    log_admin_action('vonseo_indexnow_rotate_key');
    flash_message('A new IndexNow key replaced the previous key. The dynamic verification endpoint now serves only the new key; the queue was preserved.', 'success');
    admin_redirect('index.php?module=config-vonseo');
}

if($action === 'redirect_save')
{
    if($mybb->request_method !== 'post')
    {
        admin_redirect('index.php?module=config-vonseo&action=redirects');
        return;
    }
    verify_post_check($mybb->get_input('my_post_key'));

    $rid = $mybb->get_input('rid', MyBB::INPUT_INT);
    $source = $mybb->get_input('source');
    $target = $mybb->get_input('target');
    $statusCode = $mybb->get_input('status_code', MyBB::INPUT_INT);
    $enabled = $mybb->get_input('enabled', MyBB::INPUT_INT) ? 1 : 0;

    $result = $redirects->saveRule($source, $target, $statusCode, $enabled, $rid);
    if(!empty($result['errors']))
    {
        $mybb->input['action'] = $rid ? 'redirect_edit' : 'redirect_add';
        $action = $mybb->input['action'];
        $GLOBALS['vonseo_admin_errors'] = $result['errors'];
        $GLOBALS['vonseo_admin_form_data'] = array(
            'rid' => $rid,
            'source_path' => $source,
            'target_url' => $target,
            'status_code' => $statusCode,
            'enabled' => $enabled
        );
    }
    else
    {
        log_admin_action('vonseo_redirect', $result['rid'], $result['source'], $result['status_code']);
        flash_message('VonSEO redirect saved.', 'success');
        admin_redirect('index.php?module=config-vonseo&action=redirects');
    }
}

if($action === 'redirect_delete')
{
    $rid = $mybb->get_input('rid', MyBB::INPUT_INT);
    $query = $db->simple_select('vonseo_redirects', '*', "rid='{$rid}'", array('limit' => 1));
    $rule = $db->fetch_array($query);

    if(!$rule)
    {
        flash_message('Redirect rule was not found.', 'error');
        admin_redirect('index.php?module=config-vonseo&action=redirects');
    }

    vonseo_admin_confirm_declined('index.php?module=config-vonseo&action=redirects');
    if($mybb->request_method === 'post')
    {
        verify_post_check($mybb->get_input('my_post_key'));
        $db->delete_query('vonseo_redirects', "rid='{$rid}'");
        if(class_exists('VonSEO_State'))
        {
            VonSEO_State::refreshRedirectCount();
        }
        log_admin_action('vonseo_redirect_delete', $rid, $rule['source_path']);
        flash_message('Redirect rule deleted.', 'success');
        admin_redirect('index.php?module=config-vonseo&action=redirects');
    }

    $page->output_confirm_action('index.php?module=config-vonseo&action=redirect_delete&rid='.$rid, 'Delete this VonSEO redirect rule?');
}

if($action === 'redirects_export')
{
    $csv = $redirects->exportCsv();
    $filename = 'vonseo_redirects_'.date('Y-m-d').'.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    echo $csv;
    exit;
}

if($action === 'redirects_import')
{
    if($mybb->request_method === 'post')
    {
        verify_post_check($mybb->get_input('my_post_key'));
        $csvContent = '';
        $result = null;
        if(isset($_FILES['csv_file']) && is_uploaded_file($_FILES['csv_file']['tmp_name']))
        {
            $overwrite = (bool)$mybb->get_input('overwrite', MyBB::INPUT_INT);
            $result = $redirects->importCsvFile($_FILES['csv_file']['tmp_name'], $overwrite);
        }
        if($result === null)
        {
            $csvContent = $mybb->get_input('csv_text');
            $overwrite = (bool)$mybb->get_input('overwrite', MyBB::INPUT_INT);
            $result = $redirects->importCsv($csvContent, $overwrite);
        }

        log_admin_action('vonseo_redirects_import', (int)$result['imported'], (int)$result['updated'], (int)$result['skipped'], count($result['errors']));
        VonSEO_AdminImport::store($result);
        $noChanges = $result['imported'] === 0 && $result['updated'] === 0;
        flash_message('Import completed. Review the result below.', !empty($result['errors']) && $noChanges ? 'error' : 'success');
        admin_redirect('index.php?module=config-vonseo&action=redirects_import');
    }

    // A HEAD probe must not consume the administrator's one-use result.
    // MyBB calls HEAD/OPTIONS "get"; only a real GET may consume feedback.
    $importReport = isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'GET'
        ? VonSEO_AdminImport::take() : array();
    $page->output_header('VonSEO - Import Redirects');
    vonseo_admin_tabs('redirects');

    echo $vonseoAdminCss;
    echo '<div class="vs-page">';
    echo '<div class="vs-page-header">';
    echo '<div><span class="vs-eyebrow">Redirect tools</span><h2>Import redirect rules</h2>';
    echo '<p>Upload a CSV file or paste its contents below. Review overwrite behaviour before importing into an existing rule set.</p></div>';
    echo '<div class="vs-actions"><a class="button" href="index.php?module=config-vonseo&amp;action=redirects">Back to redirects</a></div>';
    echo '</div>';
    echo VonSEO_AdminImport::render($importReport);
    echo '<div class="vs-form-note"><strong>Required header:</strong> <code>source_path,target_url,status_code,enabled</code><br />Accepted status codes: 301, 302, 307, 308 and 410. Maximum 2 MiB and 5,000 rows. Quoted multiline fields are supported.</div>';

    /** @var Form $form */
    $form = new Form('index.php?module=config-vonseo&amp;action=redirects_import', 'post', 'redirect_import_form', 1);
    /** @var FormContainer $container */
    $container = new FormContainer('Import Redirect Rules (CSV)');
    $container->output_row(
        'CSV File',
        'Choose a UTF-8 CSV file. If a file is selected, the pasted text below is ignored.',
        $form->generate_file_upload_box('csv_file')
    );
    $container->output_row(
        'Or Paste CSV Text',
        'Paste the header and one redirect rule per line.',
        $form->generate_text_area('csv_text', '', array('rows' => 10, 'style' => 'width: 100%; max-width: 820px; font-family: Consolas, monospace;'))
    );
    $container->output_row(
        'Overwrite Existing',
        'Yes updates rules with identical source paths. No leaves those existing rules unchanged.',
        $form->generate_yes_no_radio('overwrite', 0)
    );
    $container->end();

    $buttons = array(
        $form->generate_submit_button('Import redirects'),
        '<a class="button" href="index.php?module=config-vonseo&amp;action=redirects">Cancel</a>'
    );
    $form->output_submit_wrapper($buttons);
    $form->end();
    echo '</div>';
    $page->output_footer();
    exit;
}

if($action === 'notfound_clear')
{
    $hash = $mybb->get_input('hash');
    if($hash === '' || !preg_match('/^[a-f0-9]{64}$/', $hash))
    {
        admin_redirect('index.php?module=config-vonseo&action=notfound');
    }

    vonseo_admin_confirm_declined('index.php?module=config-vonseo&action=notfound');
    if($mybb->request_method === 'post')
    {
        verify_post_check($mybb->get_input('my_post_key'));
        $db->delete_query('vonseo_404_log', "path_hash='".$db->escape_string($hash)."'");
        if(class_exists('VonSEO_State'))
        {
            VonSEO_State::refresh404Count();
        }
        log_admin_action('vonseo_404_clear', $hash);
        flash_message('404 entry cleared.', 'success');
        admin_redirect('index.php?module=config-vonseo&action=notfound');
    }

    $page->output_confirm_action('index.php?module=config-vonseo&action=notfound_clear&hash='.$hash, 'Clear this VonSEO 404 entry?');
}

if($action === 'notfound_clear_all')
{
    vonseo_admin_confirm_declined('index.php?module=config-vonseo&action=notfound');
    if($mybb->request_method === 'post')
    {
        verify_post_check($mybb->get_input('my_post_key'));
        $db->delete_query('vonseo_404_log');
        if(class_exists('VonSEO_State'))
        {
            VonSEO_State::refresh404Count();
        }
        log_admin_action('vonseo_404_clear_all');
        flash_message('404 monitor cleared.', 'success');
        admin_redirect('index.php?module=config-vonseo&action=notfound');
    }

    $page->output_confirm_action('index.php?module=config-vonseo&action=notfound_clear_all', 'Clear all VonSEO 404 monitor entries, including ignored paths?');
}

if(in_array($action, array('notfound_ignore', 'notfound_unignore'), true))
{
    $hash = $mybb->get_input('hash');
    $ignore = $action === 'notfound_ignore';
    if($hash === '' || !preg_match('/^[a-f0-9]{64}$/', $hash))
    {
        admin_redirect('index.php?module=config-vonseo&action=notfound');
    }
    if(!class_exists('VonSEO_State') || !VonSEO_State::hasSchema(7) || !$db->table_exists('vonseo_404_log'))
    {
        flash_message('Ignoring 404 paths needs the VonSEO database upgrade. Deactivate and activate VonSEO once (do not uninstall).', 'error');
        admin_redirect('index.php?module=config-vonseo&action=notfound');
    }

    vonseo_admin_confirm_declined('index.php?module=config-vonseo&action=notfound');
    if($mybb->request_method === 'post')
    {
        verify_post_check($mybb->get_input('my_post_key'));
        $escapedHash = $db->escape_string($hash);
        $existsQuery = $db->simple_select('vonseo_404_log', 'path_hash', "path_hash='{$escapedHash}'", array('limit' => 1));
        if((string)$db->fetch_field($existsQuery, 'path_hash') !== $hash)
        {
            flash_message('That 404 entry is no longer available. It may have been cleared or removed by retention.', 'error');
            admin_redirect('index.php?module=config-vonseo&action=notfound');
        }
        $db->update_query('vonseo_404_log', array('ignored' => $ignore ? 1 : 0), "path_hash='{$escapedHash}'");
        VonSEO_State::refresh404Count();
        log_admin_action($ignore ? 'vonseo_404_ignore' : 'vonseo_404_unignore', $hash);
        flash_message($ignore
            ? 'The path is ignored. It is hidden from the open list and Overview counts; its hits are still recorded.'
            : 'The path is back in the open list.', 'success');
        admin_redirect('index.php?module=config-vonseo&action=notfound'.($ignore ? '' : '&show=ignored'));
    }

    $page->output_confirm_action('index.php?module=config-vonseo&action='.$action.'&hash='.$hash, $ignore
        ? 'Ignore this 404 path? It is hidden from the open list and Overview counts. Its hits are still recorded, retention and Clear still apply, and you can return it to the open list later.'
        : 'Return this 404 path to the open list?');
}

if(in_array($action, array('indexnow_retry', 'indexnow_remove'), true))
{
    // A row is addressed by qid and its generation, so a newer content
    // generation admitted after the page loaded is never retried or removed.
    $qid = $mybb->get_input('qid', MyBB::INPUT_INT);
    $generation = (string)$mybb->get_input('generation');
    if($qid <= 0 || !preg_match('/^[a-f0-9]{32}$/', $generation) || !$db->table_exists('vonseo_indexnow_queue'))
    {
        flash_message('That IndexNow queue entry is no longer available.', 'error');
        admin_redirect('index.php?module=config-vonseo&action=indexnow');
    }
    $queueCondition = "qid='{$qid}' AND generation='".$db->escape_string($generation)."'";

    vonseo_admin_confirm_declined('index.php?module=config-vonseo&action=indexnow');
    if($mybb->request_method === 'post')
    {
        verify_post_check($mybb->get_input('my_post_key'));
        // The task may have sent, dropped or replaced this generation since the
        // page loaded. Report that instead of a success that changed nothing.
        $deadLetterReady = class_exists('VonSEO_State') && VonSEO_State::hasSchema(7);
        $queueQuery = $db->simple_select('vonseo_indexnow_queue', $deadLetterReady ? 'qid,dead_at' : 'qid', $queueCondition, array('limit' => 1));
        $queueRow = $db->fetch_array($queueQuery);
        if(!is_array($queueRow) || (int)$queueRow['qid'] !== $qid)
        {
            flash_message('That IndexNow queue entry is no longer available. It may have been sent, removed or replaced by newer activity.', 'error');
            admin_redirect('index.php?module=config-vonseo&action=indexnow');
        }
        if($action === 'indexnow_retry' && $deadLetterReady && (int)$queueRow['dead_at'] > 0)
        {
            // A failed URL gets a fresh attempt budget, like new activity would.
            $db->update_query('vonseo_indexnow_queue', array('available_at' => (int)TIME_NOW, 'retry_not_before' => 0,
                'attempts' => 0, 'dead_at' => 0, 'last_error' => '', 'updated_at' => (int)TIME_NOW), $queueCondition);
            VonSEO_State::refreshQueueDepth();
            log_admin_action('vonseo_indexnow_retry', $qid);
            flash_message('The failed URL is queued again with a fresh attempt count. The next IndexNow task run will re-check that it is still public before sending it.', 'success');
        }
        elseif($action === 'indexnow_retry')
        {
            // Attempts are kept, so the worker's retry limit still applies.
            $db->update_query('vonseo_indexnow_queue', array('available_at' => (int)TIME_NOW,
                'retry_not_before' => 0, 'updated_at' => (int)TIME_NOW), $queueCondition);
            log_admin_action('vonseo_indexnow_retry', $qid);
            flash_message('The queued URL is due now. The next IndexNow task run will re-check that it is still public before sending it.', 'success');
        }
        else
        {
            $db->delete_query('vonseo_indexnow_queue', $queueCondition);
            if(class_exists('VonSEO_State'))
            {
                VonSEO_State::refreshQueueDepth();
            }
            log_admin_action('vonseo_indexnow_remove', $qid);
            flash_message('The queued URL was removed. New activity on that thread can queue it again.', 'success');
        }
        admin_redirect('index.php?module=config-vonseo&action=indexnow');
    }

    $confirmUrl = 'index.php?module=config-vonseo&action='.$action.'&qid='.$qid.'&generation='.$generation;
    $page->output_confirm_action($confirmUrl, $action === 'indexnow_retry'
        ? 'Make this queued IndexNow URL due now? A waiting URL keeps its attempt count; a failed URL starts again with a fresh count.'
        : 'Remove this URL from the IndexNow queue? It will not be sent unless new activity queues it again.');
}

if($action === 'indexnow_retry_failed')
{
    vonseo_admin_confirm_declined('index.php?module=config-vonseo&action=indexnow');
    if(!class_exists('VonSEO_State') || !VonSEO_State::hasSchema(7) || !$db->table_exists('vonseo_indexnow_queue'))
    {
        admin_redirect('index.php?module=config-vonseo&action=indexnow');
    }
    if($mybb->request_method === 'post')
    {
        verify_post_check($mybb->get_input('my_post_key'));
        $db->update_query('vonseo_indexnow_queue', array('available_at' => (int)TIME_NOW, 'retry_not_before' => 0,
            'attempts' => 0, 'dead_at' => 0, 'last_error' => '', 'updated_at' => (int)TIME_NOW), "dead_at>'0'");
        VonSEO_State::refreshQueueDepth();
        log_admin_action('vonseo_indexnow_retry_failed');
        flash_message('Failed URLs are queued again with a fresh attempt count. The task still sends at most 25 URLs per run and re-checks that each thread is public.', 'success');
        admin_redirect('index.php?module=config-vonseo&action=indexnow');
    }

    $page->output_confirm_action('index.php?module=config-vonseo&action=indexnow_retry_failed',
        'Queue every failed URL again with a fresh attempt count? Use this after fixing the cause, for example a key or server problem.');
}

if($action === 'indexnow_retry_all')
{
    vonseo_admin_confirm_declined('index.php?module=config-vonseo&action=indexnow');
    if($mybb->request_method === 'post')
    {
        verify_post_check($mybb->get_input('my_post_key'));
        if($db->table_exists('vonseo_indexnow_queue'))
        {
            $db->update_query('vonseo_indexnow_queue', array('retry_not_before' => 0, 'updated_at' => (int)TIME_NOW),
                "retry_not_before>'".(int)TIME_NOW."'");
        }
        log_admin_action('vonseo_indexnow_retry_all');
        flash_message('Retry waits were cleared. Scheduled cooldowns are unchanged, and the task still sends at most 25 URLs per run.', 'success');
        admin_redirect('index.php?module=config-vonseo&action=indexnow');
    }

    $page->output_confirm_action('index.php?module=config-vonseo&action=indexnow_retry_all',
        'Clear the retry wait for every URL waiting after a failed delivery? Use this after fixing the cause, for example a key or rate-limit problem.');
}

if($action === 'redirect_add' || $action === 'redirect_edit')
{
    $rid = $mybb->get_input('rid', MyBB::INPUT_INT);
    $data = array(
        'rid' => 0,
        'source_path' => $mybb->get_input('source'),
        'target_url' => '',
        'status_code' => 301,
        'enabled' => 1
    );

    if(!empty($GLOBALS['vonseo_admin_form_data']))
    {
        $data = array_merge($data, $GLOBALS['vonseo_admin_form_data']);
    }
    elseif($action === 'redirect_edit' && $rid > 0)
    {
        $query = $db->simple_select('vonseo_redirects', '*', "rid='{$rid}'", array('limit' => 1));
        $row = $db->fetch_array($query);
        if(!$row)
        {
            flash_message('Redirect rule was not found.', 'error');
            admin_redirect('index.php?module=config-vonseo&action=redirects');
        }
        $data = $row;
    }

    $page->output_header('VonSEO - '.($data['rid'] ? 'Edit Redirect' : 'Add Redirect'));
    vonseo_admin_tabs('redirects');

    echo $vonseoAdminCss;
    echo '<div class="vs-page">';
    echo '<div class="vs-page-header">';
    echo '<div><span class="vs-eyebrow">Redirect manager</span><h2>'.($data['rid'] ? 'Edit redirect rule' : 'Create a redirect rule').'</h2>';
    echo '<p>Match one board-relative path and choose the exact HTTP response VonSEO should return.</p></div>';
    echo '<div class="vs-actions"><a class="button" href="index.php?module=config-vonseo&amp;action=redirects">Back to redirects</a></div>';
    echo '</div>';

    if(!empty($GLOBALS['vonseo_admin_errors']))
    {
        $page->output_inline_error($GLOBALS['vonseo_admin_errors']);
    }

    $form = new Form('index.php?module=config-vonseo&amp;action=redirect_save', 'post');
    echo $form->generate_hidden_field('rid', (int)$data['rid']);

    $container = new FormContainer($data['rid'] ? 'Edit Redirect Rule' : 'Add Redirect Rule');
    $container->output_row(
        'Source URL <em>*</em>',
        'Use a board-relative path such as <code>/old-thread</code> or <code>/old?ref=1</code>. Matching is exact.',
        $form->generate_text_box('source', $data['source_path'], array('id' => 'source', 'style' => 'width: 100%; max-width: 820px', 'placeholder' => '/old-thread')),
        'source'
    );
    $container->output_row(
        'Destination URL',
        'Use an internal path or an allowed HTTP/HTTPS URL. Leave this empty only when using 410 Gone.',
        $form->generate_text_box('target', $data['target_url'], array('id' => 'target', 'style' => 'width: 100%; max-width: 820px', 'placeholder' => '/new-thread')),
        'target'
    );
    $container->output_row(
        'HTTP Status',
        'Use 301/308 for permanent moves, 302/307 for temporary moves, or 410 when the resource is intentionally gone.',
        $form->generate_select_box('status_code', array(
            301 => '301 - Moved Permanently',
            302 => '302 - Found / Temporary',
            307 => '307 - Temporary Redirect (method preserving)',
            308 => '308 - Permanent Redirect (method preserving)',
            410 => '410 - Gone'
        ), (int)$data['status_code'], array('id' => 'status_code')),
        'status_code'
    );
    $container->output_row(
        'Enabled',
        'Disabled rules stay in the database but are ignored at runtime.',
        $form->generate_yes_no_radio('enabled', (int)$data['enabled']),
        'enabled'
    );
    $container->end();

    echo '<div class="vs-form-note"><strong>Tip:</strong> Disable a rule when you want to pause it without losing its hit history.';
    echo '<div class="vs-preview-links"><span>Preview entered URLs:</span>';
    echo '<a id="vs-preview-source" href="#" target="_blank" rel="noopener noreferrer" hidden>Open source URL</a>';
    echo '<a id="vs-preview-target" href="#" target="_blank" rel="noopener noreferrer" hidden>Open destination URL</a></div>';
    echo '<span class="vs-subtle">These links open the entered addresses; they do not simulate an unsaved redirect response.</span></div>';

    $buttons = array(
        $form->generate_submit_button($data['rid'] ? 'Save changes' : 'Create redirect'),
        '<a class="button" href="index.php?module=config-vonseo&amp;action=redirects">Cancel</a>'
    );
    $form->output_submit_wrapper($buttons);
    $form->end();
    $previewBase = rtrim((string)$mybb->settings['bburl'], '/').'/';
    $previewConfig = json_encode(array(
        'base' => $previewBase,
        'allowExternal' => !empty($mybb->settings['vonseo_external_redirects'])
    ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);
    echo '<script>(function(config){'
        .'var source=document.getElementById("source"),target=document.getElementById("target"),status=document.getElementById("status_code");'
        .'var sourceLink=document.getElementById("vs-preview-source"),targetLink=document.getElementById("vs-preview-target");'
        .'var baseUrl;try{baseUrl=new URL(config.base);}catch(error){return;}'
        .'function resolve(value,sourceMode){value=value.trim();if(!value){return "";}try{'
        .'var absolute=/^https?:\/\//i.test(value);var parsed=absolute?new URL(value):new URL(value.replace(/^\/+/,""),baseUrl);'
        .'if(parsed.protocol!=="http:"&&parsed.protocol!=="https:"){return "";}'
        .'if(sourceMode&&parsed.origin!==baseUrl.origin){return "";}'
        .'if(!sourceMode&&absolute&&!config.allowExternal&&parsed.origin!==baseUrl.origin){return "";}'
        .'return parsed.href;}catch(error){return "";}}'
        .'function update(){var sourceUrl=resolve(source.value,true);sourceLink.hidden=!sourceUrl;sourceLink.href=sourceUrl||"#";'
        .'var targetUrl=status.value==="410"?"":resolve(target.value,false);targetLink.hidden=!targetUrl;targetLink.href=targetUrl||"#";}'
        .'source.addEventListener("input",update);target.addEventListener("input",update);status.addEventListener("change",update);update();'
        .'}('.$previewConfig.'));</script>';
    echo '</div>';
    $page->output_footer();
    exit;
}

if($action === 'redirect_inspect')
{
    // MyBB normally checks config/vonseo before including this module. Keep the
    // read-only diagnostic behind the same permission in alternate dispatchers.
    check_admin_permissions(array('module' => 'config', 'action' => 'vonseo'));
    require_once MYBB_ROOT.'inc/plugins/vonseo/AdminRedirects.php';
    $inspectSource = isset($mybb->input['source']) ? $mybb->input['source'] : '';
    $inspectMethod = strtoupper($mybb->get_input('inspect_method'));
    if($inspectMethod === '')
    {
        $inspectMethod = 'GET';
    }
    $inspection = isset($mybb->input['source']) ? (new VonSEO_AdminRedirects())->inspect($inspectSource, $inspectMethod) : array();
    $sourceValue = is_string($inspectSource) ? substr($inspectSource, 0, VonSEO_AdminRedirects::MAX_SOURCE_BYTES) : '';
    $page->output_header('VonSEO - Redirect Inspector');
    vonseo_admin_tabs('redirects');
    echo $vonseoAdminCss.'<div class="vs-page"><div class="vs-page-header">';
    echo '<div><span class="vs-eyebrow">Read-only diagnostic</span><h2>Redirect inspector</h2>';
    echo '<p>Trace exact saved VonSEO rules without visiting URLs, incrementing hits or changing configuration.</p></div>';
    echo '<div class="vs-actions"><a class="button" href="index.php?module=config-vonseo&amp;action=redirects">Back to redirects</a></div></div>';
    echo '<form class="vs-list-filters" action="index.php" method="get">'
        .'<input type="hidden" name="module" value="config-vonseo" /><input type="hidden" name="action" value="redirect_inspect" />'
        .'<label for="vs-inspect-source">Source URL<input class="text_input" id="vs-inspect-source" type="text" name="source" maxlength="2048" required value="'
        .htmlspecialchars($sourceValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'" /></label>'
        .'<label for="vs-inspect-method">Request method<select id="vs-inspect-method" name="inspect_method">';
    foreach(VonSEO_AdminRedirects::methods() as $method)
    {
        echo '<option value="'.$method.'"'.($inspectMethod === $method ? ' selected="selected"' : '').'>'.$method.'</option>';
    }
    echo '</select></label><button class="button" type="submit">Inspect saved rules</button></form>';
    echo '<p class="vs-subtle">Example: <code>/old-topic</code> or a full URL inside your Board URL. Ordinary query strings match exactly; a query of just <code>0</code> or repeated board prefixes needs a live check. Fragments are not sent by browsers. At most 12 rule lookups are made.</p>';
    if($inspection)
    {
        echo VonSEO_AdminRedirects::render($inspection);
    }
    echo '<div class="vs-form-note">This tool checks only saved VonSEO rules. Server rewrites, keyword URL migration, other plugins, permissions and the destination HTTP status need a separate live check. External destinations are never fetched. No automatic chain flattening is performed.</div></div>';
    $page->output_footer();
    exit;
}

if($action === 'redirects')
{
    $list = new VonSEO_AdminList('redirects', $mybb->input);
    $listRows = $list->rows();
    $redirectCount = 0;
    $enabledRedirectCount = 0;
    $redirectHits = 0;
    if($db->table_exists('vonseo_redirects'))
    {
        $summaryQuery = $db->simple_select('vonseo_redirects', 'COUNT(rid) AS total, SUM(enabled) AS enabled, SUM(hits) AS hits');
        $summary = $db->fetch_array($summaryQuery);
        $redirectCount = (int)$summary['total'];
        $enabledRedirectCount = (int)$summary['enabled'];
        $redirectHits = (int)$summary['hits'];
    }

    $page->output_header('VonSEO - Redirects');
    vonseo_admin_tabs('redirects');

    echo $vonseoAdminCss;
    echo '<div class="vs-page">';
    echo '<div class="vs-page-header">';
    echo '<div><span class="vs-eyebrow">URL maintenance</span><h2>Redirect manager</h2>';
    echo '<p>Create exact-path redirects, retire removed URLs with 410 responses, and review which rules are actually used.</p></div>';
    echo '<div class="vs-actions">';
    echo '<a class="button" href="index.php?module=config-vonseo&amp;action=redirect_inspect">Inspect redirects</a>';
    echo '<a class="button" href="index.php?module=config-vonseo&amp;action=redirects_import">Import CSV</a>';
    echo '<a class="button" href="index.php?module=config-vonseo&amp;action=redirects_export">Export CSV</a>';
    echo '<a class="button vs-primary" href="index.php?module=config-vonseo&amp;action=redirect_add">Create redirect</a>';
    echo '</div></div>';
    if(empty($mybb->settings['vonseo_enabled']) || empty($mybb->settings['vonseo_redirects_enabled']))
    {
        echo '<div class="vs-notice is-warning">Redirects are currently disabled in VonSEO settings. Saved rules will not run until the SEO engine and redirect engine are enabled.</div>';
    }

    echo '<div class="vs-summary">';
    echo '<div class="vs-summary-card"><strong>'.my_number_format($redirectCount).'</strong><span>Total rules</span></div>';
    echo '<div class="vs-summary-card"><strong>'.my_number_format($enabledRedirectCount).'</strong><span>Enabled</span></div>';
    echo '<div class="vs-summary-card"><strong>'.my_number_format(max(0, $redirectCount - $enabledRedirectCount)).'</strong><span>Disabled</span></div>';
    echo '<div class="vs-summary-card"><strong>'.my_number_format($redirectHits).'</strong><span>Total matched requests</span></div>';
    echo '</div>';

    echo $list->filters();
    $table = new Table;
    $table->construct_header($list->heading('Source', 'path'));
    $table->construct_header('Destination / Result');
    $table->construct_header('Response', array('class' => 'align_center', 'width' => 120));
    $table->construct_header($list->heading('Hits', 'hits'), array('class' => 'align_center', 'width' => 80));
    $table->construct_header($list->heading('Last Hit', 'last_hit'), array('class' => 'align_center', 'width' => 150));
    $table->construct_header('Controls', array('class' => 'align_center', 'width' => 140));

    foreach($listRows as $rule)
    {
        $target = (int)$rule['status_code'] === 410
            ? '<span class="vs-subtle">No destination: resource is gone</span>'
            : '<span class="vs-code">'.htmlspecialchars_uni($rule['target_url']).'</span>';
        $stateClass = $rule['enabled'] ? 'is-on' : 'is-off';
        $stateLabel = $rule['enabled'] ? 'Enabled' : 'Disabled';
        $status = '<strong>'.(int)$rule['status_code'].'</strong><br /><span class="vs-status '.$stateClass.'">'.$stateLabel.'</span>';
        $last = $rule['last_hit'] ? my_date('relative', $rule['last_hit']) : '<span class="vs-subtle">Never</span>';
        $table->construct_cell('<span class="vs-code"><strong>'.htmlspecialchars_uni($rule['source_path']).'</strong></span>');
        $table->construct_cell($target);
        $table->construct_cell($status, array('class' => 'align_center'));
        $table->construct_cell(my_number_format($rule['hits']), array('class' => 'align_center'));
        $table->construct_cell($last, array('class' => 'align_center'));
        $inspectLink = 'index.php?'.http_build_query(array('module' => 'config-vonseo', 'action' => 'redirect_inspect', 'source' => $rule['source_path']), '', '&', PHP_QUERY_RFC3986);
        $controls = '<span class="vs-row-actions"><a href="'.htmlspecialchars_uni($inspectLink).'">Inspect</a>'
            .'<a href="index.php?module=config-vonseo&amp;action=redirect_edit&amp;rid='.(int)$rule['rid'].'">Edit</a>'
            .'<a class="vs-delete" href="index.php?module=config-vonseo&amp;action=redirect_delete&amp;rid='.(int)$rule['rid'].'">Delete</a></span>';
        $table->construct_cell($controls, array('class' => 'align_center'));
        $table->construct_row();
    }

    if($table->num_rows() === 0)
    {
        $empty = $redirectCount > 0
            ? 'No redirect rules match these filters. Try another URL or reset the filters.'
            : 'No redirect rules yet. Create a rule manually or import an existing CSV file.';
        $table->construct_cell('<div class="vs-empty">'.$empty.'</div>', array('colspan' => 6));
        $table->construct_row();
    }

    echo '<div class="vs-table-wrap vs-table-cards vs-table-redirects">';
    $table->output('Redirect rules');
    echo '</div>';
    echo $list->pagination();
    echo '</div>';
    $page->output_footer();
    exit;
}

if($action === 'notfound')
{
    $list = new VonSEO_AdminList('notfound', $mybb->input);
    $listRows = $list->rows();
    $notFoundCount = 0;
    $notFoundHits = 0;
    $topPathHits = 0;
    $ignoredCount = 0;
    $allNotFoundCount = 0;
    $ignoreReady = $list->schema7;
    if($db->table_exists('vonseo_404_log'))
    {
        // Summary cards describe open paths; ignored paths are counted apart.
        $summaryQuery = $db->simple_select('vonseo_404_log', $ignoreReady
            ? 'COUNT(path_hash) AS all_total, SUM(ignored=0) AS total, SUM(IF(ignored=0,hits,0)) AS hits, MAX(IF(ignored=0,hits,0)) AS top_hits, SUM(ignored=1) AS ignored_total'
            : 'COUNT(path_hash) AS all_total, COUNT(path_hash) AS total, SUM(hits) AS hits, MAX(hits) AS top_hits');
        $summary = $db->fetch_array($summaryQuery);
        $notFoundCount = (int)$summary['total'];
        $notFoundHits = (int)$summary['hits'];
        $topPathHits = (int)$summary['top_hits'];
        $ignoredCount = isset($summary['ignored_total']) ? (int)$summary['ignored_total'] : 0;
        $allNotFoundCount = (int)$summary['all_total'];
    }

    $page->output_header('VonSEO - 404 Monitor');
    vonseo_admin_tabs('notfound');

    echo $vonseoAdminCss;
    echo '<div class="vs-page">';
    echo '<div class="vs-page-header">';
    echo '<div><span class="vs-eyebrow">URL maintenance</span><h2>404 monitor</h2>';
    echo '<p>Find recurring missing paths, create a redirect when a replacement exists, ignore noise you have reviewed, or clear entries.</p></div>';
    if($allNotFoundCount > 0)
    {
        echo '<div class="vs-actions"><a class="button vs-danger" href="index.php?module=config-vonseo&amp;action=notfound_clear_all">Clear all entries</a></div>';
    }
    echo '</div>';
    if(empty($mybb->settings['vonseo_enabled']) || empty($mybb->settings['vonseo_404_monitor']))
    {
        echo '<div class="vs-notice is-warning">404 monitoring is currently disabled in VonSEO settings. New missing paths will not be logged until the SEO engine and 404 monitor are enabled.</div>';
    }
    echo '<div class="vs-summary'.($ignoreReady ? '' : ' vs-three').'">';
    echo '<div class="vs-summary-card"><strong>'.my_number_format($notFoundCount).'</strong><span>'.($ignoreReady ? 'Open missing paths' : 'Unique missing paths').'</span></div>';
    echo '<div class="vs-summary-card"><strong>'.my_number_format($notFoundHits).'</strong><span>Total 404 hits</span></div>';
    echo '<div class="vs-summary-card"><strong>'.my_number_format($topPathHits).'</strong><span>Hits on top path</span></div>';
    if($ignoreReady)
    {
        echo '<div class="vs-summary-card"><strong>'.my_number_format($ignoredCount).'</strong><span>Ignored paths</span></div>';
    }
    echo '</div>';
    if(!$ignoreReady)
    {
        echo '<div class="vs-notice">Ignoring reviewed 404 paths is available after VonSEO is deactivated and activated once (no data is removed).</div>';
    }
    echo '<div class="vs-notice">Only missing URL paths, route-specific public identifiers and aggregate counts are stored. Unknown, tracking and secret-bearing query fields are discarded; visitor IP addresses are not recorded.</div>';

    $retentionLink = '';
    if($canChangeIdentityUrls)
    {
        $retentionGidQuery = $db->simple_select('settinggroups', 'gid', "name='vonseo'", array('limit' => 1));
        $retentionGid = (int)$db->fetch_field($retentionGidQuery, 'gid');
        if($retentionGid > 0)
        {
            $retentionLink = ' <a href="index.php?module=config-settings&amp;action=change&amp;gid='.$retentionGid.'#row_setting_vonseo_404_retention_days">Change retention</a>';
        }
    }
    if(!array_key_exists('vonseo_404_retention_days', $mybb->settings))
    {
        echo '<div class="vs-notice">404 log retention is available after VonSEO is deactivated and activated once (no data is removed). Until then, entries are kept until the 10,000-row cap prunes the lowest-value paths.</div>';
    }
    else
    {
        $retentionDays = VonSEO_Errors::retentionDays($mybb->settings['vonseo_404_retention_days']);
        if($retentionDays > 0)
        {
            $retentionText = 'Entries not seen for '.my_number_format($retentionDays).' day'.($retentionDays === 1 ? '' : 's')
                .' are removed by the VonSEO background task (checked at most hourly, never on visitor requests).';
            $retentionRemovedAt = (int)VonSEO_State::readMeta('notfound_retention_removed_at');
            if($retentionRemovedAt > 0)
            {
                $retentionRemoved = (int)VonSEO_State::readMeta('notfound_retention_removed');
                // my_date('relative') may return a plain date for older runs, so it leads the clause.
                $retentionText .= ' Last cleanup: '.my_date('relative', $retentionRemovedAt).', '.my_number_format($retentionRemoved)
                    .' entr'.($retentionRemoved === 1 ? 'y' : 'ies').' removed.';
            }
            $retentionTaskQuery = $db->simple_select('tasks', 'enabled', "file='vonseo_indexnow'", array('limit' => 1));
            $retentionTask = $db->fetch_array($retentionTaskQuery);
            if(!is_array($retentionTask) || empty($retentionTask['enabled']))
            {
                echo '<div class="vs-notice is-warning">'.$retentionText.' The <span class="vs-code">vonseo_indexnow</span> task is not enabled, so no cleanup runs until it is enabled in Tools &amp; Maintenance &rarr; Task Manager.'.$retentionLink.'</div>';
            }
            else
            {
                echo '<div class="vs-notice">'.$retentionText.$retentionLink.'</div>';
            }
        }
        else
        {
            echo '<div class="vs-notice">404 log retention is off: entries are kept until the 10,000-row cap prunes the lowest-value paths.'.$retentionLink.'</div>';
        }
    }

    echo $list->filters();
    $table = new Table;
    $table->construct_header($list->heading('Missing URL', 'path'));
    $table->construct_header($list->heading('Hits', 'hits'), array('class' => 'align_center', 'width' => 90));
    $table->construct_header($list->heading('First Seen', 'first_seen'), array('class' => 'align_center', 'width' => 160));
    $table->construct_header($list->heading('Last Seen', 'last_seen'), array('class' => 'align_center', 'width' => 160));
    $table->construct_header('Controls', array('class' => 'align_center', 'width' => 180));

    foreach($listRows as $row)
    {
        $path = htmlspecialchars_uni($row['path']);
        $rowIgnored = $ignoreReady && !empty($row['ignored']);
        $table->construct_cell('<span class="vs-code">'.$path.'</span>'.($rowIgnored ? '<br /><span class="vs-subtle">Ignored</span>' : ''));
        $table->construct_cell(my_number_format($row['hits']), array('class' => 'align_center'));
        $table->construct_cell(my_date('relative', $row['first_seen']), array('class' => 'align_center'));
        $table->construct_cell(my_date('relative', $row['last_seen']), array('class' => 'align_center'));
        $create = strpos((string)$row['path'], 'REDACTED') === false
            ? '<a href="index.php?module=config-vonseo&amp;action=redirect_add&amp;source='.urlencode($row['path']).'">Create redirect</a>'
            : '<span title="Legacy redacted rows cannot form a safe redirect source.">Legacy row</span>';
        $ignoreControl = '';
        if($ignoreReady)
        {
            $ignoreControl = '<a href="index.php?module=config-vonseo&amp;action='.($rowIgnored ? 'notfound_unignore' : 'notfound_ignore')
                .'&amp;hash='.htmlspecialchars_uni($row['path_hash']).'">'.($rowIgnored ? 'Unignore' : 'Ignore').'</a>';
        }
        $controls = '<span class="vs-row-actions">'.$create.$ignoreControl
            .'<a class="vs-delete" href="index.php?module=config-vonseo&amp;action=notfound_clear&amp;hash='.htmlspecialchars_uni($row['path_hash']).'">Clear</a></span>';
        $table->construct_cell($controls, array('class' => 'align_center'));
        $table->construct_row();
    }

    if($table->num_rows() === 0)
    {
        $empty = $allNotFoundCount > 0
            ? 'No missing URLs match these filters. Try another URL, another Show option, or reset the filters.'
            : 'No missing URLs recorded. New 404 paths will appear here when VonSEO and monitoring are enabled.';
        $table->construct_cell('<div class="vs-empty">'.$empty.'</div>', array('colspan' => 5));
        $table->construct_row();
    }

    echo '<div class="vs-table-wrap vs-table-cards vs-table-notfound">';
    $table->output('Missing paths');
    echo '</div>';
    echo $list->pagination();
    echo '</div>';
    $page->output_footer();
    exit;
}

if($action === 'indexnow')
{
    $list = new VonSEO_AdminList('indexnow', $mybb->input);
    $listRows = $list->rows();
    $queueNow = (int)TIME_NOW;
    $queueSummary = array('total' => 0, 'due' => 0, 'retry' => 0, 'removed' => 0, 'failed' => 0);
    $deadLetterReady = $list->schema7;
    if($db->table_exists('vonseo_indexnow_queue'))
    {
        // Failed (dead-letter) rows are counted apart from the live queue.
        $summaryQuery = $db->simple_select('vonseo_indexnow_queue', $deadLetterReady
            ? "SUM(dead_at=0) AS total, SUM(dead_at=0 AND available_at<={$queueNow} AND retry_not_before<={$queueNow}) AS due, "
              ."SUM(dead_at=0 AND retry_not_before>{$queueNow}) AS retry, SUM(dead_at=0 AND event_type='removed') AS removed, SUM(dead_at>0) AS failed"
            : "COUNT(qid) AS total, SUM(available_at<={$queueNow} AND retry_not_before<={$queueNow}) AS due, "
              ."SUM(retry_not_before>{$queueNow}) AS retry, SUM(event_type='removed') AS removed");
        $summaryRow = $db->fetch_array($summaryQuery);
        foreach($queueSummary as $summaryKey => $unused)
        {
            $queueSummary[$summaryKey] = is_array($summaryRow) && isset($summaryRow[$summaryKey]) ? (int)$summaryRow[$summaryKey] : 0;
        }
    }

    $page->output_header('VonSEO - IndexNow Queue');
    vonseo_admin_tabs('indexnow');

    echo $vonseoAdminCss;
    echo '<div class="vs-page">';
    echo '<div class="vs-page-header">';
    echo '<div><span class="vs-eyebrow">Crawler notifications</span><h2>IndexNow queue</h2>';
    echo '<p>URLs waiting for the background IndexNow task. Each run sends at most 25 due URLs and re-checks that every thread is still public first.</p></div>';
    if($queueSummary['retry'] > 0 || $queueSummary['failed'] > 0)
    {
        echo '<div class="vs-actions">';
        if($queueSummary['retry'] > 0)
        {
            echo '<a class="button" href="index.php?module=config-vonseo&amp;action=indexnow_retry_all">Retry all waiting</a>';
        }
        if($queueSummary['failed'] > 0)
        {
            echo '<a class="button" href="index.php?module=config-vonseo&amp;action=indexnow_retry_failed">Retry all failed</a>';
        }
        echo '</div>';
    }
    echo '</div>';
    if(empty($mybb->settings['vonseo_enabled']) || empty($mybb->settings['vonseo_indexnow_enabled']))
    {
        echo '<div class="vs-notice is-warning">IndexNow is disabled in VonSEO settings. Queued URLs are kept, but nothing is sent until the SEO engine and IndexNow are enabled.</div>';
    }
    echo '<div class="vs-summary'.($deadLetterReady ? ' vs-five' : '').'">';
    echo '<div class="vs-summary-card"><strong>'.my_number_format($queueSummary['total']).'</strong><span>Queued URLs</span></div>';
    echo '<div class="vs-summary-card"><strong>'.my_number_format($queueSummary['due']).'</strong><span>Due now</span></div>';
    echo '<div class="vs-summary-card"><strong>'.my_number_format($queueSummary['retry']).'</strong><span>Waiting to retry</span></div>';
    echo '<div class="vs-summary-card"><strong>'.my_number_format($queueSummary['removed']).'</strong><span>Removal notices</span></div>';
    if($deadLetterReady)
    {
        echo '<div class="vs-summary-card"><strong>'.my_number_format($queueSummary['failed']).'</strong><span>Failed</span></div>';
    }
    echo '</div>';
    $maxAttempts = class_exists('VonSEO_IndexNow') ? (int)VonSEO_IndexNow::MAX_ATTEMPTS : 10;
    if($deadLetterReady)
    {
        echo '<div class="vs-notice">Retry now keeps the attempt count of a waiting URL. After '.$maxAttempts.' failed attempts a URL is kept as <strong>Failed</strong> for '
            .(int)VonSEO_IndexNow::DEAD_LETTER_DAYS.' days so you can retry or remove it, then removed by the background task. New activity on the thread queues it again with a fresh count. '
            .'Removing an entry does not stop the thread from being queued again by new activity. Delivery does not guarantee indexing.</div>';
    }
    else
    {
        echo '<div class="vs-notice">Retry now keeps the attempt count; a URL is dropped after '.$maxAttempts
            .' failed attempts. Removing an entry does not stop the thread from being queued again by new activity. Delivery does not guarantee indexing.</div>';
    }

    echo $list->filters();
    $table = new Table;
    $table->construct_header($list->heading('URL', 'path'));
    $table->construct_header($list->heading('State', 'next'), array('width' => 190));
    $table->construct_header($list->heading('Attempts', 'attempts'), array('class' => 'align_center', 'width' => 90));
    $table->construct_header('Last sent', array('width' => 170));
    $table->construct_header('Last error');
    $table->construct_header('Controls', array('class' => 'align_center', 'width' => 150));

    // Delivery history for this page only: one bounded lookup, keyed by thread.
    $queueHistory = array();
    $queueTids = array();
    foreach($listRows as $row)
    {
        if((int)$row['tid'] > 0)
        {
            $queueTids[(int)$row['tid']] = (int)$row['tid'];
        }
    }
    if($queueTids && $db->table_exists('vonseo_indexnow_threads'))
    {
        $historyQuery = $db->simple_select('vonseo_indexnow_threads', 'tid,last_public_url,last_submitted_at',
            'tid IN ('.implode(',', $queueTids).')');
        while($historyRow = $db->fetch_array($historyQuery))
        {
            $queueHistory[(int)$historyRow['tid']] = $historyRow;
        }
    }
    $queueBoardUrl = rtrim((string)$mybb->settings['bburl'], '/');

    foreach($listRows as $row)
    {
        $availableAt = (int)$row['available_at'];
        $retryAt = (int)$row['retry_not_before'];
        $deadAt = $deadLetterReady && isset($row['dead_at']) ? (int)$row['dead_at'] : 0;
        if($deadAt > 0)
        {
            $state = '<span class="vs-status is-warn">Failed</span><br /><span class="vs-subtle">Gave up '.my_date('relative', $deadAt).'</span>';
        }
        elseif($retryAt > $queueNow)
        {
            $state = '<span class="vs-status is-warn">Waiting to retry</span><br /><span class="vs-subtle">'.my_date('relative', $retryAt).'</span>';
        }
        elseif($availableAt > $queueNow)
        {
            $state = '<span class="vs-status is-neutral">Scheduled</span><br /><span class="vs-subtle">'.my_date('relative', $availableAt).'</span>';
        }
        else
        {
            $state = '<span class="vs-status is-on">Due now</span>';
        }
        $kind = isset($row['event_type']) && $row['event_type'] === 'removed' ? 'Removal notice' : 'Updated content';
        $queueTid = (int)$row['tid'];
        // Link the stable ID route; it works whether or not keyword URLs are enabled.
        $threadLink = '<a href="'.htmlspecialchars_uni($queueBoardUrl.'/showthread.php?tid='.$queueTid).'" target="_blank" rel="noopener noreferrer">thread #'.$queueTid.'</a>';
        $table->construct_cell('<span class="vs-code">'.htmlspecialchars_uni($row['url']).'</span><br /><span class="vs-subtle">'
            .htmlspecialchars_uni($kind).' &middot; '.$threadLink.'</span>');
        $table->construct_cell($state);
        $table->construct_cell(my_number_format((int)$row['attempts']), array('class' => 'align_center'));
        $history = isset($queueHistory[$queueTid]) ? $queueHistory[$queueTid] : array();
        $lastSentAt = isset($history['last_submitted_at']) ? (int)$history['last_submitted_at'] : 0;
        if($lastSentAt > 0)
        {
            $lastSent = my_date('relative', $lastSentAt);
            $lastSentUrl = isset($history['last_public_url']) ? (string)$history['last_public_url'] : '';
            if($lastSentUrl !== '' && $lastSentUrl !== (string)$row['url'])
            {
                $lastSent .= '<br /><span class="vs-subtle">Last known URL: <span class="vs-code">'.htmlspecialchars_uni($lastSentUrl).'</span></span>';
            }
        }
        else
        {
            $lastSent = '<span class="vs-subtle">Never</span>';
        }
        $table->construct_cell($lastSent);
        $table->construct_cell($row['last_error'] !== '' ? htmlspecialchars_uni($row['last_error']) : '<span class="vs-subtle">None</span>');
        $rowKey = '&amp;qid='.(int)$row['qid'].'&amp;generation='.htmlspecialchars_uni($row['generation']);
        $table->construct_cell('<span class="vs-row-actions">'
            .'<a href="index.php?module=config-vonseo&amp;action=indexnow_retry'.$rowKey.'">Retry now</a>'
            .'<a class="vs-delete" href="index.php?module=config-vonseo&amp;action=indexnow_remove'.$rowKey.'">Remove</a></span>',
            array('class' => 'align_center'));
        $table->construct_row();
    }

    if($table->num_rows() === 0)
    {
        $empty = $queueSummary['total'] > 0
            ? 'No queued URLs match these filters. Try another URL or reset the filters.'
            : 'The IndexNow queue is empty. New, edited and moderated public threads appear here until the task sends them.';
        $table->construct_cell('<div class="vs-empty">'.$empty.'</div>', array('colspan' => 6));
        $table->construct_row();
    }

    echo '<div class="vs-table-wrap vs-table-cards vs-table-indexnow">';
    $table->output('Queued notifications');
    echo '</div>';
    echo $list->pagination();
    echo '</div>';
    $page->output_footer();
    exit;
}

if($action === 'guide')
{
    $page->output_header('VonSEO - How to use');
    vonseo_admin_tabs('guide');

    $guideGidQuery = $db->simple_select('settinggroups', 'gid', "name='vonseo'", array('limit' => 1));
    $guideGid = (int)$db->fetch_field($guideGidQuery, 'gid');
    $guideBoardUrl = rtrim($mybb->settings['bburl'], '/');

    echo $vonseoAdminCss;
    echo '<div class="vs-page">';
    echo '<div class="vs-page-header"><div><span class="vs-eyebrow">Quick guide</span><h2>How to use VonSEO <span class="vs-version">v'.htmlspecialchars_uni($pluginVersion).'</span></h2>';
    echo '<p>You do not need to change every advanced setting. Start with the defaults, then enable optional tools only when you need them.</p></div></div>';
    echo '<div class="vs-guide">';
    echo '<div class="vs-guide-step"><span class="vs-guide-number">1</span><div><h3>Keep basic SEO on</h3>';
    echo '<p>VonSEO automatically adds descriptions, canonical links, social tags and structured data to eligible public pages. No per-thread form is needed.</p>';
    echo '<p><a href="index.php?module=config-vonseo">Review SEO status on the Overview page</a></p></div></div>';
    echo '<div class="vs-guide-step"><span class="vs-guide-number">2</span><div><h3>Choose whether to use keyword URLs</h3>';
    echo '<p>This is optional. Add the matching server rules, test direct visits, then turn on Keyword URLs to use readable forum, thread, exact-post and stock action links.</p>';
    echo '<p><strong>'.htmlspecialchars_uni($serverHelp['name']).':</strong> '.htmlspecialchars_uni($serverHelp['help']).'</p>';
    if($guideGid > 0)
    {
        echo '<p><a href="index.php?module=config-settings&amp;action=change&amp;gid='.$guideGid.'#row_setting_vonseo_keyword_urls">Open keyword URL setting</a></p>';
    }
    echo '</div></div>';
    echo '<div class="vs-guide-step"><span class="vs-guide-number">3</span><div><h3>Check a public page and crawler links</h3>';
    echo '<p>Open a public thread as a guest and check its page source for one canonical link and a description. When enabled, the sitemap and robots endpoints list public pages and crawler rules.</p>';
    echo '<p><a href="'.htmlspecialchars_uni($guideBoardUrl.'/misc.php?action=vonseo_sitemap').'" target="_blank" rel="noopener noreferrer" title="Opens raw XML in a new tab">Open sitemap (raw XML)</a> | <a href="'.htmlspecialchars_uni($guideBoardUrl.'/misc.php?action=vonseo_robots').'" target="_blank" rel="noopener noreferrer" title="Opens plain text in a new tab">Open robots rules (plain text)</a></p></div></div>';
    echo '<div class="vs-guide-step"><span class="vs-guide-number">4</span><div><h3>Use maintenance tools only when needed</h3>';
    echo '<p>Redirects repair old or moved links. The 404 monitor shows missing paths. IndexNow is optional and needs its own key and settings; it is not required for basic SEO.</p>';
    echo '<p><a href="index.php?module=config-vonseo&amp;action=redirects">Manage redirects</a> | <a href="index.php?module=config-vonseo&amp;action=notfound">Review 404s</a></p></div></div>';
    echo '</div>';
    echo '<div class="vs-notice"><strong>Rolling back keyword URLs?</strong> Turn the keyword setting off, but keep the server rules while old keyword links may still be shared. Uninstalling VonSEO also removes its redirect, 404 and IndexNow queue data.</div>';
    echo '</div>';
    $page->output_footer();
    exit;
}

// Overview / status page.
$page->output_header('VonSEO');
vonseo_admin_tabs('overview');

$gid = 0;
$query = $db->simple_select('settinggroups', 'gid', "name='vonseo'", array('limit' => 1));
$gid = (int)$db->fetch_field($query, 'gid');

$redirectCount = 0;
$notFoundCount = 0;
$notFoundHits = 0;
$indexNowQueueCount = 0;
$enabledRedirectCountOverview = 0;
if($db->table_exists('vonseo_redirects'))
{
    $query = $db->simple_select('vonseo_redirects', 'COUNT(rid) AS total, SUM(enabled=1) AS enabled');
    $redirectCount = (int)$db->fetch_field($query, 'total');
    $enabledRedirectCountOverview = (int)$db->fetch_field($query, 'enabled');
}
$overviewSchema7 = class_exists('VonSEO_State') && VonSEO_State::hasSchema(7);
$indexNowFailedCount = 0;
if($db->table_exists('vonseo_404_log'))
{
    // Ignored paths (schema 7) are reviewed noise and are not counted here.
    $query = $db->simple_select('vonseo_404_log', $overviewSchema7
        ? 'SUM(ignored=0) AS total, SUM(IF(ignored=0,hits,0)) AS hits'
        : 'COUNT(path_hash) AS total, SUM(hits) AS hits');
    $notFoundRow = $db->fetch_array($query);
    $notFoundCount = is_array($notFoundRow) ? (int)$notFoundRow['total'] : 0;
    $notFoundHits = is_array($notFoundRow) ? (int)$notFoundRow['hits'] : 0;
}
if($db->table_exists('vonseo_indexnow_queue'))
{
    $query = $db->simple_select('vonseo_indexnow_queue', $overviewSchema7
        ? 'SUM(dead_at=0) AS total, SUM(dead_at>0) AS failed'
        : 'COUNT(qid) AS total');
    $queueRow = $db->fetch_array($query);
    $indexNowQueueCount = is_array($queueRow) ? (int)$queueRow['total'] : 0;
    $indexNowFailedCount = is_array($queueRow) && isset($queueRow['failed']) ? (int)$queueRow['failed'] : 0;
}

$operationalState = class_exists('VonSEO_State') ? VonSEO_State::merge(array(
    'active_redirects' => $enabledRedirectCountOverview,
    'not_found_rows' => $notFoundCount,
    'indexnow_queue_depth' => $indexNowQueueCount
)) : array();
$schemaVersion = class_exists('VonSEO_State') ? VonSEO_State::schemaVersion() : 0;
$lastIndexNowSuccess = isset($operationalState['indexnow_last_success']) ? (int)$operationalState['indexnow_last_success'] : 0;
$lastIndexNowFailure = isset($operationalState['indexnow_last_failure']) ? (int)$operationalState['indexnow_last_failure'] : 0;
$lastIndexNowError = isset($operationalState['indexnow_last_error']) ? (string)$operationalState['indexnow_last_error'] : '';
$lastIndexNowHttp = isset($operationalState['indexnow_last_http']) ? (int)$operationalState['indexnow_last_http'] : 0;
$indexNowWorkerStatus = isset($operationalState['indexnow_status']) ? (string)$operationalState['indexnow_status'] : 'ready';

$htaccessState = false;
$keywordRuleCount = 0;
$htaccessNote = 'Optional router for unknown custom paths. Keyword forum/thread URLs do not need it.';
if($serverHelp['apache'] && is_readable(MYBB_ROOT.'.htaccess'))
{
    $htaccess = @file_get_contents(MYBB_ROOT.'.htaccess');
    if(is_string($htaccess))
    {
        $keywordRuleMarkers = array(
            '^t-([1-9][0-9]*)-[^/]+--p([1-9][0-9]*)$',
            '^t-([1-9][0-9]*)-[^/]+--post-([1-9][0-9]*)$',
            '^t-([1-9][0-9]*)-[^/]+--(lastpost|newpost|nextnewest|nextoldest)$',
            '^t-([1-9][0-9]*)-[^/]+$',
            '^f-([1-9][0-9]*)-[^/]+--p([1-9][0-9]*)$',
            '^f-([1-9][0-9]*)-[^/]+$'
        );
        foreach($keywordRuleMarkers as $marker)
        {
            if(strpos($htaccess, 'RewriteRule '.$marker) !== false)
            {
                ++$keywordRuleCount;
            }
        }
        if(strpos($htaccess, 'vonseo_route') !== false)
        {
            $htaccessState = true;
            $htaccessNote = 'Optional router found in the root .htaccess; it handles unknown custom paths.';
        }
    }
}

$indexNowKeySet = !empty($mybb->settings['vonseo_indexnow_key']);
$engineEnabled = !empty($mybb->settings['vonseo_enabled']);
$keywordSettingEnabled = !empty($mybb->settings['vonseo_keyword_urls']);
$keywordUrlsActive = $engineEnabled && $keywordSettingEnabled;
$indexNowEnabled = $engineEnabled && !empty($mybb->settings['vonseo_indexnow_enabled']);
if($indexNowEnabled && !$indexNowKeySet)
{
    $indexNowWorkerStatus = 'config_error';
    $lastIndexNowError = 'IndexNow API key is missing. The queue is retained until a key is configured.';
}
$indexNowLabels = array(
    'ready' => array('Ready', 'is-on'),
    'config_error' => array('Config Error', 'is-warn'),
    'rate_limited' => array('Rate Limited', 'is-warn'),
    'remote_error' => array('Remote Error', 'is-warn')
);
if(!$indexNowEnabled)
{
    $indexNowStatusLabel = 'Disabled';
    $indexNowStatusClass = 'is-off';
}
else
{
    $indexNowStatus = isset($indexNowLabels[$indexNowWorkerStatus]) ? $indexNowLabels[$indexNowWorkerStatus] : $indexNowLabels['remote_error'];
    $indexNowStatusLabel = $indexNowStatus[0];
    $indexNowStatusClass = $indexNowStatus[1];
}
$mybbSeoUrls = !empty($mybb->seo_support);
$bburl = rtrim($mybb->settings['bburl'], '/');
$bburlParts = @parse_url($bburl);
$boardPath = is_array($bburlParts) && !empty($bburlParts['path']) ? '/'.trim($bburlParts['path'], '/') : '';

echo $vonseoAdminCss;
echo '<div class="vs-page">';
echo '<div class="vs-page-header">';
echo '<div><span class="vs-eyebrow">MyBB SEO controls</span><h2>VonSEO overview <span class="vs-version">v'.htmlspecialchars_uni($pluginVersion).'</span></h2>';
echo '<p>See what is active. The detailed settings are optional for most boards.</p></div>';
echo '<div class="vs-actions">';
if($gid > 0)
{
    echo '<a class="button" href="index.php?module=config-settings&amp;action=change&amp;gid='.$gid.'">Advanced settings</a>';
}
if($canManageSiteSettings)
{
    echo '<form class="vs-inline-form" action="index.php?module=config-vonseo&amp;action=indexnow_rotate_key" method="post">'
        .'<input type="hidden" name="my_post_key" value="'.htmlspecialchars_uni($mybb->post_code).'" />'
        .'<button class="button" type="submit">Generate new IndexNow key</button></form>';
}
echo '</div></div>';

echo '<div class="vs-notice"><strong>Basic SEO: '.($engineEnabled ? 'On' : 'Off').'.</strong> '
    .($engineEnabled ? 'The default settings already work; you do not need to fill every field.'
        : 'Turn on Enable VonSEO in advanced settings to output metadata and crawler endpoints.').'</div>';

$siteDetails = new Table;
$siteDetails->construct_header('Field', array('width' => 190));
$siteDetails->construct_header('Value');
$siteDetailRows = array(
    // Prefill the stored values exactly; a filtered value would be saved back
    // over the real setting when only another field is edited.
    array('Board Name', 'site_name', isset($mybb->settings['bbname']) ? trim((string)$mybb->settings['bbname']) : '', 'Used for site name, titles and Open Graph.'),
    array('Board URL', 'site_url', $bburl, 'Canonical base. Change only when the forum really moves.'),
    array('Homepage Name', 'homepage_name', isset($mybb->settings['homename']) ? trim((string)$mybb->settings['homename']) : '', 'Parent site / Organization publisher name. It may differ from the Board Name.'),
    array('Homepage URL', 'homepage_url', isset($mybb->settings['homeurl']) ? trim((string)$mybb->settings['homeurl']) : '', 'Parent site / Organization publisher URL. It may differ from the forum Board URL; no automatic synchronization is performed.'),
    array('SEO Description', 'site_description', isset($mybb->settings['vonseo_site_description']) ? trim((string)$mybb->settings['vonseo_site_description']) : '', 'VonSEO homepage description and fallback summary.')
);
if($siteDetailsErrors)
{
    echo '<div class="vs-notice is-warning" id="vs-site-details-validation" role="alert"><strong>Site Details were not saved.</strong> Correct the highlighted fields; your draft remains below.<ul>';
    foreach($siteDetailsErrors as $fieldName => $fieldError)
    {
        echo '<li><a href="#vonseo_'.htmlspecialchars_uni($fieldName).'">'.htmlspecialchars_uni($fieldError).'</a></li>';
    }
    echo '</ul></div>';
}
if($canManageSiteSettings)
{
    echo '<form action="index.php?module=config-vonseo&amp;action=site_details_save" method="post">';
    echo '<input type="hidden" name="my_post_key" value="'.htmlspecialchars_uni($mybb->post_code).'" />';
}
foreach($siteDetailRows as $siteDetailRow)
{
    if($canManageSiteSettings && array_key_exists($siteDetailRow[1], $siteDetailsDraft))
    {
        $siteDetailRow[2] = $siteDetailsDraft[$siteDetailRow[1]];
    }
    $fieldErrorAttributes = isset($siteDetailsErrors[$siteDetailRow[1]])
        ? ' aria-invalid="true" aria-describedby="vs-site-details-validation"' : '';
    $siteDetails->construct_cell('<label for="vonseo_'.htmlspecialchars_uni($siteDetailRow[1]).'"><strong>'.htmlspecialchars_uni($siteDetailRow[0]).'</strong></label><br /><span class="vs-muted">'.htmlspecialchars_uni($siteDetailRow[3]).'</span>');
    if(preg_match('//u', (string)$siteDetailRow[2]) !== 1)
    {
        // Not representable in an HTML form; the save handler keeps it as stored.
        $field = '<span class="vs-subtle">The stored value is not valid UTF-8 text, so it cannot be edited here. '
            .'Correct it in MyBB\'s settings; saving this form keeps it unchanged.</span>';
    }
    elseif(!$canManageSiteSettings)
    {
        $field = '<span class="vs-code">'.VonSEO_Utils::h($siteDetailRow[2] !== '' ? $siteDetailRow[2] : 'Not set').'</span>';
    }
    elseif($siteDetailRow[1] === 'site_description')
    {
        $field = '<textarea class="text_input" id="vonseo_site_description" name="site_description" rows="3" maxlength="320"'.$fieldErrorAttributes.' style="width:98%">'.VonSEO_Utils::h($siteDetailRow[2]).'</textarea>';
    }
    else
    {
        $fieldLimit = $siteDetailRow[1] === 'site_name' ? ' maxlength="75"' : ($siteDetailRow[1] === 'homepage_name' ? ' maxlength="120"' : '');
        // The server also rejects URL changes without Settings permission;
        // readonly only explains it. The unchanged value is still submitted.
        $urlLocked = !$canChangeIdentityUrls && in_array($siteDetailRow[1], array('site_url', 'homepage_url'), true);
        $field = '<input class="text_input" id="vonseo_'.htmlspecialchars_uni($siteDetailRow[1]).'" name="'.htmlspecialchars_uni($siteDetailRow[1]).'" type="text" value="'.VonSEO_Utils::h($siteDetailRow[2]).'"'.$fieldLimit.$fieldErrorAttributes.($urlLocked ? ' readonly="readonly"' : '').' style="width:98%" />';
        if($urlLocked)
        {
            $field .= '<br /><span class="vs-subtle">Changing this URL requires MyBB\'s Settings permission.</span>';
        }
    }
    $siteDetails->construct_cell($field);
    $siteDetails->construct_row();
}
echo '<div class="vs-table-wrap vs-table-site-details">';
$siteDetails->output('Site Details: shared directly with MyBB');
echo '</div>';
if($canManageSiteSettings)
{
    echo '<div class="form_button_wrapper"><button class="button vs-primary" type="submit">Save Site Details</button></div></form>';
}
else
{
    echo '<div class="vs-form-note">Site Details are read-only for this administrator.</div>';
}

$attention = array();
$configuredImage = trim((string)VonSEO_Utils::setting('vonseo_default_image', ''));
if($configuredImage === '')
{
    echo '<div class="vs-notice"><strong>Social image: optional.</strong> No default image is configured, so pages without their own image share as text-only previews on Facebook, X, Discord and similar sites. That is valid; add a public image (about 1200 x 630 pixels) if you want a picture on every share.'
        .($gid > 0 ? ' <a href="index.php?module=config-settings&amp;action=change&amp;gid='.$gid.'#row_setting_vonseo_default_image">Set Default Social Image</a>' : '').'</div>';
}
elseif((new VonSEO_Url())->image($configuredImage) === '')
{
    $attention[] = 'Default Social Image is configured but invalid. Use a safe HTTP(S) or board-relative image URL in Advanced settings. No automatic overwrite or server image fetch is performed.';
}
if($schemaVersion !== VonSEO_State::SCHEMA_VERSION)
{
    $attention[] = 'Database upgrade is incomplete (schema '.$schemaVersion.' of '.VonSEO_State::SCHEMA_VERSION.'). Re-activate VonSEO once.';
}
if($indexNowEnabled && $indexNowWorkerStatus !== 'ready' && $lastIndexNowError !== '')
{
    $attention[] = $lastIndexNowError.' Queued URLs remain stored.';
}
if($indexNowFailedCount > 0)
{
    $attention[] = my_number_format($indexNowFailedCount).' IndexNow URL'.($indexNowFailedCount === 1 ? '' : 's')
        .' reached the retry limit and '.($indexNowFailedCount === 1 ? 'is' : 'are').' kept as Failed. Review the IndexNow Queue tab to retry or remove '
        .($indexNowFailedCount === 1 ? 'it' : 'them').'; failed URLs are removed after '.(int)VonSEO_IndexNow::DEAD_LETTER_DAYS.' days.';
}
if(!empty($attention))
{
    echo '<div class="vs-notice is-warning"><strong>Needs attention</strong><ul>';
    foreach($attention as $item)
    {
        echo '<li>'.htmlspecialchars_uni($item).'</li>';
    }
    echo '</ul></div>';
}
if($engineEnabled && !empty($mybb->settings['vonseo_robots_enabled']) && $boardPath !== '')
{
    echo '<div class="vs-notice"><strong>Host-root robots.txt: manual verification.</strong> '
        .'This board is installed in <code>'.htmlspecialchars_uni($boardPath).'</code>. Crawlers use the host-root <code>/robots.txt</code>, not <code>'.htmlspecialchars_uni($boardPath).'/robots.txt</code>. '
        .'This is a setup reminder, not a detected error: VonSEO has not requested that URL. If it already serves the correct rules and forum sitemap, keep your working configuration. '
        .'Otherwise follow README.md, Case B, and preserve any parent site robots owner.</div>';
}

// A real sitemap.xml / robots.txt file may be served instead of VonSEO's
// output, depending on the server's rewrite rules (VonSEO's own aliases in
// extras/ rewrite even when such a file exists). The ACP cannot see the
// rules, so it reports the file and asks for the URL to be checked.
// Filesystem check only; nothing is changed.
if($engineEnabled)
{
    $crawlerFiles = VonSEO_Robots::crawlerFiles(MYBB_ROOT, isset($_SERVER['DOCUMENT_ROOT']) ? (string)$_SERVER['DOCUMENT_ROOT'] : '', $boardPath);
    $boardOrigin = is_array($bburlParts) && !empty($bburlParts['scheme']) && !empty($bburlParts['host'])
        ? $bburlParts['scheme'].'://'.$bburlParts['host'].(!empty($bburlParts['port']) ? ':'.(int)$bburlParts['port'] : '') : '';
    $vonseoSitemapUrl = $bburl.'/misc.php?action=vonseo_sitemap';
    $crawlerWarnings = array();
    $crawlerInfo = array();
    foreach($crawlerFiles as $crawlerFile)
    {
        $publicUrl = ($crawlerFile['location'] === 'host' ? $boardOrigin : $bburl).'/'.$crawlerFile['file'];
        $where = 'A real '.$crawlerFile['file'].' file exists at '.$crawlerFile['path'].'.';
        if($crawlerFile['file'] === 'sitemap.xml')
        {
            $crawlerWarnings[] = $where.' Unless a server rule sends '.$publicUrl.' to VonSEO first (the sitemap alias from extras/ does), the web server serves this file there instead of VonSEO\'s sitemap. Open '.$publicUrl.': if it does not show the VonSEO sitemap index and this is an old or generated sitemap, back it up, then rename or remove it (add the sitemap alias from extras/ if the URL then returns 404). If it already shows the VonSEO sitemap index, the file is unused; remove it to clear this warning. You can also submit '.$vonseoSitemapUrl.' to search engines directly.';
            continue;
        }
        if(empty($crawlerFile['crawled']))
        {
            $crawlerInfo[] = $where.' Crawlers read robots.txt only at the host root, so this copy has no effect on them.';
            continue;
        }
        $parentOwned = $crawlerFile['location'] === 'host';
        $where .= $parentOwned
            ? ' It is most likely the site\'s robots.txt for '.$publicUrl.', so VonSEO\'s rules belong in it (open that URL to check which one crawlers get; the optional host-root rewrite from extras/ would serve VonSEO\'s instead).'
            : ' Unless a server rule sends '.$publicUrl.' to VonSEO first, the web server serves this file there instead of VonSEO\'s robots output; open that URL to check which one crawlers get.';
        $issues = $crawlerFile['issues'];
        $problems = array();
        if(in_array('unreadable', $issues, true))
        {
            $problems[] = 'VonSEO could not read it to check its rules.';
        }
        if(in_array('blocks_sitemap', $issues, true) || in_array('blocks_indexnow_key', $issues, true))
        {
            $problems[] = 'This file\'s User-agent: * rules block VonSEO\'s misc.php endpoints (the sitemap'.(in_array('blocks_indexnow_key', $issues, true) ? ' and the IndexNow key' : '').') for every crawler without its own User-agent group, typically through "Disallow: '.$boardPath.'/misc.php". Remove that rule or add "Allow: '.$boardPath.'/misc.php?action=vonseo_" to the same User-agent: * group.';
        }
        if(in_array('no_sitemap_line', $issues, true))
        {
            $problems[] = 'This file has no Sitemap line. Add "Sitemap: '.$vonseoSitemapUrl.'".';
        }
        if($problems)
        {
            $crawlerWarnings[] = $where.' '.implode(' ', $problems).($parentOwned
                ? ' Keep the parent site\'s other rules (README.md, Case B).'
                : ' Alternatively back it up and rename it so VonSEO serves robots.txt (copy any rules you still need into the VonSEO Robots Rules setting).');
        }
        else
        {
            $crawlerInfo[] = $where.' This file lists a Sitemap and does not block VonSEO\'s endpoints, so it can stay; keep its Sitemap line pointing to '.$vonseoSitemapUrl.' or your sitemap alias.';
        }
    }
    if($crawlerWarnings)
    {
        echo '<div class="vs-notice is-warning"><strong>Crawler files may override VonSEO</strong><ul>';
        foreach($crawlerWarnings as $item)
        {
            echo '<li>'.htmlspecialchars_uni($item).'</li>';
        }
        echo '</ul></div>';
    }
    if($crawlerInfo)
    {
        echo '<div class="vs-notice"><strong>Existing crawler files</strong><ul>';
        foreach($crawlerInfo as $item)
        {
            echo '<li>'.htmlspecialchars_uni($item).'</li>';
        }
        echo '</ul></div>';
    }
}

echo '<div class="vs-setup'.($keywordSettingEnabled && $serverHelp['apache'] && $keywordRuleCount < 6 ? ' is-warning' : '').'">';
echo '<div class="vs-setup-head"><h3>Keyword URLs for forums and threads</h3>';
echo '<span class="vs-status '.($keywordUrlsActive ? 'is-on' : ($keywordSettingEnabled ? 'is-warn' : 'is-neutral')).'">'
    .($keywordUrlsActive ? 'On' : ($keywordSettingEnabled ? 'Paused' : 'Off')).'</span></div>';
if($keywordSettingEnabled)
{
    if($serverHelp['apache'] && $keywordRuleCount < 6)
    {
        echo '<p>Check the Apache rules before sharing keyword links. Equivalent rules may be configured elsewhere.</p>';
    }
    else
    {
        echo '<p>Keyword links are enabled. Check one forum and thread link on your site.</p>';
    }
}
else
{
    echo '<p>Optional feature. Native MyBB links continue to work without it.</p>';
}
if($gid > 0)
{
    echo '<div class="vs-setup-actions"><a class="button" href="index.php?module=config-settings&amp;action=change&amp;gid='.$gid.'#row_setting_vonseo_keyword_urls">Change keyword URL setting</a></div>';
}
echo '<details class="vs-setup-help"><summary>Setup and rollback help</summary>';
echo '<p><strong>'.htmlspecialchars_uni($serverHelp['name']).':</strong> '.htmlspecialchars_uni($serverHelp['help']).'</p>';
if($serverHelp['apache'])
{
    echo '<p><strong>File check:</strong> '.$keywordRuleCount.'/6 keyword patterns found in the root .htaccess. Rules may also be configured by the host.</p>';
}
echo '<ol><li>Add the keyword rules for your server and installation path.</li>';
echo '<li>With this setting Off, a direct visit to a public <code>t-ID-topic</code> and <code>f-ID-forum</code> should temporarily redirect to a MyBB URL. Then turn it On and retest.</li>';
echo '<li>To roll back, turn the setting Off but keep the rules so shared keyword links continue to redirect.</li></ol>';
echo '<p>A file check cannot prove routing; test a direct visit on your server.</p></details>';
echo '</div>';

echo '<details class="vs-details"><summary>Technical details: module status, redirects and endpoints</summary>';
echo '<div class="vs-summary">';
echo '<div class="vs-summary-card"><strong>'.my_number_format($redirectCount).'</strong><span>Redirect rules</span></div>';
echo '<div class="vs-summary-card"><strong>'.my_number_format($notFoundCount).'</strong><span>Missing paths</span></div>';
echo '<div class="vs-summary-card"><strong>'.my_number_format($notFoundHits).'</strong><span>Total 404 hits</span></div>';
echo '<div class="vs-summary-card"><strong>'.my_number_format($indexNowQueueCount).'</strong><span>IndexNow queued</span></div>';
echo '</div>';

$modules = array(
    array('SEO engine', $engineEnabled, 'Canonical URLs, metadata, social tags and structured data.'),
    array('IndexNow', $engineEnabled && !empty($mybb->settings['vonseo_indexnow_enabled']), 'Queues public content and submits it through a background MyBB task.'),
    array('Redirect engine', $engineEnabled && !empty($mybb->settings['vonseo_redirects_enabled']), my_number_format($redirectCount).' rules configured.'),
    array('404 status guard', $engineEnabled && !empty($mybb->settings['vonseo_404_enabled']), 'Returns a 404 status for missing content.'),
    array('404 monitor', $engineEnabled && !empty($mybb->settings['vonseo_404_monitor']), 'Tracks missing paths and aggregate hit counts.'),
    array('XML sitemap', $engineEnabled && !empty($mybb->settings['vonseo_sitemap_enabled']), 'Lists public forums, threads, announcements, calendars and events'
        .(VonSEO_Sitemap::profilesIndexable() ? ', member profiles (members with posts)' : '')
        .(trim((string)VonSEO_Utils::setting('vonseo_sitemap_pages', '')) !== '' ? ' and your additional pages' : '').'.'),
    array('Robots output', $engineEnabled && !empty($mybb->settings['vonseo_robots_enabled']), 'Provides dynamic crawler directives.'),
    array('Keyword URLs', $keywordUrlsActive, $keywordUrlsActive
        ? 'Public forum/thread links use keyword paths. Verify direct visits on this server.'
        : 'MyBB native URLs remain canonical until this setting and VonSEO are enabled.')
);

$health = new Table;
$health->construct_header('Module', array('width' => 190));
$health->construct_header('Status', array('class' => 'align_center', 'width' => 130));
$health->construct_header('What it does');
foreach($modules as $module)
{
    $health->construct_cell('<strong>'.htmlspecialchars_uni($module[0]).'</strong>');
    $health->construct_cell('<span class="vs-status '.($module[1] ? 'is-on' : 'is-off').'">'.($module[1] ? 'Enabled' : 'Disabled').'</span>', array('class' => 'align_center'));
    $health->construct_cell(htmlspecialchars_uni($module[2]));
    $health->construct_row();
}
$additionalSitemapRaw = (string)VonSEO_Utils::setting('vonseo_sitemap_pages', '');
if(trim($additionalSitemapRaw) !== '')
{
    $additionalSitemap = VonSEO_Sitemap::additionalPages(new VonSEO_Url(), $additionalSitemapRaw);
    $ignoredPages = $additionalSitemap['ignored'];
    $health->construct_cell('<strong>Additional sitemap pages</strong>');
    $health->construct_cell('<span class="vs-status '.($ignoredPages ? 'is-warn' : 'is-on').'">'.my_number_format(count($additionalSitemap['urls'])).' listed</span>', array('class' => 'align_center'));
    $detail = 'Listed in the sitemap as type=pages. VonSEO does not fetch or check these pages.';
    if($ignoredPages)
    {
        $shown = array_slice($ignoredPages, 0, 5);
        $detail .= ' '.my_number_format(count($ignoredPages)).' line(s) ignored (not a valid URL on the board address, or past the 1000-page limit): '
            .implode(', ', array_map(function($line) {
                return '"'.(strlen($line) > 100 && preg_match('/^.{100}/us', $line, $cut) ? $cut[0].'...' : $line).'"';
            }, $shown)).(count($ignoredPages) > 5 ? ', ...' : '').'.';
    }
    $health->construct_cell(htmlspecialchars_uni($detail));
    $health->construct_row();
}
$socialImageValid = $configuredImage !== '' && (new VonSEO_Url())->image($configuredImage) !== '';
$health->construct_cell('<strong>Default social image</strong>');
$health->construct_cell('<span class="vs-status '.($socialImageValid ? 'is-on' : ($configuredImage === '' ? 'is-neutral' : 'is-warn')).'">'
    .($socialImageValid ? 'Configured' : ($configuredImage === '' ? 'Not set' : 'Invalid')).'</span>', array('class' => 'align_center'));
$health->construct_cell($socialImageValid
    ? 'Used for og:image and twitter:image when a page has no image of its own. VonSEO does not fetch or check the image.'
    : ($configuredImage === ''
        ? 'Optional. Pages without their own image share as text-only previews.'
        : 'Ignored: use a safe HTTP(S) or board-relative image URL.'));
$health->construct_row();
$health->construct_cell('<strong>MyBB URL format</strong>');
$health->construct_cell('<span class="vs-status '.($mybbSeoUrls ? 'is-on' : '').'">'.($mybbSeoUrls ? 'Friendly' : 'PHP / query').'</span>', array('class' => 'align_center'));
$health->construct_cell($mybbSeoUrls
    ? 'MyBB is generating ID-based friendly links. Server rewrite rules must also resolve those links.'
    : 'MyBB is generating PHP and query URLs. VonSEO follows the same URL format.');
$health->construct_row();
$health->construct_cell('<strong>Server routing</strong>');
$health->construct_cell(htmlspecialchars_uni($serverHelp['name']), array('class' => 'align_center'));
$health->construct_cell(htmlspecialchars_uni($serverHelp['help']));
$health->construct_row();
$health->construct_cell('<strong>Custom-path router (optional)</strong>');
$health->construct_cell('<span class="vs-status '.($htaccessState ? 'is-on' : 'is-neutral').'">'.($htaccessState ? 'File detected' : 'Verify route').'</span>', array('class' => 'align_center'));
$health->construct_cell(htmlspecialchars_uni($serverHelp['apache'] ? $htaccessNote : 'Server configuration is not readable from the ACP. Test a direct custom path after adding the optional fallback.'));
$health->construct_row();
$health->construct_cell('<strong>Host-root robots.txt</strong>');
$health->construct_cell('<span class="vs-status is-neutral">Manual check</span>', array('class' => 'align_center'));
$health->construct_cell($boardPath === ''
    ? 'Not HTTP-tested. The optional MyBB-root rewrite can serve /robots.txt; verify its actual response and content.'
    : 'Not HTTP-tested. Configure /robots.txt at the web-document root or merge with its existing owner, then verify the actual response. A working setup does not need replacing.');
$health->construct_row();
$health->construct_cell('<strong>Database schema</strong>');
$health->construct_cell('<span class="vs-status '.($schemaVersion === VonSEO_State::SCHEMA_VERSION ? 'is-on' : 'is-warn').'">'.$schemaVersion.' / '.VonSEO_State::SCHEMA_VERSION.'</span>', array('class' => 'align_center'));
$health->construct_cell($schemaVersion === VonSEO_State::SCHEMA_VERSION
    ? 'All VonSEO database migrations are installed.'
    : 'Re-activate VonSEO to retry the idempotent database upgrade.');
$health->construct_row();
$health->construct_cell('<strong>IndexNow queue</strong>');
$health->construct_cell('<span class="vs-status '.$indexNowStatusClass.'">'.htmlspecialchars_uni($indexNowStatusLabel).'</span>', array('class' => 'align_center'));
$indexNowDetail = my_number_format($indexNowQueueCount).' waiting'
    .($indexNowFailedCount > 0 ? ', '.my_number_format($indexNowFailedCount).' failed' : '').'. ';
if($lastIndexNowSuccess > 0)
{
    $indexNowDetail .= 'Last success: '.my_date('relative', $lastIndexNowSuccess).'. ';
}
else
{
    $indexNowDetail .= 'No successful background submission recorded. ';
}
if($lastIndexNowError !== '')
{
    $indexNowDetail .= htmlspecialchars_uni($lastIndexNowError).($lastIndexNowHttp > 0 ? ' HTTP '.$lastIndexNowHttp.'.' : '');
}
if($indexNowWorkerStatus === 'config_error')
{
    $indexNowDetail .= ' Worker delivery is paused until configuration is fixed; the queue is retained.';
}
$indexNowDetail .= ' <a href="index.php?module=config-vonseo&amp;action=indexnow">Review queue</a>';
$health->construct_cell($indexNowDetail);
$health->construct_row();

echo '<div class="vs-table-wrap vs-table-health">';
$health->output('Module status');
echo '</div>';

$endpoints = array(
    array('Canonical base', $bburl, 'Opens the forum homepage'),
    array('XML sitemap', $bburl.'/misc.php?action=vonseo_sitemap', 'Opens raw XML'),
    array('Robots output', $bburl.'/misc.php?action=vonseo_robots', 'Opens plain text'),
    array('IndexNow key', $bburl.'/misc.php?action=vonseo_indexnow_key', 'Opens the public verification key as plain text'),
    array('Custom 404 page', $bburl.'/misc.php?action=vonseo_404', 'Opens a deliberate 404 test page')
);
$endpointTable = new Table;
$endpointTable->construct_header('Endpoint', array('width' => 190));
$endpointTable->construct_header('URL');
$endpointTable->construct_header('Action', array('class' => 'align_center', 'width' => 100));
foreach($endpoints as $endpoint)
{
    $safeUrl = htmlspecialchars_uni($endpoint[1]);
    $endpointTable->construct_cell('<strong>'.htmlspecialchars_uni($endpoint[0]).'</strong>');
    $endpointTable->construct_cell('<span class="vs-endpoint">'.$safeUrl.'</span>');
    $endpointTable->construct_cell('<a class="vs-button-link" href="'.$safeUrl.'" target="_blank" rel="noopener noreferrer" title="'.htmlspecialchars_uni($endpoint[2]).'">Open</a>', array('class' => 'align_center'));
    $endpointTable->construct_row();
}
echo '<div class="vs-table-wrap vs-table-endpoints">';
$endpointTable->output('Public endpoints');
echo '</div>';
echo '</details>';
echo '</div>';

$page->output_footer();
