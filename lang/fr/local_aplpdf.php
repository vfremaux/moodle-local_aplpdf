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
 * Language file.
 *
 * @package     local_aplpdf
 * @author      valery.fremaux@gmail.com
 * @copyright   2015 valery.fremaux@gmail.com
 * @license     https://www.gnu.org/copyleft/gpl.html GNU Public License
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

$string['configdefaulttemplate'] = 'Modèle de document par défaut';
$string['configdefaulttemplate_desc'] = 'Un modèle de document par défaut pour le plugin. Certains plugins pourront utiliser des modèles spécifiques.';
$string['configdocborderimage'] = 'Image des bordures';
$string['configdocfooterimage'] = 'Pied de page';
$string['configdocheaderimage'] = 'Image d\'en-tête';
$string['configdocinnerfooterimage'] = 'Pied de page intérieur';
$string['configdocinnerheaderimage'] = 'En tête intérieure';
$string['configdoclogoimage'] = 'Image de logo';
$string['configdocwatermarkimage'] = 'Image de Filigranne.';
$string['configenablelocalpdf'] = 'Activer la version locale de tcpdf';
$string['configenablelocalpdf_desc'] = 'Active la version locale de TCPDF avec des polices et fonctionnalités en plus. Ceci nécessite de protéger la distribution standard. Plus d\'informations dans le fichier README.txt.';
$string['configpdfenabled'] = 'Activer l\'édition PDF';
$string['configpdfenabled_desc'] = 'Active la génération en PDF des factures et autres documents de la boutique';
$string['configpdfgeneration'] = 'Paramètres de génération PDF';
$string['configprintconfig'] = 'Configuration générale des documents';
$string['configprintconfig_desc'] = 'Une structure sérialisée d\'attributs de positionnement et de rendu';
$string['pluginname'] = 'Librairies PDF additionnelles pour les plugins APL';
