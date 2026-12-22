<?php
/**
 * @package   Plugin for adding Google Analytics to site.
 * @version   0.0.1
 * @author    https://www.brainforge.co.uk
 * @copyright Copyright (C) 2011-2026 Jonathan Brain. All rights reserved.
 * @license	 GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
 */

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;

// no direct access
defined('_JEXEC') or die;

class plgSystemBFGoogleAnalytics extends CMSPlugin
{
	protected $app;
	protected $autoloadLanguage = true;

	/*
	 */
	function __construct(&$subject, $config)
	{
		parent::__construct($subject, $config);

		$this->app = Factory::getApplication();
	}

	/*
	 */
	function onAfterRender()
	{
		if ($this->app->isClient('administrator'))
		{
			if ($this->params->get('showInAdmin') != 1) return;
		}
		else if (!$this->app->isClient('site')) return;

		if (!empty($_SERVER['SERVER_ADDR']) &&
			$this->params->get('showInDevelopment') != 1)
		{
			if ($_SERVER['SERVER_ADDR'] == @$_SERVER['REMOTE_ADDR']) return;
			if (substr($_SERVER["SERVER_ADDR"], 0, 2) == 'fd' ||
				substr($_SERVER["SERVER_ADDR"], 0, 2) == 'fe') return;

			$baseIP = explode('.', $_SERVER["SERVER_ADDR"]);
			switch ($baseIP[0])
			{
				case '127':
					return;
				case '192':
					if ($baseIP[1] == '168') return;
					break;
			}
		}

		$this->addTrackingCodes();

		$this->addGlobalTagManagerID();
	}

	/*
	 */
	protected function addGlobalTagManagerID()
	{
		$globaltagmanagerid = $this->params->get('globaltagmanagerid');
		if (empty($globaltagmanagerid)) return;

		$gtmCode = '
<!-- Global site tag (gtm.js) - Google Tag Manager -->
<script async src="https://www.googletagmanager.com/gtm.js?id=' . $globaltagmanagerid . '"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){ dataLayer.push(arguments); } gtag(\'js\', new Date());
</script>
';

		$this->addToHeader($gtmCode);
	}

	/*
	 */
	protected function addTrackingCodes()
	{
		$trackingcodes = (array)$this->params->get('trackingcodes', array());
		if (empty($trackingcodes)) return;

		$gaCode = '
<!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=' . reset($trackingcodes)->measurementid . '"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag(\'js\', new Date());
';

		foreach($trackingcodes as $trackingcode)
		{
			$gaCode .= "  gtag('config', '" . trim($trackingcode->measurementid) . "');\n";
		}

		$gaCode .= "</script>\n";

		$this->addToHeader($gaCode);
	}

	/*
	 */
	protected function addToHeader($code)
	{
		$buffer = $this->app->getBody();

		$pos = stripos($buffer, '<head');
		if ($pos === false) return;
		$pos = stripos($buffer, '>', $pos);
		if ($pos === false) return;
		$pos += 1;

		$buffer = substr($buffer, 0, $pos) . $code . substr($buffer, $pos);

		$this->app->setBody($buffer);
	}
}
?>