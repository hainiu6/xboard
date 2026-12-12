<?php

namespace App\Services;

use RuntimeException;

class AdminFrontendService
{
    /** Build a versioned entry without changing the upstream admin Git submodule. */
    public function entry(string $entry): string
    {
        $sourcePath = public_path('assets/admin/' . $entry);
        $patchPath = resource_path('ui/admin-notice-bridge.json');
        $dedicatedNodePatch = resource_path('ui/admin-dedicated-node-bridge.json');
        $fieldPath = public_path('assets/126/admin-notice.js');
        $supplementPath = public_path('assets/126/admin-supplement.js');
        $mailboxPath = public_path('assets/126/admin-mailbox.js');
        if (!is_file($mailboxPath) || !is_file($sourcePath) || !is_file($patchPath) || !is_file($fieldPath) || !is_file($supplementPath) || !is_file($dedicatedNodePatch)) {
            throw new RuntimeException('后台前端文件不完整，请重新更新代码。');
        }
        $key = substr(hash('sha256', hash_file('sha256', $sourcePath)
            . hash_file('sha256', $patchPath) . hash_file('sha256', $fieldPath)
            . hash_file('sha256', $supplementPath) . hash_file('sha256', $mailboxPath)
            . hash_file('sha256', $dedicatedNodePatch)
            . hash_file('sha256', __FILE__)), 0, 20);
        $url = '/theme/126-admin/admin-app.' . $key . '.js';
        $target = public_path(ltrim($url, '/'));
        if (is_file($target)) {
            return $url;
        }

        $source = file_get_contents($sourcePath);
        $loginStorage = 'Mf.set(Af,e,259200)';
        if (substr_count($source, $loginStorage) !== 1) {
            throw new RuntimeException('后台前端已变化，无法定位管理员登录有效期。');
        }
        // The admin login stores the token with a lifetime in seconds.
        $source = str_replace($loginStorage, 'Mf.set(Af,e,31536000)', $source);
        $patch = json_decode(file_get_contents($patchPath), true, 512, JSON_THROW_ON_ERROR);
        $start = strpos($source, $patch['start']);
        $end = $start === false ? false : strpos($source, $patch['end'], $start);
        if ($start === false || $end === false) {
            throw new RuntimeException('后台前端已变化，无法定位公告表单，请检查前端桥接。');
        }
        $form = substr($source, $start, $end - $start);
        foreach ($patch['replacements'] as [$old, $new]) {
            if (substr_count($form, $old) !== 1) {
                throw new RuntimeException('后台公告表单已变化，请检查前端桥接。');
            }
            $form = str_replace($old, $new, $form);
        }
        $source = substr($source, 0, $start) . $form . substr($source, $end);
        $orderToolbar = 'children:[Q.jsx(f6t,{refetch:t}),Q.jsx(u8e,{placeholder:n("search.placeholder")';
        if (substr_count($source, $orderToolbar) !== 1) {
            throw new RuntimeException('后台前端已变化，无法定位订单工具栏。');
        }
        $source = str_replace($orderToolbar, str_replace('children:[', 'children:[Q.jsx(SupplementOrderButton,{react:H,submit:e=>RL(jD+"/order/supplement",e),list:()=>IL(jD+"/order/supplement")}),', $orderToolbar), $source);
        $supplementVersion = substr(hash_file('sha256', $supplementPath), 0, 12);
        $source = 'import{SupplementOrderButton}from"/assets/126/admin-supplement.js?v=' . $supplementVersion . '";' . $source;
        $userToolbar = 'children:[Q.jsx(u8t,{refetch:t}),Q.jsx(u8e,{placeholder:i("filter.email_search")';
        if (substr_count($source, $userToolbar) !== 1) {
            throw new RuntimeException('后台前端已变化，无法定位用户工具栏。');
        }
        $mailboxButton = 'Q.jsx(MailboxInbox,{react:H,get:e=>IL(sT+"/mailbox"+e),post:(e,n)=>RL(sT+"/mailbox"+e,n)}),'
            . 'Q.jsx(MailboxComposer,{react:H,selectedEmail:a===1?o.rows[0].original.email:"",submit:e=>RL(sT+"/mailbox/send",e)}),';
        $source = str_replace($userToolbar, str_replace('children:[', 'children:[' . $mailboxButton, $userToolbar), $source);
        $ticketToolbar = '},[e]),Q.jsxs(Q.Fragment,{children:[Q.jsx(Lf,{size:"icon",variant:"ghost",className:"rounded-full"';
        $ticketActions = 'xT=e=>RL(vT+"/ticket/reply",e),wT=e=>RL(vT+"/ticket/close",{id:e})';
        if (substr_count($source, $ticketToolbar) !== 1 || substr_count($source, $ticketActions) !== 1) {
            throw new RuntimeException('后台前端已变化，无法定位工单工具栏或操作。');
        }
        $ticketLink = 'Q.jsx(TicketPendingLink,{react:H,Link:jg,icon:Q.jsx(wf,{size:17}),load:loadPendingTickets126}),';
        $source = str_replace($ticketToolbar, str_replace('children:[', 'children:[' . $ticketLink, $ticketToolbar), $source);
        $source = 'const loadPendingTickets126=()=>IL(vT+"/ticket/pendingCount");' . $source;
        $source = str_replace($ticketActions,
            'xT=e=>RL(vT+"/ticket/reply",e).then(refreshPendingTickets),wT=e=>RL(vT+"/ticket/close",{id:e}).then(refreshPendingTickets)', $source);
        $mailboxVersion = substr(hash_file('sha256', $mailboxPath), 0, 12);
        $source = 'import{MailboxComposer,MailboxInbox,TicketPendingLink,refreshPendingTickets}from"/assets/126/admin-mailbox.js?v=' . $mailboxVersion . '";' . $source;
        // Moving the entry must not move its original worker/lazy-asset base URL.
        $originalUrl = json_encode('/assets/admin/' . $entry, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $source = str_replace('import.meta.url', 'new URL(' . $originalUrl . ',window.location.origin).href', $source);
        $fieldVersion = substr(hash_file('sha256', $fieldPath), 0, 12);
        $source = 'import{noticePageField as renderNoticePages}from"/assets/126/admin-notice.js?v=' . $fieldVersion . '";' . $source;
        foreach (json_decode(file_get_contents($dedicatedNodePatch), true, 512, JSON_THROW_ON_ERROR) as [$old, $new]) {
            if (substr_count($source, $old) !== 1) {
                throw new RuntimeException('后台节点管理已变化，请检查定制节点前端桥接。');
            }
            $source = str_replace($old, $new, $source);
        }

        $directory = dirname($target);
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('无法创建后台前端目录。');
        }
        $temporary = tempnam($directory, '.admin-');
        try {
            if ($temporary === false || file_put_contents($temporary, $source, LOCK_EX) === false) {
                throw new RuntimeException('无法写入后台前端文件。');
            }
            chmod($temporary, 0644);
            if (!rename($temporary, $target)) {
                throw new RuntimeException('无法发布后台前端文件。');
            }
        } finally {
            if ($temporary !== false && is_file($temporary)) {
                unlink($temporary);
            }
        }
        return $url;
    }
}
