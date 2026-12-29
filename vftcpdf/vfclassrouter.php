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
 * Defines local_pdf as an extension of VFTCPDF, when the local pdf library is enabled.
 *
 * @package     local_aplpdf
 * @author      Valery Fremaux (valery.fremaux@gmail.com)
 * @copyright   Vy-Shane Sin Fat
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid
// Method names follow the TCPDF API they override or extend, and are called by other plugins.
// phpcs:disable moodle.NamingConventions.ValidFunctionName.LowercaseMethod
// The local_pdf class has two alternate definitions, only one of them being loaded by tcpdflib.php.
// phpcs:disable Generic.Classes.DuplicateClassName.Found

if (!class_exists('local_pdf')) {
    /**
     * Wrapper class that extends TCPDF (lib/tcpdf/tcpdf.php).
     * Moodle customisations are done here.
     *
     * @package     local_aplpdf
     * @copyright   Vy-Shane Sin Fat
     * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
     * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
     */
    class local_pdf extends VFTCPDF {
        /**
         * Class constructor
         *
         * See the parent class documentation for the parameters info.
         *
         * @param string $orientation page orientation
         * @param string $unit user measure unit
         * @param string|array $format page format
         * @param bool $unicode true if the input text is unicode
         * @param string $encoding charset encoding
         * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
         */
        public function __construct(
            $orientation = 'P',
            $unit = 'mm',
            $format = 'A4',
            $unicode = true,
            $encoding = 'UTF-8'
        ) {
            make_cache_directory('tcpdf');

            parent::__construct($orientation, $unit, $format, $unicode, $encoding);

            // Theses replace the tcpdf's config/lang/ definitions.
            $this->l['w_page']          = get_string('page');
            $this->l['a_meta_language'] = current_language();
            $this->l['a_meta_charset']  = 'UTF-8';
            $this->l['a_meta_dir']      = get_string('thisdirection', 'langconfig');
        }

        /**
         * Send the document to a given destination: string, local file or browser.
         * In the last case, the plug-in may be used (if present) or a download ("Save as" dialog box) may be forced.<br />
         * The method first calls Close() if necessary to terminate the document.
         *
         * The destination can take one of the following values:
         * - I: send the file inline to the browser (default). The given name is used by the "Save as" option.
         * - D: send to the browser and force a file download with the given name.
         * - F: save to a local server file with the given name.
         * - S: return the document as a string (name is ignored).
         * - FI: equivalent to F + I option.
         * - FD: equivalent to F + D option.
         * - E: return the document as base64 mime multi-part email attachment (RFC 2045).
         *
         * @param string $name The name of the file when saved. Special characters are removed and blanks
         * are replaced with the underscore character.
         * @param string $dest Destination where to send the document.
         * @return string
         */
        public function Output($name = 'doc.pdf', $dest = 'I') {
            $olddebug = error_reporting(0);
            $result = parent::output($name, $dest);
            error_reporting($olddebug);
            return $result;
        }

        /**
         * Is this font family one of core fonts?
         * @param string $fontfamily
         * @return bool
         */
        public function is_core_font_family($fontfamily) {
            return isset($this->CoreFonts[$fontfamily]);
        }

        /**
         * Returns list of font families and types of fonts.
         *
         * @return array multidimensional array with font families as keys and B, I, BI and N as values.
         * @SuppressWarnings(PHPMD.CyclomaticComplexity)
         * @SuppressWarnings(PHPMD.NPathComplexity)
         */
        public function get_font_families() {
            $families = [];
            foreach ($this->fontlist as $font) {
                if (core_text::strpos($font, 'uni2cid') === 0) {
                    // This is not an font file.
                    continue;
                }
                if (core_text::strpos($font, 'cid0') === 0) {
                    // These do not seem to work with utf-8, better ignore them for now.
                    continue;
                }
                if (core_text::substr($font, -2) === 'bi') {
                    $family = core_text::substr($font, 0, -2);
                    if (in_array($family, $this->fontlist)) {
                        $families[$family]['BI'] = 'BI';
                        continue;
                    }
                }
                if (core_text::substr($font, -1) === 'i') {
                    $family = core_text::substr($font, 0, -1);
                    if (in_array($family, $this->fontlist)) {
                        $families[$family]['I'] = 'I';
                        continue;
                    }
                }
                if (core_text::substr($font, -1) === 'b') {
                    $family = core_text::substr($font, 0, -1);
                    if (in_array($family, $this->fontlist)) {
                        $families[$family]['B'] = 'B';
                        continue;
                    }
                }
                // This must be a Family or incomplete set of fonts present.
                $families[$font]['R'] = 'R';
            }

            // Sort everything consistently.
            ksort($families);
            foreach (array_keys($families) as $k) {
                krsort($families[$k]);
            }

            return $families;
        }
    }
}
