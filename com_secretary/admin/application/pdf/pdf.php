<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary;

defined('_JEXEC') or die;

use Secretary\PDF\DomPDFStrategy;
use Secretary\PDF\MPDFStrategy;

class PDF
{

    private static $instance;
    private $_strategy;

    /**
     * Instance. Only open one object at the time
     * 
     * @return Object
     */
    public static function getInstance()
    {
        if (null === static::$instance)
        {
            static::$instance = new static();
        }

        return static::$instance;
    }

    public function setStrategy(PDF\IPDFStrategy $strategy)
    {
        $this->_strategy = $strategy;
    }

    public function getStrategy()
    {
        if ($this->_strategy === null)
		{
            $pdfParameter = Application::parameters()->get('pdf');
            
            if (isset($pdfParameter))
			{
                switch ($pdfParameter)
				{
                    case 'mpdf':
                        require_once SECRETARY_ADMIN_PATH . '/application/pdf/mpdf.php';
                        
return new MPDFStrategy;
                        break;
                    case 'dompdf':
                        require_once SECRETARY_ADMIN_PATH . '/application/pdf/dompdf.php';
                        
return new DomPDFStrategy;
                        break;
                }
            }
        }
        
        return $this->_strategy;
    }

    /**
     * Renders a PDF and sends it to the browser or, with $config['return'],
     * returns it (an e-mail attachment).
     *
     * @param   string  $html    Body
     * @param   string  $css     Style sheet
     * @param   array   $config  title, dpi, format, header, footer, margins, return
     *
     * @return  string|null  The PDF with $config['return']
     */
    public function execute($html, $css, $config = array())
    {
        $this->_strategy = $this->getStrategy();
        
        if ($this->_strategy !== null)
		{
            $this->setStrategy($this->_strategy);
        }
        else
		{
            throw new \Exception("No PDF library selected or installed");
        }

        if (
            isset($config['margins']) &&
            ((is_string($config['margins']) && strlen($config['margins']) > 0) || is_array($config['margins']))
        )
		{
            if (is_string($config['margins']))
            {
                $margins = explode(";", $config['margins']);
            }
            else
            {
                $margins = $config['margins'];
            }

            $config['mleft'] = isset($margins[0]) ? $margins[0] : 15;
            $config['mright'] = isset($margins[1]) ? $margins[1] : 15;
            $config['mtop'] = isset($margins[2]) ? $margins[2] : 10;
            $config['mbottom'] = isset($margins[3]) ? $margins[3] : 10;
        }

        if (!empty($config['return']))
        {
            return $this->_strategy->output($html, $css, $config);
        }

        ob_clean();
        $this->_strategy->output($html, $css, $config);
        ob_end_flush();

        return null;
    }
}

namespace Secretary\PDF;

interface IPDFStrategy
{
    /**
     * Sends the PDF to the browser or, with $config['return'], returns it.
     *
     * @return  string|null
     */
    public function output($html, $css, $config);
}