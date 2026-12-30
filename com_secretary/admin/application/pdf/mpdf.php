<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\PDF;

defined('_JEXEC') or die;

class MPDFStrategy implements IPDFStrategy
{

    public function output($html, $css, $config = array())
    {
        // mpdf/mpdf is installed into its own isolated Composer project under
        // libraries/mpdf-lib rather than libraries/vendor, so its autoloader
        // never touches (and can't clobber) Joomla core's own Composer autoload.
        $autoload = JPATH_LIBRARIES . '/mpdf-lib/vendor/autoload.php';
        
        if (!file_exists($autoload))
		{
            throw new \Exception('mPDF not exists');
        }
        require_once $autoload;

        $header = isset($config['header']) ? $config['header'] : '';
        $footer = isset($config['footer']) ? $config['footer'] : '';
        $format = isset($config['format']) ? \Secretary\Helpers\Templates::getPaperTitleFromFormat($config['format']) : 'A4';

        // Margins
        $left = isset($config['mleft']) ? $config['mleft'] : 15;
        $right = isset($config['mright']) ? $config['mright'] : 15;
        $top = isset($config['mtop']) ? $config['mtop'] : 10;
        $bottom = isset($config['mbottom']) ? $config['mbottom'] : 10;

        $mpdf = new \Mpdf\Mpdf([
            'format' => $format,
            'margin-top' => $top,
        ], self::offline());

        $mpdf->SetHTMLHeader($header, '0');
        $mpdf->SetHTMLFooter($footer, '0');
        $mpdf->SetTitle($config['title']);
        $mpdf->SetDisplayMode('fullpage');

        $mpdf->WriteHTML($css, 1);
        $mpdf->WriteHTML($html, 2);

        if (!empty($config))
		{
            if (isset($config['dpi']))
			{
                $mpdf->dpi = $config['dpi'];
            }
            
            if (isset($config['title']))
			{
                $mpdf->Bookmark($config['title']);
            }
        }

        if (!empty($config['return']))
		{
            return $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
        }

        $mpdf->Output();

        return null;
    }

    /**
     * mPDF's services that load nothing for a document: no request leaves
     * the server and no file of it is read. A template or a record's text
     * can name any address or path in an image or a stylesheet; Secretary
     * embeds its own images as data: URIs (Uploads::getUploadImage()),
     * which mPDF reads without them. mPDF takes the services from 8.1 on. The
     * addresses it opens without asking them are stopped in PDF::render().
     *
     * @return  \Mpdf\Container\ContainerInterface
     *
     * @throws  \Exception  With an older mPDF
     */
    private static function offline()
    {
        if (!interface_exists('\Mpdf\Http\ClientInterface') || !interface_exists('\Mpdf\File\LocalContentLoaderInterface')
            || !class_exists('\Mpdf\Container\SimpleContainer') || !class_exists('\Mpdf\PsrHttpMessageShim\Response'))
        {
            throw new \Exception('mPDF 8.1 or newer is needed');
        }

        return new \Mpdf\Container\SimpleContainer([
            // Every request refused; mPDF leaves the image or stylesheet out
            'httpClient' => new class implements \Mpdf\Http\ClientInterface
            {
                public function sendRequest(\Psr\Http\Message\RequestInterface $request): \Psr\Http\Message\ResponseInterface
                {
                    return new \Mpdf\PsrHttpMessageShim\Response(403);
                }
            },
            // Every file empty; mPDF leaves it out the same way
            'localContentLoader' => new class implements \Mpdf\File\LocalContentLoaderInterface
            {
                public function load($path): ?string
                {
                    return null;
                }
            },
        ]);
    }
}
