<?php
/** Homepage / global / general settings, media library, users. */

function admin_page_website(string $mode): void
{
    $row = dbu_get('site_settings?select=website_content,admin_preferences&id=eq.1')[0] ?? [];
    $wc = is_array($row['website_content'] ?? null) ? $row['website_content'] : [];
    $prefs = is_array($row['admin_preferences'] ?? null) ? $row['admin_preferences'] : [];

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        $patch = [];
        if ($mode === 'homepage') {
            foreach (['range_title', 'range_text', 'support_title', 'support_text', 'contact_title', 'contact_text'] as $k) {
                $wc['home'][$k] = post($k);
            }
            $slides = [];
            foreach ($_POST['slide_image'] ?? [] as $i => $img) {
                $img = trim($img);
                if ($img !== '') {
                    $slides[] = ['image' => $img, 'eyebrow' => trim($_POST['slide_eyebrow'][$i] ?? ''), 'title' => trim($_POST['slide_title'][$i] ?? ''), 'text' => trim($_POST['slide_text'][$i] ?? '')];
                }
            }
            $wc['slides'] = $slides;
            $patch = ['website_content' => $wc];
        } elseif ($mode === 'global-settings') {
            foreach (['name', 'legalName', 'email', 'phone', 'address', 'logo'] as $k) {
                $wc['company'][$k] = post($k);
            }
            $patch = ['website_content' => $wc];
        } else {
            $landing = post('landing');
            $prefs['landing'] = in_array($landing, ['/admin/products', '/admin/blog', '/admin/enquiries', '/admin/leads'], true) ? $landing : '/admin';
            $patch = ['admin_preferences' => $prefs];
        }
        [$st, $d] = dbu('PATCH', 'site_settings?id=eq.1', $patch);
        write_result($st, $d, 'Saved. The website shows the change on the next page load.');
        redirect(request_path(), 303);
    }

    $save = '<button class="' . A_BTN . '">' . icon('save') . 'Save changes</button>';
    if ($mode === 'homepage') {
        $h = $wc['home'] ?? [];
        $cards = a_card('Homepage text', '<div class="grid gap-5 sm:grid-cols-2">' . f_input('range_title', 'Product range heading', $h['range_title'] ?? '') . f_text('range_text', 'Product range text', $h['range_text'] ?? '', 2)
            . f_input('support_title', 'What we supply heading', $h['support_title'] ?? '') . f_text('support_text', 'What we supply text', $h['support_text'] ?? '', 2)
            . f_input('contact_title', 'Contact heading', $h['contact_title'] ?? '') . f_text('contact_text', 'Contact text', $h['contact_text'] ?? '', 3) . '</div>', '<a href="' . url('/') . '" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-sm font-semibold text-primary">' . icon('external-link', 'size-4') . 'Preview</a>', 'file-text');
        $slides = array_pad($wc['slides'] ?? [], max(5, count($wc['slides'] ?? [])), ['image' => '', 'eyebrow' => '', 'title' => '', 'text' => '']);
        $sh = '';
        foreach ($slides as $i => $s) {
            $img = trim((string) ($s['image'] ?? ''));
            $sh .= '<div class="grid gap-5 rounded-2xl border border-border p-4 sm:grid-cols-[180px_1fr]"><div><p class="mb-2 text-xs font-bold uppercase tracking-[0.12em] text-muted-foreground">Slide ' . ($i + 1) . '</p>'
                . ($img ? '<span class="block aspect-[4/3] overflow-hidden rounded-xl border border-border">' . img_tag($img, 'Slide ' . ($i + 1), 'h-full w-full object-cover') . '</span>' : '<span class="flex aspect-[4/3] items-center justify-center rounded-xl border border-dashed border-border bg-muted/50 text-muted-foreground">' . icon('image', 'size-6') . '</span>')
                . '</div><div class="grid gap-4 sm:grid-cols-2">'
                . f_input('slide_image[' . $i . ']', 'Image path or URL', $s['image'] ?? '') . f_input('slide_eyebrow[' . $i . ']', 'Small heading', $s['eyebrow'] ?? '')
                . '<div class="sm:col-span-2">' . f_input('slide_title[' . $i . ']', 'Title', $s['title'] ?? '') . '</div><div class="sm:col-span-2">' . f_text('slide_text[' . $i . ']', 'Text', $s['text'] ?? '', 2) . '</div></div></div>';
        }
        $cards .= '<div class="mt-6">' . a_card('Hero slider', '<p class="mb-4 text-sm text-muted-foreground">Leave the image empty to remove a slide. Paste image paths from the Media Library.</p><div class="space-y-4">' . $sh . '</div>', '', 'image') . '</div>';
        $title = 'Homepage Sections';
    } elseif ($mode === 'global-settings') {
        $c = array_merge(array_intersect_key(site(), array_flip(['name', 'legalName', 'email', 'phone', 'address', 'logo'])), $wc['company'] ?? []);
        $cards = a_card('Company details', '<div class="grid gap-5 sm:grid-cols-2">' . f_input('name', 'Brand name', $c['name']) . f_input('legalName', 'Legal name', $c['legalName']) . f_input('email', 'Email', $c['email']) . f_input('phone', 'Phone', $c['phone'])
            . f_input('logo', 'Logo path or URL', $c['logo']) . '<div class="sm:col-span-2">' . f_text('address', 'Address', $c['address'], 3) . '</div></div>', '', 'globe');
        $title = 'Global Settings';
    } else {
        $cards = a_card('Admin preferences', '<div class="max-w-md">' . f_select('landing', 'Open this screen after sign-in', ['/admin' => 'Dashboard', '/admin/products' => 'Products', '/admin/blog' => 'Blog posts', '/admin/enquiries' => 'Enquiries', '/admin/leads' => 'Leads & conversions'], $prefs['landing'] ?? '/admin') . '</div>', '', 'sliders');
        $title = 'General Settings';
    }
    $ic = ['homepage' => 'house', 'global-settings' => 'globe'][$mode] ?? 'sliders';
    $intro = ['homepage' => 'Edit the home page headings and hero slider.', 'global-settings' => 'Company name, contact details and logo used across the website.'][$mode] ?? 'Preferences for the admin panel.';
    admin_render($title, '<form method="post">' . f_csrf() . a_title($title, $intro, $save, $ic) . $cards . '</form>');
}

/** Save an uploaded file under /uploads and return true on success. */
function storage_upload(string $path, string $mime, string $file): bool
{
    $dest = dirname(__DIR__, 2) . '/uploads/' . $path;
    if (!is_dir(dirname($dest))) {
        @mkdir(dirname($dest), 0775, true);
    }
    return move_uploaded_file($file, $dest);
}
function admin_page_media(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        if (post('action') === 'alt' && preg_match('/^[0-9a-f-]{36}$/', post('id'))) {
            [$st, $d] = dbu('PATCH', 'media_library?id=eq.' . post('id'), ['alt_text' => post_null('alt_text'), 'title' => post_null('title')]);
            write_result($st, $d, 'Details saved. The new alt text is used wherever this image appears.');
            redirect('/admin/s/media' . (post('q') !== '' ? '?q=' . rawurlencode(post('q')) : ''), 303);
        }
        if (post('action') === 'delete' && preg_match('/^[0-9a-f-]{36}$/', post('id'))) {
            [$st, $d] = dbu('DELETE', 'media_library?id=eq.' . post('id'));
            foreach ($d as $gone) {
                @unlink(dirname(__DIR__, 2) . '/uploads/' . $gone['storage_path']);
            }
            write_result($st, $d === [] ? [['ok' => 1]] : $d, 'Removed from the library.');
        } elseif (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
            $f = $_FILES['file'];
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'application/pdf' => 'pdf'][$mime] ?? null;
            if (!$ext) {
                flash('Choose a JPG, PNG, WebP, GIF or PDF file.', 'err');
            } elseif ($f['size'] > 20 * 1024 * 1024) {
                flash('File must be under 20 MB.', 'err');
            } else {
                $id = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0x0fff) | 0x4000, random_int(0, 0x3fff) | 0x8000, random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff));
                $path = "website/$id.$ext";
                if (!is_admin_user()) {
                    flash('Upload failed — your account does not have admin permission.', 'err');
                } elseif (!storage_upload($path, $mime, $f['tmp_name'])) {
                    flash('Upload failed — could not write to the uploads folder.', 'err');
                } else {
                    [$st, $d] = dbu('POST', 'media_library', ['id' => $id, 'storage_path' => $path, 'public_url' => '/api/public/media/' . $id, 'file_name' => basename($f['name']), 'mime_type' => $mime, 'file_size' => (int) $f['size'], 'alt_text' => post('alt_text')]);
                    write_result($st, $d, 'Uploaded.');
                }
            }
        }
        redirect('/admin/s/media', 303);
    }
    $q = strtolower(trim((string) ($_GET['q'] ?? '')));
    $all = dbu_get('media_library?select=*&order=created_at.desc');
    $items = '';
    foreach ($all as $m) {
        if ($q !== '' && !str_contains(strtolower($m['file_name'] . ' ' . $m['alt_text']), $q)) {
            continue;
        }
        $isImg = str_starts_with($m['mime_type'], 'image/');
        $abs = site()['url'] . $m['public_url'];
        $items .= '<div class="card-modern flex flex-col overflow-hidden">'
            . '<div class="relative">' . ($isImg ? '<a href="' . e(url($m['public_url'])) . '" target="_blank" rel="noopener" class="img-stage block aspect-[4/3] p-3"><img src="' . e(url($m['public_url'])) . '" alt="' . e($m['alt_text'] ?? '') . '" class="zoom h-full w-full object-contain" loading="lazy"></a>'
                : '<a href="' . e(url($m['public_url'])) . '" target="_blank" rel="noopener" class="flex aspect-[4/3] flex-col items-center justify-center gap-2 bg-muted text-muted-foreground">' . icon('file-text', 'size-10') . '<span class="text-xs font-bold uppercase">PDF</span></a>')
            . (empty($m['alt_text']) && $isImg ? '<span class="absolute left-3 top-3">' . a_badge('No alt text', 'warn') . '</span>' : '') . '</div>'
            . '<div class="flex flex-1 flex-col p-4"><p class="truncate text-sm font-semibold" title="' . e($m['file_name']) . '">' . e($m['file_name']) . '</p><p class="text-xs text-muted-foreground">' . round($m['file_size'] / 1024) . ' KB · ' . e(fmt_dt($m['created_at'])) . '</p>'
            . '<details class="group mt-3"><summary class="flex cursor-pointer list-none items-center gap-1.5 text-xs font-semibold text-primary">' . icon('pencil', 'size-3.5') . 'Edit details</summary>'
            . '<form method="post" class="mt-3 space-y-3">' . f_csrf() . '<input type="hidden" name="action" value="alt"><input type="hidden" name="id" value="' . e($m['id']) . '"><input type="hidden" name="q" value="' . e($_GET['q'] ?? '') . '">'
            . f_input('alt_text', 'Alt text', $m['alt_text'] ?? '', 'placeholder="Describe the image"') . f_input('title', 'Title', $m['title'] ?? '') . '<button class="' . A_BTN . ' w-full !py-2">' . icon('save') . 'Save</button></form></details>'
            . '<div class="mt-auto flex items-center gap-1.5 pt-4"><button type="button" data-copy="' . e($m['public_url']) . '" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-border bg-card px-3 py-2 text-xs font-semibold transition-colors hover:border-primary/40 hover:text-primary">' . icon('copy', 'size-3.5') . '<span data-copy-label>Copy path</span></button>'
            . a_icon_link(url($m['public_url']), 'external-link', 'Open file', true)
            . a_icon_form(['action' => 'delete', 'id' => $m['id']], 'trash', 'Delete file', 'danger', 'Remove this file from the library? Pages still using it will show a broken image.') . '</div></div></div>';
    }
    $up = '<form method="post" enctype="multipart/form-data" class="grid gap-5 lg:grid-cols-[1.4fr_1fr_auto] lg:items-end">' . f_csrf()
        . '<label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-border bg-muted/40 px-4 py-6 text-center transition-colors hover:border-primary/50 hover:bg-primary/5">'
        . '<span class="inline-flex size-11 items-center justify-center rounded-2xl bg-primary/10 text-primary">' . icon('upload', 'size-5') . '</span><span class="text-sm font-semibold">Choose an image or PDF</span><span class="text-xs text-muted-foreground">JPG, PNG, WebP, GIF or PDF · max 20 MB</span>'
        . '<input type="file" name="file" required accept="image/jpeg,image/png,image/webp,image/gif,application/pdf" class="mt-1 max-w-full text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-primary-foreground"></label>'
        . f_input('alt_text', 'Alt text (for SEO)', '', 'placeholder="e.g. Stainless steel ball valve, flanged"') . '<button class="' . A_BTN . ' h-[46px]">' . icon('upload') . 'Upload</button></form>';
    $missing = count(array_filter($all, fn($m) => str_starts_with($m['mime_type'], 'image/') && empty($m['alt_text'])));
    admin_render('Media Library', a_title('Media Library', 'Images and PDFs for pages and articles. Copy a file\'s path into any image field.', '', 'image')
        . a_card('Upload', $up, '', 'upload')
        . '<div class="my-6 flex flex-wrap items-center justify-between gap-3"><p class="text-sm text-muted-foreground"><span class="font-semibold text-foreground">' . count($all) . '</span> files' . ($missing ? ' · <span class="font-semibold text-highlight-foreground">' . $missing . ' without alt text</span>' : '') . '</p>' . a_search('Search media…') . '</div>'
        . ($items ? '<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">' . $items . '</div>' : a_card('', a_empty('image', $q ? 'No matching files' : 'No media yet', $q ? 'Try another search.' : 'Upload images and PDFs to use them on pages and blog posts.'))));
}

function admin_page_users(): void
{
    $roles = ['pending', 'member', 'admin'];
    $me = admin_auth();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        $action = post('action');
        if (!is_admin_user()) {
            flash('Only admins can manage accounts.', 'err');
        } elseif ($action === 'create') {
            $email = strtolower(post('email'));
            $pw = (string) ($_POST['password'] ?? '');
            $role = in_array(post('role'), $roles, true) ? post('role') : 'member';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8) {
                flash('Enter a valid email and a password of at least 8 characters.', 'err');
            } else {
                $id = db_uuid();
                try {
                    db()->prepare('INSERT INTO admin_users (id, email, password_hash) VALUES (?,?,?)')->execute([$id, $email, password_hash($pw, PASSWORD_DEFAULT)]);
                    if ($role !== 'pending') {
                        db_exec('POST', 'user_roles', ['user_id' => $id, 'role' => $role]);
                    }
                    flash('Account created.');
                } catch (PDOException $e) {
                    flash('That email already has an account.', 'err');
                }
            }
        } elseif ($action === 'password') {
            $uid = post('user_id');
            $pw = (string) ($_POST['password'] ?? '');
            if (strlen($pw) < 8) {
                flash('Password must be at least 8 characters.', 'err');
            } else {
                db()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $uid]);
                flash('Password updated.');
            }
        } elseif ($action === 'delete' && post('user_id') !== $me['uid']) {
            db()->prepare('DELETE FROM admin_users WHERE id = ?')->execute([post('user_id')]);
            flash('Account removed.');
        } else {
            $uid = post('user_id');
            $role = post('role');
            if (preg_match('/^[0-9a-f-]{36}$/', $uid) && in_array($role, $roles, true) && $uid !== $me['uid']) {
                dbu('DELETE', 'user_roles?user_id=eq.' . $uid);
                if ($role !== 'pending') {
                    dbu('POST', 'user_roles', ['user_id' => $uid, 'role' => $role]);
                }
                flash('Access updated.');
            } else {
                flash('You cannot change your own access.', 'err');
            }
        }
        redirect('/admin/s/users', 303);
    }
    $tr = '';
    $rows = db()->query('SELECT u.id, u.email, u.created_at, r.role FROM admin_users u LEFT JOIN user_roles r ON r.user_id = u.id ORDER BY u.created_at')->fetchAll();
    foreach ($rows as $r) {
        $role = $r['role'] ?: 'pending';
        $opts = implode('', array_map(fn($x) => '<option value="' . $x . '"' . ($x === $role ? ' selected' : '') . '>' . ucfirst($x) . '</option>', $roles));
        $self = $r['id'] === $me['uid'];
        $tr .= '<tr><td><div class="flex items-center gap-3"><span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-primary to-highlight font-display text-sm font-bold text-white">' . e(admin_initials($r['email'])) . '</span><div><p class="font-semibold">' . e($r['email']) . ($self ? ' ' . a_badge('You', 'primary') : '') . '</p><p class="text-xs text-muted-foreground">Added ' . e(fmt_dt($r['created_at'])) . '</p></div></div></td>'
            . '<td><form method="post" data-confirm="Change access for this account?">' . f_csrf() . '<input type="hidden" name="user_id" value="' . e($r['id']) . '"><select name="role" onchange="this.form.requestSubmit()"' . ($self ? ' disabled' : '') . ' class="rounded-lg border border-input bg-card px-2.5 py-1.5 text-sm font-semibold">' . $opts . '</select></form></td>'
            . '<td><form method="post" class="flex items-center gap-1.5">' . f_csrf() . '<input type="hidden" name="action" value="password"><input type="hidden" name="user_id" value="' . e($r['id']) . '"><input name="password" type="password" minlength="8" required placeholder="New password" class="w-40 rounded-lg border border-input bg-card px-2.5 py-1.5 text-sm"><button title="Set password" aria-label="Set password" class="inline-flex size-9 items-center justify-center rounded-xl border border-border bg-card text-muted-foreground transition-colors hover:border-primary/40 hover:text-primary">' . icon('key', 'size-4') . '</button></form></td>'
            . '<td>' . a_actions($self ? '' : a_icon_form(['action' => 'delete', 'user_id' => $r['id']], 'trash', 'Delete account', 'danger', 'Delete this account?')) . '</td></tr>';
    }
    $help = '<div class="mt-6 grid gap-3 sm:grid-cols-3">' . implode('', array_map(fn($x) => '<div class="rounded-2xl border border-border bg-card p-4"><p class="flex items-center gap-2 font-semibold">' . icon($x[0], 'size-4 text-primary') . $x[1] . '</p><p class="mt-1 text-sm text-muted-foreground">' . $x[2] . '</p></div>', [
        ['lock', 'Admin', 'Edit and publish content, integrations and team access.'],
        ['eye', 'Member', 'Read content and enquiries; cannot publish or manage access.'],
        ['clock', 'Pending', 'No admin access until a role is given.'],
    ])) . '</div>';
    $new = '<form method="post" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[1.3fr_1fr_160px_auto] lg:items-end">' . f_csrf() . '<input type="hidden" name="action" value="create">' . f_input('email', 'Email', '', 'type="email" required placeholder="name@company.com"') . '<label class="block text-sm font-semibold text-foreground/85">Password<input name="password" type="password" minlength="8" required placeholder="At least 8 characters" class="' . A_INPUT . ' font-normal"></label>'
        . f_select('role', 'Access', ['member' => 'Member', 'admin' => 'Admin', 'pending' => 'Pending'], 'member') . '<button class="' . A_BTN . ' h-[46px]">' . icon('user-plus') . 'Create</button></form>';
    admin_render('Admin Users', a_title('Admin Users & Roles', 'Everyone who can sign in to the dashboard.', '', 'users')
        . a_card('Add a team member', $new, '', 'user-plus') . '<div class="mt-6">'
        . a_table(['Account', 'Access', 'Password', ''], $tr) . '</div>' . $help);
}

/** Route /admin/* */
function admin_dispatch(array $seg): void
{
    $sub = $seg[1] ?? '';
    $section = $seg[2] ?? '';
    leads_ensure_schema();
    match (true) {
        $sub === '' => admin_page_dashboard(),
        $sub === 'enquiries' => admin_page_enquiries(),
        $sub === 'leads' => admin_page_leads(),
        $sub === 'lead-poll' => admin_lead_poll(),
        $sub === 'products' => admin_page_products(),
        $sub === 'blog' => admin_page_blog(),
        $sub === 'seo' => admin_page_seo(),
        $sub === 'seo-overview' => admin_page_seo_overview(),
        $sub === 'site-files' => admin_page_site_files(),
        $sub === 'integrations' => admin_page_integrations(),
        $sub === 's' && in_array($section, ['mega-menu', 'navigation'], true) => admin_page_menu(),
        $sub === 's' && $section === 'media' => admin_page_media(),
        $sub === 's' && in_array($section, ['users', 'roles'], true) => admin_page_users(),
        $sub === 's' && $section === 'homepage' => admin_page_website('homepage'),
        $sub === 's' && $section === 'global-settings' => admin_page_website('global-settings'),
        $sub === 's' && $section === 'general' => admin_page_website('general'),
        $sub === 's' && $section === 'structured-data' => admin_page_seo(),
        default => page_not_found(),
    };
}
