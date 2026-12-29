<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * TCPDF Wrapper.
 *
 * @package     local_aplpdf
 * @author      valery.fremaux@gmail.com
 * @copyright   2015 valery.fremaux@gmail.com
 * @license     https://www.gnu.org/copyleft/gpl.html GNU Public License
 */

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

$config = get_config('local_aplpdf');

// The core TCPDF library (lib/tcpdf) is always loaded FIRST and is the only TCPDF declaration.
// Core does not guard its own require, so we must never declare TCPDF ourselves.
require_once($CFG->libdir.'/pdflib.php');

if (!class_exists('local_pdf')) {

    if (!class_exists('VFTCPDF')) {
        if (!empty($config->enablelocalpdf)) {
            // This extends the core TCPDF class by the VFTCPDF class wrapper.
            require_once($CFG->dirroot.'/local/aplpdf/vftcpdf/tcpdf.php');

            // This defines local_pdf as available class for all plugins who knows it may exist.
            require_once($CFG->dirroot.'/local/aplpdf/vftcpdf/vfclassrouter.php');
        } else {
            require_once($CFG->dirroot.'/local/aplpdf/vftcpdf/standardclassrouter.php');
        }
    }

    /**
     * Decodes an html color to its RGB components.
     *
     * @param string $htmlcolor an html color as #RRGGBB
     * @param bool $reverse if true, the default color for an empty or invalid input is white instead of black.
     * @return array the red, green and blue components
     * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
     */
    function tcpdf_decode_html_color($htmlcolor, $reverse = false) {
        if (preg_match('/#([0-9A-Fa-f][0-9A-Fa-f])([0-9A-Fa-f][0-9A-Fa-f])([0-9A-Fa-f][0-9A-Fa-f])/', $htmlcolor, $matches)) {
            $r = hexdec($matches[1]);
            $g = hexdec($matches[2]);
            $b = hexdec($matches[3]);
            return [$r, $g, $b];
        }
        if ($reverse) {
            return [255, 255, 255];
        }
        return [0, 0, 0];
    }

    /**
     * Get the relative directory of a stored file in the file pool.
     *
     * @param string $contenthash the content hash of the file
     * @return string
     */
    function tcpdf_get_path_from_hash($contenthash) {
        // Detect is local file or not.
        $l1 = $contenthash[0].$contenthash[1];
        $l2 = $contenthash[2].$contenthash[3];
        return "$l1/$l2";
    }

    /**
     * Adds the standard pdf generation settings to the settings page of a plugin.
     *
     * @param admin_settingpage $settings the settings page
     * @param string $plugin the plugin component name
     * @param string $defaultdocument the default html template
     */
    function tcpdf_add_standard_plugin_settings(&$settings, $plugin, $defaultdocument = '') {
        $key = $plugin.'/pdfgeneration';
        $settings->add(new admin_setting_heading($key, get_string('configpdfgeneration', 'local_aplpdf'), ''));

        /*
         * If the calling plugin has an alternate rendering strategy, such as other document formats or an
         * online web rendering, it may use this setting to know if PDF docgen is available.
         */
        $key = $plugin.'/pdfenabled';
        $label = get_string('configpdfenabled', 'local_aplpdf');
        $desc = get_string('configpdfenabled_desc', 'local_aplpdf');
        $default = 0;
        $settings->add(new admin_setting_configcheckbox($key, $label, $desc, $default));

        /*
         * A Generic JSON formatted has array of properties. If JSON is not correctly parsed and
         * the content is not empty, an alternative INI like key=value list will be parsed.
         */
        $key = $plugin.'/printconfig';
        $label = get_string('configprintconfig', 'local_aplpdf');
        $desc = get_string('configprintconfig_desc', 'local_aplpdf');
        $default = '';
        $settings->add(new admin_setting_configtextarea($key, $label, $desc, $default));

        /*
         * Stores the default HTML template for rendering the document content
         * using writeHTML() primitive. the calling plugin may have it's own documenttype
         * specific templates and at least will have the default available in its own plugin scope.
         */
        $key = $plugin.'/defaulttemplate';
        $label = get_string('configdefaulttemplate', 'local_aplpdf');
        $desc = get_string('configdefaulttemplate_desc', 'local_aplpdf');
        $default = $defaultdocument;
        $settings->add(new admin_setting_configtextarea($key, $label, $desc, $default));

        /*
         * A watermark image as a JPEG image that will be printed in transparency in the background.
         * Note that watermark printing alters some HTML rendering functions such as TABLE cell backgrounds.
         */
        $key = $plugin.'/docwatermarkimage';
        $label = get_string('configdocwatermarkimage', 'local_aplpdf');
        $desc = get_string('configdocwatermarkimage_desc', 'local_aplpdf');
        $settings->add(new admin_setting_configstoredfile($key, $label, $desc, 'docwatermark'));

        /*
         * A simple logo image to print somewhere in the page. Will be usually an alternative
         * to a full width header image.
         */
        $key = $plugin.'/doclogoimage';
        $label = get_string('configdoclogoimage', 'local_aplpdf');
        $desc = get_string('configdoclogoimage_desc', 'local_aplpdf');
        $settings->add(new admin_setting_configstoredfile($key, $label, $desc, 'doclogo'));

        /*
         * A full width header image to print as header. Will print on all pages unless
         * the innerheader image is set. In that case will print only on the first page.
         */
        $key = $plugin.'/docheaderimage';
        $label = get_string('configdocheaderimage', 'local_aplpdf');
        $desc = get_string('configdocheaderimage_desc', 'local_aplpdf');
        $settings->add(new admin_setting_configstoredfile($key, $label, $desc, 'docheader'));

        /*
         * A full width header image to print as header in the inner pages. Will print on all pages unless
         * the first page.
         */
        $key = $plugin.'/docinnerheaderimage';
        $label = get_string('configdocinnerheaderimage', 'local_aplpdf');
        $desc = get_string('configdocinnerheaderimage_desc', 'local_aplpdf');
        $settings->add(new admin_setting_configstoredfile($key, $label, $desc, 'docinnerheader'));

        /*
         * A full width header image to print as header. Will print on all pages unless
         * the innerheader image is set. In that case will print only on the first page.
         */
        $key = $plugin.'/docfooterimage';
        $label = get_string('configdocfooterimage', 'local_aplpdf');
        $desc = get_string('configdocfooterimage_desc', 'local_aplpdf');
        $settings->add(new admin_setting_configstoredfile($key, $label, $desc, 'docfooter'));

        /*
         * A full width header image to print as header. Will print on all pages unless
         * the innerheader image is set. In that case will print only on the first page.
         */
        $key = $plugin.'/docinnerfooterimage';
        $label = get_string('configdocinnerfooterimage', 'local_aplpdf');
        $desc = get_string('configdocinnerfooterimage_desc', 'local_aplpdf');
        $settings->add(new admin_setting_configstoredfile($key, $label, $desc, 'docinnerfooter'));
    }

    /**
     * Sends text to output given the following params.
     *
     * @param TCPDF $pdf
     * @param int $x horizontal position
     * @param int $y vertical position
     * @param string $align L=left, C=center, R=right
     * @param string $font any available font in font directory
     * @param string $style ''=normal, B=bold, I=italic, U=underline
     * @param int $size font size in points
     * @param string $text the text to print
     */
    function tcpdf_print_text($pdf, $x, $y, $align, $font = 'freeserif', $style = '', $size = 10, $text = '') {
        $pdf->setFont($font, $style, $size);
        $pdf->SetXY($x, $y);
        $pdf->writeHTMLCell(0, 0, '', '', $text, 0, 0, 0, true, $align);
    }

    /**
     * Sends text to output given the following params.
     *
     * @param TCPDF $pdf
     * @param int $w box width
     * @param int $x horizontal position
     * @param int $y vertical position
     * @param string $align L=left, C=center, R=right
     * @param string $font any available font in font directory
     * @param string $style ''=normal, B=bold, I=italic, U=underline
     * @param int $size font size in points
     * @param string $text the text to print
     */
    function tcpdf_print_textbox($pdf, $w, $x, $y, $align, $font = 'freeserif', $style = '', $size = 10, $text = '') {
        $pdf->setFont($font, $style, $size);
        $pdf->SetXY($x, $y);
        $pdf->writeHTMLCell($w, 0, '', '', $text, 0, 2, 0, true, $align);
    }

    /**
     * Creates rectangles for line border for A4 size paper.
     *
     * @param stdClass $pdf
     */
    function tcpdf_draw_frame($pdf) {

        $config = get_config('local_shop');
        $printconfig = json_decode($config->printconfig);

        if (@$printconfig->bordercolor > 0) {
            if ($printconfig->bordercolor == 1) {
                $color = [0, 0, 0]; // Black.
            }
            if ($printconfig->bordercolor == 2) {
                $color = [153, 102, 51]; // Brown.
            }
            if ($printconfig->bordercolor == 3) {
                $color = [0, 51, 204]; // Blue.
            }
            if ($printconfig->bordercolor == 4) {
                $color = [0, 180, 0]; // Green.
            }

            // Create outer line border in selected color.
            $pdf->SetLineStyle(['width' => 1.5, 'color' => $color]);
            $pdf->Rect(10, 10, 190, 277);
            // Create middle line border in selected color.
            $pdf->SetLineStyle(['width' => 0.2, 'color' => $color]);
            $pdf->Rect(13, 13, 184, 271);
            // Create inner line border in selected color.
            $pdf->SetLineStyle(['width' => 1.0, 'color' => $color]);
            $pdf->Rect(16, 16, 178, 265);
        }
    }

    /**
     * Creates rectangles for line border for letter size paper.
     *
     * @param stdClass $pdf
     */
    function tcpdf_draw_frame_letter($pdf) {

        $config = get_config('local_aplpdf');
        $printconfig = json_decode($config->printconfig);

        if (($printconfig->bordercolor ?? 0) > 0) {
            if ($printconfig->bordercolor == 1) {
                $color = [0, 0, 0]; // Black.
            }
            if ($printconfig->bordercolor == 2) {
                $color = [153, 102, 51]; // Brown.
            }
            if ($printconfig->bordercolor == 3) {
                $color = [0, 51, 204]; // Blue.
            }
            if ($printconfig->bordercolor == 4) {
                $color = [0, 180, 0]; // Green.
            }
            // Create outer line border in selected color.
            $pdf->SetLineStyle(['width' => 1.5, 'color' => $color]);
            $pdf->Rect(25, 20, 561, 751);
            // Create middle line border in selected color.
            $pdf->SetLineStyle(['width' => 0.2, 'color' => $color]);
            $pdf->Rect(40, 35, 531, 721);
            // Create inner line border in selected color.
            $pdf->SetLineStyle(['width' => 1.0, 'color' => $color]);
            $pdf->Rect(51, 46, 509, 699);
        }
    }

    /**
     * Prints the first image of a file area, in PNG or JPG formats.
     *
     * @param TCPDF $pdf the pdf document
     * @param context $context the context of the file area
     * @param string $component the component of the file area
     * @param string $filearea the file area name
     * @param int $itemid the item id of the file area
     * @param int $x x position
     * @param int $y y position
     * @param int $w the width
     * @param int $h the height
     */
    function tcpdf_print_image(
        $pdf,
        $context,
        $component,
        $filearea,
        $itemid = 0,
        $x = 0,
        $y = 0,
        $w = 0,
        $h = 0
    ) {
        $fs = get_file_storage();

        $files = $fs->get_area_files($context->id, $component, $filearea, $itemid, 'itemid, filepath, filename', false);
        $f = array_pop($files);
        if (!$f) {
            return;
        }

        $contenthash = $f->get_contenthash();
        $uploadpath = tcpdf_path_from_hash($contenthash).'/'.$contenthash;

        if (file_exists($uploadpath)) {
            $pdf->Image($uploadpath, $x, $y, $w, $h);
        }
    }

    /**
     * Utility to print a QRCode in pdf documents pre-choosing QRCode style and options.
     *
     * @param TCPDF $pdf
     * @param string $code unused, kept for the existing callers
     * @param string|moodle_url $targeturl
     * @param int $x
     * @param int $y
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    function tcpdf_print_qrcode($pdf, $code, $targeturl, $x, $y) {
        $style = [
            'border' => 2,
            'vpadding' => 'auto',
            'hpadding' => 'auto',
            'fgcolor' => [0, 0, 0],
            'bgcolor' => [255, 255, 255], // False.
            'module_width' => 1, // Width of a single module in points.
            'module_height' => 1, // Height of a single module in points.
        ];

        $pdf->write2DBarcode(''.$targeturl, 'QRCODE,H', $x, $y, 35, 35, $style, 'N');
    }

    /**
     * Retrieve the directory of a stored file from its content hash.
     *
     * @param string $contenthash the content hash of the file
     * @param bool $fullpath if true, only the path relative to the file pool is returned
     * @return string the path
     * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
     */
    function tcpdf_path_from_hash($contenthash, $fullpath = false) {
        global $CFG;

        $l1 = $contenthash[0].$contenthash[1];
        $l2 = $contenthash[2].$contenthash[3];
        if ($fullpath) {
            return "$l1/$l2";
        } else {
            return $CFG->dataroot."/filedir/$l1/$l2";
        }
    }
}
