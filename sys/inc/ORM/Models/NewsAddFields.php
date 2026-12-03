<?php
/*---------------------------------------------\
|											   |
| @Author:       Andrey Brykin (Drunya)        |
| @Version:      1.0                           |
| @Project:      CMS                           |
| @Package       AtomX CMS                     |
| @subpackege    NewsAddFields Model           |
| @copyright     ©Andrey Brykin 2010-2013      |
| @last mod      2012/03/02                    |
|----------------------------------------------|
|											   |
| any partial or not partial extension         |
| CMS AtomX,without the consent of the         |
| author, is illegal                           |
|----------------------------------------------|
| Любое распространение                        |
| CMS AtomX или ее частей,                     |
| без согласия автора, является не законным    |
\---------------------------------------------*/



/**
 *
 */
require_once __DIR__ . '/MaterialAddFields.php';
#[\AllowDynamicProperties]
class NewsAddFieldsModel extends MaterialAddFieldsModel
{
	
    public $Table = 'news_add_fields';
    protected $contentModel = 'NewsAddContent';
}
