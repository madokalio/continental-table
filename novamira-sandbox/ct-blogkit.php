<?php
/**
 * Continental Table — Blog Kit
 * Reusable helpers so new blog posts are fast to build:
 *   ct_gen_jpg()    generate an Imagen photo, stored as an optimised JPEG
 *   ct_to_jpeg()    convert any existing attachment to an optimised JPEG
 *   ct_recipe_pdf() build a branded Olive & Ember recipe-card PDF (server-side, FPDF)
 *   ct_purge()      flush theme + page caches
 * Styling for posts lives in the theme stylesheet as .ct-* components
 * (ct-lead, ct-takeaways, ct-pull, ct-post-img, ct-note, ct-recipe-box,
 *  ct-download, ct-faq, ct-tags).
 */
if (!defined('ABSPATH')) { exit; }

if (!function_exists('ct_purge')) {
    function ct_purge() {
        if (class_exists('WP_Theme_JSON_Resolver')) { WP_Theme_JSON_Resolver::clean_cached_data(); }
        if (function_exists('wp_clean_themes_cache')) { wp_clean_themes_cache(); }
        if (function_exists('wp_cache_flush')) { wp_cache_flush(); }
        if (has_action('litespeed_purge_all')) { do_action('litespeed_purge_all'); }
    }
}

if (!function_exists('ct_to_jpeg')) {
    function ct_to_jpeg($id, $q = 82) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $old = get_attached_file($id);
        if (!$old || !file_exists($old)) { return ['id' => $id, 'err' => 'missing']; }
        $info = pathinfo($old);
        if (in_array(strtolower($info['extension']), ['jpg', 'jpeg'])) { return ['id' => $id, 'skip' => 1]; }
        $newpath = $info['dirname'] . '/' . $info['filename'] . '.jpg';
        try {
            $im = new Imagick($old);
            if ($im->getImageAlphaChannel()) { $im->setImageBackgroundColor('white'); $im = $im->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN); }
            $im->setImageFormat('jpeg'); $im->setImageCompressionQuality($q); $im->stripImage();
            $im->writeImage($newpath); $im->clear();
        } catch (Throwable $e) { return ['id' => $id, 'err' => $e->getMessage()]; }
        $oldmeta = wp_get_attachment_metadata($id); $dir = dirname($old); $del = [$old];
        if (!empty($oldmeta['sizes'])) { foreach ($oldmeta['sizes'] as $s) { $del[] = $dir . '/' . $s['file']; } }
        $alt = get_post_meta($id, '_wp_attachment_image_alt', true);
        update_attached_file($id, $newpath); wp_update_post(['ID' => $id, 'post_mime_type' => 'image/jpeg']);
        $m = wp_generate_attachment_metadata($id, $newpath); wp_update_attachment_metadata($id, $m);
        if ($alt !== '') { update_post_meta($id, '_wp_attachment_image_alt', $alt); }
        $u = wp_get_attachment_url($id); wp_update_post(['ID' => $id, 'guid' => $u]);
        foreach ($del as $d) { if ($d !== $newpath && file_exists($d)) { @unlink($d); } }
        return ['id' => $id, 'url' => $u, 'kb' => round(filesize($newpath) / 1024)];
    }
}

if (!function_exists('ct_gen_jpg')) {
    function ct_gen_jpg($prompt, $title, $alt, $slug, $ar = '16:9', $q = 82) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $key = get_option('connectors_ai_google_api_key');
        if (!$key) { return ['error' => 'no api key']; }
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-image:generateContent';
        $body = wp_json_encode(['contents' => [['parts' => [['text' => $prompt]]]], 'generationConfig' => ['responseModalities' => ['IMAGE'], 'imageConfig' => ['aspectRatio' => $ar, 'imageSize' => '1K']]]);
        $resp = wp_remote_post($url, ['timeout' => 55, 'headers' => ['Content-Type' => 'application/json', 'x-goog-api-key' => $key], 'body' => $body]);
        if (is_wp_error($resp)) { return ['error' => $resp->get_error_message()]; }
        if (wp_remote_retrieve_response_code($resp) !== 200) { return ['error' => substr(wp_remote_retrieve_body($resp), 0, 160)]; }
        $data = json_decode(wp_remote_retrieve_body($resp), true);
        $parts = $data['candidates'][0]['content']['parts'] ?? [];
        $b64 = null;
        foreach ($parts as $part) { if (!empty($part['inlineData']['data'])) { $b64 = $part['inlineData']['data']; break; } }
        if (!$b64) { return ['error' => 'no image: ' . substr(wp_remote_retrieve_body($resp), 0, 200)]; }
        $bytes = base64_decode($b64);
        $up = wp_upload_dir(); $path = trailingslashit($up['path']) . $slug . '-' . date('YmdHis') . '.jpg';
        try {
            $im = new Imagick(); $im->readImageBlob($bytes);
            if ($im->getImageAlphaChannel()) { $im->setImageBackgroundColor('white'); $im = $im->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN); }
            $im->setImageFormat('jpeg'); $im->setImageCompressionQuality($q); $im->stripImage();
            $im->writeImage($path); $im->clear();
        } catch (Throwable $e) { return ['error' => $e->getMessage()]; }
        $aid = wp_insert_attachment(['post_mime_type' => 'image/jpeg', 'post_title' => $title, 'post_status' => 'inherit'], $path);
        $m = wp_generate_attachment_metadata($aid, $path); wp_update_attachment_metadata($aid, $m);
        update_post_meta($aid, '_wp_attachment_image_alt', $alt);
        return ['id' => $aid, 'url' => wp_get_attachment_url($aid), 'kb' => round(filesize($path) / 1024)];
    }
}

if (!function_exists('ct_recipe_pdf')) {
    /**
     * $a = [ slug, title, subtitle, meta=>["PREP 30 MIN",...], groups=>[ [heading,items[]], ... ],
     *        steps=>[ "...", ... ], tip=>"..." ]
     */
    function ct_recipe_pdf($a) {
        require_once WP_CONTENT_DIR . '/novamira-sandbox/lib/fpdf.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $enc = function ($s) { $r = @iconv('UTF-8', 'windows-1252//TRANSLIT', $s); return $r === false ? $s : $r; };
        $pdf = new FPDF('P', 'mm', 'A4'); $pdf->SetMargins(20, 18, 20); $pdf->SetAutoPageBreak(true, 16); $pdf->AddPage();
        $W = $pdf->GetPageWidth() - 40; $cx = $pdf->GetPageWidth() / 2;
        $pdf->SetFont('Helvetica', 'B', 8); $pdf->SetTextColor(78, 103, 66); $pdf->Cell(0, 5, $enc('THE CONTINENTAL TABLE'), 0, 1, 'C');
        $pdf->Ln(1.5); $yy = $pdf->GetY(); $pdf->SetDrawColor(192, 85, 44); $pdf->SetLineWidth(0.9); $pdf->Line($cx - 9, $yy, $cx + 9, $yy); $pdf->Ln(4);
        $pdf->SetFont('Times', 'B', 26); $pdf->SetTextColor(31, 29, 24); $pdf->Cell(0, 11, $enc($a['title']), 0, 1, 'C');
        if (!empty($a['subtitle'])) { $pdf->SetFont('Times', 'I', 11.5); $pdf->SetTextColor(133, 124, 105); $pdf->Cell(0, 6, $enc($a['subtitle']), 0, 1, 'C'); }
        $pdf->Ln(2);
        if (!empty($a['meta'])) { $pdf->SetFont('Helvetica', 'B', 8.5); $pdf->SetTextColor(60, 81, 51); $pdf->Cell(0, 5, $enc(implode('    ' . chr(149) . '    ', $a['meta'])), 0, 1, 'C'); }
        $pdf->Ln(3); $yy = $pdf->GetY(); $pdf->SetDrawColor(224, 218, 201); $pdf->SetLineWidth(0.3); $pdf->Line(20, $yy, 20 + $W, $yy); $pdf->Ln(4);
        $sect = function ($t) use ($pdf, $enc) { $pdf->SetFont('Helvetica', 'B', 10); $pdf->SetTextColor(192, 85, 44); $pdf->Cell(0, 6, $enc($t), 0, 1, 'L'); $pdf->Ln(1); };
        $sect('INGREDIENTS');
        foreach ($a['groups'] as $g) {
            $pdf->Ln(1); $pdf->SetFont('Times', 'B', 10.5); $pdf->SetTextColor(60, 81, 51); $pdf->Cell(0, 6, $enc($g[0]), 0, 1, 'L');
            foreach ($g[1] as $it) { $pdf->SetFont('Times', '', 10); $pdf->SetTextColor(78, 103, 66); $pdf->Cell(5, 5.6, chr(149), 0, 0, 'C'); $pdf->SetTextColor(54, 50, 42); $pdf->MultiCell(0, 5.6, $enc($it), 0, 'L'); }
        }
        $pdf->Ln(3); $sect('METHOD'); $n = 1;
        foreach ($a['steps'] as $s) { $pdf->SetFont('Helvetica', 'B', 10); $pdf->SetTextColor(192, 85, 44); $pdf->Cell(6, 5.8, $n . '.', 0, 0, 'L'); $pdf->SetFont('Times', '', 10); $pdf->SetTextColor(54, 50, 42); $pdf->MultiCell(0, 5.8, $enc($s), 0, 'L'); $pdf->Ln(1.4); $n++; }
        if (!empty($a['tip'])) { $pdf->Ln(1); $y0 = $pdf->GetY(); $pdf->SetFillColor(227, 231, 214); $pdf->SetFont('Times', 'I', 10); $pdf->SetTextColor(60, 81, 51); $pdf->SetX(20); $pdf->MultiCell($W, 5.6, $enc('Tip ' . chr(149) . ' ' . $a['tip']), 0, 'L', true); $y1 = $pdf->GetY(); $pdf->SetFillColor(78, 103, 66); $pdf->Rect(20, $y0, 1.6, $y1 - $y0, 'F'); }
        $pdf->Ln(4); $yy = $pdf->GetY(); $pdf->SetDrawColor(224, 218, 201); $pdf->Line(20, $yy, 20 + $W, $yy); $pdf->Ln(3);
        $pdf->SetFont('Helvetica', '', 7.5); $pdf->SetTextColor(133, 124, 105); $pdf->Cell(0, 4, $enc('continentaltable.com   ' . chr(149) . '   Bold recipes and big flavour from across the Americas'), 0, 1, 'C');
        $bytes = $pdf->Output('S'); $up = wp_upload_dir(); $path = trailingslashit($up['path']) . $a['slug'] . '-recipe.pdf'; file_put_contents($path, $bytes);
        $aid = wp_insert_attachment(['post_mime_type' => 'application/pdf', 'post_title' => $a['title'] . ' Recipe Card', 'post_status' => 'inherit'], $path);
        $m = wp_generate_attachment_metadata($aid, $path); wp_update_attachment_metadata($aid, $m);
        return ['id' => $aid, 'url' => wp_get_attachment_url($aid), 'bytes' => strlen($bytes)];
    }
}
