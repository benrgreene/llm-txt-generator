<?php 
/** 
 * @wordpress-plugin 
 * Plugin Name: LLM TXT Generator
 * Description: Build and deploy an llm.txt file to your site
 * Version: 1
 * Author: Ben Greene
 * Author URI: https://benrgreene.com
 * License: GPL v2 or later 
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt 
 */

require_once __DIR__ . '/utilities/generate-llm-txt.php';
require_once __DIR__ . '/utilities/parse-llm-txt.php';
require_once __DIR__ . '/admin.php';

$controller = new LLM_Txt_Admin_Controller();
$controller->init();