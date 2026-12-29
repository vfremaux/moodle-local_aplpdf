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
 * VFTCPDF, a subclass of the TCPDF library with extra fonts and custom printable objects.
 *
 * TCPDF (http://www.tcpdf.org) is Copyright (C) 2002-2018 Nicola Asuni - Tecnick.com LTD, and is
 * distributed under the GNU-LGPL v3 (http://www.gnu.org/copyleft/lesser.html).
 *
 * @package     local_aplpdf
 * @author      Nicola Asuni - Tecnick.com LTD (TCPDF)
 * @author      Valery Fremaux (valery.fremaux@gmail.com)
 * @copyright   2015 Valery Fremaux (https://www.activeprolearn.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid
// Method names follow the TCPDF API they override or extend, and are called by other plugins.
// phpcs:disable moodle.NamingConventions.ValidFunctionName.LowercaseMethod

/*
 * The TCPDF library is ALWAYS the one shipped with Moodle core (lib/tcpdf), loaded through lib/pdflib.php,
 * which also defines the K_* configuration constants. This plugin does not ship its own copy of TCPDF
 * any more, so that no class precedence conflict is possible. VFTCPDF is a pure subclass of core TCPDF.
 */
require_once($CFG->libdir.'/pdflib.php');

/**
 * Extends the core TCPDF class with extra fonts, and header, footer, watermark, logo and QR code objects.
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class VFTCPDF extends TCPDF {
    /** @var string the page format. */
    protected $docformat = 'A4';

    /** @var string the page orientation. */
    protected $docorientation = 'P';

    /** @var int the image scale. */
    protected $imagescale = 2;

    /** @var int|float drawing start base, horizontal position. */
    protected $basex = 10;

    /** @var int|float drawing start base, vertical position. */
    protected $basey = 10;

    /** @var int|float drawing base width. */
    protected $basew = 0;

    /** @var array an associative array of printable objects parameters. */
    protected $objects;

    /**
     * Get the page orientation.
     *
     * @return string
     */
    public function getDocOrientation() {
        return $this->docorientation;
    }

    /**
     * Get the page format.
     *
     * @return string
     */
    public function getDocFormat() {
        return $this->docformat;
    }

    /**
     * Fills the list of available fonts with the core fonts and the extra fonts of local/aplpdf/fonts.
     *
     * The list is used by TCPDF to accept the font-family names of html content, so that the extra
     * fonts can be used in writeHTML() without being registered beforehand.
     */
    protected function getFontsList() {
        global $CFG;

        parent::getFontsList();
        foreach (glob($CFG->dirroot.'/local/aplpdf/fonts/*.php') as $file) {
            $font = strtolower(basename($file, '.php'));
            if (!in_array($font, $this->fontlist)) {
                $this->fontlist[] = $font;
            }
        }
    }

    /**
     * Resolves the extra fonts of local/aplpdf/fonts on demand.
     *
     * When no font file is given (setFont() or a css font-family in writeHTML()), a family shipped by the
     * plugin is loaded from local/aplpdf/fonts, which takes precedence over lib/tcpdf/fonts. If the requested
     * bold or italic variant is not shipped (firasans only has a regular file), the variant path does not
     * exist and TCPDF falls back to the regular file of the same directory, simulating the style.
     * Only the fonts really used are thus loaded and embedded in the document.
     *
     * @param string $family font family name
     * @param string $style font style (B, I, BI, U, D, O)
     * @param string $fontfile font definition file
     * @param mixed $subset font subsetting mode
     * @return array font data
     */
    public function AddFont($family, $style = '', $fontfile = '', $subset = 'default') {
        global $CFG;

        if (empty($fontfile) && !empty($family)) {
            // Normalise the family and style the same way TCPDF does.
            $fam = $family;
            $st = strtoupper($style ?? '');
            if (substr($fam, -1) == 'I') {
                $st .= 'I';
                $fam = substr($fam, 0, -1);
            }
            if (substr($fam, -1) == 'B') {
                $st .= 'B';
                $fam = substr($fam, 0, -1);
            }
            $fam = strtolower(str_replace(' ', '', $fam));

            $fontdir = $CFG->dirroot.'/local/aplpdf/fonts/';
            if ($fam !== '' && file_exists($fontdir.$fam.'.php')) {
                $suffix = ((strpos($st, 'B') !== false) ? 'b' : '').((strpos($st, 'I') !== false) ? 'i' : '');
                $fontfile = $fontdir.$fam.$suffix.'.php';
            }
        }

        return parent::AddFont($family, $style, $fontfile, $subset);
    }

    /**
     * Add extra inits such as non standard fonts, customobjects
     *
     * @param object $printconfig local configuration coming from calling plugin.
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     */
    public function init($printconfig) {
        $this->setImageScale($this->imagescale);

        $config = get_config('local_aplpdf');
        $fs = get_file_storage();
        $context = context_system::instance();

        if (!empty($config->enablelocalpdf)) {

            // Extra fonts of local/aplpdf/fonts are no longer registered here but on demand by AddFont().
            // Registering all of them made every document load and embed about 40 font families.

            $x = $this->basex;
            $y = $this->basey;

            // Replace base by margins.
            if (!empty($printconfig->marginx)) {
                $x = $printconfig->marginx;
            }
            if (!empty($printconfig->marginy)) {
                $y = $printconfig->marginy;
            }

            $this->setBaseX($x);
            $this->setBaseY($y);
            $this->setBaseW($this->getPageWidth() - (2 * $y) - 10);

            // Some standard graphic objects.
            $wmark = new StdClass();
            $wmark->x = $this->getBaseX();
            $wmark->y = $this->getBaseY();
            $wmark->w = $this->getPageWidth() - ($wmark->x * 2);
            $wmark->h = $this->getPageHeight() - ($wmark->y * 2);

            if (!empty($printconfig->watermarkx)) {
                $wmark->x = $printconfig->watermarkx;
            }
            if (!empty($printconfig->watermarky)) {
                $wmark->y = $printconfig->watermarky;
            }
            if (!empty($printconfig->watermarkw)) {
                $wmark->w = $printconfig->watermarkw;
            }
            if (!empty($printconfig->watermarkh)) {
                $wmark->h = $printconfig->watermarkh;
            }

            if (!$fs->is_area_empty($context->id, $printconfig->plugin, 'docwatermark', 0)) {
                $files = $fs->get_area_files($context->id, $printconfig->plugin, 'docwatermark', 0, 'filename', true);
                $file = array_pop($files);
                $wmark->image = $file;
            }

            $this->addCustomObject('wmark', $wmark);

            // This is a default 'header' custom object, if not overriden after init.

            $header = new StdClass();
            $header->x = $this->basex;
            $header->y = $this->basey;
            $header->w = $this->getPageWidth() - (2 * $this->basex);
            $header->h = '';

            if (!empty($printconfig->headerx)) {
                $header->x = $printconfig->headerx;
            }
            if (!empty($printconfig->headery)) {
                $header->y = $printconfig->headery;
            }
            if (!empty($printconfig->headerw)) {
                $header->w = $printconfig->headerw;
            }
            if (!empty($printconfig->headerh)) {
                $header->h = $printconfig->headerh;
            }

            if (!$fs->is_area_empty($context->id, $printconfig->plugin, 'docheader', 0)) {
                $files = $fs->get_area_files($context->id, $printconfig->plugin, 'docheader', 0, 'filename', true);
                $file = array_pop($files);
                $header->image = $file;
            }
            $this->addCustomObject('header', $header);

            // This is a default 'innerheader' custom object, if not overriden after init.

            $innerheader = clone($header);
            if (!$fs->is_area_empty($context->id, $printconfig->plugin, 'docinnerheader', 0)) {
                $files = $fs->get_area_files($context->id, $printconfig->plugin, 'docinnerheader', 0, 'filename', true);
                $file = array_pop($files);
                $innerheader->image = $file;
                $this->addCustomObject('innerheader', $innerheader);
            }

            // This is a default 'footer' custom object, if not overriden after init.

            $footer = new StdClass();
            $footer->x = $this->basex;
            $footer->y = $this->getPageHeight() - (2 * $this->basey);
            $footer->w = $this->getPageWidth() - (2 * $this->basey);
            $footer->h = 0;

            if (!empty($printconfig->footerx)) {
                $footer->x = $printconfig->footerx;
            }
            if (!empty($printconfig->footery)) {
                $footer->y = $printconfig->footery;
            }
            if (!empty($printconfig->footerw)) {
                $footer->w = $printconfig->footerw;
            }
            if (!empty($printconfig->footerh)) {
                $footer->h = $printconfig->footerh;
            }

            if (!$fs->is_area_empty($context->id, $printconfig->plugin, 'docfooter', 0)) {
                $files = $fs->get_area_files($context->id, $printconfig->plugin, 'docfooter', 0, 'filename', true);
                $file = array_pop($files);
                $footer->image = $file;
            }

            $this->addCustomObject('footer', $footer);

            $innerfooter = clone($footer);
            if (!$fs->is_area_empty($context->id, $printconfig->plugin, 'docinnerfooter', 0)) {
                $files = $fs->get_area_files($context->id, $printconfig->plugin, 'docinnerfooter', 0, 'filename', true);
                $file = array_pop($files);
                $innerfooter->image = $file;
                $this->addCustomObject('innerfooter', $innerfooter);
            }

            $logo = new StdClass();
            $logo->x = $this->getBaseX();
            $logo->y = $this->getBaseY();
            $logo->w = '';
            $logo->h = '';

            if (!empty($printconfig->logox)) {
                $logo->x = $printconfig->logox;
            }
            if (!empty($printconfig->logoy)) {
                $logo->y = $printconfig->logoy;
            }
            if (!empty($printconfig->logow)) {
                $logo->w = $printconfig->logow;
            }
            if (!empty($printconfig->logoh)) {
                $logo->h = $printconfig->logoh;
            }
            if (!$fs->is_area_empty($context->id, $printconfig->plugin, 'doclogo', 0)) {
                $files = $fs->get_area_files($context->id, $printconfig->plugin, 'doclogo', 0, 'filename', true);
                $file = array_pop($files);
                $logo->image = $file;
                $this->addCustomObject('logo', $logo);
            }
        } else {
            debug_trace("Using standard TCPDF");
        }
    }

    /**
     * Registers a printable object. Headers and footers also setup the page margins.
     *
     * @param string $objectname the object name
     * @param object $data the object position, size and image
     */
    public function addCustomObject($objectname, $data) {
        $this->objects[$objectname] = $data;
        if (($objectname == 'header') || ($objectname == 'innerheader')) {
            if (!empty($data->h)) {
                $this->setTopMargin($data->h + $this->basex + 10);
                $this->setPrintHeader(true);
            }
        }

        if (($objectname == 'footer') || ($objectname == 'innerfooter')) {
            $breakpoint = $this->basey;
            if (!empty($data->h)) {
                $breakpoint = $this->basey + $data->h;
                $this->setPrintFooter(true);
                $this->SetAutoPageBreak(true, $breakpoint);
            }
        }
    }

    /**
     * Set the drawing base horizontal position.
     *
     * @param int|float $x the horizontal position
     */
    public function setBaseX($x) {
        $this->basex = $x;
    }

    /**
     * Set the drawing base vertical position.
     *
     * @param int|float $y the vertical position
     */
    public function setBaseY($y) {
        $this->basey = $y;
    }

    /**
     * Set the drawing base width.
     *
     * @param int|float $w the width
     */
    public function setBaseW($w) {
        $this->basew = $w;
    }

    /**
     * Get a registered printable object.
     *
     * @param string $objectname the object name
     * @return object|null the object, or null if not registered
     */
    public function getCustomObject($objectname) {
        if (array_key_exists($objectname, $this->objects)) {
            return $this->objects[$objectname];
        }
        return null;
    }

    /**
     * Get the drawing base horizontal position.
     *
     * @return int|float
     */
    public function getBaseX() {
        return $this->basex;
    }

    /**
     * Get the drawing base vertical position.
     *
     * @return int|float
     */
    public function getBaseY() {
        return $this->basey;
    }

    /**
     * Get the drawing base width.
     *
     * @return int|float
     */
    public function getBaseW() {
        return $this->basew;
    }

    /**
     * Prints the page header.
     */
    public function Header() {

        $headerimagekey = 'header';
        if ($this->getAliasNumPage() > 1) {
            $headerimagekey = 'innerheader';
            if (!isset($this->objects[$headerimagekey]->image) && isset($this->objects['header']->image)) {
                $headerimagekey = 'header';
            }
        }

        if (isset($this->objects[$headerimagekey]->image)) {

            $filepathname = $this->objects[$headerimagekey]->image->get_contenthash();

            $uploadpath = tcpdf_path_from_hash($filepathname).'/'.$filepathname;

            $obj = $this->objects[$headerimagekey];

            if (!is_numeric($obj->w)) {
                $obj->w = $this->getPageWidth() - ($this->basex * 2);
            }

            // Uploaded path will superseed.
            if (file_exists($uploadpath)) {
                $this->Image($uploadpath, $this->basex, $this->basey, $obj->w, $obj->h);
            }

            if (is_numeric($obj->h)) {
                $this->setY($this->basey + $obj->h);
            } else {
                $this->setY($this->basey);
            }
        }
    }

    /**
     * Prints the page footer and the watermark.
     */
    public function Footer() {
        $footerimagekey = 'footer';
        if ($this->getAliasNumPage() > 1) {
            $footerimagekey = 'innerfooter';
            if (!isset($this->objects[$footerimagekey]->image) && isset($this->objects['footer']->image)) {
                $footerimagekey = 'footer';
            }
        }

        if (isset($this->objects[$footerimagekey]->image)) {

            $filepathname = $this->objects[$footerimagekey]->image->get_contenthash();

            $uploadpath = tcpdf_path_from_hash($filepathname).'/'.$filepathname;

            $obj = $this->objects[$footerimagekey];

            if (!is_numeric($obj->w)) {
                $obj->w = $this->getPageWidth() - ($this->basex * 2);
            }

            if (!is_numeric($obj->h)) {
                $obj->h = 0;
            }

            // Uploaded path will superseed.
            if (file_exists($uploadpath)) {
                $this->setY($obj->y);
                $this->Image($uploadpath, $this->basex, '', $obj->w, $obj->h);
                $this->setY($obj->y + 10);
            }
            $this->SetFont('helvetica', 'I', 8);
            $this->setX($this->basex + 10);
            $pagenum = 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages();
            $this->Cell($obj->w, $obj->h - 2, $pagenum, 0, false, 'C', 0, '', 0, false, 'T', 'B');
        }

        $this->renderWatermark();
    }

    /**
     * Renders a semi-opaque (light print) watermark if has been setup.
     */
    public function renderWatermark() {

        if (empty($this->objects['wmark']->image)) {
            return;
        }

        // Disable page break.
        $pb = $this->getAutoPageBreak();
        $bm = $this->getBreakMargin();
        $this->setAutoPageBreak(false);

        // Set alpha to semi-transparency.
        $this->SetAlpha(0.2);
        $x = $this->objects['wmark']->x;
        $y = $this->objects['wmark']->y;
        $w = $this->objects['wmark']->w;
        $h = $this->objects['wmark']->h;

        $filepathname = $this->objects['wmark']->image->get_contenthash();
        $uploadpath = tcpdf_path_from_hash($filepathname).'/'.$filepathname;

        $this->Image($uploadpath, $x, $y, $w, $h);
        // Restore.
        $this->setAutoPageBreak($pb, $bm);
    }

    /**
     * Renders the logo if has been setup.
     */
    public function renderLogo() {
        $this->renderCustomObject('logo');
    }

    /**
     * Renders the image of a registered printable object.
     *
     * @param string $objname the object name
     * @param int|float $alpha the opacity, from 0 to 1
     */
    public function renderCustomObject($objname, $alpha = 1) {

        if (empty($this->objects[$objname]->image)) {
            return;
        }

        // Set alpha to semi-transparency.
        $this->SetAlpha($alpha);
        $x = $this->objects[$objname]->x;
        $y = $this->objects[$objname]->y;
        $w = @$this->objects[$objname]->w;
        $h = @$this->objects[$objname]->h;

        $filepathname = $this->objects[$objname]->image->get_contenthash();
        $uploadpath = tcpdf_path_from_hash($filepathname).'/'.$filepathname;

        $this->Image($uploadpath, $x, $y, $w, $h);
    }

    /**
     * Renders a QRCode object
     *
     * @param string|moodle_url $codeurl the content of the QR code
     */
    public function renderQRCode($codeurl) {
        if (empty($this->objects['qrcode'])) {
            return;
        }

        $style = [
            'border' => 2,
            'vpadding' => 'auto',
            'hpadding' => 'auto',
            'fgcolor' => [0, 0, 0],
            'bgcolor' => [255, 255, 255], // False.
            'module_width' => 1, // Width of a single module in points.
            'module_height' => 1, // Height of a single module in points.
        ];

        $this->SetAlpha(1); // Full opaque.
        $x = $this->objects['qrcode']->x;
        $y = $this->objects['qrcode']->y;
        if (isset($this->objects['qrcode']->w) && is_numeric($this->objects['qrcode']->w)) {
            $w = $this->objects['qrcode']->w;
        } else {
            $w = 50;
        }
        if (isset($this->objects['qrcode']->h) && is_numeric($this->objects['qrcode']->h)) {
            $h = $this->objects['qrcode']->h;
        } else {
            $h = 50;
        }
        $this->write2DBarcode(''.$codeurl, 'QRCODE,H', $x, $y, $w, $h, $style, 'N');
    }
}
