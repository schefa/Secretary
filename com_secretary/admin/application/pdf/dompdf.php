<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\PDF;

defined('_JEXEC') or die;

use Dompdf\Dompdf;

class DomPDFStrategy implements IPDFStrategy
{
    /**
     * The oldest Dompdf that loads nothing from elsewhere. The ones before it
     * show a picture file of the server that an SVG image names by its path
     * (CVE-2026-56722), whatever their options say.
     */
    private const MINIMUM = '3.1.6';

    public function output($html, $css, $config = array())
    {

        $header = (isset($config['header']) && strlen($config['header']) > 0) ? '<div id="dompdf_header">' . $config['header'] . '</div>' : '';
        $footer = (isset($config['footer']) && strlen($config['footer']) > 0) ? '<div id="dompdf_footer">' . $config['footer'] . '</div>' : '';
        $left = isset($config['mleft']) ? $config['mleft'] : 15;
        $right = isset($config['mright']) ? $config['mright'] : 15;
        $top = isset($config['mtop']) ? $config['mtop'] : 10;
        $bottom = isset($config['mbottom']) ? $config['mbottom'] : 10;

        $input = '<html><head><meta http-equiv="Content-Type" content="text/html;">
<style type="text/css">
@page{margin-left:' . $left . 'mm;margin-right:' . $right . 'mm;margin-top:' . $top . 'mm;margin-bottom:' . $bottom . 'mm;}
    
#dompdf_header { position: fixed; left:0; top: -' . $top . 'mm;right:0;height:' . $top . 'mm;}
#dompdf_footer { position: fixed; left:0;bottom:0;right:0;}
#dompdf_footer .page:after { content: counter(page, upper-roman); }
' . $css . '</style></head><body>';

        $input .= $header . $footer . '<div id="dompdf_content">' . $html . '</div></body></html>';

        // dompdf/dompdf is installed into its own isolated Composer project
        // under libraries/dompdf-lib, same as mpdf-lib - falls back to the
        // older manual (non-Composer) bundle's autoload.inc.php under
        // libraries/dompdf for installs done that way.
        $autoload = JPATH_LIBRARIES . '/dompdf-lib/vendor/autoload.php';

        if (!file_exists($autoload))
		{
            $autoload = JPATH_LIBRARIES . '/dompdf/autoload.inc.php';
        }

        if (!file_exists($autoload))
		{
            throw new \Exception('Dompdf not exists');
        }
        require_once $autoload;

        // Nothing loaded from elsewhere for a document, as with mPDF (see
        // MPDFStrategy::offline()), and no JavaScript in the PDF
        $dompdf = new Dompdf(['isRemoteEnabled' => false, 'isJavascriptEnabled' => false]);

        // "dompdf 3.1.6"; one that names no release number is refused, too
        $version = preg_match('/^dompdf (\d+(?:\.\d+)*)/', $dompdf->version, $match) ? $match[1] : '0';

        if (version_compare($version, self::MINIMUM, '<'))
        {
            throw new \Exception('Dompdf ' . self::MINIMUM . ' or newer is needed');
        }

        $format = isset($config['format']) ? \Secretary\Helpers\Templates::getPaperTitleFromFormat($config['format'], true) : 'A4';
        $dompdf->setPaper($format['t'], $format['p']);

        $dompdf->loadHtml($input);
        $dompdf->render();

        $dompdf->add_info('Title', $config['title']);

        if (!empty($config['return']))
		{
            return $dompdf->output();
        }

        $dompdf->stream('', array('Attachment' => 0));

        return null;
    }
}