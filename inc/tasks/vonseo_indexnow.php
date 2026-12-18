<?php
/**
 * MyBB scheduled task for VonSEO background work: 404 log retention and the
 * non-blocking IndexNow queue. Neither runs on a visitor request.
 */

if(!defined('IN_MYBB'))
{
    die('Direct initialization of this file is not allowed.');
}

/**
 * @param array $task
 * @return void
 */
function task_vonseo_indexnow($task)
{
    global $mybb, $cache;

    $pluginCache = is_object($cache) && method_exists($cache, 'read') ? $cache->read('plugins') : false;
    $active = is_array($pluginCache) && !empty($pluginCache['active']) &&
        (isset($pluginCache['active']['vonseo']) || in_array('vonseo', $pluginCache['active'], true));
    if(!$active)
    {
        return;
    }

    require_once MYBB_ROOT.'inc/plugins/vonseo/Utils.php';
    require_once MYBB_ROOT.'inc/plugins/vonseo/State.php';

    // Retention is data housekeeping, so it does not depend on IndexNow or
    // on the 404 monitor still recording new paths.
    if(!empty($mybb->settings['vonseo_404_retention_days']))
    {
        require_once MYBB_ROOT.'inc/plugins/vonseo/Errors.php';
        $removed = VonSEO_Errors::applyRetention($mybb->settings['vonseo_404_retention_days']);
        if($removed && function_exists('add_task_log'))
        {
            add_task_log($task, 'Removed '.$removed.' 404 log entr'.($removed === 1 ? 'y' : 'ies').' not seen for '
                .VonSEO_Errors::retentionDays($mybb->settings['vonseo_404_retention_days']).' day(s).');
        }
    }

    require_once MYBB_ROOT.'inc/plugins/vonseo/Url.php';
    require_once MYBB_ROOT.'inc/plugins/vonseo/IndexNow.php';

    // Failed (dead-letter) URLs are kept for review, then removed. Like 404
    // retention this is housekeeping, so it also runs while IndexNow is off.
    $prunedDead = (new VonSEO_IndexNow())->pruneDeadLetters();
    if($prunedDead > 0 && function_exists('add_task_log'))
    {
        add_task_log($task, 'Removed '.$prunedDead.' failed IndexNow URL(s) kept for more than '
            .VonSEO_IndexNow::DEAD_LETTER_DAYS.' days.');
    }

    if(empty($mybb->settings['vonseo_enabled']) || empty($mybb->settings['vonseo_indexnow_enabled']))
    {
        return;
    }

    require_once MYBB_ROOT.'inc/plugins/vonseo/Overrides.php';

    $result = (new VonSEO_IndexNow())->processQueue(25);
    if($result['processed'] > 0 && function_exists('add_task_log'))
    {
        $message = $result['processed'].' queued item(s) processed; '.$result['remaining'].' remaining.';
        if(!empty($result['dropped']))
        {
            $message .= ' '.$result['dropped'].' stale or exhausted item(s) dropped.';
        }
        if(!empty($result['failed']))
        {
            $message .= ' '.$result['failed'].' item(s) reached the retry limit and are kept as Failed in the IndexNow Queue.';
        }
        if(!$result['success'])
        {
            if(isset($result['status']) && $result['status'] === 'config_error')
            {
                $message .= ' Delivery paused by a configuration error; the queue was retained.';
            }
            elseif(isset($result['status']) && $result['status'] === 'rate_limited')
            {
                $message .= ' The remote service rate limited delivery; the queue was retained for the longer retry window.';
            }
            else
            {
                $message .= ' The remote batch failed and was scheduled for retry.';
            }
        }
        add_task_log($task, $message);
    }
}
