<?php
/** Enquiry inbox, lead detail with activity timeline, and the Leads & Conversions report. */

/** status => [label, badge tone, description] — order is the sales pipeline order. */
const LEAD_STATUSES = [
    'new' => ['New', 'primary', 'Just received, not handled yet'],
    'contacted' => ['Contacted', 'warn', 'We reached out and are waiting for a reply'],
    'interested' => ['Interested', 'info', 'Genuine requirement, worth pursuing'],
    'quoted' => ['Quotation sent', 'violet', 'Price or offer shared with the customer'],
    'converted' => ['Converted', 'success', 'Order received'],
    'not_interested' => ['Not interested', 'muted', 'Closed with no business'],
    'spam' => ['Spam', 'danger', 'Junk, fake or irrelevant enquiry'],
];
/** Pipeline stage rank used by the funnel (closed statuses have no rank). */
const LEAD_STAGE = ['new' => 0, 'contacted' => 1, 'interested' => 2, 'quoted' => 3, 'converted' => 4];
const LEAD_OPEN = ['new', 'contacted', 'interested', 'quoted'];
const LEAD_LOST_REASONS = ['Price too high', 'Went with a competitor', 'Specification mismatch', 'Delivery timeline', 'No response from customer', 'Project cancelled or on hold', 'Other'];
const LEAD_CURRENCIES = ['INR', 'USD', 'EUR', 'GBP', 'AED', 'SAR'];
/** Colour of the inline status dropdown per status (full class strings so Tailwind keeps them). */
const LEAD_SELECT_TONE = [
    'new' => 'border-primary/30 bg-primary/10 text-primary',
    'contacted' => 'border-highlight/40 bg-highlight/15 text-highlight-foreground',
    'interested' => 'border-sky-500/30 bg-sky-500/10 text-sky-700',
    'quoted' => 'border-violet-500/30 bg-violet-500/10 text-violet-700',
    'converted' => 'border-success/30 bg-success/10 text-success',
    'not_interested' => 'border-border bg-muted text-muted-foreground',
    'spam' => 'border-destructive/30 bg-destructive/10 text-destructive',
];

/**
 * Adds the lead-management columns and the lead_activity table on databases created before them
 * (same as database/migrations/2026-12-03-lead-pipeline.sql). Safe to call on every admin request.
 */
function leads_ensure_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        $cols = db_columns('leads');
        $add = [];
        foreach (['viewed_at' => 'DATETIME NULL', 'status_changed_at' => 'DATETIME NULL', 'follow_up_at' => 'DATE NULL', 'deal_value' => 'DECIMAL(14,2) NULL', 'deal_currency' => 'CHAR(3) NULL', 'lost_reason' => 'VARCHAR(255) NULL'] as $c => $def) {
            if ($cols && !isset($cols[$c])) {
                $add[] = "ADD COLUMN $c $def";
            }
        }
        if ($add) {
            db()->exec('ALTER TABLE leads ' . implode(', ', $add));
            db()->exec("UPDATE leads SET status = 'converted' WHERE status = 'won'");
            db()->exec("UPDATE leads SET status = 'not_interested' WHERE status = 'lost'");
            db()->exec("UPDATE leads SET viewed_at = created_at WHERE status <> 'new'");
            try {
                db()->exec('ALTER TABLE leads ADD INDEX idx_leads_status (status)');
            } catch (Throwable $e) {
                // index already there
            }
            db_columns('leads', true);
        }
        if (!db_columns('lead_activity')) {
            db()->exec('CREATE TABLE IF NOT EXISTS lead_activity (
                id CHAR(36) NOT NULL PRIMARY KEY,
                lead_id CHAR(36) NOT NULL,
                kind VARCHAR(20) NOT NULL,
                status_from VARCHAR(30) NULL,
                status_to VARCHAR(30) NULL,
                note TEXT NULL,
                author VARCHAR(255) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_lead_activity_lead (lead_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
            db_columns('lead_activity', true);
        }
    } catch (Throwable $e) {
        error_log('Lead pipeline schema update failed: ' . $e->getMessage());
    }
}

function lead_label(string $status): string
{
    return LEAD_STATUSES[$status][0] ?? ucfirst(str_replace('_', ' ', $status));
}

/** Coloured status pill for an enquiry. */
function lead_badge(string $status): string
{
    return a_badge(lead_label($status), LEAD_STATUSES[$status][1] ?? 'muted');
}

/** Auto-submitting status dropdown for list rows. */
function lead_status_select(array $l, string $back): string
{
    $opts = '';
    foreach (LEAD_STATUSES as $k => [$label]) {
        $opts .= '<option value="' . $k . '"' . ($k === $l['status'] ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return '<form method="post" action="' . url('/admin/enquiries') . '">' . f_csrf() . '<input type="hidden" name="id" value="' . e($l['id']) . '"><input type="hidden" name="back" value="' . e($back) . '">'
        . '<select name="status" onchange="this.form.submit()" aria-label="Status" class="cursor-pointer rounded-full border py-1.5 pl-3 pr-7 text-xs font-bold ' . (LEAD_SELECT_TONE[$l['status']] ?? LEAD_SELECT_TONE['not_interested']) . '">' . $opts . '</select></form>';
}

function lead_avatar(array $l, string $size = 'size-9'): string
{
    return '<span class="inline-flex ' . $size . ' shrink-0 items-center justify-center rounded-full bg-primary/10 font-display text-sm font-bold text-primary">' . e(strtoupper(mb_substr($l['name'] ?: '?', 0, 1))) . '</span>';
}

/** Record a timeline entry for a lead. */
function lead_log(string $leadId, string $kind, ?string $note = null, ?string $from = null, ?string $to = null): void
{
    dbu('POST', 'lead_activity', ['lead_id' => $leadId, 'kind' => $kind, 'note' => $note, 'status_from' => $from, 'status_to' => $to, 'author' => admin_auth()['email'] ?? null]);
}

/** Apply changes to a lead and log them on its timeline. Returns false when nothing could be saved. */
function lead_apply(array $lead, array $patch, string $note = ''): bool
{
    $id = $lead['id'];
    $changed = array_filter($patch, fn($v, $k) => (string) ($lead[$k] ?? '') !== (string) ($v ?? ''), ARRAY_FILTER_USE_BOTH);
    if (isset($changed['deal_value']) && $lead['deal_value'] !== null && $patch['deal_value'] !== null && (float) $lead['deal_value'] === (float) $patch['deal_value']) {
        unset($changed['deal_value']);
    }
    if (!$changed && $note === '') {
        return true;
    }
    if ($changed) {
        if (isset($changed['status'])) {
            $changed['status_changed_at'] = gmdate('c');
        }
        if (empty($lead['viewed_at'])) {
            $changed['viewed_at'] = gmdate('c');
        }
        [$st, $d] = dbu('PATCH', 'leads?id=eq.' . $id, $changed);
        if ($st >= 300 || $d === []) {
            return false;
        }
        if (isset($changed['status'])) {
            lead_log($id, 'status', null, $lead['status'], $changed['status']);
        }
        if (array_key_exists('follow_up_at', $changed)) {
            lead_log($id, 'followup', $changed['follow_up_at'] ? 'Follow-up set for ' . date('j M Y', strtotime($changed['follow_up_at'])) : 'Follow-up date cleared');
        }
        if (isset($changed['deal_value'])) {
            lead_log($id, 'value', 'Value set to ' . ($patch['deal_currency'] ?? 'INR') . ' ' . number_format((float) $changed['deal_value'], 2));
        }
        if (!empty($changed['lost_reason'])) {
            lead_log($id, 'reason', 'Reason: ' . $changed['lost_reason']);
        }
    }
    if ($note !== '') {
        lead_log($id, 'note', $note);
    }
    return is_admin_user();
}

function lead_fetch(string $id): ?array
{
    return preg_match('/^[0-9a-f-]{36}$/', $id) ? (dbu_get('leads?select=*&id=eq.' . $id)[0] ?? null) : null;
}

/** Where a lead came from, in plain words. */
function lead_source(array $l): string
{
    if (!empty($l['utm_source'])) {
        return ucfirst(strtolower($l['utm_source'])) . (!empty($l['utm_medium']) ? ' (' . strtolower($l['utm_medium']) . ')' : '');
    }
    $host = strtolower((string) parse_url((string) ($l['referrer'] ?? ''), PHP_URL_HOST));
    $own = strtolower((string) parse_url(site()['url'], PHP_URL_HOST));
    if ($host === '' || $host === $own || str_ends_with($host, '.' . $own) || in_array($host, ['127.0.0.1', 'localhost'], true)) {
        return 'Direct / website';
    }
    foreach (['google' => 'Google', 'bing' => 'Bing', 'yahoo' => 'Yahoo', 'duckduckgo' => 'DuckDuckGo', 'linkedin' => 'LinkedIn', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'indiamart' => 'IndiaMART', 'tradeindia' => 'TradeIndia', 'chatgpt' => 'ChatGPT', 'youtube' => 'YouTube'] as $k => $name) {
        if (str_contains($host, $k)) {
            return $name;
        }
    }
    return preg_replace('/^www\./', '', $host);
}

function lead_money(array $totals): string
{
    if (!$totals) {
        return '—';
    }
    $out = [];
    foreach ($totals as $cur => $v) {
        $out[] = ($cur === 'INR' ? '₹' : $cur . ' ') . number_format($v, fmod($v, 1.0) == 0.0 ? 0 : 2);
    }
    return implode(' · ', $out);
}

/** Stream rows as a CSV download. */
function lead_csv(array $rows, string $name): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $cols = ['created_at' => 'Received', 'name' => 'Name', 'company' => 'Company', 'phone' => 'Phone', 'email' => 'Email', 'product_interest' => 'Requirement', 'message' => 'Message', 'status' => 'Status',
        'follow_up_at' => 'Follow-up', 'deal_value' => 'Value', 'deal_currency' => 'Currency', 'lost_reason' => 'Reason', 'source_page' => 'Source page', 'referrer' => 'Referrer', 'utm_source' => 'UTM source', 'utm_medium' => 'UTM medium', 'utm_campaign' => 'UTM campaign'];
    fputcsv($out, array_values($cols), ',', '"', '');
    foreach ($rows as $r) {
        $line = [];
        foreach (array_keys($cols) as $k) {
            $v = (string) ($r[$k] ?? '');
            $v = $k === 'status' ? lead_label($v) : ($k === 'created_at' ? fmt_dt($v) : $v);
            $line[] = preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v; // keep spreadsheet formulas from running
        }
        fputcsv($out, $line, ',', '"', '');
    }
    fclose($out);
    exit;
}

/** GET /admin/lead-poll — live count of new enquiries for the sidebar badge. */
function admin_lead_poll(): void
{
    json_out(['new' => db_count('leads', 'status=eq.new')]);
}

/* ======================================================================== */
/*  Enquiries inbox                                                          */
/* ======================================================================== */

function admin_page_enquiries(): void
{
    $base = '/admin/enquiries';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        $back = post('back');
        $back = str_starts_with($back, '/admin/enquiries') || str_starts_with($back, '/admin/leads') ? $back : $base;
        $action = post('action');
        if ($action === 'bulk') {
            $ids = array_values(array_filter((array) ($_POST['ids'] ?? []), fn($i) => is_string($i) && preg_match('/^[0-9a-f-]{36}$/', $i)));
            $to = post('bulk_status');
            if (!$ids) {
                flash('Select at least one enquiry first.', 'err');
            } elseif ($to === 'delete') {
                foreach ($ids as $i) {
                    dbu('DELETE', 'lead_activity?lead_id=eq.' . $i);
                    dbu('DELETE', 'leads?id=eq.' . $i);
                }
                is_admin_user() ? flash(count($ids) . ' enquir' . (count($ids) === 1 ? 'y' : 'ies') . ' deleted.') : flash('Your account cannot make changes.', 'err');
            } elseif (isset(LEAD_STATUSES[$to])) {
                $n = 0;
                foreach ($ids as $i) {
                    $l = lead_fetch($i);
                    $n += $l && lead_apply($l, ['status' => $to]) ? 1 : 0;
                }
                $n ? flash($n . ' marked as ' . lead_label($to) . '.') : flash('Your account cannot make changes.', 'err');
            } else {
                flash('Choose what to do with the selected enquiries.', 'err');
            }
            redirect($back, 303);
        }
        $l = lead_fetch(post('id'));
        if (!$l) {
            flash('Enquiry not found.', 'err');
            redirect($base, 303);
        }
        if ($action === 'delete') {
            dbu('DELETE', 'lead_activity?lead_id=eq.' . $l['id']);
            [$st, $d] = dbu('DELETE', 'leads?id=eq.' . $l['id']);
            write_result($st, $d === [] ? [['ok' => 1]] : $d, 'Enquiry deleted.');
            redirect(str_contains($back, 'view=') ? $base : $back, 303);
        }
        if ($action === 'update') {
            $status = post('status');
            $fu = post('follow_up_at');
            $val = str_replace([',', ' '], '', post('deal_value'));
            $cur = post('deal_currency');
            $patch = [
                'status' => isset(LEAD_STATUSES[$status]) ? $status : $l['status'],
                'follow_up_at' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $fu) ? $fu : null,
                'deal_value' => is_numeric($val) && (float) $val >= 0 ? number_format((float) $val, 2, '.', '') : null,
                'deal_currency' => in_array($cur, LEAD_CURRENCIES, true) ? $cur : null,
                'lost_reason' => $status === 'not_interested' && in_array(post('lost_reason'), LEAD_LOST_REASONS, true) ? post('lost_reason') : $l['lost_reason'],
            ];
            if ($patch['deal_value'] === null) {
                $patch['deal_currency'] = $l['deal_currency'];
            }
            if ($val !== '' && !is_numeric($val)) {
                flash('Enter the value as a number, e.g. 125000.', 'err');
            } else {
                lead_apply($l, $patch, mb_substr(trim(post('note')), 0, 5000)) ? flash('Lead updated.') : flash('Your account cannot make changes.', 'err');
            }
            redirect($back, 303);
        }
        if ($action === 'note') {
            $note = mb_substr(trim(post('note')), 0, 5000);
            if ($note === '') {
                flash('Write a note first.', 'err');
            } else {
                lead_apply($l, [], $note) ? flash('Note added.') : flash('Your account cannot make changes.', 'err');
            }
            redirect($back, 303);
        }
        if (isset(LEAD_STATUSES[post('status')])) {
            lead_apply($l, ['status' => post('status')]) ? flash('Marked as ' . lead_label(post('status')) . '.') : flash('Your account cannot make changes.', 'err');
        }
        redirect($back, 303);
    }

    if (isset($_GET['view'])) {
        $l = lead_fetch((string) $_GET['view']);
        if (!$l) {
            flash('Enquiry not found.', 'err');
            redirect($base, 303);
        }
        admin_page_enquiry_detail($l);
    }

    $statusFilter = isset(LEAD_STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '';
    $q = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
    $all = dbu_get('leads?select=*&order=created_at.desc&limit=5000');
    $rows = array_values(array_filter($all, fn($l) => ($statusFilter === '' ? $l['status'] !== 'spam' : $l['status'] === $statusFilter)
        && ($q === '' || str_contains(mb_strtolower(implode(' ', [$l['name'], $l['email'], $l['phone'], $l['company'], $l['product_interest'], $l['message']])), $q))));
    if (($_GET['export'] ?? '') === 'csv') {
        lead_csv($rows, 'enquiries');
    }
    $count = array_count_values(array_column($all, 'status'));
    $link = fn($s) => url($base . ($s ? '?status=' . $s : ''));
    $tabs = [['All', $link(''), $statusFilter === '', count($all) - ($count['spam'] ?? 0)]];
    foreach (LEAD_STATUSES as $k => [$label]) {
        $tabs[] = [$label, $link($k), $statusFilter === $k, $count[$k] ?? 0];
    }
    $self = $base . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
    $today = date('Y-m-d');

    $tr = '';
    foreach (array_slice($rows, 0, 500) as $l) {
        $unread = empty($l['viewed_at']) && $l['status'] === 'new';
        $phone = preg_replace('/[^+0-9]/', '', (string) $l['phone']);
        $fu = (string) ($l['follow_up_at'] ?? '');
        $fuCell = $fu === '' ? '<span class="text-muted-foreground/60">—</span>'
            : '<span class="inline-flex items-center gap-1.5 whitespace-nowrap text-xs font-semibold ' . ($fu < $today && in_array($l['status'], LEAD_OPEN, true) ? 'text-destructive' : ($fu === $today ? 'text-highlight-foreground' : 'text-muted-foreground')) . '">' . icon('calendar', 'size-3.5') . e(date('j M', strtotime($fu))) . '</span>';
        $tr .= '<tr class="align-middle' . ($unread ? ' bg-primary/[0.04]' : '') . '">'
            . '<td class="w-10"><input type="checkbox" name="ids[]" value="' . e($l['id']) . '" form="bulk" data-bulk-item aria-label="Select ' . e($l['name']) . '" class="size-4 rounded border-input"></td>'
            . '<td><a href="' . url($base . '?view=' . $l['id']) . '" class="flex items-center gap-3">' . lead_avatar($l)
            . '<span class="min-w-0"><span class="flex items-center gap-2 whitespace-nowrap ' . ($unread ? 'font-bold' : 'font-semibold') . ' hover:text-primary">' . e($l['name']) . ($unread ? '<span class="rounded-full bg-primary px-1.5 py-px text-[10px] font-bold uppercase tracking-wider text-primary-foreground">New</span>' : '') . '</span><span class="block truncate text-xs text-muted-foreground">' . e($l['company'] ?: '—') . '</span></span></a></td>'
            . '<td><p class="whitespace-nowrap">' . e($l['phone']) . '</p><p class="text-xs text-muted-foreground">' . e($l['email']) . '</p></td>'
            . '<td class="max-w-xs"><p class="font-medium">' . e($l['product_interest'] ?: 'General') . '</p><p class="line-clamp-1 text-xs text-muted-foreground">' . e($l['message']) . '</p></td>'
            . '<td class="whitespace-nowrap text-xs text-muted-foreground">' . e(fmt_dt($l['created_at'])) . '<br>' . e(lead_source($l)) . '</td>'
            . '<td>' . lead_status_select($l, $self) . '</td>'
            . '<td>' . $fuCell . '</td>'
            . '<td>' . a_actions(
                a_icon_link(url($base . '?view=' . $l['id']), 'eye', 'Open'),
                $phone ? a_icon_link('tel:' . $phone, 'phone', 'Call') : '',
                $l['email'] ? a_icon_link('mailto:' . $l['email'], 'mail', 'Email') : '',
                a_icon_form(['id' => $l['id'], 'action' => 'delete', 'back' => $self], 'trash', 'Delete', 'danger', 'Delete this enquiry permanently?')
            ) . '</td></tr>';
    }
    $bulkOpts = '<option value="">Bulk action…</option>';
    foreach (LEAD_STATUSES as $k => [$label]) {
        $bulkOpts .= '<option value="' . $k . '">Mark as ' . e($label) . '</option>';
    }
    $bulkOpts .= '<option value="delete">Delete permanently</option>';
    $bulk = '<form id="bulk" method="post" data-bulk-form class="flex flex-wrap items-center gap-2">' . f_csrf() . '<input type="hidden" name="action" value="bulk"><input type="hidden" name="back" value="' . e($self) . '">'
        . '<label class="inline-flex items-center gap-2 rounded-xl border border-border bg-card px-3 py-2 text-sm font-semibold shadow-sm"><input type="checkbox" data-bulk-all class="size-4 rounded border-input"> <span data-bulk-count>Select all</span></label>'
        . '<select name="bulk_status" class="rounded-xl border border-input bg-card px-3 py-2 text-sm font-medium shadow-sm">' . $bulkOpts . '</select><button class="' . A_BTN_OUT . ' !py-2">' . icon('check') . 'Apply</button></form>';
    $newCount = $count['new'] ?? 0;
    $intro = $newCount ? $newCount . ' new enquir' . ($newCount === 1 ? 'y needs' : 'ies need') . ' a reply. New enquiries stay highlighted until opened.' : 'All caught up. Every form submission from the website appears here.';
    $exportQs = http_build_query(array_filter(['status' => $statusFilter ?: null, 'q' => $_GET['q'] ?? null, 'export' => 'csv']));
    $body = a_title('Enquiries', $intro, '<a href="' . url('/admin/leads') . '" class="' . A_BTN_OUT . '">' . icon('trending-up') . 'Leads & conversions</a><a href="' . url($base . '?' . $exportQs) . '" class="' . A_BTN_OUT . '">' . icon('download') . 'Export CSV</a>', 'inbox')
        . '<div class="mb-4">' . a_tabs($tabs) . '</div>'
        . '<div class="mb-5 flex flex-wrap items-center justify-between gap-3">' . $bulk . a_search('Search name, phone, product…', array_filter(['status' => $statusFilter ?: null])) . '</div>'
        . a_table(['', 'Name', 'Contact', 'Requirement', 'Received · source', 'Status', 'Follow-up', ''], $tr, a_empty('inbox', $q || $statusFilter ? 'No matching enquiries' : 'No enquiries yet', $q || $statusFilter ? 'Try a different search or tab.' : 'Form submissions from the website will appear here.'))
        . (count($rows) > 500 ? '<p class="mt-3 text-center text-xs text-muted-foreground">Showing the latest 500. Use search or Export CSV for the rest.</p>' : '')
        . '<script>(function(){var all=document.querySelector("[data-bulk-all]"),cnt=document.querySelector("[data-bulk-count]"),items=[].slice.call(document.querySelectorAll("[data-bulk-item]"));'
        . 'function upd(){var n=items.filter(function(i){return i.checked}).length;cnt.textContent=n?n+" selected":"Select all";all.checked=n&&n===items.length;all.indeterminate=n>0&&n<items.length;}'
        . 'all.addEventListener("change",function(){items.forEach(function(i){i.checked=all.checked});upd();});items.forEach(function(i){i.addEventListener("change",upd)});'
        . 'document.querySelector("[data-bulk-form]").addEventListener("submit",function(e){var s=this.bulk_status.value;if(!items.some(function(i){return i.checked})||!s){e.preventDefault();alert(s?"Select at least one enquiry.":"Choose a bulk action.");return;}if(s==="delete"&&!confirm("Delete the selected enquiries permanently?"))e.preventDefault();});})();</script>';
    admin_render('Enquiries', $body);
}

/* ======================================================================== */
/*  Enquiry detail                                                           */
/* ======================================================================== */

function admin_page_enquiry_detail(array $l): void
{
    $base = '/admin/enquiries';
    if (empty($l['viewed_at'])) {
        db_exec('PATCH', 'leads?id=eq.' . $l['id'], ['viewed_at' => gmdate('c')]);
    }
    $self = $base . '?view=' . $l['id'];
    $phone = preg_replace('/[^+0-9]/', '', (string) $l['phone']);
    $wa = ltrim($phone, '+');
    $mailto = $l['email'] ? 'mailto:' . $l['email'] . '?subject=' . rawurlencode('Re: your enquiry' . ($l['product_interest'] ? ' – ' . $l['product_interest'] : '')) : '';
    $contact = '<div class="grid gap-2">'
        . ($phone ? '<a href="tel:' . e($phone) . '" class="' . A_BTN_OUT . ' justify-start">' . icon('phone') . 'Call ' . e($l['phone']) . '</a>' : '')
        . ($wa ? '<a href="https://wa.me/' . e($wa) . '" target="_blank" rel="noreferrer" class="' . A_BTN_OUT . ' justify-start">' . icon('message-circle') . 'WhatsApp</a>' : '')
        . ($mailto ? '<a href="' . e($mailto) . '" class="' . A_BTN_OUT . ' justify-start">' . icon('mail') . 'Reply by email</a>' : '') . '</div>'
        . ($l['status'] === 'new' ? '<form method="post" class="mt-3">' . f_csrf() . '<input type="hidden" name="id" value="' . e($l['id']) . '"><input type="hidden" name="back" value="' . e($self) . '"><button name="status" value="contacted" class="' . A_BTN . ' w-full">' . icon('check') . 'Mark as contacted</button></form>' : '');

    $row = fn($k, $v) => $v !== '' && $v !== null ? '<div class="grid gap-1 py-3 sm:grid-cols-[150px_1fr]"><dt class="text-sm text-muted-foreground">' . e($k) . '</dt><dd class="text-sm font-medium [overflow-wrap:anywhere]">' . nl2br(e((string) $v)) . '</dd></div>' : '';
    $details = '<dl class="divide-y divide-border">' . $row('Name', $l['name']) . $row('Company', $l['company']) . $row('Phone', $l['phone']) . $row('Email', $l['email']) . $row('Country', $l['country'] ?? '')
        . $row('Requirement', $l['product_interest']) . $row('Quantity', $l['quantity'] ?? '') . $row('Message', $l['message']) . $row('Received', fmt_dt($l['created_at'])) . $row('Source', lead_source($l)) . $row('Form on page', $l['source_page'] ? '/' . ltrim($l['source_page'], '/') : '')
        . $row('Referrer', $l['referrer'] ?? '') . $row('Campaign', trim(implode(' / ', array_filter([$l['utm_source'] ?? '', $l['utm_medium'] ?? '', $l['utm_campaign'] ?? ''])))) . '</dl>';

    // Pipeline stepper
    $rank = LEAD_STAGE[$l['status']] ?? null;
    $steps = '';
    foreach (LEAD_STAGE as $k => $i) {
        $done = $rank !== null && $i <= $rank;
        $steps .= '<li class="flex flex-1 flex-col items-center gap-1.5 text-center"><span class="inline-flex size-7 items-center justify-center rounded-full text-xs font-bold ' . ($done ? ($k === 'converted' ? 'bg-success text-white' : 'bg-primary text-primary-foreground') : 'bg-muted text-muted-foreground') . '">' . ($done && $i < $rank ? icon('check', 'size-3.5') : $i + 1) . '</span><span class="text-[11px] font-semibold leading-tight ' . ($i === $rank ? 'text-foreground' : 'text-muted-foreground') . '">' . e(lead_label($k)) . '</span></li>';
    }
    $stepper = '<ol class="mb-5 flex gap-1">' . $steps . '</ol>' . ($rank === null ? '<div class="mb-5 rounded-xl bg-muted px-3.5 py-2.5 text-sm">' . lead_badge($l['status']) . ' <span class="ml-1 text-muted-foreground">' . e(LEAD_STATUSES[$l['status']][2] ?? '') . ($l['lost_reason'] ? ' · ' . e($l['lost_reason']) : '') . '</span></div>' : '');

    $statusOpts = '';
    foreach (LEAD_STATUSES as $k => [$label, , $desc]) {
        $statusOpts .= '<option value="' . $k . '"' . ($k === $l['status'] ? ' selected' : '') . '>' . e($label . ' — ' . $desc) . '</option>';
    }
    $curOpts = implode('', array_map(fn($c) => '<option' . ($c === ($l['deal_currency'] ?: 'INR') ? ' selected' : '') . '>' . $c . '</option>', LEAD_CURRENCIES));
    $reasonOpts = '<option value="">Choose a reason…</option>' . implode('', array_map(fn($r) => '<option' . ($r === $l['lost_reason'] ? ' selected' : '') . '>' . e($r) . '</option>', LEAD_LOST_REASONS));
    $field = A_INPUT . ' font-normal';
    $form = '<form method="post" class="space-y-4" data-lead-update>' . f_csrf() . '<input type="hidden" name="action" value="update"><input type="hidden" name="id" value="' . e($l['id']) . '"><input type="hidden" name="back" value="' . e($self) . '">'
        . '<label class="block text-sm font-semibold text-foreground/85">Status<select name="status" class="' . $field . '">' . $statusOpts . '</select></label>'
        . '<label class="block text-sm font-semibold text-foreground/85">Next follow-up<input type="date" name="follow_up_at" value="' . e((string) ($l['follow_up_at'] ?? '')) . '" class="' . $field . '"></label>'
        . '<div data-show-for="quoted,converted"><span class="block text-sm font-semibold text-foreground/85" data-value-label>' . ($l['status'] === 'converted' ? 'Order value' : 'Quotation value') . '</span><div class="mt-1.5 flex gap-2"><select name="deal_currency" class="rounded-xl border border-input bg-background px-2.5 text-sm">' . $curOpts . '</select><input name="deal_value" inputmode="decimal" value="' . e((string) ($l['deal_value'] ?? '')) . '" placeholder="e.g. 125000" class="' . A_INPUT . ' !mt-0 font-normal"></div></div>'
        . '<label class="block text-sm font-semibold text-foreground/85" data-show-for="not_interested">Reason<select name="lost_reason" class="' . $field . '">' . $reasonOpts . '</select></label>'
        . '<label class="block text-sm font-semibold text-foreground/85">Note <span class="font-normal text-muted-foreground">(optional)</span><textarea name="note" rows="3" placeholder="e.g. Spoke to purchase head, wants quote for 12 nos by Friday" class="' . $field . '"></textarea></label>'
        . '<button class="' . A_BTN . ' w-full">' . icon('save') . 'Update lead</button></form>'
        . '<script>(function(){var f=document.querySelector("[data-lead-update]"),s=f.status;function t(){f.querySelectorAll("[data-show-for]").forEach(function(el){el.hidden=el.getAttribute("data-show-for").split(",").indexOf(s.value)<0;});var lb=f.querySelector("[data-value-label]");if(lb)lb.textContent=s.value==="converted"?"Order value":"Quotation value";}s.addEventListener("change",t);t();})();</script>';

    // Timeline
    $acts = dbu_get('lead_activity?select=*&lead_id=eq.' . $l['id'] . '&order=created_at.desc&limit=200');
    $items = '';
    $dot = fn($ic, $tone) => '<span class="absolute -left-[13px] top-0.5 inline-flex size-6 items-center justify-center rounded-full ring-4 ring-card ' . $tone . '">' . icon($ic, 'size-3') . '</span>';
    foreach ($acts as $a) {
        $who = $a['author'] ? preg_replace('/@.*/', '', $a['author']) : 'System';
        [$ic, $tone, $text] = match ($a['kind']) {
            'status' => ['arrow-right', ($a['status_to'] === 'converted' ? 'bg-success text-white' : 'bg-primary text-primary-foreground'), 'Status changed from <strong>' . e(lead_label((string) $a['status_from'])) . '</strong> to <strong>' . e(lead_label((string) $a['status_to'])) . '</strong>'],
            'note' => ['pencil', 'bg-highlight text-steel', '<span class="block whitespace-pre-line rounded-xl bg-muted/70 px-3.5 py-2.5 text-foreground">' . e((string) $a['note']) . '</span>'],
            'followup' => ['calendar', 'bg-muted text-muted-foreground', e((string) $a['note'])],
            default => ['clock', 'bg-muted text-muted-foreground', e((string) $a['note'])],
        };
        $items .= '<li class="relative pb-6 pl-6">' . $dot($ic, $tone) . '<p class="text-sm">' . $text . '</p><p class="mt-1 text-xs text-muted-foreground">' . e($who) . ' · ' . e(fmt_dt($a['created_at'])) . '</p></li>';
    }
    $items .= '<li class="relative pl-6">' . $dot('inbox', 'bg-success/15 text-success') . '<p class="text-sm">Enquiry received' . ($l['source_page'] ? ' from <strong>/' . e(ltrim($l['source_page'], '/')) . '</strong>' : '') . '</p><p class="mt-1 text-xs text-muted-foreground">' . e(lead_source($l)) . ' · ' . e(fmt_dt($l['created_at'])) . '</p></li>';
    $noteForm = '<form method="post" class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-start">' . f_csrf() . '<input type="hidden" name="action" value="note"><input type="hidden" name="id" value="' . e($l['id']) . '"><input type="hidden" name="back" value="' . e($self) . '">'
        . '<textarea name="note" rows="2" required placeholder="Add a note: call summary, customer feedback, next step…" class="' . A_INPUT . ' !mt-0 flex-1 font-normal"></textarea><button class="' . A_BTN_OUT . '">' . icon('plus') . 'Add note</button></form>';
    $timeline = $noteForm . '<ol class="ml-3 border-l-2 border-border">' . $items . '</ol>';

    $body = a_title($l['name'] ?: 'Enquiry', trim(($l['company'] ? $l['company'] . ' · ' : '') . 'Received ' . fmt_dt($l['created_at'])),
        '<a href="' . url($base) . '" class="' . A_BTN_OUT . '">' . icon('arrow-left') . 'All enquiries</a>'
        . a_icon_form(['id' => $l['id'], 'action' => 'delete', 'back' => $self], 'trash', 'Delete enquiry', 'danger', 'Delete this enquiry and its history permanently?'), 'inbox')
        . '<div class="grid items-start gap-6 lg:grid-cols-3"><div class="space-y-6 lg:col-span-2">' . a_card('Enquiry details', $details, lead_badge($l['status']), 'clipboard-list')
        . a_card('Activity & notes', $timeline, '', 'clock') . '</div>'
        . '<div class="space-y-6">' . a_card('Lead status', $stepper . $form, '', 'trending-up') . a_card('Contact', $contact ?: '<p class="text-sm text-muted-foreground">No contact details.</p>', '', 'phone') . '</div></div>';
    admin_render('Enquiry', $body);
}

/* ======================================================================== */
/*  Leads & Conversions                                                      */
/* ======================================================================== */

function admin_page_leads(): void
{
    $ranges = ['30' => 'Last 30 days', '90' => 'Last 90 days', '365' => 'Last 12 months', 'all' => 'All time'];
    $range = isset($ranges[$_GET['range'] ?? '']) ? $_GET['range'] : '90';
    $since = $range === 'all' ? 0 : time() - (int) $range * 86400;
    $all = dbu_get('leads?select=*&order=created_at.desc&limit=20000');
    $inRange = array_values(array_filter($all, fn($l) => strtotime($l['created_at']) >= $since && $l['status'] !== 'spam'));

    // Highest stage each lead ever reached (from its status history), for the funnel.
    $reached = [];
    foreach (dbu_get('lead_activity?select=lead_id,status_to&kind=eq.status&limit=50000') as $a) {
        $r = LEAD_STAGE[$a['status_to']] ?? -1;
        $reached[$a['lead_id']] = max($reached[$a['lead_id']] ?? 0, $r);
    }
    $stageOf = fn($l) => max($reached[$l['id']] ?? 0, LEAD_STAGE[$l['status']] ?? 0);

    $total = count($inRange);
    $by = array_count_values(array_column($inRange, 'status'));
    $converted = $by['converted'] ?? 0;
    $closed = $converted + ($by['not_interested'] ?? 0);
    $rate = $total ? round($converted / $total * 100, 1) : 0;
    $value = [];
    $days = [];
    foreach ($inRange as $l) {
        if ($l['status'] === 'converted') {
            if ($l['deal_value'] !== null && $l['deal_value'] !== '') {
                $c = $l['deal_currency'] ?: 'INR';
                $value[$c] = ($value[$c] ?? 0) + (float) $l['deal_value'];
            }
            if (!empty($l['status_changed_at'])) {
                $days[] = max(0, (strtotime($l['status_changed_at']) - strtotime($l['created_at'])) / 86400);
            }
        }
    }
    $today = date('Y-m-d');
    $due = array_values(array_filter($all, fn($l) => !empty($l['follow_up_at']) && $l['follow_up_at'] <= $today && in_array($l['status'], LEAD_OPEN, true)));
    $pipelineNow = count(array_filter($all, fn($l) => in_array($l['status'], ['interested', 'quoted'], true)));

    $rangeTabs = a_tabs(array_map(fn($k, $v) => [$v, url('/admin/leads?range=' . $k . (isset($_GET['tab']) ? '&tab=' . rawurlencode((string) $_GET['tab']) : '')), (string) $k === $range, null], array_keys($ranges), $ranges));
    $stats = '<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">'
        . a_stat('Enquiries · ' . strtolower($ranges[$range]), $total, 'inbox', 'primary', '/admin/enquiries')
        . a_stat('In pipeline now', $pipelineNow, 'trending-up', 'steel', '/admin/leads?tab=pipeline&range=' . $range)
        . a_stat('Converted', $converted, 'circle-check', 'success', '/admin/leads?tab=converted&range=' . $range)
        . a_stat('Conversion rate', $rate . '%', 'percent', 'warn')
        . '</div>';
    $mini = fn($label, $val, $hint, $ic) => '<div class="flex items-center gap-3 rounded-2xl border border-border bg-card p-4 shadow-panel"><span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-muted text-muted-foreground">' . icon($ic, 'size-5') . '</span><div class="min-w-0"><p class="text-xs text-muted-foreground">' . e($label) . '</p><p class="font-display text-lg font-bold leading-snug">' . e($val) . '</p><p class="text-[11px] text-muted-foreground">' . e($hint) . '</p></div></div>';
    $stats2 = '<div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">'
        . $mini('Converted order value', lead_money($value), 'Sum of order values entered', 'package')
        . $mini('Win rate of closed leads', $closed ? round($converted / $closed * 100) . '%' : '—', $closed . ' closed (converted + not interested)', 'circle-check')
        . $mini('Average time to convert', $days ? round(array_sum($days) / count($days), 1) . ' days' : '—', 'From enquiry to order', 'clock')
        . '<a href="' . url('/admin/leads?tab=followups&range=' . $range) . '" class="block">' . $mini('Follow-ups due', (string) count($due), count($due) ? 'Today or overdue, needs action' : 'Nothing overdue', 'calendar') . '</a>'
        . '</div>';

    // Funnel
    $funnel = '';
    foreach (LEAD_STAGE as $k => $i) {
        $n = count(array_filter($inRange, fn($l) => $stageOf($l) >= $i));
        $pct = $total ? round($n / $total * 100) : 0;
        $funnel .= '<div><div class="mb-1.5 flex items-baseline justify-between gap-3 text-sm"><span class="font-semibold">' . e($i === 0 ? 'Enquiries received' : 'Reached ' . lead_label($k)) . '</span><span class="tabular-nums text-muted-foreground"><strong class="text-foreground">' . $n . '</strong> · ' . $pct . '%</span></div>'
            . '<div class="h-3 overflow-hidden rounded-full bg-muted" title="' . e(lead_label($k) . ': ' . $n . ' (' . $pct . '%)') . '"><div class="h-full rounded-full ' . ($k === 'converted' ? 'bg-success' : 'bg-primary') . '" style="width:' . max($n ? 2 : 0, $pct) . '%"></div></div></div>';
    }
    $lostReasons = array_count_values(array_filter(array_map(fn($l) => $l['status'] === 'not_interested' ? ($l['lost_reason'] ?: 'No reason given') : null, $inRange)));
    arsort($lostReasons);
    $lostHtml = $lostReasons ? '<div class="mt-6 border-t border-border pt-5"><p class="mb-3 text-sm font-semibold">Why leads were lost</p><ul class="space-y-2 text-sm">' . implode('', array_map(fn($r, $n) => '<li class="flex justify-between gap-3"><span class="text-muted-foreground">' . e($r) . '</span><span class="font-semibold tabular-nums">' . $n . '</span></li>', array_keys($lostReasons), $lostReasons)) . '</ul></div>' : '';

    // Monthly trend: last 12 months, enquiries vs converted (by month received)
    $months = [];
    for ($m = 11; $m >= 0; $m--) {
        $months[date('Y-m', strtotime(date('Y-m-01') . " -$m months"))] = [0, 0];
    }
    foreach ($all as $l) {
        $k = date('Y-m', strtotime($l['created_at']));
        if (isset($months[$k]) && $l['status'] !== 'spam') {
            $months[$k][0]++;
            $months[$k][1] += $l['status'] === 'converted' ? 1 : 0;
        }
    }
    $max = max(1, max(array_map(fn($v) => $v[0], $months)));
    $bars = '';
    foreach ($months as $k => [$e, $c]) {
        $label = date('M', strtotime($k . '-01'));
        $tip = date('F Y', strtotime($k . '-01')) . ': ' . $e . ' enquiries, ' . $c . ' converted';
        $bars .= '<div class="group relative flex min-w-0 flex-1 flex-col items-center gap-2" title="' . e($tip) . '"><div class="flex h-40 w-full items-end justify-center gap-0.5">'
            . '<div class="w-full max-w-4 rounded-t bg-primary transition-opacity group-hover:opacity-80" style="height:' . ($e / $max * 100) . '%"></div>'
            . '<div class="w-full max-w-4 rounded-t bg-success transition-opacity group-hover:opacity-80" style="height:' . ($c / $max * 100) . '%"></div></div>'
            . '<span class="text-[10px] font-medium text-muted-foreground">' . $label . '</span>'
            . '<span class="pointer-events-none absolute -top-2 left-1/2 z-10 hidden -translate-x-1/2 -translate-y-full whitespace-nowrap rounded-lg bg-steel px-2.5 py-1.5 text-xs font-medium text-white shadow-lift group-hover:block">' . e($tip) . '</span></div>';
    }
    $legend = '<div class="flex items-center gap-4 text-xs text-muted-foreground"><span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-primary"></span>Enquiries</span><span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-success"></span>Converted</span></div>';
    $trend = '<div class="flex gap-1.5 border-b border-border pt-8 sm:gap-3">' . $bars . '</div>';

    // Breakdown tables
    $breakdown = function (callable $key, string $head) use ($inRange): string {
        $agg = [];
        foreach ($inRange as $l) {
            $k = $key($l);
            $agg[$k] ??= [0, 0];
            $agg[$k][0]++;
            $agg[$k][1] += $l['status'] === 'converted' ? 1 : 0;
        }
        uasort($agg, fn($a, $b) => [$b[1], $b[0]] <=> [$a[1], $a[0]]);
        if (!$agg) {
            return '<p class="py-6 text-center text-sm text-muted-foreground">No enquiries in this period.</p>';
        }
        $tr = '';
        foreach (array_slice($agg, 0, 8, true) as $k => [$n, $c]) {
            $tr .= '<tr class="border-t border-border"><td class="py-2.5 pr-3 font-medium">' . e((string) $k) . '</td><td class="py-2.5 text-right tabular-nums">' . $n . '</td><td class="py-2.5 text-right tabular-nums font-semibold text-success">' . $c . '</td><td class="py-2.5 pl-3 text-right tabular-nums text-muted-foreground">' . round($c / $n * 100) . '%</td></tr>';
        }
        return '<table class="w-full text-sm"><thead><tr class="text-left text-[11px] font-bold uppercase tracking-wider text-muted-foreground"><th class="pb-2">' . $head . '</th><th class="pb-2 text-right">Enquiries</th><th class="pb-2 text-right">Converted</th><th class="pb-2 pl-3 text-right">Rate</th></tr></thead><tbody>' . $tr . '</tbody></table>';
    };

    // Lead list
    $tabs = [
        'pipeline' => ['In pipeline', fn($l) => in_array($l['status'], ['interested', 'quoted'], true)],
        'converted' => ['Converted', fn($l) => $l['status'] === 'converted'],
        'followups' => ['Follow-ups due', fn($l) => !empty($l['follow_up_at']) && $l['follow_up_at'] <= $today && in_array($l['status'], LEAD_OPEN, true)],
        'lost' => ['Not interested', fn($l) => $l['status'] === 'not_interested'],
    ];
    $tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'pipeline';
    $pool = $tab === 'pipeline' || $tab === 'followups' ? $all : array_filter($all, fn($l) => strtotime($l['created_at']) >= $since);
    $list = array_values(array_filter($pool, $tabs[$tab][1]));
    if (($_GET['export'] ?? '') === 'csv') {
        lead_csv($list, 'leads-' . $tab);
    }
    $listTabs = a_tabs(array_map(fn($k) => [$tabs[$k][0], url('/admin/leads?tab=' . $k . '&range=' . $range), $k === $tab, count(array_filter($k === 'pipeline' || $k === 'followups' ? $all : array_filter($all, fn($l) => strtotime($l['created_at']) >= $since), $tabs[$k][1]))], array_keys($tabs)));
    $self = '/admin/leads?tab=' . $tab . '&range=' . $range;
    $tr = '';
    foreach (array_slice($list, 0, 300) as $l) {
        $fu = (string) ($l['follow_up_at'] ?? '');
        $tr .= '<tr class="align-middle"><td><a href="' . url('/admin/enquiries?view=' . $l['id']) . '" class="flex items-center gap-3">' . lead_avatar($l) . '<span class="min-w-0"><span class="block font-semibold hover:text-primary">' . e($l['name']) . '</span><span class="block truncate text-xs text-muted-foreground">' . e($l['company'] ?: ($l['phone'] ?? '')) . '</span></span></a></td>'
            . '<td class="max-w-xs"><p class="font-medium">' . e($l['product_interest'] ?: 'General') . '</p><p class="text-xs text-muted-foreground">' . e(lead_source($l)) . '</p></td>'
            . '<td>' . lead_status_select($l, $self) . '</td>'
            . '<td class="whitespace-nowrap font-semibold tabular-nums">' . ($l['deal_value'] !== null && $l['deal_value'] !== '' ? e(lead_money([($l['deal_currency'] ?: 'INR') => (float) $l['deal_value']])) : '<span class="font-normal text-muted-foreground/60">—</span>') . '</td>'
            . '<td class="whitespace-nowrap text-xs ' . ($fu !== '' && $fu < $today && in_array($l['status'], LEAD_OPEN, true) ? 'font-semibold text-destructive' : 'text-muted-foreground') . '">' . ($fu !== '' ? e(date('j M Y', strtotime($fu))) : '—') . '</td>'
            . '<td class="whitespace-nowrap text-xs text-muted-foreground">' . e(fmt_dt($l['status_changed_at'] ?: $l['created_at'])) . '</td>'
            . '<td>' . a_actions(a_icon_link(url('/admin/enquiries?view=' . $l['id']), 'eye', 'Open lead')) . '</td></tr>';
    }
    $empty = ['pipeline' => ['No leads in the pipeline', 'Set an enquiry to Interested or Quotation sent and it will appear here.'], 'converted' => ['No conversions in this period', 'When an enquiry turns into an order, set its status to Converted.'], 'followups' => ['No follow-ups due', 'Add a follow-up date on any enquiry to get reminded here.'], 'lost' => ['Nothing lost in this period', 'Enquiries marked Not interested appear here with their reason.']][$tab];

    $body = a_title('Leads & Conversions', 'How enquiries turn into orders: pipeline, conversion rate and where your best leads come from.', '<a href="' . url($self . '&export=csv') . '" class="' . A_BTN_OUT . '">' . icon('download') . 'Export CSV</a><a href="' . url('/admin/enquiries') . '" class="' . A_BTN . '">' . icon('inbox') . 'Open inbox</a>', 'trending-up')
        . '<div class="mb-5">' . $rangeTabs . '</div>' . $stats . $stats2
        . '<div class="mt-6 grid items-start gap-6 lg:grid-cols-5"><div class="lg:col-span-3">' . a_card('Enquiries vs conversions · last 12 months', $trend, $legend, 'chart-column') . '</div><div class="lg:col-span-2">' . a_card('Sales funnel · ' . strtolower($ranges[$range]), '<div class="space-y-4">' . $funnel . '</div>' . $lostHtml, '', 'filter') . '</div></div>'
        . '<div class="mt-6 grid items-start gap-6 lg:grid-cols-2">' . a_card('Top products', $breakdown(fn($l) => $l['product_interest'] ?: 'General enquiry', 'Requirement'), '', 'package') . a_card('Lead sources', $breakdown('lead_source', 'Source'), '', 'globe') . '</div>'
        . '<div class="mt-8 mb-4 flex flex-wrap items-center justify-between gap-3"><h2 class="text-xl">Leads</h2>' . $listTabs . '</div>'
        . a_table(['Lead', 'Requirement · source', 'Status', 'Value', 'Follow-up', 'Last update', ''], $tr, a_empty($tab === 'converted' ? 'circle-check' : 'trending-up', $empty[0], $empty[1]));
    admin_render('Leads & Conversions', $body);
}
